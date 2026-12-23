<?php

namespace Tests\Feature;

use App\Http\Controllers\AnnualTrash\AnnualBatchController;
use App\Http\Controllers\AnnualTrash\AnnualTrashController;
use App\Http\Controllers\AnnualTrash\AnnualTrashMemberController;
use App\Http\Controllers\AnnualTrash\AnnualTrashPayratePerMonthController;
use App\Models\FoodWaste\FoodAnnualTrashStocks;
use App\Models\Admin\OrgDocumentWorkflow;
use App\Models\AnnualTrash\AnnualTrash;
use App\Models\AnnualTrash\AnnualTrashMember;
use App\Models\AnnualTrash\AnnualTrashPayratePerMonth;
use App\Models\AnnualTrash\AnnualTrashSubscription;
use App\Models\ApprovalWorkflow;
use App\Models\User;
use App\Services\DocumentSignatoryService;
use App\Services\UserService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AnnualTrashWorkflowAndLayoutTest extends TestCase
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
        Config::set('database.connections.envsogo_main', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);

        DB::purge('sqlite');
        DB::purge('envsogo_main');

        $pdo = DB::connection('sqlite')->getPdo();
        DB::connection('envsogo_main')->setPdo($pdo);
        DB::connection('envsogo_main')->setReadPdo($pdo);

        $this->createSchema();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createSchema(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('org_code')->nullable();
            $table->unsignedBigInteger('org_type_id')->nullable();
            $table->string('org_name');
            $table->string('org_logo_img')->nullable();
            $table->timestamps();
        });

        Schema::create('organization_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('province_name')->nullable();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('district_name')->nullable();
        });

        Schema::create('tambons', function (Blueprint $table) {
            $table->id();
            $table->string('tambon_name')->nullable();
        });

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->string('zone_name')->nullable();
        });

        Schema::create('kp_recycle_bank_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('kp_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('entity_type')->default('recycle_bank');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('foodwaste_user_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->string('username')->nullable();
            $table->string('prefix')->nullable();
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('email')->nullable();
            $table->string('password');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('subzone_id')->nullable();
            $table->string('address')->nullable();
            $table->string('signature_img')->nullable();
            $table->rememberToken();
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

        Schema::create('budget_year', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('budgetyear_name');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('kp_usergroups', function (Blueprint $table) {
            $table->id();
            $table->string('usergroup_name');
            $table->string('status')->default('active');
            $table->string('deleted')->default('0');
            $table->timestamps();
        });

        Schema::create('annual_trash_payrate_permonth', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('kp_usergroup_idfk');
            $table->unsignedBigInteger('budgetyear_idfk');
            $table->decimal('payrate_permonth', 10, 2);
            $table->string('rate_mode', 20)->default('equal');
            $table->json('monthly_rates')->nullable();
            $table->decimal('vat', 10, 2)->default(0);
            $table->string('status')->default('active');
            $table->integer('deleted')->default(0);
            $table->timestamps();
        });

        Schema::create('annual_trash_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('user_id');
            $table->integer('member_number');
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('subzone_id')->nullable();
            $table->unsignedBigInteger('user_group_id_fk');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('recorder_id')->nullable();
            $table->timestamps();
        });

        Schema::create('annual_trashs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('user_id');
            $table->string('bin_code')->unique();
            $table->string('bin_type')->nullable();
            $table->string('location_description')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_active_for_annual_collection')->default(true);
            $table->timestamps();
        });

        Schema::create('annual_trash_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('fiscal_year');
            $table->unsignedBigInteger('user_id'); // NOT NULL just like production migration
            $table->unsignedBigInteger('waste_bin_id')->nullable();
            $table->unsignedBigInteger('payrate_permonth_id_fk')->nullable();
            $table->decimal('annual_fee', 10, 2);
            $table->decimal('month_fee', 10, 2);
            $table->json('monthly_fees')->nullable();
            $table->decimal('total_paid_amt', 10, 2)->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('foodwaste_bin_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('bin_code');
            $table->string('bin_type')->default('annual');
            $table->string('description')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('kp_user_waste_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('subzone_id')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_annual_collection')->default(true);
            $table->boolean('is_waste_bank')->default(false);
            $table->boolean('is_foodwaste_collection')->default(false);
            $table->timestamps();
        });

        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('org_id_fk');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workflow_id');
            $table->integer('step_order');
            $table->string('role_name')->nullable();
            $table->unsignedBigInteger('specific_user_id')->nullable();
            $table->string('action_label')->nullable();
            $table->string('position_title')->nullable();
            $table->string('signature_mode')->default('after_approve');
            $table->timestamps();
        });

        Schema::create('org_document_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('doc_type');
            $table->unsignedBigInteger('workflow_id')->nullable();
            $table->boolean('require_online_approval')->default(false);
            $table->boolean('include_requester')->default(true);
            $table->string('requester_label')->nullable();
            $table->string('sign_layout')->default('horizontal');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('organization_signatories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('position_key')->nullable();
            $table->string('position_title')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('display_name')->nullable();
            $table->string('signature_img')->nullable();
            $table->integer('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    private function seedContext(): array
    {
        DB::table('organizations')->insert([
            'id' => 1,
            'org_code' => 'HZ',
            'org_name' => 'เทศบาลทดสอบ',
        ]);

        $admin = User::create([
            'org_id_fk' => 1,
            'username' => 'admin1',
            'prefix' => 'นาย',
            'firstname' => 'สมชาย',
            'lastname' => 'ใจดี',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);

        $citizen = User::create([
            'org_id_fk' => 1,
            'username' => 'user1',
            'prefix' => 'นาง',
            'firstname' => 'สมศรี',
            'lastname' => 'รักสะอาด',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);

        Auth::login($admin);

        $fy = AnnualTrashSubscription::calculateFiscalYear();
        $budgetYearId = DB::table('budget_year')->insertGetId([
            'org_id_fk' => 1,
            'budgetyear_name' => (string) $fy,
            'status' => 'active',
        ]);

        $groupId = DB::table('kp_usergroups')->insertGetId([
            'usergroup_name' => 'ครัวเรือน',
            'status' => 'active',
            'deleted' => '0',
        ]);

        $rate = AnnualTrashPayratePerMonth::create([
            'org_id_fk' => 1,
            'kp_usergroup_idfk' => $groupId,
            'budgetyear_idfk' => $budgetYearId,
            'payrate_permonth' => 40.00,
            'vat' => 0,
            'status' => 'active',
            'deleted' => 0,
        ]);

        return [$admin, $citizen, $groupId, $fy, $rate];
    }

    public function test_layouts_annual_trash_does_not_render_duplicate_sidenav_or_html(): void
    {
        [$admin] = $this->seedContext();
        $html = view('layouts.annual_trash')->render();

        $this->assertSame(1, substr_count(strtolower($html), '<!doctype html>'));
        $this->assertSame(1, substr_count($html, 'id="sidenav-main"'));
        $this->assertSame(1, substr_count($html, 'id="sidenav-collapse-main"'));
    }

    public function test_register_to_annual_trash_does_not_create_orphan_null_bin_subscription_and_member_status_updates(): void
    {
        [$admin, $citizen, $groupId] = $this->seedContext();

        $member = app(UserService::class)->registerToAnnualTrash($citizen, [
            'user_group_id_fk' => $groupId,
        ]);

        $this->assertSame(0, AnnualTrashSubscription::whereNull('waste_bin_id')->count());

        $controller = new AnnualTrashMemberController();
        $controller->update(new Request([
            'user_group_id_fk' => $groupId,
            'zone_id' => null,
            'status' => 'inactive',
        ]), $member->id);

        $this->assertSame('inactive', $member->fresh()->status);
    }

    public function test_annual_trash_store_and_batch_store_set_non_null_user_id(): void
    {
        [$admin, $citizen, $groupId, $fy] = $this->seedContext();

        $member = app(UserService::class)->registerToAnnualTrash($citizen, [
            'user_group_id_fk' => $groupId,
        ]);

        $binController = app(AnnualTrashController::class);
        $binController->store(new Request([
            'bin_code' => 'HZ-B0001',
            'user_group' => $groupId,
            'status' => 'active',
            'is_active_for_annual_collection' => 1,
        ]), $citizen);

        $sub1 = AnnualTrashSubscription::where('fiscal_year', $fy)->first();
        $this->assertNotNull($sub1);
        $this->assertSame((int) $citizen->id, (int) $sub1->user_id);

        // ทดสอบสร้างรอบจัดเก็บรายปีใหม่สำหรับปีถัดไป
        $nextFy = $fy + 1;
        $nextBudgetYearId = DB::table('budget_year')->insertGetId([
            'org_id_fk' => 1,
            'budgetyear_name' => (string) $nextFy,
            'status' => 'active',
        ]);
        AnnualTrashPayratePerMonth::create([
            'org_id_fk' => 1,
            'kp_usergroup_idfk' => $groupId,
            'budgetyear_idfk' => $nextBudgetYearId,
            'payrate_permonth' => 50.00,
            'vat' => 0,
            'status' => 'active',
            'deleted' => 0,
        ]);

        app(AnnualBatchController::class)->store(new Request(['fiscal_year' => $nextFy]));

        $sub2 = AnnualTrashSubscription::where('fiscal_year', $nextFy)->first();
        $this->assertNotNull($sub2);
        $this->assertSame((int) $citizen->id, (int) $sub2->user_id);
        $this->assertSame(600.00, (float) $sub2->annual_fee);
    }

    public function test_annual_trash_document_workflows_and_signatories_resolve_correctly(): void
    {
        [$admin] = $this->seedContext();

        $this->assertArrayHasKey('annual_trash_daily_collection', OrgDocumentWorkflow::DOC_TYPES);
        $this->assertArrayHasKey('annual_trash_remittance', OrgDocumentWorkflow::DOC_TYPES);
        $this->assertArrayHasKey('annual_trash_korkor3', OrgDocumentWorkflow::DOC_TYPES);
        $this->assertArrayHasKey('annual_trash_invoice', OrgDocumentWorkflow::DOC_TYPES);
        $this->assertArrayHasKey('annual_trash_receipt', OrgDocumentWorkflow::DOC_TYPES);

        $approver = User::create([
            'org_id_fk' => 1,
            'username' => 'director',
            'prefix' => 'นาย',
            'firstname' => 'ประเสริฐ',
            'lastname' => 'ผู้อำนวยการ',
            'password' => Hash::make('secret'),
            'status' => 'active',
            'signature_img' => 'signatures/director.png',
        ]);

        $wf = ApprovalWorkflow::create([
            'name' => 'สายอนุมัติขยะรายปี',
            'org_id_fk' => 1,
            'is_active' => 1,
        ]);
        $wf->steps()->create([
            'step_order' => 1,
            'action_label' => 'ผู้อนุมัติ',
            'specific_user_id' => $approver->id,
            'position_title' => 'ปลัดเทศบาล',
            'signature_mode' => 'auto_profile',
        ]);

        OrgDocumentWorkflow::create([
            'org_id_fk' => 1,
            'doc_type' => 'annual_trash_remittance',
            'workflow_id' => $wf->id,
            'include_requester' => true,
            'requester_label' => 'ผู้นำส่งเงิน',
            'sign_layout' => 'horizontal',
            'is_active' => true,
        ]);

        $resolved = (new DocumentSignatoryService())->resolveDocumentSignatories(1, 'annual_trash_remittance');

        $this->assertTrue($resolved['has_workflow']);
        $this->assertCount(2, $resolved['slots']);
        $this->assertSame('ผู้นำส่งเงิน', $resolved['slots'][0]['label']);
        $this->assertSame('ผู้อนุมัติ', $resolved['slots'][1]['label']);
        $this->assertSame('นายประเสริฐ ผู้อำนวยการ', $resolved['slots'][1]['name']);
        $this->assertSame('ปลัดเทศบาล', $resolved['slots'][1]['position']);
    }

    public function test_payrate_supports_equal_and_custom_monthly_rates(): void
    {
        [$admin, $citizen, $groupId, $fy, $equalRate] = $this->seedContext();

        $this->assertSame('equal', $equalRate->fresh()->rate_mode);
        $this->assertSame(480.00, $equalRate->annualTotal());
        $this->assertSame(40.00, $equalRate->monthlyRateFor(1));
        $this->assertNull($equalRate->toMonthlyFeesArray());

        // โหมดกำหนดแยกแต่ละเดือน (ต.ค.-ธ.ค. 30 บาท, เดือนอื่น 10 บาท)
        $customGroupId = DB::table('kp_usergroups')->insertGetId([
            'usergroup_name' => 'หน่วยงาน',
            'status' => 'active',
            'deleted' => '0',
        ]);
        $budgetYearId = DB::table('budget_year')->where('org_id_fk', 1)->where('status', 'active')->value('id');

        $monthlyRates = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyRates[$m] = $m >= 10 ? 30 : 10;
        }

        $controller = new AnnualTrashPayratePerMonthController();
        $controller->store(new Request([
            'kp_usergroup_idfk' => $customGroupId,
            'budgetyear_idfk' => $budgetYearId,
            'rate_mode' => 'custom',
            'monthly_rates' => $monthlyRates,
            'vat' => 0,
            'status' => 'active',
        ]));

        $customRate = AnnualTrashPayratePerMonth::where('kp_usergroup_idfk', $customGroupId)->first();
        $this->assertNotNull($customRate);
        $this->assertSame('custom', $customRate->rate_mode);
        $this->assertSame(30.00, $customRate->monthlyRateFor(10));
        $this->assertSame(10.00, $customRate->monthlyRateFor(2));
        $this->assertSame(180.00, $customRate->annualTotal());
        $this->assertSame(15.00, $customRate->averageMonthlyRate());
        $this->assertCount(12, $customRate->toMonthlyFeesArray());

        // subscription snapshot: ใช้ยอดรายเดือนตามที่กำหนด และ fallback เป็น month_fee ในโหมด equal
        $customSub = new AnnualTrashSubscription([
            'month_fee' => 15,
            'monthly_fees' => $customRate->toMonthlyFeesArray(),
        ]);
        $this->assertTrue($customSub->hasCustomMonthlyFees());
        $this->assertSame(10.00, $customSub->monthlyFeeFor(5));
        $this->assertSame(30.00, $customSub->monthlyFeeFor(12));

        $equalSub = new AnnualTrashSubscription([
            'month_fee' => 40,
            'monthly_fees' => null,
        ]);
        $this->assertFalse($equalSub->hasCustomMonthlyFees());
        $this->assertSame(40.00, $equalSub->monthlyFeeFor(5));

        // ลำดับเดือนตามปีงบประมาณ 2570 = ต.ค. 69 -> ก.ย. 70
        $fiscalMonths = AnnualTrashPayratePerMonth::fiscalMonths('2570');
        $this->assertSame([10, 11, 12, 1, 2, 3, 4, 5, 6, 7, 8, 9], array_keys($fiscalMonths));
        $this->assertSame('ตุลาคม 69', $fiscalMonths[10]);
        $this->assertSame('พฤศจิกายน 69', $fiscalMonths[11]);
        $this->assertSame('ธันวาคม 69', $fiscalMonths[12]);
        $this->assertSame('มกราคม 70', $fiscalMonths[1]);
        $this->assertSame('กันยายน 70', $fiscalMonths[9]);
    }

    public function test_annual_member_bulk_store_matches_free_bins_and_creates_extra_bins(): void
    {
        [$admin, $citizen, $groupId, $fy] = $this->seedContext();

        $u2 = User::create([
            'org_id_fk' => 1,
            'username' => 'user2',
            'prefix' => 'นาย',
            'firstname' => 'สมปอง',
            'lastname' => 'ทดสอบ',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);
        $u3 = User::create([
            'org_id_fk' => 1,
            'username' => 'user3',
            'prefix' => 'นางสาว',
            'firstname' => 'สมหมาย',
            'lastname' => 'ทดสอบ',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);

        // ถังว่าง 1 ใบ (HZ-B0001) และถังที่ถูกใช้แล้ว 1 ใบ (HZ-B0002 ต้องไม่ถูกจับคู่)
        FoodAnnualTrashStocks::create([
            'org_id_fk' => 1, 'bin_code' => 'HZ-B0001', 'bin_type' => 'annual', 'status' => 'pending',
        ]);
        FoodAnnualTrashStocks::create([
            'org_id_fk' => 1, 'bin_code' => 'HZ-B0002', 'bin_type' => 'annual', 'status' => 'pending',
        ]);
        AnnualTrash::create([
            'org_id_fk' => 1, 'user_id' => $admin->id, 'bin_code' => 'HZ-B0002',
            'bin_type' => $groupId, 'status' => 'active', 'is_active_for_annual_collection' => true,
        ]);

        $controller = new AnnualTrashMemberController();

        // ค้นหาด้วยบ้านเลขที่ (address) ในหน้า create (ยังไม่เป็นสมาชิก)
        $u3->update(['address' => '99/1 หมู่ 5']);
        $createView = $controller->create(new Request(['search' => '99/1 หมู่ 5']));
        $this->assertTrue($createView->getData()['availableUsers']->contains('id', $u3->id));

        $controller->store(new Request([
            'user_ids' => [$citizen->id, $u2->id, $u3->id],
            'user_group_id_fk' => $groupId,
        ]));

        $assignedBins = AnnualTrash::where('org_id_fk', 1)
            ->whereIn('user_id', [$citizen->id, $u2->id, $u3->id])
            ->orderBy('bin_code')
            ->get();

        $this->assertCount(3, $assignedBins);
        $this->assertSame(['HZ-B0001', 'HZ-B0003', 'HZ-B0004'], $assignedBins->pluck('bin_code')->all());

        $this->assertSame('active', FoodAnnualTrashStocks::where('bin_code', 'HZ-B0001')->value('status'));
        $this->assertSame('pending', FoodAnnualTrashStocks::where('bin_code', 'HZ-B0002')->value('status'));
        $this->assertSame('active', FoodAnnualTrashStocks::where('bin_code', 'HZ-B0003')->value('status'));
        $this->assertSame('active', FoodAnnualTrashStocks::where('bin_code', 'HZ-B0004')->value('status'));

        // สมาชิกทั้ง 3 คนถูกสร้าง และมี subscription ผูกกับถังที่จับคู่ให้
        $this->assertSame(3, AnnualTrashMember::where('org_id_fk', 1)->whereIn('user_id', [$citizen->id, $u2->id, $u3->id])->count());
        $this->assertSame(3, AnnualTrashSubscription::where('org_id_fk', 1)->whereIn('waste_bin_id', $assignedBins->pluck('id'))->count());
    }
}
