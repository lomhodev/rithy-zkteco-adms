<?php

namespace Rithy\ZktecoAdms\Tests;

use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Rithy\ZktecoAdms\Models\ZkDevice;
use Rithy\ZktecoAdms\ZktecoAdmsServiceProvider;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [ZktecoAdmsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', getenv('TEST_DB_CONNECTION') ?: 'testing');
    }

    protected function connectDevice(string $sn = 'A1'): ZkDevice
    {
        $this->get("/iclock/cdata?SN={$sn}&options=all")->assertOk();

        return ZkDevice::where('sn', $sn)->sole();
    }

    protected function poll(string $sn = 'A1'): TestResponse
    {
        return $this->get("/iclock/getrequest?SN={$sn}")->assertOk();
    }

    protected function upload(string $table, string $body, string $sn = 'A1'): TestResponse
    {
        return $this->postRaw("/iclock/cdata?SN={$sn}&table={$table}", $body);
    }

    protected function reportResult(string $body, string $sn = 'A1'): TestResponse
    {
        return $this->postRaw("/iclock/devicecmd?SN={$sn}", $body);
    }

    protected function login(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
    }

    private function postRaw(string $uri, string $body): TestResponse
    {
        return $this->call('POST', $uri, [], [], [], ['CONTENT_TYPE' => 'text/plain'], $body);
    }
}
