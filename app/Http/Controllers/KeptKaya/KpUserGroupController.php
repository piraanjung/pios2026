<?php

namespace App\Http\Controllers\KeptKaya;

use App\Http\Controllers\Controller;
use App\Models\Admin\BudgetYear;
use App\Models\AnnualTrash\AnnualTrash;
use App\Models\AnnualTrash\AnnualTrashMember;
use App\Models\AnnualTrash\AnnualTrashPayratePerMonth;
use App\Models\KeptKaya\KpUserGroup;
use App\Models\Keptkaya\KpUserKeptkayaInfos;
use Illuminate\Http\Request;

class KpUserGroupController extends Controller
{
    public function index()
    {
        $usergroups = kpUserGroup::where([
            'status' => 'active',
            'deleted' => '0'
        ])->get();

        return view("keptkayas.kp_usergroup.index", compact("usergroups"));
    }
    public function create()
    {
        $budgetyear = BudgetYear::where('status', 'active')->get(['id', 'budgetyear_name']);
        return view("keptkayas.kp_usergroup.create", compact('budgetyear'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                "usergroup_name" => "required",
            ],
            [
                "required" => "ใส่ข้อมูล",
            ],
        );
        KpUserGroup::create([
            'usergroup_name' => $request->get('usergroup_name'),
            'status' => 'active',
            'deleted' => '0',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        return redirect()->route("keptkayas.kp_usergroup.index")->with("success", "บันทึกข้อมูลเรียบร้อยแล้ว");
    }


    public function edit(KpUserGroup $kp_usergroup)
    {
        return view("keptkayas.kp_usergroup.edit", compact("kp_usergroup"));
    }

    public function update(Request $request, KpUserGroup $kp_usergroup)
    {
        $validated = $request->validate(
            [
                "usergroup_name" => "required",
                "id" => "required"
            ],
            [
                "required" => "ใส่ข้อมูล",
            ]
        );

        KpUserGroup::where('id', $kp_usergroup->id)->update([
            'usergroup_name' => $request->get('usergroup_name'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        return redirect()->route("keptkayas.kp_usergroup.index")->with("success", "บันทึกการแก้ไขแล้ว");
    }
    public function destroy(KpUserGroup $kp_usergroup)
    {
        $usedInMembers = AnnualTrashMember::where('user_group_id_fk', $kp_usergroup->id)->exists();
        $usedInRates = AnnualTrashPayratePerMonth::where('kp_usergroup_idfk', $kp_usergroup->id)->where('deleted', 0)->exists();
        $usedInBins = AnnualTrash::where('bin_type', $kp_usergroup->id)->exists();

        if ($usedInMembers || $usedInRates || $usedInBins) {
            return redirect()->route("keptkayas.kp_usergroup.index")
                ->with("error", "กลุ่มผู้ใช้งานนี้มีการใช้งานอยู่ในระบบแล้ว ไม่สามารถลบได้");
        }

        $kp_usergroup->update([
            'deleted' => '1',
            'status' => 'inactive',
        ]);

        return redirect()->route("keptkayas.kp_usergroup.index")
            ->with("success", "ลบกลุ่มผู้ใช้งานเรียบร้อยแล้ว");
    }
    public function infos($id)
    {
        return KpUserGroup::find($id);
    }
}
