<?php

namespace App\Http\Controllers;

use App\Mail\InvitationMail;
use App\Models\Album;
use App\Models\Invitation;
use App\Models\JobRun;
use App\Models\Photo;
use App\Models\Setting;
use App\Models\ShareLink;
use App\Models\User;
use App\Support\Cleanup;
use App\Support\PhotoPurger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Admin screens only ever read totals. They never touch anyone's photos, albums, GPS or Trash. */
class AdminController extends Controller
{
    private const GB = 1073741824;

    public function overview()
    {
        $last = JobRun::where('job', 'cleanup')->latest('id')->first();
        return Inertia::render('Admin/Overview', ['s' => [
            'members' => User::count(), 'active' => User::where('status', 'active')->count(), 'suspended' => User::where('status', 'suspended')->count(),
            'used' => (int) User::sum('used_bytes'), 'quota' => (int) User::sum('quota_bytes'),
            'photos' => Photo::ready()->count(), 'albums' => Album::count(),
            'pendingInvites' => Invitation::whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
            'uploads24h' => Photo::ready()->where('created_at', '>=', now()->subDay())->count(),
            'uploads7d' => Photo::ready()->where('created_at', '>=', now()->subDays(7))->count(),
            'failed' => Photo::where('status', 'pending')->where('created_at', '<', now()->subHour())->count(),
            'lastCleanup' => $last ? ['at' => optional($last->finished_at)->toIso8601String(), 'ok' => $last->ok] : null,
            'health' => $this->health($last),
        ]]);
    }

    private function health($lastCleanup): string
    {
        try { DB::select('select 1'); } catch (\Throwable) { return 'down'; }
        $age = $lastCleanup?->finished_at ? now()->diffInHours($lastCleanup->finished_at, true) : null;
        return (!$lastCleanup || !$lastCleanup->ok || ($age ?? 0) > 36) ? 'warn' : 'ok';
    }

