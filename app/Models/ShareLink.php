<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ShareLink extends Model
{
    use HasUlids;

    protected $guarded = [];
    protected $casts = ['allow_download' => 'boolean', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
}
