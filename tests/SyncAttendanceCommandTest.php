<?php

namespace Rithy\ZktecoAdms\Tests;

use Rithy\ZktecoAdms\Models\ZkCommand;

class SyncAttendanceCommandTest extends TestCase
{
    public function test_silent_devices_go_offline_and_are_not_queued(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $silent = $this->connectDevice('A1');
        $this->connectDevice('B2');
        $this->travelTo('2026-12-20 10:04:00');
        $this->poll('B2');

        $this->travelTo('2026-12-20 10:06:00');
        $this->sync();

        $this->assertFalse($silent->fresh()->online);
        $this->assertSame(['B2'], ZkCommand::pluck('device_sn')->all());

        $this->poll('A1');
        $this->assertTrue($silent->fresh()->online);
        $this->sync();
        $this->assertSame(1, ZkCommand::where('device_sn', 'A1')->count());
    }

    public function test_syncs_do_not_pile_up(): void
    {
        $this->connectDevice();

        $this->sync();
        $this->sync();
        $this->assertSame('pending', ZkCommand::sole()->status);

        $this->poll();
        $this->sync();
        $this->assertSame('sent', ZkCommand::sole()->status);
    }

    public function test_unanswered_sync_times_out_and_is_retried_on_the_same_run(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $this->connectDevice();
        $this->sync();
        $this->poll();

        $this->travelTo('2026-12-20 10:30:00');
        $this->poll();
        $this->sync();

        $this->assertSame(['timeout', 'pending'], ZkCommand::orderBy('id')->pluck('status')->all());
    }

    public function test_late_completion_leaves_no_gap(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $this->connectDevice();
        $this->sync();

        // The query sent now still ends at 10:00, so the next one must start from there.
        $this->travelTo('2026-12-20 14:00:00');
        $this->completePendingCommand();
        $this->sync();

        $this->assertLatestCommandCovers('2026-12-20 09:55:00', '2026-12-20 14:00:00');
    }

    public function test_reconnected_device_resumes_from_the_last_successful_sync(): void
    {
        $this->travelTo('2026-12-18 10:00:00');
        $this->connectDevice();
        $this->sync();
        $this->completePendingCommand();

        $this->travelTo('2026-12-20 09:00:00');
        $this->sync();
        $this->assertSame(1, ZkCommand::count());

        $this->poll();
        $this->sync();

        $this->assertLatestCommandCovers('2026-12-18 09:55:00', '2026-12-20 09:00:00');
    }

    private function sync(): void
    {
        $this->artisan('zkteco:sync-attendance')->assertSuccessful();
    }

    private function completePendingCommand(): void
    {
        $command = ZkCommand::where('status', 'pending')->sole();

        $this->poll();
        $this->reportResult("ID={$command->id}&Return=0&CMD=DATA")->assertOk();
    }

    private function assertLatestCommandCovers(string $start, string $end): void
    {
        $this->assertSame(
            "DATA QUERY ATTLOG StartTime={$start}\tEndTime={$end}",
            ZkCommand::latest('id')->first()->command
        );
    }
}
