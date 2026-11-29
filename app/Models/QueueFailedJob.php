<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent wrapper for Laravel's `failed_jobs` table.
 */
class QueueFailedJob extends Model
{
    protected $table = 'failed_jobs';

    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'failed_at' => 'datetime',
    ];
}