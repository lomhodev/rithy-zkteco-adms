<?php

namespace Rithy\ZktecoAdms\Models;

use Illuminate\Database\Eloquent\Model;

class ZkDevice extends Model
{
    protected $table = 'zk_devices';

    protected $casts = [
        'last_seen_at' => 'datetime',
        'online' => 'boolean',
        'last_payload' => 'array',
        'last_user_sync_at' => 'datetime',
        'last_attendance_sync_at' => 'datetime',
        'last_biodata_sync_at' => 'datetime',
    ];

    protected $fillable = [
        'sn',
        'name',
        'ip',
        'last_seen_at',
        'online',
        'last_payload',
        'last_user_sync_at',
        'last_attendance_sync_at',
        'last_biodata_sync_at',
    ];
}
