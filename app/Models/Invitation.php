<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime', 'quota_bytes' => 'integer'];

    public function inviter() { return $this->belongsTo(User::class, 'invited_by'); }

    public function state(): string
    {
        if ($this->accepted_at) return 'accepted';
        if ($this->revoked_at) return 'revoked';
        return $this->expires_at->isPast() ? 'expired' : 'pending';
    }
}
