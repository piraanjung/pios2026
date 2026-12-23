<?php

namespace App\Http\Controllers\Tabwater;

use App\Http\Controllers\Controller;

use App\Http\Controllers\Api\FunctionsController;
use App\Models\Tabwater\Accounting;
use App\Models\Tabwater\TwAccTransactions as AccTransactions;
use App\Models\Admin\UserProfile;
use App\Models\Tabwater\SequenceNumber;
use App\Models\Tabwater\Setting;
use App\Models\Admin\Staff;
use App\Models\User;
use App\Models\UserMerterInfo;
use App\Models\UserMeterInfoOld;
use App\Models\UserOld;
use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationSignatory;
use App\Models\Admin\OrgDocumentWorkflow;
use App\Models\Admin\OrganizationType;
use App\Models\Admin\Province;
use App\Models\Admin\District;
use App\Models\Admin\Tambon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as ReaderXlsx;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class SettingsController extends Controller
{
    /** ตาราง settings เป็นของโครงสร้างเดิม ถ้าฐานข้อมูลปัจจุบันไม่มีให้แจ้งผู้ใช้แทนการเกิด error 500 */
    private function settingsTableMissing()
    {
        if (Schema::hasTable('settings')) {
            return null;
        }

        return redirect()->route('admin.dashboard')
            ->with('error', 'หน้าตั้งค่านี้ยังใช้งานไม่ได้ เนื่องจากไม่พบตาราง settings ในฐานข้อมูลปัจจุบัน');
    }

    public function index()
    {
        // return $this->manageCashierDatas();
        // เอาข้อมูล accounting ไปใส่  accTransactions Table
        // return $this->transferAccountingsToAccTransaction();
        // $userOld = UserOld::get(['id', 'username', 'password', 'email', 'user_cat_id']);
        // foreach($userOπad as $u_old){
        //     User::where('id', $u_old->id)->update([
        //         'username' => $u_old->username,
        //         'password'=> $u_old->password,
        //         'email' => $u_old->email,
        //         'role_id' => $u_old->user_cat_id
        //     ]);
        // }
        // return 1;
        //////////////////

        $orgId = (int) getAuthOrgId();
        $organization = Organization::on('envsogo_main')->findOrFail($orgId);
        $organizationTypes = OrganizationType::on('envsogo_main')->orderBy('name')->get(['id', 'name', 'code']);
        $provinceId = old('org_province_id_fk', $organization->org_province_id_fk);
        $districtId = old('org_district_id_fk', $organization->org_district_id_fk);
        $tambonId = old('org_tambon_id_fk', $organization->org_tambon_id_fk);
        $provinces = Province::on('envsogo_main')->orderBy('province_name')->get(['id', 'province_name']);
        $districts = District::on('envsogo_main')
            ->where('province_id', $provinceId)
            ->orderBy('district_name')->get(['id', 'district_name', 'province_id']);
        $tambons = Tambon::on('envsogo_main')
            ->where('district_id', $districtId)
            ->orderBy('tambon_name')->get(['id', 'tambon_name', 'district_id', 'zipcode']);
        $zones = DB::connection('envsogo_main')->table('zones')
            ->when($tambonId, fn($query) => $query->where('tambon_id', $tambonId))
            ->orderBy('zone_name')->get(['id', 'zone_name', 'tambon_id']);
        $workflows = \App\Models\ApprovalWorkflow::where('org_id_fk', $orgId)
            ->where('is_active', 1)
            ->orderBy('id')
            ->get(['id', 'name']);

        $customerRoles = ['User', 'Tabwater User', 'Recycle Bank User', 'Food Waste User', 'Annual Fee User'];
        $roles = Role::on('envsogo_main')
            ->whereNotIn('name', $customerRoles)
            ->orderBy('name')
            ->get(['id', 'name']);

        $staffUserIds = DB::connection('envsogo_main')->table('staffs')
            ->where('org_id_fk', $orgId)
            ->where('deleted', '0')
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->all();

        $staffUsers = User::on('envsogo_main')
            ->with('roles:id,name')
            ->where('org_id_fk', $orgId)
            ->where(function ($q) use ($staffUserIds, $customerRoles) {
                if (!empty($staffUserIds)) {
                    $q->whereIn('id', $staffUserIds);
                }
                $q->orWhereHas('roles', function ($rq) use ($customerRoles) {
                    $rq->whereNotIn('name', $customerRoles);
                });
            })
            ->orderBy('firstname')
            ->orderBy('lastname')
            ->get(['id', 'prefix', 'firstname', 'lastname', 'username', 'signature_img']);

        $signatories = collect();
        if (Schema::connection('envsogo_main')->hasTable('organization_signatories')) {
            $signatories = OrganizationSignatory::where('org_id_fk', $orgId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        if ($signatories->isEmpty()) {
            $findUserIdByName = function (?string $name) use ($staffUsers): ?int {
                $target = trim((string) $name);
                if ($target === '') {
                    return null;
                }
                foreach ($staffUsers as $u) {
                    $fullNoPrefix = trim(($u->firstname ?? '') . ' ' . ($u->lastname ?? ''));
                    $fullWithPrefix = trim(($u->prefix ?? '') . $fullNoPrefix);
                    if ($target === $fullNoPrefix || $target === $fullWithPrefix || $target === $u->username) {
                        return (int) $u->id;
                    }
                }
                return null;
            };
            $roleByName = $roles->pluck('id', 'name');
            $signatories = collect([
                (object) [
                    'id' => null,
                    'position_key' => 'org_head',
                    'position_title' => 'หัวหน้าหน่วยงาน',
                    'role_id' => $roleByName['Admin'] ?? null,
                    'user_id' => $findUserIdByName($organization->org_head_name),
                    'display_name' => $organization->org_head_name,
                    'signature_img' => $organization->org_head_license_img,
                ],
                (object) [
                    'id' => null,
                    'position_key' => 'fin_head',
                    'position_title' => 'หัวหน้าการเงิน',
                    'role_id' => $roleByName['Finance Header'] ?? ($roleByName['Finance Staff'] ?? null),
                    'user_id' => $findUserIdByName($organization->fin_head_name),
                    'display_name' => $organization->fin_head_name,
                    'signature_img' => $organization->fin_head_license_img,
                ],
                (object) [
                    'id' => null,
                    'position_key' => 'tw_head',
                    'position_title' => 'หัวหน้าฝ่ายบริการ',
                    'role_id' => $roleByName['Tabwater Header'] ?? ($roleByName['Tabwater Staff'] ?? null),
                    'user_id' => $findUserIdByName($organization->tw_head_name),
                    'display_name' => $organization->tw_head_name,
                    'signature_img' => $organization->tw_head_license_img,
                ],
            ]);
        }

        return view(
            'admin.settings.index',
            \compact(
                'organization',
                'organizationTypes',
                'provinces',
                'districts',
                'tambons',
                'zones',
                'workflows',
                'roles',
                'staffUsers',
                'signatories'
            )
        );
    }

    public function updateOrganization(Request $request)
    {
        $orgId = (int) getAuthOrgId();
        $organization = Organization::on('envsogo_main')->findOrFail($orgId);

        $validated = $request->validate([
            'org_code' => 'required|string|max:50',
            'org_type_id' => 'nullable|integer|exists:envsogo_main.organization_types,id',
            'org_name' => 'required|string|max:255',
            'org_address' => 'nullable|string|max:2000',
            'org_zone_id_fk' => 'nullable|integer|exists:envsogo_main.zones,id',
            'org_tambon_id_fk' => 'nullable|integer|exists:envsogo_main.tambons,id',
            'org_district_id_fk' => 'nullable|integer|exists:envsogo_main.districts,id',
            'org_province_id_fk' => 'nullable|integer|exists:envsogo_main.provinces,id',
            'org_route' => 'nullable|string|max:255',
            'org_zipcode' => 'nullable|string|max:10',
            'org_phone' => 'nullable|string|max:50',
            'org_tax_id' => 'nullable|string|max:30',
            'org_dept_name' => 'nullable|string|max:255',
            'org_dept_short_name' => 'nullable|string|max:100',
            'org_dept_phone' => 'nullable|string|max:50',
            'org_head_name' => 'nullable|string|max:255',
            'fin_head_name' => 'nullable|string|max:255',
            'tw_head_name' => 'nullable|string|max:255',
            'meternumbercode' => 'nullable|string|max:255',
            'cutmeter_count' => 'required|integer|min:0',
            'cutmeter_require_workflow' => 'nullable|boolean',
            'cutmeter_workflow_id' => 'nullable|integer|exists:approval_workflows,id',
            'owepaper_require_workflow' => 'nullable|boolean',
            'owepaper_workflow_id' => 'nullable|integer|exists:approval_workflows,id',
            'owepaper_doc_prefix' => 'nullable|string|max:100',
            'payment_expired_days' => 'required|integer|min:0|max:365',
            'receipt_print_mode' => 'nullable|in:preprinted,a4',
            'vat' => 'required|numeric|between:0,100',
            'payment_qr_type' => 'nullable|in:none,promptpay,bill_payment,bank_format,static_image',
            'payment_qr_id' => 'nullable|string|max:50',
            'payment_qr_label' => 'nullable|string|max:191',
            'payment_qr_format' => 'nullable|string|max:500',
            'payment_qr_ref1_source' => 'nullable|in:meter_id,meternumber,user_id,id_card,org_code',
            'payment_qr_ref2_source' => 'nullable|in:invoice_id,acc_trans_id_fk,inv_no,inv_period_id,org_code',
            'payment_qr_ref_pad' => 'nullable|integer|min:0|max:32',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'org_logo_upload' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'payment_qr_img_upload' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'org_head_license_upload' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'fin_head_license_upload' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'tw_head_license_upload' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'signatories' => 'nullable|array',
            'signatories.*.position_key' => 'nullable|string|max:60',
            'signatories.*.position_title' => 'nullable|string|max:191',
            'signatories.*.role_id' => 'nullable|integer|exists:envsogo_main.roles,id',
            'signatories.*.user_id' => 'nullable|integer|exists:envsogo_main.users,id',
            'signatories.*.display_name' => 'nullable|string|max:255',
            'signatories.*.existing_signature' => 'nullable|string|max:255',
            'signatories.*.remove_signature' => 'nullable|boolean',
            'signatories.*.signature_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $duplicateCode = Organization::on('envsogo_main')
            ->where('org_code', $validated['org_code'])
            ->where('id', '!=', $orgId)
            ->exists();
        if ($duplicateCode) {
            return back()->withErrors(['org_code' => 'รหัสองค์กรนี้ถูกใช้แล้ว'])->withInput();
        }

        $locationIsValid = DB::connection('envsogo_main')->table('districts')
            ->where('id', $validated['org_district_id_fk'] ?? null)
            ->where('province_id', $validated['org_province_id_fk'] ?? null)
            ->exists();
        if (!empty($validated['org_district_id_fk']) && !$locationIsValid) {
            return back()->withErrors(['org_district_id_fk' => 'อำเภอไม่อยู่ในจังหวัดที่เลือก'])->withInput();
        }

        $tambonIsValid = DB::connection('envsogo_main')->table('tambons')
            ->where('id', $validated['org_tambon_id_fk'] ?? null)
            ->where('district_id', $validated['org_district_id_fk'] ?? null)
            ->exists();
        if (!empty($validated['org_tambon_id_fk']) && !$tambonIsValid) {
            return back()->withErrors(['org_tambon_id_fk' => 'ตำบลไม่อยู่ในอำเภอที่เลือก'])->withInput();
        }

        $zoneIsValid = DB::connection('envsogo_main')->table('zones')
            ->where('id', $validated['org_zone_id_fk'] ?? null)
            ->where('tambon_id', $validated['org_tambon_id_fk'] ?? null)
            ->exists();
        if (!empty($validated['org_zone_id_fk']) && !$zoneIsValid) {
            return back()->withErrors(['org_zone_id_fk' => 'โซนไม่อยู่ในตำบลที่เลือก'])->withInput();
        }

        $data = collect($validated)->only([
            'org_code', 'org_type_id', 'org_name', 'org_address', 'org_zone_id_fk',
            'org_tambon_id_fk', 'org_district_id_fk', 'org_province_id_fk', 'org_route',
            'org_zipcode', 'org_phone', 'org_tax_id', 'org_dept_name', 'org_dept_short_name', 'org_dept_phone',
            'org_head_name', 'fin_head_name', 'tw_head_name', 'meternumbercode',
            'cutmeter_count', 'cutmeter_workflow_id', 'owepaper_workflow_id', 'owepaper_doc_prefix',
            'payment_expired_days', 'vat', 'receipt_print_mode',
            'payment_qr_type', 'payment_qr_id', 'payment_qr_label',
            'payment_qr_format', 'payment_qr_ref1_source', 'payment_qr_ref2_source', 'payment_qr_ref_pad',
            'lat', 'lng',
        ])->all();
        $data['cutmeter_require_workflow'] = $request->boolean('cutmeter_require_workflow');
        $data['owepaper_require_workflow'] = $request->boolean('owepaper_require_workflow');
        $data['receipt_print_mode'] = ($data['receipt_print_mode'] ?? null) ?: 'preprinted';
        $data['payment_qr_type'] = ($data['payment_qr_type'] ?? null) ?: 'none';
        $data['payment_qr_ref1_source'] = ($data['payment_qr_ref1_source'] ?? null) ?: 'meter_id';
        $data['payment_qr_ref2_source'] = ($data['payment_qr_ref2_source'] ?? null) ?: 'invoice_id';
        $data['payment_qr_ref_pad'] = isset($data['payment_qr_ref_pad']) ? (int) $data['payment_qr_ref_pad'] : 18;

        foreach ([
            'org_logo_upload' => ['column' => 'org_logo_img', 'directory' => 'logo'],
            'payment_qr_img_upload' => ['column' => 'payment_qr_img', 'directory' => 'uploads/organizations'],
            'org_head_license_upload' => ['column' => 'org_head_license_img', 'directory' => 'uploads/organizations'],
            'fin_head_license_upload' => ['column' => 'fin_head_license_img', 'directory' => 'uploads/organizations'],
            'tw_head_license_upload' => ['column' => 'tw_head_license_img', 'directory' => 'uploads/organizations'],
        ] as $input => $fileConfig) {
            if ($request->hasFile($input)) {
                $directory = public_path($fileConfig['directory']);
                if (!is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }
                $filename = $fileConfig['column'] . '_' . bin2hex(random_bytes(6)) . '.' . $request->file($input)->extension();
                $request->file($input)->move($directory, $filename);
                $data[$fileConfig['column']] = $fileConfig['directory'] === 'logo'
                    ? $filename
                    : $fileConfig['directory'] . '/' . $filename;
            }
        }

        DB::connection('envsogo_main')->transaction(function () use ($request, $organization, $data, $orgId) {
            if ($request->has('signatories') && Schema::connection('envsogo_main')->hasTable('organization_signatories')) {
                $sigDir = public_path('uploads/organizations/signatures');
                if (!is_dir($sigDir)) {
                    mkdir($sigDir, 0755, true);
                }

                $rowsToSave = [];
                $order = 1;
                foreach ((array) $request->input('signatories', []) as $idx => $item) {
                    $title = trim((string) ($item['position_title'] ?? ''));
                    $roleId = !empty($item['role_id']) ? (int) $item['role_id'] : null;
                    $userId = !empty($item['user_id']) ? (int) $item['user_id'] : null;
                    $hasNewFile = $request->hasFile("signatories.{$idx}.signature_file");

                    if ($title === '' && !$roleId && !$userId && !$hasNewFile) {
                        continue;
                    }

                    $user = $userId ? User::on('envsogo_main')->find($userId) : null;
                    $role = $roleId ? Role::on('envsogo_main')->find($roleId) : null;

                    if ($title === '' && $role) {
                        $title = $role->name;
                    }
                    if ($title === '') {
                        $title = 'เจ้าหน้าที่ผู้รับผิดชอบ';
                    }

                    $displayName = $user
                        ? (trim(($user->prefix ?? '') . ($user->firstname ?? '') . ' ' . ($user->lastname ?? '')) ?: $user->username)
                        : trim((string) ($item['display_name'] ?? ''));

                    $sigPath = !empty($item['remove_signature'])
                        ? null
                        : (trim((string) ($item['existing_signature'] ?? '')) ?: null);

                    if ($hasNewFile) {
                        $uploaded = $request->file("signatories.{$idx}.signature_file");
                        $filename = 'sig_' . $orgId . '_' . $order . '_' . bin2hex(random_bytes(5)) . '.' . $uploaded->extension();
                        $uploaded->move($sigDir, $filename);
                        $sigPath = 'uploads/organizations/signatures/' . $filename;
                    }

                    if ($user) {
                        if ($hasNewFile && Schema::connection('envsogo_main')->hasColumn('users', 'signature_img')) {
                            $user->signature_img = $sigPath;
                            $user->save();
                        }
                        if ($role && !$user->hasRole($role->name)) {
                            $user->assignRole($role->name);
                        }
                        $staffExists = DB::connection('envsogo_main')->table('staffs')
                            ->where('org_id_fk', $orgId)
                            ->where('user_id', $user->id)
                            ->exists();
                        if (!$staffExists) {
                            DB::connection('envsogo_main')->table('staffs')->insert([
                                'org_id_fk' => $orgId,
                                'user_id' => $user->id,
                                'status' => 'active',
                                'deleted' => '0',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    $posKey = trim((string) ($item['position_key'] ?? ''));
                    if ($posKey === '') {
                        $posKey = 'custom_' . $order;
                    }

                    $rowsToSave[] = [
                        'org_id_fk' => $orgId,
                        'position_key' => $posKey,
                        'position_title' => $title,
                        'role_id' => $roleId,
                        'user_id' => $user?->id,
                        'display_name' => $displayName !== '' ? $displayName : null,
                        'signature_img' => $sigPath,
                        'sort_order' => $order++,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                OrganizationSignatory::where('org_id_fk', $orgId)->delete();
                if (!empty($rowsToSave)) {
                    OrganizationSignatory::insert($rowsToSave);
                }

                // Sync 3 คอลัมน์มาตรฐานกลับไปยังตาราง organizations เพื่อรองรับเอกสารเดิม
                $findByKeyOrTitle = function (string $key, array $keywords) use ($rowsToSave): ?array {
                    foreach ($rowsToSave as $r) {
                        if ($r['position_key'] === $key) {
                            return $r;
                        }
                    }
                    foreach ($rowsToSave as $r) {
                        foreach ($keywords as $kw) {
                            if (str_contains($r['position_title'], $kw)) {
                                return $r;
                            }
                        }
                    }
                    return null;
                };

                $orgHead = $findByKeyOrTitle('org_head', ['หัวหน้าหน่วยงาน', 'นายก']);
                $finHead = $findByKeyOrTitle('fin_head', ['การเงิน', 'คลัง']);
                $twHead = $findByKeyOrTitle('tw_head', ['บริการ', 'ประปา', 'ขยะ']);

                $data['org_head_name'] = $orgHead['display_name'] ?? null;
                $data['org_head_license_img'] = $orgHead['signature_img'] ?? null;
                $data['fin_head_name'] = $finHead['display_name'] ?? null;
                $data['fin_head_license_img'] = $finHead['signature_img'] ?? null;
                $data['tw_head_name'] = $twHead['display_name'] ?? null;
                $data['tw_head_license_img'] = $twHead['signature_img'] ?? null;
            }

            $organization->fill($data);
            $organization->save();

            if (Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
                OrgDocumentWorkflow::updateOrCreate(
                    ['org_id_fk' => $orgId, 'doc_type' => 'cutmeter_cut'],
                    [
                        'workflow_id' => $data['cutmeter_workflow_id'] ?? null,
                        'require_online_approval' => (bool) ($data['cutmeter_require_workflow'] ?? false),
                        'include_requester' => true,
                        'requester_label' => OrgDocumentWorkflow::DOC_TYPES['cutmeter_cut']['default_requester_label'],
                        'sign_layout' => 'horizontal',
                        'is_active' => true,
                    ]
                );
                OrgDocumentWorkflow::updateOrCreate(
                    ['org_id_fk' => $orgId, 'doc_type' => 'owepaper'],
                    [
                        'workflow_id' => $data['owepaper_workflow_id'] ?? null,
                        'require_online_approval' => (bool) ($data['owepaper_require_workflow'] ?? false),
                        'include_requester' => false,
                        'requester_label' => OrgDocumentWorkflow::DOC_TYPES['owepaper']['default_requester_label'],
                        'sign_layout' => 'vertical',
                        'is_active' => true,
                    ]
                );
            }
        });

        return redirect()->route('admin.settings.index')->with('organization_success', 'บันทึกข้อมูลทะเบียนองค์กรและลายเซ็นผู้รับผิดชอบเรียบร้อยแล้ว');
    }

    public function quickStoreRole(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:100|unique:envsogo_main.roles,name',
        ], [
            'name.required' => 'กรุณาระบุชื่อตำแหน่ง (Role)',
            'name.unique' => 'มีตำแหน่ง (Role) นี้อยู่ในระบบแล้ว',
        ]);

        $role = Role::on('envsogo_main')->create([
            'name' => trim($validated['name']),
            'guard_name' => 'web',
        ]);

        return response()->json([
            'id' => $role->id,
            'name' => $role->name,
        ]);
    }

    public function organizationLocationOptions(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:districts,tambons,zones',
            'parent_id' => 'required|integer',
        ]);

        $query = DB::connection('envsogo_main')->table($validated['type']);
        if ($validated['type'] === 'districts') {
            $query->where('province_id', $validated['parent_id']);
            $label = 'district_name';
        } elseif ($validated['type'] === 'tambons') {
            $query->where('district_id', $validated['parent_id']);
            $label = 'tambon_name';
        } else {
            $query->where('tambon_id', $validated['parent_id']);
            $label = 'zone_name';
        }

        return response()->json($query->orderBy($label)->get(['id', $label]));
    }

    private function transferAccountingsToAccTransaction(){
        ini_set('memory_limit', '512M');
        $accsChunk = collect(Accounting::get(['id', 'total', 'status', 'cashier', 'updated_at', 'created_at']))->chunk(1000);
        foreach($accsChunk as $accs){
            $accTransArr = [];
            foreach($accs as $acc){
                $accTransArr[] = [
                    'id'            => $acc->id,
                    'user_id_fk'    => 1,
                    'paidsum'       => $acc->total,
                    'vatsum'        => 0,
                    'totalpaidsum'  => $acc->total,
                    'status'        => $acc->status,
                    'cashier'       => $acc->cashier,
                    'created_at'    => $acc->created_at,
                    'updated_at'    => $acc->updated_at
                ];
            }
            AccTransactions::insert($accTransArr);

        }
        return 1;

    }

    private function manageCashierDatas()
    {
        $accounting = Accounting::get('cashier');
        $cashierUnique = collect($accounting)->unique('cashier');
        $cashierIdArr = [];
        foreach ($cashierUnique as $cashierid) {
            $cashierIdArr[] = $cashierid->cashier;
        }

        //เอาข้อมูล cashier เข้า User table
        $casheiers = UserProfile::whereIn('user_id', [
            2860,
            2859,
            3009,
            2915,
            2906,
            2905,
            2999,
            3141,
            3377,
            3411
        ])->get();
        $cashierArr = [];
        $sq_init = SequenceNumber::where('id', 1)->first();
        $init = $sq_init->user;
        $pass = Hash::make('1234');

        foreach ($casheiers as $uprofile) {

            User::create([
                'id' => $init,
                'username' => "hsst01" . $init,
                'password' => $pass,
                'prefix' => '',
                'firstname' => $uprofile->name,
                'lastname' => '',
                'email' => 'staff' . $init . '@hs.lgov',
                'line_id' => '',
                'id_card' => $uprofile->id_card,
                'phone' => $uprofile->phone,
                'gender' => $uprofile->gender == "" ? 'w' : $uprofile->gender,
                'address' => $uprofile->address,
                'zone_id' => $uprofile->zone_id,
                'subzone_id' => $uprofile->subzone_id,
                'tambon_code' => $uprofile->tambon_code,
                'district_code' => $uprofile->district_code,
                'province_code' => $uprofile->province_code,
                'email_verified_at' => $uprofile->email_verified_at,
                'remember_token' => $uprofile->remember_token,
                'role_id' => 4,
                'status' => $uprofile->deleted == 1 ? 'inactive' : 'active',
                'created_at' => $uprofile->created_at,
                'updated_at' => $uprofile->updated_at
            ]);
            Accounting::where('cashier', $uprofile->user_id)->update([
                'cashier' => $init
            ]);
            $init++;

        }
        // return $cashierArr;
        return SequenceNumber::where('id', 1)->update([
            'user' => $sq_init->user + $init,
        ]);
    }

    public function invoice()
    {
        return redirect()->route('admin.settings.index');
    }

    public function update_invoice_and_vat(REQUEST $request)
    {
        Setting::where('name', 'meternumber_code')->update([
            'values' => $request->get('meternumber_code'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);
        Setting::where('name', 'owe_count')->update([
            'values' => $request->get('owe_count'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);
        Setting::where('name', 'vat')->update([
            'values' => $request->get('vat'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);
        Setting::where('name', 'invoice_expired')->update([
            'values' => $request->get('invoice_expired'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);



        return redirect()->back()->with(['message' => 'ทำการบันทึกข้อมูลแล้ว', 'color' => 'success']);
    }

    public function budgetyear()
    {
        return view("admin.settings.budgetyear");
    }

    public function getTambonInfos()
    {
        $settings = Setting::where('name', 'tambon_infos')->get();
        return json_decode($settings[0]['values'], true);
    }

    public function updatebudgetyear(REQUEST $request)
    {
        date_default_timezone_set('Asia/Bangkok');
        $setting = Setting::first();
        $newData = [
            [
                'id' => 1,
                'startyear' => $request['start'],
                'endyear' => $request['end'],
                'create_date' => date('Y-m-d H:i:s'),
                'recorder' => 1
            ]
        ];
        if (is_null($setting)) {
            $newSetting = new Setting;
            $newSetting->budgetyear = \json_encode($newData);
            $newSetting->save();
        } else {
            $lastSetting = json_decode($setting->budgetyear, true);
            $appenddata = [
                'id' => 1,
                'startyear' => $request['start'],
                'endyear' => $request['end'],
                'create_date' => date('Y-m-d H:i:s'),
                'recorder' => 1
            ];
            array_push($lastSetting, $appenddata);
            $setting->budgetyear = \json_encode($lastSetting);
            // $setting->save();
        }

        return \response()->json($newData);
    }

    public function create_and_update(REQUEST $request)
    {
        DB::table('settings')->truncate();
        Setting::create([
            'name' => 'organization',
            'values' => \json_encode([
                "organization_name" => $request->get('organization_name'),
                "organization_short_name" => $request->get('organization_short_name'),
                "organize_address" => $request->get('organize_address'),
                "organize_zone" => $request->get('organize_zone'),
                "organize_road" => $request->get('organize_road'),
                "organize_tambon" => $request->get('organize_tambon'),
                "organize_district" => $request->get('organize_district'),
                "organize_province" => $request->get('organize_province'),
                "organize_zipcode" => $request->get('organize_zipcode'),
                "organize_phone" => $request->get('organize_phone'),
                "department_name" => $request->get('department_name'),
                "department_short_name" => $request->get('department_short_name'),
                "department_phone" => $request->get('department_phone'),
                "organize_email" => $request->get('organize_email'),
            ]),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Setting::create([
            'name' => 'meternumber_code',
            'values' => $request->get('meternumber_code'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);
        Setting::create([
            'name' => 'owe_count',
            'values' => $request->get('owe_count'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);
        Setting::create([
            'name' => 'payment_expired_date',
            'values' => $request->get('payment_expired_date'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),

        ]);

        $arr = collect([]);
        //new sign manage
        if ($request->hasFile('new_sign_file')) {
            foreach ($request->file('new_sign_file') as $key => $file) {
                // upload รูปใหม่
                $image_name = 'sign_' . rand() . '.' . $request->file('new_sign_file')[$key]->extension();
                $request->file('new_sign_file')[$key]->move(public_path() . '/sign/', $image_name);
                //ลบรูปเก่า
                // unlink(public_path() . '/sign/'. $item['old_name']);
                $arr->push([
                    'name' => $request->get('new_sign')[$key]['name'],
                    'position' => $request->get('new_sign')[$key]['position'],
                    'image' => $image_name,
                ]);
            }
        }
        // return $request;
        //old sign มีค่า
        if (collect($request->get('old_sign'))->count() > 0) {
            foreach ($request->get('old_sign') as $key => $old) {
                if ($old['change_image'] == 0) {
                    // ไม่มีการเปลี่ยนรูป
                    $image_name = $old['old_name'];
                } else {
                    $image_name = 'sign_' . rand() . '.' . $request->file('old_sign_file')[$key]->extension();
                    $request->file('old_sign_file')[$key]->move(public_path() . '/sign/', $image_name);
                    //ลบรูปเก่า
                    unlink(public_path() . '/sign/' . $old['old_name']);
                }
                $arr->push([
                    'name' => $old['name'],
                    'position' => $old['position'],
                    'image' => $image_name,
                ]);
            }
        }

        Setting::where('id', 5)->update([
            'name' => 'sign',
            'values' => json_encode($arr),
        ]);

        if ($request->hasFile('logo')) {
            //เพิ่มหรือเลือกรูป logo ใหม่
            $image_name = time() . '.' . $request->file('logo')->extension();

            Setting::create([
                'name' => 'logo',
                'values' => $image_name,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if ($request->get('logo_old_image_name')) {
                //ถ้ามีรูปเก่าอยู่ให้ทำการลบรูปจาก folder public logo
                unlink(public_path() . '/logo/' . $request->get('logo_old_image_name'));
            }
            $request->file('logo')->move(public_path() . '/logo/', $image_name);

        } else {
            //ถ้าไม่มีการเพิ่มให้ check ว่ามีข้อมูลชื่อรูปเก่าหรือเปล่า
            if ($request->get('logo_old_image_name')) {
                Setting::create([
                    'name' => 'logo',
                    'values' => $request->get('logo_old_image_name'),
                ]);

            }
        }
        return redirect()->back()->with(['message' => 'ทำการบันทึกข้อมูลแล้ว', 'color' => 'success']);
    }

    public function store_users(REQUEST $request)
    {
  $conn = 'envsogo_'.strtolower(session('org_code'));
//   $users = (new User())->setConnection($conn)->where('role_id', 2)->get();
  
//   return 'ss';
        //Allowed mime types
        $excelMimes = array('text/xls', 'text/xlsx', 'application/excel', 'application/vnd.msexcel', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Validate whether selected file is a Excel file
        if (!empty ($_FILES['file']['name']) && in_array($_FILES['file']['type'], $excelMimes)) {
            // If the file is uploaded
            if (is_uploaded_file($_FILES['file']['tmp_name'])) {
                $reader = new ReaderXlsx();
                $spreadsheet = $reader->load($_FILES['file']['tmp_name']);
                $worksheet = $spreadsheet->getActiveSheet();
                $worksheet_arr = $worksheet->toArray();

               for ($i = 0; $i < 2; $i++) {
                    unset($worksheet_arr[$i]);
               }

                $user_array = [];
                $userMeterInmfos_array = [];
              //  $userNumberSq = SequenceNumber::where('id', 1)->get('user')->first();
                //$i = $userNumberSq->user;
                // $password = Hash::make('user1234');
                $conn = 'envsogo_super_admin';
                $a = 2;
                foreach ($worksheet_arr as $row) {
                    $user = (new User())->setConnection($conn)->create( [
                        "org_id_fk" => $row[1],
                        "username" => 'hs1'.$row[2],
                        "password" => $row[3],
                        "prefix" => $row[4],
                        "firstname" => $row[5],
                        "lastname" => $row[6],
                        "email" =>'hs1'.$row[2].$a.'@gmail.com',
                        "line_id" => $row[8],
                        "id_card" => $row[9],
                        "phone" => $row[10],
                        "gender" => $row[11],
                        "address" => $row[12],
                        "zone_id" => $row[13],
                        "subzone_id" => $row[14],
                        "tambon_code" => $row[15],
                        "district_code" => $row[16],
                        "province_code" => $row[17],
                        "email_verified_at" => date('Y-m-d H:i:s'),
                        "remember_token" => '',
                        "role_id" => $row[19],
                        "status" => $row[18],
                        "created_at" => date('Y-m-d H:i:s'),
                        "updated_at" => date('Y-m-d H:i:s'),
                    ]);
                    $role = 'User';//3
                    if($row[19] == 2){
                        $role = 'Admin';
                    }else if($row[19] == 5){
                        $role = 'Tabwater Staff';
                    }
                    $user->assignRole($role);
                    $a++;
                    // $userMeterInmfos_array[] = [
                    //     "meter_id" => $row[0],
                    //     "user_id" => $i++,
                    //     "meternumber" => FunctionsController::createMeterNumberString($row[0]),
                    //     "metertype_id" => $row[18],
                    //     "meter_address" => $row[19],
                    //     "undertake_zone_id" => $row[20],
                    //     "undertake_subzone_id" => $row[21],
                    //     "acceptace_date" => date('Y-m-d'),
                    //     "payment_id" => $row[22] == "เงินสด" ? 1 : 2,
                    //     "discounttype" => $row[23],
                    //     "status" => "active",
                    //     "comment" => "",
                    //     "owe_count" => 0,
                    //     "recorder_id" => Auth::id(),
                    //     "created_at" => date('Y-m-d H:i:s'),
                    //     "updated_at" => date('Y-m-d H:i:s'),
                    // ];
                }

              
                // $user_cols = collect($user_array[0])->count();
                // $user_limit = collect($user_array)->count(); // Mysql placeholder limit ...
                // collect($user_array)->chunk(floor($user_limit / $user_cols))
                //     ->each(function ($calls) use($conn) {
                //         (new User())->setConnection($conn)->insert($calls->toArray());
                //     });

                // $usermeterinfo_cols = collect($userMeterInmfos_array[0])->count();
                // $usermeterinfo_limit = collect($userMeterInmfos_array)->count(); // Mysql placeholder limit ...
                // collect($userMeterInmfos_array)->chunk(floor($usermeterinfo_limit / $usermeterinfo_cols))
                //     ->each(function ($calls) {
                //         UserMerterInfo::insert($calls->toArray());
                //     });


                // SequenceNumber::where('id', 1)->update([
                //     'user' => $userNumberSq->user + collect($user_array)->count(),
                // ]);

                // foreach ($userMeterInmfos_array as $user) {
                //     $user = User::where('id', $user['user_id'])->assignRole('user');
                // }
            }
        }

        // return redirect('settings/import_excel/' . $request->get("info_type"));
    }



}
//ให้ทำการ Insert data
// $user = new User();
// $user->username = 'user' . $row[1];
// $user->password = Hash::make($row[2]);
// $user->prefix = $row[3];
// $user->firstname = $row[4];
// $user->lastname = $row[5];
// $user->email = $row[6];
// $user->line_id = $row[7];
// $user->id_card = $row[8];
// $user->phone = $row[9];
// $user->gender = $row[10];
// $user->address = $row[11];
// $user->zone_id = $row[12];
// $user->subzone_id = $row[13];
// $user->tambon_code = $row[14];
// $user->district_code = $row[15];
// $user->province_code = $row[16];
// $user->email_verified_at = $row[17];
// $user->rememberToken = Hash::make($row[1]."".date('Y-m-d H:i:s'));
// $user->role_id = $row[18];
// $user->status = $row[19];
// $user->created_at = date('Y-m-d H:i:s');
// $user->updated_at = date('Y-m-d H:i:s');
// $user->save();



// $usermeterInfo = new UserMerterInfo;
// $usermeterInfo->user_id = $user->id();
// $usermeterInfo->meternumber = $row[17] . $this->meternumber($user->id());
// $usermeterInfo->metertype = $row[18];
// $usermeterInfo->counter_unit = $row[19];
// $usermeterInfo->metersize = $row[20];
// $usermeterInfo->undertake_zone_id = $row[21];
// $usermeterInfo->undertake_subzone_id = $row[22];
// $usermeterInfo->acceptace_date = date('Y-m-d');
// $usermeterInfo->payment_id = $row[23];
// $usermeterInfo->discounttype = $row[24];
// $usermeterInfo->recorder_id = Auth::id();
// $usermeterInfo->created_at = date('Y-m-d H:i:s');
// $usermeterInfo->updated_at = date('Y-m-d H:i:s');
// $usermeterInfo->save();
