<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    protected $connection = 'tenant';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'module',
        'module_ref_id',
        'message',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (ActivityLog $activityLog): void {
            if ($activityLog->created_at === null) {
                $activityLog->created_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'module_ref_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
