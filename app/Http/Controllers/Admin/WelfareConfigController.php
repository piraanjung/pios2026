<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalWorkflow;
use App\Services\WelfareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WelfareConfigController extends Controller
{
    public function __construct(protected WelfareService $welfareService)
    {
    }

    public function editConfig()
    {
        $orgId = $this->welfareService->resolveOrgId(Auth::user());
        $config = $this->welfareService->getConfig($orgId);
        $workflows = ApprovalWorkflow::where('org_id_fk', $orgId)->where('is_active', 1)->get();

        return view('admin.welfare.config', compact('config', 'workflows'));
    }

    public function updateConfig(Request $request)
    {
        $orgId = $this->welfareService->resolveOrgId(Auth::user());

        $validated = $request->validate([
            'min_months_active'              => 'required|integer|min:0',
            'min_total_weight'               => 'required|numeric|min:0',
            'default_payout_amount'          => 'required|numeric|min:0',
            'min_wallet_balance'             => 'required|numeric|min:0',
            'workflow_id'                    => 'nullable|exists:approval_workflows,id',
            'use_central_fund_subsidy'       => 'required|boolean',
            'bulk_sale_profit_share_percent' => 'nullable|numeric|min:0|max:100',
            'recycle_deduction_model'        => 'required|in:exempt,fixed,proportional_deficit',
            'recycle_fixed_fee'              => 'nullable|numeric|min:0',
            'non_recycle_model'              => 'required|in:fixed,same_as_recycle',
            'non_recycle_member_fee'         => 'nullable|numeric|min:0',
            'criteria_description'           => 'nullable|string|max:1000',
        ]);

        try {
            $this->welfareService->saveConfig($orgId, $validated);
            return back()->with('success', 'บันทึกการตั้งค่าเกณฑ์ นโยบายกองทุน และสายการอนุมัติเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', 'เกิดข้อผิดพลาดในการบันทึกตั้งค่า: ' . $e->getMessage());
        }
    }
}
