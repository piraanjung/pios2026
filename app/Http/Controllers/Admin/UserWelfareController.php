<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KeptKaya\KpPurchaseTransaction;
use App\Models\WelfareContribution;
use App\Models\WelfareMember;
use App\Models\WelfarePayout;
use App\Services\WelfareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserWelfareController extends Controller
{
    public function __construct(protected WelfareService $welfareService)
    {
    }

    public function checkEligibility()
    {
        $user = Auth::user();
        $orgId = $this->welfareService->resolveOrgId($user);
        $config = $this->welfareService->getConfig($orgId);
        $welfareMember = WelfareMember::where('org_id_fk', $orgId)
            ->where('user_id', $user->id)
            ->first()
            ?? WelfareMember::where('user_id', $user->id)->first();

        if (!$welfareMember || $welfareMember->status !== 'active') {
            return view('admin.welfare.member.eligibility', [
                'isMember' => false,
                'message'  => 'คุณยังไม่ได้ลงทะเบียนเป็นสมาชิกกองทุนสวัสดิการฌาปนกิจ หรือสถานะถูกระงับ/พ้นสภาพ',
            ]);
        }

        $result = $this->welfareService->checkEligibility($orgId, (int) $user->id);
        $monthsActive = (float) $result['details']['months_active'];
        $totalWeight = (float) str_replace(',', '', (string) $result['details']['total_weight']);
        $isEligible = $result['is_eligible'];
        $minMonths = $result['details']['required_months'];
        $minWeight = $result['details']['required_weight'];

        $contributions = WelfareContribution::where('org_id_fk', $orgId)
            ->where('user_id', $user->id)
            ->with('payout')
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        return view('admin.welfare.member.eligibility', compact(
            'welfareMember',
            'config',
            'monthsActive',
            'totalWeight',
            'isEligible',
            'minMonths',
            'minWeight',
            'contributions'
        ))->with('isMember', true);
    }

    public function create()
    {
        $user = Auth::user();
        $orgId = $this->welfareService->resolveOrgId($user);
        $welfareMember = WelfareMember::where('org_id_fk', $orgId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (!$welfareMember) {
            return redirect()->route('admin.welfare.member.eligibility')
                ->with('error', 'คุณยังไม่เป็นสมาชิกกองทุน active ไม่สามารถยื่นคำร้องได้');
        }

        return view('admin.welfare.member.create', compact('user'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'deceased_name'         => 'required|string|max:255',
            'beneficiary_name'      => 'required|string|max:255',
            'death_certificate_img' => 'required|file|mimes:jpeg,png,jpg,pdf|max:4096',
            'note'                  => 'nullable|string',
        ]);

        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);

            $path = null;
            if ($request->hasFile('death_certificate_img')) {
                $path = $request->file('death_certificate_img')->store('welfare/payouts', 'public');
            }

            $this->welfareService->createPayoutRequest($orgId, [
                'user_id'               => $user->id,
                'deceased_name'         => $request->deceased_name,
                'beneficiary_name'      => $request->beneficiary_name,
                'death_certificate_img' => $path,
                'note'                  => $request->note,
                'submit_note'           => 'สมาชิกยื่นคำร้องขอรับเงินสวัสดิการผ่านระบบออนไลน์',
            ], (int) $user->id);

            return redirect()->route('admin.welfare.member.tracking')
                ->with('success', 'ส่งคำร้องขอรับเงินสวัสดิการสำเร็จ เจ้าหน้าที่กำลังตรวจสอบเอกสารของคุณ');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    public function tracking()
    {
        $user = Auth::user();

        $payouts = WelfarePayout::where('requester_id', $user->id)
            ->with(['currentStep', 'logs.actionBy', 'logs.step'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('admin.welfare.member.tracking', compact('payouts'));
    }
}
