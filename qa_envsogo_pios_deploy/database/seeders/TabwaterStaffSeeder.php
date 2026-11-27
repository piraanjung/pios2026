<?php

namespace Database\Seeders;

use App\Models\Admin\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class TabwaterStaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 1. เพิ่ม user เข้าตาราง users
     * 2. กำหนด role 'Tabwater Staff'
     * 3. เพิ่มข้อมูลเข้าตาราง staffs
     *
     * @return void
     */
    public function run()
    {
        // ตรวจสอบว่ามี Role 'Tabwater Staff' ในระบบแล้วหรือยัง (ถ้ายังไม่มีให้สร้าง)
        $role = Role::firstOrCreate([
            'name'       => 'Tabwater Staff',
            'guard_name' => 'web',
        ]);

        // รายชื่อเจ้าหน้าที่ประปาที่ต้องการเพิ่ม
        $staffList = [
            [
                'org_id_fk'     => 4,
                'username'      => 'twstaff1',
                'password'      => '123456',
                'prefix'        => 'นาย',
                'firstname'     => 'เจ้าหน้าที่ประปา',
                'lastname'      => 'คนที่ 1',
                'email'         => 'twstaff1@envsogo.com',
                'id_card'       => '1350800000001',
                'phone'         => '0810000001',
                'gender'        => 'm',
                'address'       => '1',
                'zone_id'       => 1,
                'subzone_id'    => 1,
                'tambon_code'   => '350803',
                'district_code' => '3508',
                'province_code' => '35',
            ],
            [
                'org_id_fk'     => 4,
                'username'      => 'twstaff2',
                'password'      => '123456',
                'prefix'        => 'นางสาว',
                'firstname'     => 'เจ้าหน้าที่ประปา',
                'lastname'      => 'คนที่ 2',
                'email'         => 'twstaff2@envsogo.com',
                'id_card'       => '1350800000002',
                'phone'         => '0810000002',
                'gender'        => 'w',
                'address'       => '2',
                'zone_id'       => 1,
                'subzone_id'    => 1,
                'tambon_code'   => '350803',
                'district_code' => '3508',
                'province_code' => '35',
            ],
        ];

        foreach ($staffList as $item) {
            // 1. Add user เข้าตาราง users
            $user = User::withoutGlobalScopes()->updateOrCreate(
                ['username' => $item['username']],
                [
                    'org_id_fk'         => $item['org_id_fk'],
                    'password'          => Hash::make($item['password']),
                    'prefix'            => $item['prefix'],
                    'firstname'         => $item['firstname'],
                    'lastname'          => $item['lastname'],
                    'email'             => $item['email'],
                    'email_verified_at' => now(),
                    'id_card'           => $item['id_card'],
                    'phone'             => $item['phone'],
                    'gender'            => $item['gender'],
                    'address'           => $item['address'],
                    'zone_id'           => $item['zone_id'],
                    'subzone_id'        => $item['subzone_id'],
                    'tambon_code'       => $item['tambon_code'],
                    'district_code'     => $item['district_code'],
                    'province_code'     => $item['province_code'],
                    'status'            => 'active',
                ]
            );

            // 2. Add role 'Tabwater Staff'
            if (!$user->hasRole($role->name)) {
                $user->assignRole($role);
            }

            // 3. Add ข้อมูลเข้าตาราง staffs
            Staff::withoutGlobalScopes()->updateOrCreate(
                [
                    'user_id'   => $user->id,
                    'org_id_fk' => $user->org_id_fk,
                ],
                [
                    'status'  => 'active',
                    'deleted' => '0',
                ]
            );
        }
    }
}
