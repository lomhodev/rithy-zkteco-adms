<?php

namespace Rithy\ZktecoAdms\Tests;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Rithy\ZktecoAdms\Models\ZkAttendance;
use Rithy\ZktecoAdms\Models\ZkCommand;

class DevicePageTest extends TestCase
{
    public function test_page_lists_devices(): void
    {
        $this->connectDevice();
        $this->login();

        $this->get('/zk-devices')->assertOk()->assertSee('A1');
    }

    #[DataProvider('syncKinds')]
    public function test_sync_button_queues_a_command_and_records_its_completion(string $kind, string $column): void
    {
        $device = $this->connectDevice();
        $this->login();

        $this->post("/zk-devices/{$device->id}/sync-{$kind}")->assertRedirect();
        $command = ZkCommand::sole();
        $this->poll()->assertSee("C:{$command->id}:DATA QUERY", false);
        $this->reportResult("ID={$command->id}&Return=0&CMD=DATA")->assertOk();

        $this->assertSame('success', $command->fresh()->status);
        $this->assertNotNull($device->fresh()->$column);

        // Queuing again reads the recorded time back.
        $this->post("/zk-devices/{$device->id}/sync-{$kind}")->assertRedirect();
        $this->assertSame(2, ZkCommand::count());
    }

    #[TestWith(['users'])]
    #[TestWith(['attendance'])]
    #[TestWith(['biodata'])]
    public function test_sync_button_does_not_queue_duplicates(string $kind): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $device = $this->connectDevice();
        $this->login();
        $click = fn () => $this->post("/zk-devices/{$device->id}/sync-{$kind}")->assertRedirect();

        $click();
        $click();
        $this->poll();
        $click();
        $this->assertSame(1, ZkCommand::count());

        // Never answered, so it must not block the button forever.
        $this->travelTo('2026-12-20 10:06:00');
        $click();
        $this->assertSame(2, ZkCommand::count());
    }

    public static function syncKinds(): array
    {
        return [
            'users' => ['users', 'last_user_sync_at'],
            'attendance' => ['attendance', 'last_attendance_sync_at'],
            'biodata' => ['biodata', 'last_biodata_sync_at'],
        ];
    }

    public function test_page_requires_login_but_device_endpoints_do_not(): void
    {
        $this->assertPageIsGuarded();
    }

    #[DefineEnvironment('useConfigPublishedBeforeAdminMiddleware')]
    public function test_page_requires_login_with_an_older_published_config(): void
    {
        $this->assertArrayNotHasKey('admin_middleware', config('zkteco-adms.routes'));

        $this->assertPageIsGuarded();
    }

    public function test_page_shows_silent_devices_as_offline(): void
    {
        config(['zkteco-adms.offline_after_minutes' => 20]);
        $this->travelTo('2026-12-20 10:00:00');
        $this->connectDevice();
        $this->login();

        $this->travelTo('2026-12-20 10:15:00');
        $this->get('/zk-devices')->assertSee('<td>Yes</td>', false);

        $this->travelTo('2026-12-20 10:21:00');
        $this->get('/zk-devices')->assertSee('<td>No</td>', false);
    }

    protected function useConfigPublishedBeforeAdminMiddleware($app): void
    {
        $app['config']->set('zkteco-adms.routes', ['enabled' => true, 'middleware' => ['web']]);
    }

    private function assertPageIsGuarded(): void
    {
        Route::get('/login', fn () => 'login')->name('login');
        app('router')->getRoutes()->refreshNameLookups();
        $device = $this->connectDevice();

        $this->get('/zk-devices')->assertRedirect('/login');
        foreach (['users', 'attendance', 'biodata'] as $kind) {
            $this->post("/zk-devices/{$device->id}/sync-{$kind}")->assertRedirect('/login');
        }
        $this->assertSame(0, ZkCommand::count());

        $this->upload('ATTLOG', "1\t2026-12-20 08:00:00\t0\t1")->assertOk();
        $this->poll();
        $this->reportResult('ID=1&Return=0')->assertOk();
        $this->assertSame(1, ZkAttendance::count());

        $this->login();
        $this->get('/zk-devices')->assertOk();
    }
}
