<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use Illuminate\Http\Request;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\User;
use Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class WorkflowController extends Controller
{
    protected function resolveOrgId(): int
    {
        return (int) (session('active_org_id') ?? (Auth::check() ? Auth::user()->org_id_fk : null) ?? 1);
    }

    // 1. แสดงรายการ Workflow ขององค์กร (Read)
    public function index()
    {
        $orgId = $this->resolveOrgId();
        $query = ApprovalWorkflow::with(['steps.specificUser', 'organization'])->withCount('steps');
        if (!Auth::user()->hasRole('Super Admin')) {
            $query->where('org_id_fk', $orgId);
        }
        $workflows = $query->orderBy('id', 'desc')->get();
        $org = Organization::find($orgId);
        $orgWorkflows = ApprovalWorkflow::where('org_id_fk', $orgId)->where('is_active', 1)->get();

        return view('admin.workflows.index', compact('workflows', 'org', 'orgWorkflows'));
    }

    // กำหนดสายงานอนุมัติหลักสำหรับงานแก้ไขบิล/มิเตอร์ประปาขององค์กร
    public function setTabwaterWorkflow(Request $request)
    {
        $orgId = $this->resolveOrgId();
        $request->validate([
            'tabwater_adjust_workflow_id' => 'nullable|integer|exists:approval_workflows,id',
        ]);

        $wfId = $request->input('tabwater_adjust_workflow_id');
        if ($wfId) {
            $wf = ApprovalWorkflow::where('id', $wfId)->where('org_id_fk', $orgId)->firstOrFail();
            $wfId = $wf->id;
        }

        Organization::where('id', $orgId)->update(['tabwater_adjust_workflow_id' => $wfId]);

        return back()->with('success', 'บันทึกสายงานอนุมัติสำหรับการแก้ไขบิล/มิเตอร์ประปาขององค์กรเรียบร้อยแล้ว');
    }

    // 2. หน้าฟอร์มสร้าง Workflow ใหม่ (Create Form)
    public function create()
    {
        $orgId = $this->resolveOrgId();
        $roles = Role::all();
        $users = User::where('org_id_fk', $orgId)->orderBy('firstname')->get();

        return view('admin.workflows.create', compact('roles', 'users'));
    }

    public function store(Request $request)
    {
        $orgId = $this->resolveOrgId();
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('approval_workflows', 'name')->where('org_id_fk', $orgId)],
            'description' => 'nullable|string',
            'steps' => 'required|array|min:1', // ต้องมีอย่างน้อย 1 ขั้นตอน
            'steps.*.step_order' => 'required|integer',
        ]);

        DB::beginTransaction();
        try {

            // 1. สร้างหัวข้อ Workflow หลัก
            $workflow = ApprovalWorkflow::create([
                'name' => $request->name,
                'org_id_fk' => $orgId,
                'description' => $request->description,
                'is_active' => $request->has('is_active'),
            ]);

            // 2. วนลูปบันทึก Steps ทั้งหมดที่ส่งมาจากหน้าฟอร์ม (Array)
            foreach ($request->steps as $stepData) {
                $workflow->steps()->create([
                    'step_order' => $stepData['step_order'],
                    'role_name' => $stepData['role_name'] ?? null,
                    'specific_user_id' => $stepData['specific_user_id'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('admin.workflows.index')->with('success', 'สร้างสายการอนุมัติและขั้นตอนสำเร็จ');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage())->withInput();
        }
    }

    public function update(Request $request, $id)
    {
        $workflow = ApprovalWorkflow::findOrFail($id);
        $orgId = (int) $workflow->org_id_fk;
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('approval_workflows', 'name')->where('org_id_fk', $orgId)->ignore($id)],
            'description' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.step_order' => 'required|integer',
        ]);

        DB::beginTransaction();
        try {
            // 1. อัปเดตข้อมูลหลัก
            $workflow->update([
                'name' => $request->name,
                'description' => $request->description,
                'is_active' => $request->has('is_active'),
            ]);

            // 2. เคลียร์ Steps เก่าทิ้งทั้งหมด แล้วสร้างใหม่ตามที่ส่งมาใน Array
            $workflow->steps()->delete();

            foreach ($request->steps as $stepData) {
                $workflow->steps()->create([
                    'step_order' => $stepData['step_order'],
                    'role_name' => $stepData['role_name'] ?? null,
                    'specific_user_id' => $stepData['specific_user_id'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('admin.workflows.index')->with('success', 'อัปเดตสายการอนุมัติสำเร็จ');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage())->withInput();
        }
    }

    // 4. หน้าจอรายละเอียด / แก้ไข Workflow และจัดการ Steps (Edit)
    public function edit($id)
    {
        $workflow = ApprovalWorkflow::with('steps')->findOrFail($id);
        $roles = Role::all();
        $users = User::where('org_id_fk', $workflow->org_id_fk)->orderBy('firstname')->get();

        return view('admin.workflows.edit', compact('workflow', 'roles', 'users'));
    }

   

    // 6. ลบ Workflow (Delete)
    public function destroy($id)
    {
        $workflow = ApprovalWorkflow::findOrFail($id);
        $workflow->delete(); // ตาราง steps จะถูกลบตามเพราะตั้ง onDelete('cascade')

        return redirect()->route('admin.workflows.index')->with('success', 'ลบสายการอนุมัติเรียบร้อยแล้ว');
    }

    // --- ฟังก์ชันจัดการ Step (เพิ่ม/ลบ ขั้นตอนย่อยใน Workflow นั้นๆ) ---
}