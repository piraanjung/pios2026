<?php

namespace Tests\Feature;

use App\Http\Controllers\AnnualTrash\AnnualBatchController;
use App\Http\Controllers\AnnualTrash\AnnualReportController;
use App\Http\Controllers\AnnualTrash\AnnualTrashAdminController;
use App\Http\Controllers\AnnualTrash\AnnualTrashController;
use App\Http\Controllers\AnnualTrash\AnnualTrashFieldController;
use App\Http\Controllers\AnnualTrash\AnnualTrashMemberController;
use App\Http\Controllers\AnnualTrash\AnnualTrashPayratePerMonthController;
use App\Http\Controllers\AnnualTrash\AnnualTrashSubscriptionController;
use App\Http\Controllers\AnnualTrash\KorKor3Controller;
use App\Models\AnnualTrash\AnnualTrash;
use App\Models\AnnualTrash\AnnualTrashCollectionLog;
use App\Models\AnnualTrash\AnnualTrashMember;
use App\Models\AnnualTrash\AnnualTrashPayment;
use App\Models\AnnualTrash\AnnualTrashPayratePerMonth;
use App\Models\AnnualTrash\AnnualTrashSubscription;
use App\Models\FoodWaste\FoodAnnualTrashStocks;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AnnualTrashEndToEndWorkflowTest extends TestCase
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
            $table->string('org_address')->nullable();
            $table->string('org_phone')->nullable();
            $table->string('org_email')->nullable();
            $table->string('org_promptpay')->nullable();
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
            $table->string('phone')->nullable();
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
            $table->unsignedBigInteger('org_id_fk')->nullable();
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
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('kp_usergroup_idfk')->nullable();
            $table->unsignedBigInteger('budgetyear_idfk')->nullable();
            $table->decimal('payrate_permonth', 10, 2)->default(0);
            $table->string('rate_mode', 20)->default('equal');
            $table->text('monthly_rates')->nullable();
            $table->decimal('vat', 5, 2)->default(0);
            $table->string('status')->default('active');
            $table->tinyInteger('deleted')->default(0);
            $table->timestamps();
        });

        Schema::create('annual_trash_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->integer('member_number')->nullable();
            $table->unsignedBigInteger('user_group_id_fk')->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('subzone_id')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('recorder_id')->nullable();
            $table->timestamps();
        });

        Schema::create('annual_trashs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('bin_code')->nullable();
            $table->unsignedBigInteger('bin_type')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_active_for_annual_collection')->default(true);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('location_description')->nullable();
            $table->timestamps();
        });

        Schema::create('annual_trash_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('waste_bin_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('payrate_permonth_id_fk')->nullable();
            $table->integer('fiscal_year');
            $table->decimal('annual_fee', 10, 2)->default(0);
            $table->decimal('month_fee', 10, 2)->default(0);
            $table->text('monthly_fees')->nullable();
            $table->decimal('total_paid_amt', 10, 2)->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('annual_trash_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('wbs_id');
            $table->integer('pay_mon');
            $table->integer('pay_yr');
            $table->decimal('amount_paid', 10, 2);
            $table->date('pay_date');
            $table->string('notes')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->timestamps();
        });

        Schema::create('annual_trash_collection_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->unsignedBigInteger('annual_trash_id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('outcome', 20);
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamp('visited_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('foodwaste_bin_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->string('bin_code');
            $table->string('bin_type')->default('annual');
            $table->string('description')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('kp_user_waste_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('subzone_id')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_annual_collection')->default(false);
            $table->boolean('is_waste_bank')->default(false);
            $table->boolean('is_food_waste')->default(false);
            $table->timestamps();
        });

        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk')->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('approval_workflow_id');
            $table->integer('step_order')->default(1);
            $table->string('action_label')->nullable();
            $table->unsignedBigInteger('specific_user_id')->nullable();
            $table->string('position_title')->nullable();
            $table->string('signature_mode')->nullable();
            $table->timestamps();
        });

        Schema::create('org_document_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('doc_type');
            $table->unsignedBigInteger('workflow_id')->nullable();
            $table->boolean('include_requester')->default(true);
            $table->string('requester_label')->nullable();
            $table->string('sign_layout')->default('horizontal');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('organization_signatories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('module_key')->nullable();
            $table->string('slot_label')->nullable();
            $table->string('signer_name')->nullable();
            $table->string('signer_position')->nullable();
            $table->string('signature_path')->nullable();
            $table->integer('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    private function seedMockupData(): array
    {
        DB::table('organizations')->insert([
            'id' => 1,
            'org_code' => 'HZ',
            'org_name' => 'เทศบาลตำบลห้องแซง',
            'org_promptpay' => '0812345678',
        ]);

        $zone1 = DB::table('zones')->insertGetId(['org_id_fk' => 1, 'zone_name' => 'หมู่ 1 บ้านห้องแซง']);
        $zone2 = DB::table('zones')->insertGetId(['org_id_fk' => 1, 'zone_name' => 'หมู่ 2 บ้านโนนสูง']);

        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);

        $admin = User::create([
            'org_id_fk' => 1,
            'username' => 'admin_hz',
            'prefix' => 'นาย',
            'firstname' => 'สมชาย',
            'lastname' => 'เจ้าหน้าที่',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);
        $admin->assignRole($adminRole);
        Auth::login($admin);

        $citizen1 = User::create([
            'org_id_fk' => 1,
            'username' => 'citizen1',
            'prefix' => 'นาง',
            'firstname' => 'สมหญิง',
            'lastname' => 'ใจดี',
            'phone' => '0811111111',
            'zone_id' => $zone1,
            'address' => '101 หมู่ 1',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);

        $citizen2 = User::create([
            'org_id_fk' => 1,
            'username' => 'citizen2',
            'prefix' => 'นาย',
            'firstname' => 'วิชัย',
            'lastname' => 'ร้านค้า',
            'phone' => '0822222222',
            'zone_id' => $zone2,
            'address' => '202 หมู่ 2',
            'password' => Hash::make('secret'),
            'status' => 'active',
        ]);

        $fy = AnnualTrashSubscription::calculateFiscalYear();
        $budgetYearId = DB::table('budget_year')->insertGetId([
            'org_id_fk' => 1,
            'budgetyear_name' => (string) $fy,
            'status' => 'active',
        ]);

        $groupHousehold = DB::table('kp_usergroups')->insertGetId([
            'usergroup_name' => 'ครัวเรือน',
            'status' => 'active',
            'deleted' => '0',
        ]);
        $groupShop = DB::table('kp_usergroups')->insertGetId([
            'usergroup_name' => 'ร้านค้า',
            'status' => 'active',
            'deleted' => '0',
        ]);

        return compact(
            'admin',
            'citizen1',
            'citizen2',
            'zone1',
            'zone2',
            'fy',
            'budgetYearId',
            'groupHousehold',
            'groupShop'
        );
    }

    public function test_full_annual_trash_workflow_from_setup_to_reports(): void
    {
        $ctx = $this->seedMockupData();
        $fy = (int) $ctx['fy'];

        // =========================================================
        // 1. Setup: อัตราค่าบริการ (Payrate) ทั้งโหมดเท่ากันและกำหนดรายเดือน
        // =========================================================
        $payrateCtrl = new AnnualTrashPayratePerMonthController();
        $payrateCtrl->store(new Request([
            'kp_usergroup_idfk' => $ctx['groupHousehold'],
            'budgetyear_idfk' => $ctx['budgetYearId'],
            'rate_mode' => 'equal',
            'payrate_permonth' => 40,
            'vat' => 0,
            'status' => 'active',
        ]));

        $monthlyRates = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyRates[$m] = $m >= 10 ? 100 : 60;
        }
        $payrateCtrl->store(new Request([
            'kp_usergroup_idfk' => $ctx['groupShop'],
            'budgetyear_idfk' => $ctx['budgetYearId'],
            'rate_mode' => 'custom',
            'monthly_rates' => $monthlyRates,
            'vat' => 0,
            'status' => 'active',
        ]));

        $rateHousehold = AnnualTrashPayratePerMonth::where('kp_usergroup_idfk', $ctx['groupHousehold'])->first();
        $rateShop = AnnualTrashPayratePerMonth::where('kp_usergroup_idfk', $ctx['groupShop'])->first();
        $this->assertNotNull($rateHousehold);
        $this->assertNotNull($rateShop);
        $this->assertSame(480.00, $rateHousehold->annualTotal());
        $this->assertSame(840.00, $rateShop->annualTotal());

        // =========================================================
        // 2. Setup: สร้างสต็อกถังขยะรอจ่าย 5 ใบ
        // =========================================================
        for ($i = 1; $i <= 5; $i++) {
            FoodAnnualTrashStocks::create([
                'org_id_fk' => 1,
                'bin_code' => sprintf('HZ-B%04d', $i),
                'bin_type' => 'annual',
                'status' => 'pending',
            ]);
        }
        $this->assertSame(5, FoodAnnualTrashStocks::where('org_id_fk', 1)->count());

        // =========================================================
        // 3. Enrollment: สมัครสมาชิก + จับคู่ถัง + สร้าง Subscription
        // =========================================================
        $memberCtrl = new AnnualTrashMemberController();
        $mResp1 = $memberCtrl->store(new Request([
            'user_ids' => [$ctx['citizen1']->id],
            'user_group_id_fk' => $ctx['groupHousehold'],
        ]));
        $this->assertNull($mResp1->getSession()->get('error'), (string) $mResp1->getSession()->get('error'));
        $mResp2 = $memberCtrl->store(new Request([
            'user_ids' => [$ctx['citizen2']->id],
            'user_group_id_fk' => $ctx['groupShop'],
        ]));
        $this->assertNull($mResp2->getSession()->get('error'), (string) $mResp2->getSession()->get('error'));

        $bin1 = AnnualTrash::where('user_id', $ctx['citizen1']->id)->firstOrFail();
        $bin2 = AnnualTrash::where('user_id', $ctx['citizen2']->id)->firstOrFail();

        // เพิ่มถังใบที่ 2 ให้ citizen2 (ร้านค้ามี 2 ถัง)
        $binCtrl = app(AnnualTrashController::class);
        $binCtrl->store(new Request([
            'user_group' => $ctx['groupShop'],
            'bin_type' => 'ถังขยะทั่วไป',
            'status' => 'active',
            'latitude' => 16.2740,
            'longitude' => 104.4090,
            'location_description' => 'หน้าร้านค้า',
            'is_active_for_annual_collection' => true,
        ]), $ctx['citizen2']);

        $citizen2Bins = AnnualTrash::where('user_id', $ctx['citizen2']->id)->orderBy('id')->get();
        $this->assertCount(2, $citizen2Bins);

        $sub1 = AnnualTrashSubscription::where('waste_bin_id', $bin1->id)->firstOrFail();
        $sub2a = AnnualTrashSubscription::where('waste_bin_id', $citizen2Bins[0]->id)->firstOrFail();
        $sub2b = AnnualTrashSubscription::where('waste_bin_id', $citizen2Bins[1]->id)->firstOrFail();

        // =========================================================
        // 4. Field Collection & QR Code
        // =========================================================
        $fieldCtrl = new AnnualTrashFieldController();
        $qrView = $fieldCtrl->qr($bin1);
        $this->assertArrayHasKey('scanUrl', $qrView->getData());

        $fieldCtrl->store(new Request([
            'outcome' => 'collected',
            'notes' => 'เก็บขยะเรียบร้อย',
        ]), $bin1);
        $fieldCtrl->store(new Request([
            'outcome' => 'issue',
            'notes' => 'ฝาถังชำรุด',
        ]), $bin2);
        $this->assertSame(2, AnnualTrashCollectionLog::where('org_id_fk', 1)->count());

        // =========================================================
        // 5. Billing & Payment Workflow + Guards
        // =========================================================
        $subCtrl = new AnnualTrashSubscriptionController();

        // Index & Invoice views load cleanly
        $indexView = $subCtrl->index(new Request(['fy' => $fy]));
        $this->assertSame(3, $indexView->getData()['totalBins']);
        $invoiceView = $subCtrl->invoice(new Request(['fy' => $fy]));
        $this->assertCount(2, $invoiceView->getData()['invoicesByUser']);

        $showView = $subCtrl->show($sub1);
        $schedule = array_map(
            fn ($row) => ['value' => $row['month_num'] . '|' . $row['year'], 'due_amount' => $row['due_amount']],
            $showView->getData()['paymentSchedule']
        );
        $this->assertCount(12, $schedule);

        // Guard 1: ห้ามชำระข้ามเดือน (ข้ามเดือนแรกไปเลือกเดือนที่ 2)
        $firstMonth = $schedule[0]['value'];
        $secondMonth = $schedule[1]['value'];
        $thirdMonth = $schedule[2]['value'];
        $skipResp = $subCtrl->storePayment(new Request([
            'selected_months' => [$secondMonth],
            'amount_paid' => 40,
            'payment_date' => now()->toDateString(),
            'include_previous_months' => true,
        ]), $sub1);
        $this->assertTrue($skipResp->getSession()->has('errors'));

        // Guard 2: ยอดชำระไม่ตรงกับยอดคงเหลือของเดือนที่เลือก
        $badAmtResp = $subCtrl->storePayment(new Request([
            'selected_months' => [$firstMonth],
            'amount_paid' => 999,
            'payment_date' => now()->toDateString(),
            'include_previous_months' => true,
        ]), $sub1);
        $this->assertTrue($badAmtResp->getSession()->has('errors'));

        // ชำระบางส่วน (3 เดือนแรก: 40 x 3 = 120 บาท)
        $payDate = now()->toDateString();
        $subCtrl->storePayment(new Request([
            'selected_months' => [$firstMonth, $secondMonth, $thirdMonth],
            'amount_paid' => 120,
            'payment_date' => $payDate,
            'include_previous_months' => true,
            'notes' => 'ชำระงวดแรก 3 เดือน',
        ]), $sub1);

        $sub1->refresh();
        $this->assertSame('partially_paid', $sub1->status);
        $this->assertSame(120.0, (float) $sub1->total_paid_amt);

        // พิมพ์ใบเสร็จเดี่ยวได้
        $receiptView = $subCtrl->printReceipt(new Request(['payment_date' => $payDate]), $sub1);
        $this->assertNotNull($receiptView);

        // Guard 3: ชำระรวม (Bulk Payment) ข้าม User ต้องถูกปฏิเสธ
        $this->expectException(ValidationException::class);
        try {
            $subCtrl->storeBulkPayment(new Request([
                'subscription_ids' => [$sub1->id, $sub2a->id],
                'months' => [
                    $sub1->id => [$schedule[3]['value']],
                    $sub2a->id => [$firstMonth],
                ],
                'payment_date' => $payDate,
                'include_previous_months' => true,
            ]));
        } finally {
            // ชำระรวม (Bulk Payment) 2 ถังของ citizen2 (ต.ค. = 100 บาท/ถัง รวม 200 บาท)
            $subCtrl->storeBulkPayment(new Request([
                'subscription_ids' => [$sub2a->id, $sub2b->id],
                'months' => [
                    $sub2a->id => [$firstMonth],
                    $sub2b->id => [$firstMonth],
                ],
                'payment_date' => $payDate,
                'include_previous_months' => true,
                'notes' => 'ชำระรวม 2 ถัง',
            ]));

            $sub2a->refresh();
            $sub2b->refresh();
            $this->assertSame('partially_paid', $sub2a->status);
            $this->assertSame(100.0, (float) $sub2a->total_paid_amt);
            $this->assertSame(100.0, (float) $sub2b->total_paid_amt);

            // พิมพ์ใบเสร็จรวมได้
            $bulkReceiptView = $subCtrl->printBulkReceipt(new Request([
                'subscription_ids' => [$sub2a->id, $sub2b->id],
                'payment_date' => $payDate,
            ]));
            $this->assertNotNull($bulkReceiptView);

            // =========================================================
            // 6. Reports & Admin Dashboard
            // =========================================================
            $adminCtrl = new AnnualTrashAdminController();
            $adminView = $adminCtrl->index(new Request(['fiscal_year' => $fy]));
            $summary = $adminView->getData()['summary'];
            $this->assertSame(3, $summary['accounts']);
            $this->assertSame(3, $summary['partial_accounts']);
            $this->assertSame(320.0, $summary['amount_paid']);

            $reportCtrl = new AnnualReportController();
            $dailyView = $reportCtrl->dailyCollection(new Request([
                'from_date' => $payDate,
                'to_date' => $payDate,
            ]));
            $this->assertSame(320.0, $dailyView->getData()['summary']['amount']);

            foreach (['daily_collection', 'arrears', 'zone_summary', 'remittance', 'service_points', 'damaged_bins'] as $rptType) {
                $rptView = $reportCtrl->generate(new Request([
                    'report_type' => $rptType,
                    'date' => $payDate,
                    'start_date' => $payDate,
                    'end_date' => $payDate,
                    'fiscal_year' => $fy,
                ]));
                $this->assertNotNull($rptView, "Report {$rptType} failed to render");
            }

            $kk3Ctrl = new KorKor3Controller();
            $kk3View = $kk3Ctrl->index(new Request(['fy' => $fy]));
            $this->assertSame(3, $kk3View->getData()['totalItems']);

            // =========================================================
            // 7. Batch Create Next Fiscal Year (AnnualBatchController)
            // =========================================================
            $nextFy = $fy + 1;
            $nextById = DB::table('budget_year')->insertGetId([
                'org_id_fk' => 1,
                'budgetyear_name' => (string) $nextFy,
                'status' => 'active',
            ]);
            $payrateCtrl->store(new Request([
                'kp_usergroup_idfk' => $ctx['groupHousehold'],
                'budgetyear_idfk' => $nextById,
                'rate_mode' => 'equal',
                'payrate_permonth' => 45,
                'vat' => 0,
                'status' => 'active',
            ]));
            $payrateCtrl->store(new Request([
                'kp_usergroup_idfk' => $ctx['groupShop'],
                'budgetyear_idfk' => $nextById,
                'rate_mode' => 'equal',
                'payrate_permonth' => 80,
                'vat' => 0,
                'status' => 'active',
            ]));
            $batchCtrl = new AnnualBatchController();
            $batchCtrl->store(new Request(['fiscal_year' => $nextFy]));
            $this->assertSame(3, AnnualTrashSubscription::where('org_id_fk', 1)->where('fiscal_year', $nextFy)->count());

            // =========================================================
            // 8. Member Deletion Guard (มีประวัติชำระ -> Soft Deactivate)
            // =========================================================
            $member1 = AnnualTrashMember::where('user_id', $ctx['citizen1']->id)->firstOrFail();
            $memberCtrl->destroy($member1->id);
            $member1->refresh();
            $this->assertSame('inactive', $member1->status);
            $this->assertSame(3, AnnualTrashPayment::where('wbs_id', $sub1->id)->count());
        }
    }
}
