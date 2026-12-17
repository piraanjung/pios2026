<?php

namespace Tests\Feature;

use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwInvoiceHistory;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TabwaterSoftDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->string('username')->nullable();
            $table->string('password');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('tw_meter_infos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('meter_id');
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('active');
            $table->string('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('tw_invoice', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('meter_id_fk');
            $table->string('status')->default('init');
            $table->timestamps();
        });

        Schema::create('tw_invoice_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('meter_id_fk');
            $table->string('status')->default('paid');
            $table->timestamps();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_soft_delete_meter_updates_statuses_without_deleting_rows(): void
    {
        $twRole = Role::create(['name' => 'Tabwater User', 'guard_name' => 'web']);

        $user = User::create([
            'org_id_fk' => 4,
            'username' => 'u_test_del',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);
        $user->assignRole($twRole);

        TwMeterInfos::create([
            'meter_id' => 8020,
            'org_id_fk' => 4,
            'user_id' => $user->id,
            'status' => 'active',
        ]);

        $initInv = TwInvoice::create(['org_id_fk' => 4, 'meter_id_fk' => 8020, 'status' => 'init']);
        $oweInv = TwInvoice::create(['org_id_fk' => 4, 'meter_id_fk' => 8020, 'status' => 'owe']);
        $paidInv = TwInvoice::create(['org_id_fk' => 4, 'meter_id_fk' => 8020, 'status' => 'paid']);
        $histPaid = TwInvoiceHistory::create(['org_id_fk' => 4, 'meter_id_fk' => 8020, 'status' => 'paid']);

        TwMeterInfos::softDeleteMeter(8020, 4, true, 'ยกเลิกการใช้งาน');

        $this->assertSame(1, TwMeterInfos::where('meter_id', 8020)->count());
        $this->assertSame('deleted', TwMeterInfos::where('meter_id', 8020)->value('status'));

        $this->assertSame('deleted', $initInv->fresh()->status);
        $this->assertSame('deleted', $oweInv->fresh()->status);
        $this->assertSame('paid', $paidInv->fresh()->status);
        $this->assertSame('paid', $histPaid->fresh()->status);

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertSame('deleted', $freshUser->status);
        $this->assertFalse($freshUser->hasRole('Tabwater User'));
    }
}
