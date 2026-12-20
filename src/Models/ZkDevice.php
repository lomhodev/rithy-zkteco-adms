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

    /**
     * Whether a command starting with the given text is still queued or awaiting a reply.
     */
    public function hasWaitingCommand(string $command): bool
    {
        return ZkCommand::where('device_sn', $this->sn)
            ->where('command', 'like', $command.'%')
            ->where(fn ($query) => $query
                ->where('status', 'pending')
                // An older unanswered command counts as lost, even if the scheduler is not running.
                ->orWhere(fn ($query) => $query
                    ->where('status', 'sent')
                    ->where('sent_at', '>=', now()->subMinutes(5))))
            ->exists();
    }

    /**
     * Mark devices that have stopped contacting the server as offline.
     */
    public static function markStaleOffline(): int
    {
        $minutes = max(1, (int) config('zkteco-adms.offline_after_minutes', 5));

        return static::query()
            ->where('online', true)
            ->where(fn ($query) => $query
                ->whereNull('last_seen_at')
                ->orWhere('last_seen_at', '<', now()->subMinutes($minutes)))
            ->update(['online' => false]);
    }
}
