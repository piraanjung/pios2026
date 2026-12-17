<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\WorkflowController;
use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationSignatory;
use App\Models\Admin\OrgDocumentWorkflow;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\User;
use App\Services\CutmeterWorkflowService;
use App\Services\DocumentSignatoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DocumentWorkflowSignatoriesTest extends TestCase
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

        $this->createMinimalSchema();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createMinimalSchema(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('org_code')->nullable();
            $table->unsignedBigInteger('org_type_id')->nullable();
            $table->string('org_name');
            $table->boolean('cutmeter_require_workflow')->default(false);
            $table->unsignedBigInteger('cutmeter_workflow_id')->nullable();
            $table->boolean('owepaper_require_workflow')->default(false);
            $table->unsignedBigInteger('owepaper_workflow_id')->nullable();
            $table->unsignedBigInteger('tabwater_adjust_workflow_id')->nullable();
            $table->timestamps();
        });

        Schema::create('organization_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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

        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workflow_id');
            $table->integer('step_order');
            $table->string('action_label', 120)->nullable();
            $table->string('role_name')->nullable();
            $table->unsignedBigInteger('specific_user_id')->nullable();
            $table->string('position_title', 191)->nullable();
            $table->string('signature_mode', 30)->default('after_approve');
            $table->timestamps();
        });

        Schema::create('org_document_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id_fk');
            $table->string('doc_type', 60);
            $table->unsignedBigInteger('workflow_id')->nullable();
            $table->boolean('require_online_approval')->default(false);
            $table->boolean('include_requester')->default(true);
            $table->string('requester_label', 120)->nullable();
            $table->string('sign_layout', 30)->default('horizontal');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    private function createUserWithRole(int $orgId, string $firstname, string $lastname, Role $role, ?string $signatureImg = null): User
    {
        $user = User::create([
            'org_id_fk' => $orgId,
            'username' => strtolower($firstname . '_' . $orgId . '_' . rand(10, 999)),
            'prefix' => 'นาย',
            'firstname' => $firstname,
            'lastname' => $lastname,
            'password' => Hash::make('secret'),
            'status' => 'active',
            'signature_img' => $signatureImg,
        ]);
        $user->assignRole($role);
        return $user;
    }

    public function test_multi_org_document_workflows_render_different_signatories_without_code_changes(): void
    {
        $roleStaff = Role::create(['name' => 'Finance Staff', 'guard_name' => 'web']);
        $roleHead = Role::create(['name' => 'Finance Header', 'guard_name' => 'web']);
        $roleExec = Role::create(['name' => 'Admin', 'guard_name' => 'web']);

        $org1 = Organization::create(['org_code' => 'ORG1', 'org_name' => 'อบต. ก']);
        $org2 = Organization::create(['org_code' => 'ORG2', 'org_name' => 'เทศบาล ข']);

        $u1Head = $this->createUserWithRole($org1->id, 'สมชาย', 'คลังก', $roleHead, 'uploads/organizations/signatures/u1head.png');
        $u2Staff = $this->createUserWithRole($org2->id, 'สมหญิง', 'บัญชีข', $roleStaff, 'uploads/organizations/signatures/u2staff.png');
        $u2Head = $this->createUserWithRole($org2->id, 'วิชัย', 'คลังข', $roleHead, 'uploads/organizations/signatures/u2head.png');
        $u2Exec = $this->createUserWithRole($org2->id, 'ประสิทธิ์', 'ปลัดข', $roleExec, 'uploads/organizations/signatures/u2exec.png');

        // Org 1 uses 1 step (ผู้ตรวจสอบ) + ผู้จัดทำ = 2 slots
        $wf1 = ApprovalWorkflow::create(['org_id_fk' => $org1->id, 'name' => 'นำส่งเงิน อบต. ก', 'is_active' => true]);
        $wf1->steps()->create([
            'step_order' => 1,
            'action_label' => 'ผู้ตรวจรับเงิน',
            'role_name' => 'Finance Header',
            'position_title' => 'หัวหน้าส่วนการคลัง อบต. ก',
            'signature_mode' => 'auto_profile',
        ]);

        OrgDocumentWorkflow::create([
            'org_id_fk' => $org1->id,
            'doc_type' => 'dailypayment_cover',
            'workflow_id' => $wf1->id,
            'require_online_approval' => false,
            'include_requester' => true,
            'requester_label' => 'ผู้จัดเก็บและนำส่ง',
            'sign_layout' => 'horizontal',
        ]);

        // Org 2 uses 3 approval steps without requester slot = 3 slots
        $wf2 = ApprovalWorkflow::create(['org_id_fk' => $org2->id, 'name' => 'นำส่งเงิน เทศบาล ข', 'is_active' => true]);
        $wf2->steps()->create([
            'step_order' => 1,
            'action_label' => 'ผู้จัดทำใบนำส่ง',
            'role_name' => 'Finance Staff',
            'position_title' => 'เจ้าพนักงานการเงิน',
            'signature_mode' => 'auto_profile',
        ]);
        $wf2->steps()->create([
            'step_order' => 2,
            'action_label' => 'ผู้ตรวจสอบ',
            'role_name' => 'Finance Header',
            'position_title' => 'ผู้อำนวยการกองคลัง',
            'signature_mode' => 'none',
        ]);
        $wf2->steps()->create([
            'step_order' => 3,
            'action_label' => 'ผู้เห็นชอบ / อนุมัติ',
            'role_name' => 'Admin',
            'position_title' => 'ปลัดเทศบาล ข',
            'signature_mode' => 'after_approve',
        ]);

        OrgDocumentWorkflow::create([
            'org_id_fk' => $org2->id,
            'doc_type' => 'dailypayment_cover',
            'workflow_id' => $wf2->id,
            'require_online_approval' => false,
            'include_requester' => false,
            'sign_layout' => 'horizontal',
        ]);

        $svc = new DocumentSignatoryService();

        $res1 = $svc->resolveDocumentSignatories($org1->id, 'dailypayment_cover', [
            'requester' => ['name' => 'นางสาวเอ แคชเชียร์', 'position' => 'เจ้าหน้าที่จัดเก็บ'],
        ]);
        $this->assertTrue($res1['has_workflow']);
        $this->assertCount(2, $res1['slots']);
        $this->assertSame('ผู้จัดเก็บและนำส่ง', $res1['slots'][0]['label']);
        $this->assertSame('ผู้ตรวจรับเงิน', $res1['slots'][1]['label']);
        $this->assertSame('นายสมชาย คลังก', $res1['slots'][1]['name']);
        $this->assertSame('หัวหน้าส่วนการคลัง อบต. ก', $res1['slots'][1]['position']);
        $this->assertNotNull($res1['slots'][1]['signature_url']);

        $res2 = $svc->resolveDocumentSignatories($org2->id, 'dailypayment_cover');
        $this->assertTrue($res2['has_workflow']);
        $this->assertCount(3, $res2['slots']);
        $this->assertSame('ผู้จัดทำใบนำส่ง', $res2['slots'][0]['label']);
        $this->assertNotNull($res2['slots'][0]['signature_url']); // auto_profile
        $this->assertSame('ผู้ตรวจสอบ', $res2['slots'][1]['label']);
        $this->assertNull($res2['slots'][1]['signature_url']); // none => wet-ink signature space
        $this->assertSame('ผู้เห็นชอบ / อนุมัติ', $res2['slots'][2]['label']);
        $this->assertSame('ปลัดเทศบาล ข', $res2['slots'][2]['position']);
        $this->assertNull($res2['slots'][2]['signature_url']); // after_approve & not approved yet

        // Render shared Blade partial directly
        $html = view('components.document_signatories', ['signatoryData' => $res2])->render();
        $this->assertStringContainsString('ผู้จัดทำใบนำส่ง', $html);
        $this->assertStringContainsString('ปลัดเทศบาล ข', $html);
        $this->assertStringContainsString('นายสมหญิง บัญชีข', $html);
    }

    public function test_step_person_lookup_never_leaks_users_across_organizations(): void
    {
        $roleTech = Role::create(['name' => 'Tabwater Header', 'guard_name' => 'web']);
        $org1 = Organization::create(['org_code' => 'O1', 'org_name' => 'องค์กร 1']);
        $org2 = Organization::create(['org_code' => 'O2', 'org_name' => 'องค์กร 2']);

        // Only org 2 has a user in Tabwater Header role
        $this->createUserWithRole($org2->id, 'ต่างองค์กร', 'ประปา', $roleTech, 'uploads/sig.png');

        $wf1 = ApprovalWorkflow::create(['org_id_fk' => $org1->id, 'name' => 'WF Org1', 'is_active' => true]);
        $step1 = $wf1->steps()->create([
            'step_order' => 1,
            'action_label' => 'หัวหน้าประปา',
            'role_name' => 'Tabwater Header',
        ]);

        $svc = new DocumentSignatoryService();
        $this->assertNull($svc->findApproverIdForStep($org1->id, $step1));

        $resolved = $svc->resolveDocumentSignatories($org1->id, 'cutmeter_cut', [
            'requester_skip' => true,
        ]);
        // Must fall back gracefully to blank name when legacy/mapped step finds no user in org 1
        // Explicitly map it to confirm step resolution stays strictly scoped to org1
        OrgDocumentWorkflow::create([
            'org_id_fk' => $org1->id,
            'doc_type' => 'cutmeter_cut',
            'workflow_id' => $wf1->id,
            'require_online_approval' => true,
            'include_requester' => false,
        ]);
        $resolvedMapped = $svc->resolveDocumentSignatories($org1->id, 'cutmeter_cut');
        $this->assertCount(1, $resolvedMapped['slots']);
        $this->assertSame('', $resolvedMapped['slots'][0]['name']);
    }

    public function test_after_approve_signature_renders_only_when_step_is_approved(): void
    {
        $roleHead = Role::create(['name' => 'Finance Header', 'guard_name' => 'web']);
        $org = Organization::create(['org_code' => 'ORG_APP', 'org_name' => 'อบต. ทดสอบ']);
        $approver = $this->createUserWithRole($org->id, 'อรุณี', 'มีลายเซ็น', $roleHead, 'uploads/organizations/signatures/arunee.png');

        OrganizationSignatory::create([
            'org_id_fk' => $org->id,
            'position_key' => 'fin_head',
            'position_title' => 'ผอ.กองคลัง',
            'role_id' => $roleHead->id,
            'user_id' => $approver->id,
            'display_name' => 'นางอรุณี มีลายเซ็น',
            'signature_img' => 'uploads/organizations/signatures/arunee.png',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $wf = ApprovalWorkflow::create(['org_id_fk' => $org->id, 'name' => 'WF Owe', 'is_active' => true]);
        $wf->steps()->create([
            'step_order' => 1,
            'action_label' => 'ผู้อนุมัติ',
            'role_name' => 'Finance Header',
            'signature_mode' => 'after_approve',
        ]);

        OrgDocumentWorkflow::create([
            'org_id_fk' => $org->id,
            'doc_type' => 'p17_report',
            'workflow_id' => $wf->id,
            'require_online_approval' => true,
            'include_requester' => false,
        ]);

        $svc = new DocumentSignatoryService();

        $pending = $svc->resolveDocumentSignatories($org->id, 'p17_report', [
            'approvals' => collect([(object) [
                'step_order' => 1,
                'status' => 'PENDING',
                'approver_id' => $approver->id,
                'approver' => $approver,
                'action_at' => null,
            ]]),
        ]);
        $this->assertNull($pending['slots'][0]['signature_url']);

        $approved = $svc->resolveDocumentSignatories($org->id, 'p17_report', [
            'approvals' => collect([(object) [
                'step_order' => 1,
                'status' => 'APPROVED',
                'approver_id' => $approver->id,
                'approver' => $approver,
                'action_at' => now(),
            ]]),
        ]);
        $this->assertNotNull($approved['slots'][0]['signature_url']);
        $this->assertStringContainsString('arunee.png', $approved['slots'][0]['signature_url']);
        $this->assertSame('นางอรุณี มีลายเซ็น', $approved['slots'][0]['name']);
        $this->assertSame('ผอ.กองคลัง', $approved['slots'][0]['position']);
    }

    public function test_save_document_workflows_syncs_legacy_org_columns_and_rejects_foreign_workflow(): void
    {
        $roleAdmin = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $org1 = Organization::create(['org_code' => 'O1', 'org_name' => 'องค์กร 1']);
        $org2 = Organization::create(['org_code' => 'O2', 'org_name' => 'องค์กร 2']);
        $admin = $this->createUserWithRole($org1->id, 'ผู้ดูแล', 'ระบบ', $roleAdmin);

        $wfOrg1 = ApprovalWorkflow::create(['org_id_fk' => $org1->id, 'name' => 'WF 1', 'is_active' => true]);
        $wfOrg2 = ApprovalWorkflow::create(['org_id_fk' => $org2->id, 'name' => 'WF 2', 'is_active' => true]);

        Auth::login($admin);
        session(['active_org_id' => $org1->id]);

        $controller = new WorkflowController();
        $req = Request::create('/admin/workflows/save-document-workflows', 'POST', [
            'mappings' => [
                'cutmeter_cut' => [
                    'workflow_id' => $wfOrg1->id,
                    'require_online_approval' => '1',
                    'include_requester' => '1',
                    'requester_label' => 'ช่างประปาผู้ขอ',
                    'sign_layout' => 'horizontal',
                ],
                'dailypayment_cover' => [
                    'workflow_id' => $wfOrg1->id,
                    'include_requester' => '1',
                    'requester_label' => 'ผู้รับเงิน',
                    'sign_layout' => 'horizontal',
                ],
            ],
        ]);

        $controller->saveDocumentWorkflows($req);

        $org1Fresh = Organization::find($org1->id);
        $this->assertSame((int) $wfOrg1->id, (int) $org1Fresh->cutmeter_workflow_id);
        $this->assertTrue((bool) $org1Fresh->cutmeter_require_workflow);

        $savedCover = OrgDocumentWorkflow::where('org_id_fk', $org1->id)->where('doc_type', 'dailypayment_cover')->first();
        $this->assertNotNull($savedCover);
        $this->assertSame((int) $wfOrg1->id, (int) $savedCover->workflow_id);

        // Attempting to bind Org2's workflow into Org1 must throw 403
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $badReq = Request::create('/admin/workflows/save-document-workflows', 'POST', [
            'mappings' => [
                'p17_report' => [
                    'workflow_id' => $wfOrg2->id,
                ],
            ],
        ]);
        $controller->saveDocumentWorkflows($badReq);
    }
}
