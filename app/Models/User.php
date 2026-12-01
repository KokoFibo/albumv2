<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'status', 'quota_bytes', 'used_bytes', 'avatar_key', 'last_active_at', 'email_verified_at'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'quota_bytes' => 'integer',
            'used_bytes' => 'integer',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'super_admin'; }

    public function photos() { return $this->hasMany(Photo::class); }
    public function albums() { return $this->hasMany(Album::class); }

    public function avatarUrl(): ?string
    {
        return $this->avatar_key ? Media::url($this->avatar_key, ['bucket' => 3600]) : null;
    }

    /** Sends our own designed e-mail instead of Laravel's stock notification. */
    public function sendPasswordResetNotification($token): void
    {
        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\ResetPasswordMail($this, url('/reset-password/'.$token.'?email='.urlencode($this->email))));
    }
}
