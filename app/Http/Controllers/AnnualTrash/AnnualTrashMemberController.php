<?php

namespace App\Http\Controllers\AnnualTrash;

use App\Http\Controllers\Controller;
use App\Models\AnnualTrash\AnnualTrash;
use App\Models\AnnualTrash\AnnualTrashMember;
use App\Models\AnnualTrash\AnnualTrashSubscription;
use App\Models\FoodWaste\FoodAnnualTrashStocks;
use App\Models\KeptKaya\KpUserGroup;
use App\Models\Admin\Organization;
use App\Models\Admin\Zone;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnnualTrashMemberController extends Controller
{
    /**
     * แสดงรายการสมาชิกขยะรายปี
     */
    public function index(Request $request)
    {
        $orgId = getAuthOrgId();
        $query = AnnualTrashMember::with(['user.AnnualTrashs', 'zone', 'userGroup'])
            ->where('org_id_fk', $orgId);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($u) use ($search) {
                    $u->where('firstname', 'like', "%{$search}%")
                      ->orWhere('lastname', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('id_card', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%");
                })->orWhere('member_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $members = $query->latest()->paginate(15);

        return view('annual_trash.members.index', compact('members'));
    }

    /**
     * หน้าเลือก Master User เพื่อเพิ่มเป็นสมาชิกขยะรายปี
     */
    public function create(Request $request)
    {
        $orgId = getAuthOrgId();
        $zones = Zone::where('org_id_fk', $orgId)->orWhereNull('org_id_fk')->get();
        $userGroups = KpUserGroup::where('status', 'active')->get();

        // ดึง Master User ที่ยังไม่ได้เป็นสมาชิกขยะรายปีใน อปท. นี้
        $query = User::where('org_id_fk', $orgId)
            ->whereDoesntHave('annualTrashMember', function ($q) use ($orgId) {
                $q->where('org_id_fk', $orgId);
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('id_card', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('zone_id')) {
            $query->where('zone_id', $request->zone_id);
        }

        $availableUsers = $query->paginate(20);

        return view('annual_trash.members.create', compact('availableUsers', 'zones', 'userGroups'));
    }

    /**
     * บันทึกการเพิ่มสมาชิกขยะรายปีแบบหลายคน (Bulk Store) จากรายชื่อในตารางหลัก (users) พร้อม Auto-run เลข AT00001
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_ids'          => 'required|array|min:1',
            'user_group_id_fk'  => 'required|exists:kp_usergroups,id',
            'zone_id'           => 'nullable|array',
        ], [
            'user_ids.required'         => 'กรุณาเลือกสมาชิกอย่างน้อย 1 คน',
            'user_group_id_fk.required' => 'กรุณาเลือกประเภทผู้เสียค่าธรรมเนียม',
        ]);
      
        $orgId = getAuthOrgId();
        $userService = app(\App\Services\UserService::class);

        DB::beginTransaction();
        try {
            $maxMemberNo = AnnualTrashMember::where('org_id_fk', $orgId)->max('member_number') ?? 0;
            [$binPrefix, $nextBinNumber] = $this->nextAnnualBinCodeInfo($orgId);

            // ถังที่ว่าง = สต็อกที่ยัง pending และยังไม่ถูกผูกกับถังรายปีของผู้ใช้คนไหน
            $usedBinCodes = AnnualTrash::where('org_id_fk', $orgId)
                ->pluck('bin_code')->filter()->values()->all();

            $availableStocks = FoodAnnualTrashStocks::where('org_id_fk', $orgId)
                ->whereIn('bin_type', ['annual', 'ab'])
                ->where('status', 'pending')
                ->when(!empty($usedBinCodes), fn ($q) => $q->whereNotIn('bin_code', $usedBinCodes))
                ->orderBy('bin_code')
                ->lockForUpdate()
                ->get();

            $stockIndex = 0;
            $reusedBins = 0;
            $createdBins = 0;
            $addedMembers = 0;

            foreach ($request->user_ids as $userId) {
                $user = User::where('org_id_fk', $orgId)->find($userId);
                if (!$user) continue;

                // 1) จับคู่ถังที่ยังว่างจากสต็อกก่อน
                $stock = $availableStocks->get($stockIndex);
                if ($stock) {
                    $binCode = $stock->bin_code;
                    $stockIndex++;
                    $stock->update(['status' => 'active']);
                    $reusedBins++;
                } else {
                    // 2) ถังว่างไม่พอ -> สร้างรหัสถังใหม่ต่อจากรันล่าสุด
                    do {
                        $binCode = $binPrefix . str_pad((string) $nextBinNumber, 4, '0', STR_PAD_LEFT);
                        $nextBinNumber++;
                    } while (
                        AnnualTrash::where('bin_code', $binCode)->exists()
                        || FoodAnnualTrashStocks::where('bin_code', $binCode)->exists()
                    );

                    FoodAnnualTrashStocks::create([
                        'bin_code' => $binCode,
                        'bin_type' => 'annual',
                        'org_id_fk' => $orgId,
                        'description' => 'สร้างอัตโนมัติจากการเพิ่มสมาชิก',
                        'status' => 'active',
                    ]);
                    $createdBins++;
                }

                $maxMemberNo++;

                // 3) สร้างถังขยะรายปีผูกกับผู้ใช้
                $annualTrash = AnnualTrash::create([
                    'org_id_fk' => $orgId,
                    'user_id' => $user->id,
                    'bin_code' => $binCode,
                    'bin_type' => $request->user_group_id_fk,
                    'location_description' => $user->address,
                    'status' => 'active',
                    'is_active_for_annual_collection' => true,
                ]);

                // 4) ลงทะเบียนสมาชิก + สร้าง subscription ให้กับถังที่ผูก
                $userService->registerToAnnualTrash($user, [
                    'member_number'    => $maxMemberNo,
                    'user_group_id_fk' => $request->user_group_id_fk,
                    'zone_id'          => $request->zone_id[$userId] ?? $user->zone_id,
                    'subzone_id'       => $user->subzone_id,
                    'waste_bin_id'     => $annualTrash->id,
                ]);
                $addedMembers++;
            }

            DB::commit();
            return redirect()->route('keptkayas.annual-members.index')
                ->with('success', "ลงทะเบียนสมาชิกขยะรายปี {$addedMembers} คน — จับคู่ถังว่าง {$reusedBins} ใบ, สร้างถังใหม่เพิ่ม {$createdBins} ใบ");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    /**
     * หา prefix และเลขรันถัดไปของรหัสถังรายปี (เช่น HS-B0501)
     * อ้างอิงรหัสสูงสุดจากทั้ง foodwaste_bin_stocks และ annual_trashs
     */
    private function nextAnnualBinCodeInfo(int $orgId): array
    {
        $orgCode = (string) (Organization::where('id', $orgId)->value('org_code') ?: 'ORG');
        $prefix = $orgCode . '-B';
        $maxNumber = 0;

        $codes = collect()
            ->merge(FoodAnnualTrashStocks::where('org_id_fk', $orgId)->where('bin_code', 'like', $prefix . '%')->pluck('bin_code'))
            ->merge(AnnualTrash::where('org_id_fk', $orgId)->where('bin_code', 'like', $prefix . '%')->pluck('bin_code'));

        foreach ($codes as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $code, $m)) {
                $maxNumber = max($maxNumber, (int) $m[1]);
            }
        }

        return [$prefix, $maxNumber + 1];
    }

    /**
     * หน้าแก้ไขข้อมูลสมาชิก
     */
    public function edit($id)
    {
        $orgId = getAuthOrgId();
        $member = AnnualTrashMember::where('org_id_fk', $orgId)->with('user')->findOrFail($id);
        $zones = Zone::where('org_id_fk', $orgId)->orWhereNull('org_id_fk')->get();
        $userGroups = KpUserGroup::where('status', 'active')->get();

        return view('annual_trash.members.edit', compact('member', 'zones', 'userGroups'));
    }

    /**
     * อัปเดตข้อมูลสมาชิก
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'user_group_id_fk' => 'required|exists:kp_usergroups,id',
            'zone_id'          => 'nullable|exists:zones,id',
            'status'           => 'required|in:active,inactive',
        ]);

        $orgId = getAuthOrgId();
        $member = AnnualTrashMember::where('org_id_fk', $orgId)->findOrFail($id);

        $member->update([
            'user_group_id_fk' => $request->user_group_id_fk,
            'zone_id'          => $request->zone_id,
            'status'           => $request->status,
        ]);

        return redirect()->route('keptkayas.annual-members.index')
            ->with('success', 'อัปเดตข้อมูลสมาชิกขยะรายปีเรียบร้อยแล้ว');
    }

    /**
     * ลบ/ยกเลิกสมาชิกภาพ
     */
    public function destroy($id)
    {
        $orgId = getAuthOrgId();
        $member = AnnualTrashMember::where('org_id_fk', $orgId)->findOrFail($id);

        $hasPaidSubscriptions = AnnualTrashSubscription::where('org_id_fk', $orgId)
            ->where('user_id', $member->user_id)
            ->where('total_paid_amt', '>', 0)
            ->exists();

        if ($hasPaidSubscriptions) {
            DB::transaction(function () use ($member, $orgId) {
                $member->update(['status' => 'inactive']);
                AnnualTrash::where('org_id_fk', $orgId)
                    ->where('user_id', $member->user_id)
                    ->update(['is_active_for_annual_collection' => false, 'status' => 'inactive']);
            });

            return redirect()->route('keptkayas.annual-members.index')
                ->with('success', 'สมาชิกนี้มีประวัติการชำระเงินแล้ว ระบบจึงเปลี่ยนสถานะเป็นระงับการใช้งาน (Inactive) แทนการลบถาวร');
        }

        DB::transaction(function () use ($member, $orgId) {
            $user = $member->user;

            AnnualTrashSubscription::where('org_id_fk', $orgId)
                ->where('user_id', $member->user_id)
                ->where('total_paid_amt', '<=', 0)
                ->delete();

            AnnualTrash::where('org_id_fk', $orgId)
                ->where('user_id', $member->user_id)
                ->update(['is_active_for_annual_collection' => false, 'status' => 'inactive']);

            $member->delete();

            // ถ้าไม่มีบัญชีขยะรายปีเหลืออยู่อีก ให้ถอน Role ออก
            if ($user && !AnnualTrashMember::where('user_id', $user->id)->exists()) {
                $user->removeRole('Annual Trash User');
            }
        });

        return redirect()->route('keptkayas.annual-members.index')
            ->with('success', 'ลบสมาชิกขยะรายปีเรียบร้อยแล้ว');
    }
}