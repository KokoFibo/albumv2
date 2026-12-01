<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobRun extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['ok' => 'boolean', 'summary' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
}