    // ---- members
    public function members()
    {
        $rows = User::query()->withCount(['photos as photos_count' => fn ($p) => $p->where('status', 'ready')])->orderBy('name')->get();
        return Inertia::render('Admin/Members', ['defaults' => ['quotaGB' => (int) round(Setting::defaultQuotaBytes() / self::GB), 'days' => Setting::inviteExpiryDays()], 'members' => $rows->map(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status,
            'used' => $u->used_bytes, 'quota' => $u->quota_bytes, 'photos' => $u->photos_count,
            'createdAt' => $u->created_at->toIso8601String(), 'lastActive' => optional($u->last_active_at)->toIso8601String(),
        ])]);
    }

    public function updateMember(Request $r, User $user)
    {
        $d = $r->validate(['name' => 'sometimes|string|min:2|max:80', 'status' => 'sometimes|in:active,suspended', 'quotaGB' => 'sometimes|integer|min:1|max:10000']);
        if (isset($d['quotaGB']) && $d['quotaGB'] * self::GB < $user->used_bytes) {
            $used = round($user->used_bytes / self::GB, 1);
            throw ValidationException::withMessages(['quotaGB' => "The quota cannot be lower than the current usage ({$used} GB). Set at least ".(int) ceil($user->used_bytes / self::GB).' GB.']);
        }
        if (isset($d['status']) && $user->id === $r->user()->id) abort(422, 'You cannot suspend your own account.');
        if ($user->isAdmin() && isset($d['status'])) abort(422, 'Super Admin accounts cannot be suspended.');
        $set = [];
        if (isset($d['name'])) $set['name'] = trim($d['name']);
        if (isset($d['status'])) $set['status'] = $d['status'];
        if (isset($d['quotaGB'])) $set['quota_bytes'] = $d['quotaGB'] * self::GB;
        $user->update($set);
        if (($d['status'] ?? null) === 'suspended') DB::table('sessions')->where('user_id', $user->id)->delete();   // sign them out everywhere
        return back()->with('toast', ['type' => 'success', 'message' => isset($d['status']) ? 'Member updated.' : 'Changes saved.']);
    }

    public function deleteMember(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id, 422, 'You cannot delete your own account.');
        PhotoPurger::purgeUser($user);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();
        return back()->with('toast', ['type' => 'success', 'message' => 'Member and all their photos were deleted.']);
    }

    // ---- invitations (JSON so the page can show the link right away)
    public function invitations()
    {
        return Inertia::render('Admin/Invitations', [
            'invitations' => Invitation::with('inviter')->latest('id')->limit(200)->get()->map(fn ($i) => [
                'id' => $i->id, 'email' => $i->email, 'state' => $i->state(), 'quotaGB' => (int) round($i->quota_bytes / self::GB),
                'expiresAt' => $i->expires_at->toIso8601String(), 'createdAt' => $i->created_at->toIso8601String(), 'acceptedAt' => optional($i->accepted_at)->toIso8601String(), 'by' => optional($i->inviter)->name,
            ]),
            'defaults' => ['quotaGB' => (int) round(Setting::defaultQuotaBytes() / self::GB), 'days' => Setting::inviteExpiryDays()],
        ]);
    }

    private function sendInvite(Request $r, Invitation $inv, ?int $days = null): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $days = $days ?: Setting::inviteExpiryDays();
        $inv->update(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays($days), 'revoked_at' => null]);
        $link = url('/accept-invitation?token='.$token);
        $mailed = true;
        try { Mail::to($inv->email)->send(new InvitationMail($r->user()->name, $link, $days)); } catch (\Throwable $e) { report($e); $mailed = false; }
        return json_encode(['link' => $link, 'mailed' => $mailed]);
    }

    public function invite(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:190', 'quotaGB' => 'required|integer|min:1|max:10000', 'days' => 'nullable|integer|min:1|max:30']);
        $email = Str::lower($d['email']);
        abort_if(User::where('email', $email)->exists(), 422, 'That person already has an account.');
        abort_if(Invitation::where('email', $email)->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->exists(), 422, 'There is already a pending invitation for that address.');
        $inv = Invitation::create(['email' => $email, 'token_hash' => Str::random(64), 'quota_bytes' => $d['quotaGB'] * self::GB, 'invited_by' => $r->user()->id, 'expires_at' => now()->addDays(Setting::inviteExpiryDays())]);
        return json_decode($this->sendInvite($r, $inv, $d['days'] ?? null), true);
    }

    public function resend(Request $r, Invitation $invitation)
    {
        abort_if($invitation->accepted_at, 422, 'This invitation was already accepted.');
        return json_decode($this->sendInvite($r, $invitation), true);
    }

    public function revoke(Invitation $invitation)
    {
        abort_if($invitation->accepted_at, 422, 'This invitation was already accepted.');
        $invitation->update(['revoked_at' => now()]);
        return ['ok' => true];
    }

    // ---- storage, uploads, jobs, status, settings
    public function storage()
    {
        return Inertia::render('Admin/Storage', [
            'members' => User::withCount(['photos as photos_count' => fn ($p) => $p->where('status', 'ready')])->orderByDesc('used_bytes')->get()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'status' => $u->status, 'used' => $u->used_bytes, 'quota' => $u->quota_bytes, 'photos' => $u->photos_count]),
            'totals' => ['used' => (int) User::sum('used_bytes'), 'quota' => (int) User::sum('quota_bytes'), 'photos' => Photo::ready()->count()],
        ]);
    }

    public function uploads(Request $r)
    {
        $days = min(90, max(1, (int) $r->query('days', 14)));
        $rows = Photo::withTrashed()->ready()->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->selectRaw('date(created_at) as d, count(*) as c, sum(size) as b')->groupBy('d')->orderBy('d')->get()->keyBy('d');
        $stuck = Photo::where('status', 'pending')->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())->where('created_at', '<', now()->subHour())
            ->selectRaw('date(created_at) as d, count(*) as c')->groupBy('d')->pluck('c', 'd');
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $series[] = ['date' => $d, 'count' => (int) ($rows[$d]->c ?? 0), 'bytes' => (int) ($rows[$d]->b ?? 0), 'failed' => (int) ($stuck[$d] ?? 0)];
        }
        return Inertia::render('Admin/Uploads', ['series' => $series, 'days' => $days]);
    }

    public function jobs()
    {
        return Inertia::render('Admin/Jobs', [
            'backlog' => [
                'trashDue' => Photo::onlyTrashed()->where('deleted_at', '<', now()->subDays(config('album.trash_days')))->count(),
                'stalePending' => Photo::where('status', 'pending')->where('created_at', '<', now()->subDay())->count(),
                'oldLinks' => ShareLink::where('expires_at', '<', now()->subDay())->count(),
            ],
            'runs' => JobRun::latest('id')->limit(30)->get()->map(fn ($j) => ['id' => $j->id, 'job' => $j->job, 'ok' => $j->ok, 'summary' => $j->summary, 'at' => optional($j->finished_at ?? $j->started_at)->toIso8601String()]),
        ]);
    }

    public function runJob()
    {
        return back()->with('toast', ['type' => 'success', 'message' => 'Cleanup finished: '.collect(Cleanup::run())->except('freed')->map(fn ($v, $k) => "$v $k")->implode(', ').'.']);
    }

    public function status()
    {
        $time = function (callable $fn) { $t = microtime(true); try { $fn(); return ['ok' => true, 'ms' => (int) ((microtime(true) - $t) * 1000)]; } catch (\Throwable $e) { return ['ok' => false, 'ms' => (int) ((microtime(true) - $t) * 1000), 'error' => Str::limit($e->getMessage(), 200)]; } };
        $checks = [
            'database' => $time(fn () => DB::select('select 1')),
            'storage' => $time(function () {
                $key = 'system-check/'.Str::uuid().'.txt';
                Storage::disk('r2')->put($key, 'ok');
                if (Storage::disk('r2')->get($key) !== 'ok') throw new \RuntimeException('Unexpected result from storage');
                Storage::disk('r2')->delete($key);
            }),
        ];
        $last = JobRun::where('job', 'cleanup')->latest('id')->first();
        $age = $last?->finished_at ? now()->diffInHours($last->finished_at, true) : null;
        return Inertia::render('Admin/Status', [
            'checks' => $checks, 'env' => app()->environment(), 'time' => now()->toIso8601String(), 'mailer' => config('mail.default'),
            'cleanup' => ['lastRun' => optional($last?->finished_at)->toIso8601String(), 'warn' => !$last || !$last->ok || ($age ?? 0) > 36, 'message' => !$last ? 'The cleanup has not run yet.' : (!$last->ok ? 'The last cleanup failed.' : (($age ?? 0) > 36 ? 'The cleanup has not run for more than 36 hours.' : 'The cleanup is running on schedule.'))],
        ]);
    }

    public function settings()
    {
        return Inertia::render('Admin/Settings', ['settings' => ['defaultQuotaGB' => (int) round(Setting::defaultQuotaBytes() / self::GB), 'inviteExpiryDays' => Setting::inviteExpiryDays()]]);
    }

    public function saveSettings(Request $r)
    {
        $d = $r->validate(['defaultQuotaGB' => 'required|integer|min:1|max:10000', 'inviteExpiryDays' => 'required|integer|min:1|max:30']);
        Setting::put('default_quota_gb', $d['defaultQuotaGB']);
        Setting::put('invite_expiry_days', $d['inviteExpiryDays']);
        return back()->with('toast', ['type' => 'success', 'message' => 'Settings saved.']);
    }
}
