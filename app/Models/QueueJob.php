<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent wrapper for Laravel's database queue `jobs` table.
 */
class QueueJob extends Model
{
    protected $table = 'jobs';

    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    protected $guarded = [];
}