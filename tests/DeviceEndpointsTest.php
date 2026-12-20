<?php

namespace Rithy\ZktecoAdms\Tests;

use Rithy\ZktecoAdms\Models\ZkAttendance;
use Rithy\ZktecoAdms\Models\ZkBiodata;
use Rithy\ZktecoAdms\Models\ZkCommand;
use Rithy\ZktecoAdms\Models\ZkUser;

class DeviceEndpointsTest extends TestCase
{
    public function test_handshake_registers_the_device(): void
    {
        $this->get('/iclock/cdata?SN=A1&options=all')
            ->assertOk()
            ->assertSee('GET OPTION FROM: A1', false);

        $this->assertTrue($this->connectDevice()->online);
    }

    public function test_resent_attendance_is_not_duplicated(): void
    {
        $body = "1\t2026-12-20 08:00:00\t0\t1\n2\t2026-12-20 08:01:00\t1\t15\n";

        $this->upload('ATTLOG', $body)->assertOk();
        $this->upload('ATTLOG', $body)->assertOk();

        $this->assertSame(['1', '2'], ZkAttendance::orderBy('id')->pluck('pin')->all());
    }

    public function test_users_are_stored_from_the_operation_log(): void
    {
        $this->upload('OPERLOG', "USER PIN=1\tName=Bob\tPri=14\tPasswd=\tCard=123\tGrp=1\tTZ=0\nOPLOG 4\t0\t2026-12-20 08:00:00\t0\t0\t0\t0")
            ->assertOk();

        $user = ZkUser::sole();
        $this->assertSame(['1', 'Bob', 14, '123'], [$user->pin, $user->name, $user->privilege, $user->card]);
    }

    public function test_resent_biodata_is_not_duplicated(): void
    {
        $body = "BIODATA Pin=1\tNo=0\tIndex=0\tValid=1\tDuress=0\tType=9\tMajorVer=5\tMinorVer=8\tFormat=0\tTmp=AAA=";

        $this->upload('BIODATA', $body)->assertOk();
        $this->upload('BIODATA', $body)->assertOk();

        $this->assertSame('AAA=', ZkBiodata::sole()->template);
    }

    public function test_bad_attendance_lines_do_not_block_the_rest(): void
    {
        $this->upload('ATTLOG', implode("\n", [
            "3\tnot-a-date\t0\t1",
            "4\t2026-12-20 09:00:00\t0\t1",
            "5\t\t0\t1",
            "6\t0000-00-00 00:00:00\t0\t1",
            "7\t2026-12-20 09:05:00\t0\t1",
        ]))->assertOk();

        $this->assertSame(['4', '7'], ZkAttendance::orderBy('id')->pluck('pin')->all());
    }

    public function test_bad_biodata_lines_do_not_block_the_rest(): void
    {
        $this->upload('BIODATA', "BIODATA Pin=1\tNo=0\tIndex=0\tType=x\tTmp=AA\nBIODATA Pin=2\tNo=0\tIndex=0\tType=9\tTmp=BB")
            ->assertOk();

        $this->assertSame('2', ZkBiodata::sole()->pin);
    }

    public function test_upload_without_a_serial_number_is_rejected(): void
    {
        $this->upload('ATTLOG', "1\t2026-12-20 08:00:00\t0\t1", '')->assertStatus(400);

        $this->assertSame(0, ZkAttendance::count());
    }

    public function test_names_that_are_not_utf8_are_converted(): void
    {
        // PIN 5 is GBK, PIN 6 is valid UTF-8 (Khmer), PIN 7 ends in a stray byte.
        $this->upload('OPERLOG', "USER PIN=5\tName=\xd5\xc5\xc8\xfd\tPri=0\nUSER PIN=6\tName=\u{179F}\u{17BB}\tPri=0\nUSER PIN=7\tName=Bob\xd5\tPri=14")
            ->assertOk();

        $users = ZkUser::all()->keyBy('pin');
        $this->assertSame("\u{5F20}\u{4E09}", $users['5']->name);
        $this->assertSame("\u{179F}\u{17BB}", $users['6']->name);
        $this->assertStringStartsWith('Bob', $users['7']->name);
        $this->assertSame(14, $users['7']->privilege);
    }

    public function test_fallback_encoding_is_configurable(): void
    {
        config(['zkteco-adms.fallback_encoding' => 'Windows-1252']);

        $this->upload('USERINFO', "PIN=8\tName=Jos\xe9")->assertOk();

        $this->assertSame("Jos\u{E9}", ZkUser::sole()->name);
    }

    public function test_heartbeat_accepts_text_that_is_not_utf8(): void
    {
        $this->get('/iclock/getrequest?SN=A1&INFO=%d5%c5')->assertOk();
    }

    public function test_several_command_results_in_one_request_are_all_recorded(): void
    {
        $this->connectDevice();
        $first = ZkCommand::create(['device_sn' => 'A1', 'command' => 'DATA QUERY USERINFO', 'status' => 'sent']);
        $second = ZkCommand::create(['device_sn' => 'A1', 'command' => 'DATA QUERY BIODATA', 'status' => 'sent']);

        $this->reportResult("ID={$first->id}&Return=0&CMD=DATA\nID={$second->id}&Return=-1&CMD=DATA\n")->assertOk();

        $this->assertSame('success', $first->fresh()->status);
        $this->assertSame('failed', $second->fresh()->status);
    }
}
