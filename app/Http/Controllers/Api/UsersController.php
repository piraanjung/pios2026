<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\FunctionsController;
use App\Http\Controllers\Api\ZoneController;
use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\Admin\Staff;
use App\Models\KeptKaya\KpTbankItems;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\InvoicePeriod;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\UndertakerSubzone;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpParser\Node\Expr\AssignOp\Concat;

class UsersController extends Controller
{
    // public function __construct()
    // {
    //     Config::set('database.default', 'envsogo_hs1');
    // }
    public function index()
    {
        return  $active_users = $this->usersInfos('all');
    }
    public function users()
    {
        $users = DB::table('user')->get(['firstname', 'lastname']);
        $userArray = [];
        foreach ($users as $user) {
            array_push($userArray, $user->firstname . ' ' . $user->lastname);
        }
        return response()->json($userArray);
    }

    public function user($user_id)
    {
        $user = User::where('id', $user_id)
            ->with('usermeterinfos', 'usermeterinfos.invoice', 'usermeterinfos.invoice.invoice_period')
            ->get();
        $session_id = User::where('id', $user_id)->get('remember_token');
        $user['session_id'] = $session_id[0]->remember_token;
        $fn = new FunctionsController;
        foreach ($user[0]->usermeterinfos[0]->invoice as $u) {
            $date = explode(" ", $u->updated_at);
            $u->updated_at_th = date_format(date_create($date[0]), 'd-m-Y'); //$fn->engDateToThaiDateFormat($date[0]);
        }
        return response()->json($user);
    }

    public function findByUserId($userId)
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'ไม่พบรหัสสมาชิกนี้'], 404);
        }

        return response()->json([
            'user_id' => $user->id,
            'name' => $user->firstname . " " . $user->lastname,
            'phone' => $user->phone
        ], 200);
    }

    public function findByPhone($phone)
    {
        // ทำความสะอาดเบอร์ (ลบขีดออกถ้ามี)
        $cleanPhone = str_replace('-', '', $phone);
        $user = User::on('envsogo_main')->where('phone', $cleanPhone)->first();

        if (!$user) {
            return response()->json(['message' => 'ไม่พบเบอร์โทรศัพท์นี้'], 404);
        }

        return response()->json([
            'user_id' => $user->id,
            'name' => $user->firstname . " " . $user->lastname,
            'phone' => $user->phone
        ], 200);
    }


    public function findUserByUserId($userId)
    {
        $user = User::find($userId);
        return response()->json($user);
    }

    public function by_zone($subzone_id)
    {
        $users = $this->usersInfos($subzone_id);
        return response()->json($users);
    }
    public function report_by_subzone($subzone_id)
    {
        $users = $this->usersInfos($subzone_id);
        return response()->json($users);
    }
    public function findsearchselected($val)
    {
        // return $val;
        $userSql = DB::table('user_profile as uf')
            ->join('user_meter_infos as umf', 'umf.user_id', '=', 'uf.user_id')
            ->join('zone', 'zone.id', '=', 'uf.zone_id');

        if (preg_match('/(หมู่)/', $val)) {
            // ถ้าค้นหาจากบ้านเลขที่
            $addressArray = \explode('หมู่', $val);
            $userSql = $userSql->where('uf.zone_id', '=', trim($addressArray['1']))
                ->where('uf.address', '=', trim($addressArray['0']));
        } elseif (preg_match('/[HhSs]+[0-9]/', $val)) {
            $userSql = $userSql->where('meternumber', '=', trim($val));
        } else if (preg_match('/^[ก-ฮ]/', $val)) {
            $userSql = $userSql->where('name', '=', $val);
        }
        $user = $userSql->get(['uf.user_id']);

        return response()->json($user);
    }

    public function check_line_id($line_id)
    {
        $user = User::where('line_id', $line_id)
            ->with([
                'userMeterInfos' => function ($query) {
                    return $query->get(['meternumber', 'user_id']);
                },
                'zone',
                'subzone'
            ])
            ->get(['user_id', 'name', 'zone_id', 'subzone_id', 'address']);

        if (collect($user)->isEmpty()) {
            return 0;
        }
        return \response()->json($user);
    }

    public function update_line_id($user_id, $line_id)
    {
        $userSql = User::where('id', $user_id);
        $userSql->update([
            'line_id' => $line_id,
        ]);
        return \response()->json($userSql->get());
    }

    public function users_by_subzone($user_cat_id, $twman_id)
    {
        //หา subzone ที่รับผิดชอบโดย twman_id
        $twman = User::where('id', $twman_id)->with(['undertaker_subzone'])->first();
        $users = UndertakerSubzone::where('subzone_id', $twman->undertaker_subzone[0]->subzone_id)
            ->with([
                'user_meter_infos',
                'user_meter_infos.user.user_profile',
                'user_meter_infos.tabwatermeter',
                'user.user_profile'
            ])->first();

        foreach ($users->user_meter_infos as $invoice) {
            $invoice->invoice = TwInvoice::where('user_id', $invoice->user_id)
                ->where('status', 'init')
                ->with(['invoice_period'])
                ->first();
        }
        //เพิ่มรายการโซนกับsubzone ไปด้วย
        $zoneApi = new ZoneController();
        $users['zone_and_subzone'] = json_decode($zoneApi->getZoneAndSubzone()->getContent());
        return \response()->json($users);
    }
    public function usersbycategory($userCategory)
    {
        $users = User::where('users.user_cat_id', $userCategory)
            ->leftJoin('user_profile', 'users.id', '=', 'user_profile.user_id')
            ->get();
        $aa = "<option>เลือก...</option>";
        foreach ($users as $user) {
            $aa .= "<option value='" . $user->id . "'>" . $user->name . " " . $user->lastname . "</option>";
        }
        return response()->json($aa);
    }

    public function store(Request $request)
    {

        return response()->json($request);
    }

    private function getStaffActiveProfiles(int $userId)
    {
        return Staff::where('user_id', $userId)
            ->where('deleted', '0')
            ->with('organization:id,org_name,org_logo_img')
            ->get();
    }

    private function buildStaffAuthPayload(User $user): ?User
    {
        $staffRecords = $this->getStaffActiveProfiles((int) $user->id);
        if ($staffRecords->isEmpty()) {
            return null;
        }

        $user->remember_token = base64_encode(Str::random(40));
        $user->updated_at = now();
        $user->save();

        $user->logged = true;
        $user->staff_profiles = $staffRecords;
        $user->token = $user->remember_token;
        $user->has_staff_pin = !empty($user->staff_pin);

        return $user;
    }

    public function staff_login_core(Request $request)
    {
        $username = $request->input('username', '');
        $passwords = $request->input('passwords', '');

        if (empty($username) || empty($passwords)) {
            return response()->json(['code' => 400, 'message' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'], 400);
        }

        $user = User::on('envsogo_main')->where('username', $username)->first();

        if (!$user || !Hash::check($passwords, $user->password)) {
            return response()->json(['code' => 401, 'message' => 'ชื่อผู้ใช้ หรือ รหัสผ่าน ไม่ถูกต้อง'], 401);
        }

        RateLimiter::clear('staff_pin_login:' . $user->id);

        $payload = $this->buildStaffAuthPayload($user);
        if (!$payload) {
            return response()->json(['code' => 403, 'message' => 'ผู้ใช้งานนี้ไม่มีสิทธิ์เป็นเจ้าหน้าที่ (Staff)'], 403);
        }

        return response()->json([
            'code' => 200,
            'message' => 'เข้าสู่ระบบสำเร็จ',
            'data' => $payload
        ], 200);
    }

    public function staff_set_pin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer',
            'pin' => ['required', 'regex:/^\d{6}$/'],
            'pin_confirmation' => 'required|same:pin',
        ], [
            'pin.required' => 'กรุณากรอกรหัส PIN 6 หลัก',
            'pin.regex' => 'รหัส PIN ต้องเป็นตัวเลข 6 หลักเท่านั้น',
            'pin_confirmation.same' => 'การยืนยันรหัส PIN ไม่ตรงกัน',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $token = $request->header('X-Staff-Token')
            ?: ($request->bearerToken() ?: $request->input('remember_token'));
        $userId = $request->input('user_id');

        if (empty($token)) {
            return response()->json(['code' => 401, 'message' => 'กรุณาเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่านก่อนตั้ง PIN'], 401);
        }

        $user = User::on('envsogo_main')
            ->where('remember_token', $token)
            ->when($userId, fn ($q) => $q->where('id', (int) $userId))
            ->first();

        if (!$user) {
            return response()->json(['code' => 401, 'message' => 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่'], 401);
        }

        if ($this->getStaffActiveProfiles((int) $user->id)->isEmpty()) {
            return response()->json(['code' => 403, 'message' => 'ผู้ใช้งานนี้ไม่มีสิทธิ์เป็นเจ้าหน้าที่ (Staff)'], 403);
        }

        $user->staff_pin = Hash::make($request->input('pin'));
        $user->staff_pin_updated_at = now();
        $user->save();

        RateLimiter::clear('staff_pin_login:' . $user->id);

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'ตั้งค่ารหัส PIN 6 หลักเรียบร้อยแล้ว',
            'data' => [
                'has_staff_pin' => true,
            ],
        ], 200);
    }

    public function staff_login_pin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer',
            'username' => 'nullable|string',
            'pin' => ['required', 'regex:/^\d{6}$/'],
        ], [
            'pin.required' => 'กรุณากรอกรหัส PIN 6 หลัก',
            'pin.regex' => 'รหัส PIN ต้องเป็นตัวเลข 6 หลัก',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $userId = $request->input('user_id');
        $username = trim((string) $request->input('username', ''));

        $user = null;
        if ($userId) {
            $user = User::on('envsogo_main')->find((int) $userId);
        } elseif ($username !== '') {
            $user = User::on('envsogo_main')->where('username', $username)->first();
        }

        if (!$user || empty($user->staff_pin)) {
            return response()->json([
                'code' => 401,
                'requires_password_login' => true,
                'message' => 'ยังไม่ได้ตั้งค่ารหัส PIN กรุณาเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่าน',
            ], 401);
        }

        $rateKey = 'staff_pin_login:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return response()->json([
                'code' => 429,
                'requires_password_login' => true,
                'message' => "กรอก PIN ผิดเกินกำหนด กรุณารอ {$seconds} วินาที หรือเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่าน",
            ], 429);
        }

        if (!Hash::check($request->input('pin'), $user->staff_pin)) {
            RateLimiter::hit($rateKey, 300);
            $remaining = RateLimiter::remaining($rateKey, 5);
            return response()->json([
                'code' => 401,
                'message' => $remaining > 0
                    ? "รหัส PIN ไม่ถูกต้อง (เหลือโอกาสอีก {$remaining} ครั้ง)"
                    : 'รหัส PIN ไม่ถูกต้องครบจำนวนครั้งที่กำหนด กรุณาเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่าน',
                'requires_password_login' => $remaining <= 0,
            ], 401);
        }

        RateLimiter::clear($rateKey);

        $payload = $this->buildStaffAuthPayload($user);
        if (!$payload) {
            return response()->json(['code' => 403, 'message' => 'ผู้ใช้งานนี้ไม่มีสิทธิ์เป็นเจ้าหน้าที่ (Staff)'], 403);
        }

        return response()->json([
            'code' => 200,
            'message' => 'เข้าสู่ระบบด้วย PIN สำเร็จ',
            'data' => $payload,
        ], 200);
    }



    public function verify_staff_token(Request $request)
    {
        // 1. รับค่า Token ที่ส่งมาจากฝั่ง Client (เช่น ส่งมาทาง Header หรือ Request Body)
        $token = $request->input('remember_token') ?? $request->bearerToken();

        if (!$token) {
            return response()->json([
                'status' => 'error',
                'message' => 'ไม่พบข้อมูล Token สำหรับตรวจสอบ'
            ], 401);
        }

        // 2. ค้นหา User ในระบบที่มี remember_token นี้ตรงกัน
        $staff = User::where('remember_token', $token)->first();

        // 3. ตรวจสอบว่าพบผู้ใช้งานหรือไม่ และมีสิทธิ์เป็นเจ้าหน้าที่ (Staff) หรือไม่
        if (!$staff) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token ไม่ถูกต้องหรือหมดอายุ'
            ], 401);
        }

        // 3.1 ตรวจสอบว่า Token ข้ามวันหรือหมดอายุตามเวลา Session Lifetime หรือไม่
        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $isExpiredByDate = !$staff->updated_at || !$staff->updated_at->isToday();
        $isExpiredByIdle = !$staff->updated_at || ($staff->updated_at->diffInMinutes(now()) > $lifetimeMinutes);

        if ($isExpiredByDate || $isExpiredByIdle) {
            $staff->remember_token = null;
            $staff->save();

            return response()->json([
                'status' => 'error',
                'message' => 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่'
            ], 401);
        }

        $staff->touch();

        // 4. ส่งข้อมูลยืนยันกลับไปว่าผ่าน
        return response()->json([
            'status' => 'success',
            'message' => 'ยืนยันตัวตนสำเร็จ',
            'data' => [
                'id' => $staff->id,
                'name' => $staff->name ?? $staff->username,
                'has_staff_pin' => !empty($staff->staff_pin),
                'valid' => true
            ],
            'code' => 200
        ], 200);
    }

    public function staff_logout(Request $request)
    {
        $userId = $request->input('user_id');
        $token = $request->input('remember_token') ?? $request->bearerToken();

        if ($userId && $token) {
            User::on('envsogo_main')
                ->where('id', $userId)
                ->where('remember_token', $token)
                ->update(['remember_token' => null]);
        } elseif ($token) {
            User::on('envsogo_main')
                ->where('remember_token', $token)
                ->update(['remember_token' => null]);
        } elseif ($userId) {
            User::on('envsogo_main')
                ->where('id', $userId)
                ->update(['remember_token' => null]);
        }

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'ออกจากระบบสำเร็จ'
        ], 200);
    }


    public function staff_authen(Request $request)
    {
        $code = 200;
        $result = [];
        $username = ($request->has('username') ? $request->username : 0);
        $passwords = ($request->has('passwords') ? $request->passwords : 0);

        if ($username == '' || $username == '0' || $passwords == '' || $passwords == '0') {
            $result = ['message' => 'ไม่พบผู้ใช้งาน'];
            $code = 204;
        } else {
            $user = User::where('username', $username)->first();
            if ($user && Hash::check($passwords, $user->password)) {

                $user->remember_token = base64_encode(Str::random(40));
                $user->save();
                $user->logged = true;
                // 2. ถ้าอยากรู้ว่า User มี Role อะไร หรืออยากส่งชื่อ Role กลับไปให้แอปฝั่ง Capacitor
                // Spatie มีฟังก์ชัน getRoleNames() ให้ใช้ได้เลยครับ
                $user->role_names = $user->getRoleNames(); // จะได้เป็น Array เช่น ["Staff", "Admin"]

                if ($user->hasRole('Recycle Bank Staff')) {
                    $user->org_member = User::where('org_id_fk', $user->org_id_fk)
                        ->with([
                            'wastePreference' => function ($q) {
                                $q->select('id', 'user_id', 'address');
                            },
                            'wastePreference.kpBankAccount' => function ($q) {
                                $q->select('id', 'user_id', 'account_no');
                            }
                        ])
                        ->whereHas('wastePreference.kpBankAccount') // 🎯 กรองเฉพาะคนที่มีบัญชี
                        ->get(['firstname', 'lastname', 'id', 'address', 'zone_id', 'subzone_id', 'phone', 'remember_token']);
                    $user->items = KpTbankItems::where('org_id_fk', $user->org_id_fk)->get();
                    $user->org = Organization::getOrgName($user->org_id_fk);
                    return response()->json(['data' => $user, 'code' => 200]);
                }
            } else {
            }
        }

        return response()->json(['data' => $result, 'code' => $code]);
    }

    public function authen(Request $request)
    {
        // $jsonString = $request->getContent();
        // $data = json_decode($jsonString, true); // true เพื่อให้ได้เป็น Associative Array

        // เข้าถึงข้อมูลได้เหมือน PHP Array
        // $username = $data['username'];
        // $passwords = $data['password'];
        // $user_cate_id = $data['user_cate_id'];
        $code = 200;
        $username = ($request->has('username') ? $request->username : 0);
        $passwords = ($request->has('passwords') ? $request->passwords : 0);
        $user_cate_id = ($request->has('user_cate_id') ? $request->user_cate_id : 0);

        if ($username == '' || $username == '0' || $passwords == '' || $passwords == '0') {
            $result = ['message' => 'ไม่พบผู้ใช้งาน'];
            $code = 204;
        } else {
            if ($user_cate_id == 5) {
                //เจ้าหน้าที่บันทึกมิเตอร์

                $result = User::where('username', $username)
                    ->with([
                        'undertaker_subzone.subzone' => function ($q) {
                            return $q->select('id', 'subzone_name', 'zone_id');
                        },
                        'undertaker_subzone.subzone.zone' => function ($q) {
                            return $q->select('id', 'zone_name');
                        }
                    ])
                    ->get(['id', 'username', 'prefix', 'firstname', 'lastname', 'subzone_id', 'zone_id', 'password']);

                foreach ($result[0]->undertaker_subzone as $key => $subzone) {
                    $subzone->members                = $this->users_subzone_count($subzone->subzone_id);
                    $subzone->members_status_init    = $this->usermeter_info_get_invoice_status_count($subzone->subzone_id, 'init');
                    $subzone->members_status_invoice = $this->usermeter_info_get_invoice_status_count($subzone->subzone_id, 'invoice');
                    $subzone->members_status_paid    = $this->usermeter_info_get_invoice_status_count($subzone->subzone_id, 'paid');
                }

                $result[0]->inv_period = InvoicePeriod::where('status', 'active')->get(['id', 'inv_p_name']);
            } else {
                $result = User::where('username', $username)
                    ->with(
                        'undertaker_subzone',
                        'undertaker_subzone.subzone',
                    )
                    ->first();
            }

            if (collect($result)->isNotEmpty()) {
                $result = $this->verifyhasPassword($passwords, $result[0]);
            } else {
                $code = 204;
            }
        } //else
        return response()->json(['data' => $result, 'code' => $code]);
    }

    private function verifyhasPassword($plainPassword, $result)
    {
        $hasPassword = (isset($result->password) ? $result->password : 0);
        if (collect($result)->isNotEmpty() && Hash::check($plainPassword, $hasPassword)) {

            $result['logged'] = true;
            $result['rows'] = 1;

            $result['remember_token'] = base64_encode(Str::random(40));
            $this->updateApiToken($result->id, $result->remember_token);
        } else {
            $result = array();
            $result['rows'] = 0;
            $result['logged'] = false;
        }

        return $result;
    }

    public function search($val, $type = '')
    {
        $userArray = [];
        if (intval($val) > 0) {
            // if (preg_match('/^[0-9][\D]/', $val)) {
            //ค้นหาโดยบ้านเลขที่
            $userfilter = $this->searchQueryForAddresAndName($val, 'address', $type, 'aa');
            foreach ($userfilter as $user) {
                array_push($userArray, ' เลขที่ ' . $user->address . ' ' . $user->zone_name . ' - ' . $user->name . ' - ' . $user->meternumber);
            }
        } elseif (preg_match('/[HhSs]+[--0-9]/', $val) || preg_match('/[HhSs]+[0-9]/', $val)) {
            //หาว่ามี "-" หรือไม่ถ้ามีให้ replace ด้วย ""
            if (strpos($val, "-") >= 0) {
                $val = str_replace("-", "", $val);
            }

            $userfilter = DB::table('user_meter_infos as umf')
                ->join('invoice as iv', 'umf.user_id', '=', 'iv.user_id')
                ->join('zone as z', 'umf.undertake_zone_id', '=', 'z.id')
                ->join('user_profile as uf', 'uf.user_id', '=', 'umf.user_id')
                ->where('umf.meternumber', 'like', $val . '%');
            if ($type == '') {
                //ถ้าเป็นการค้นหาจาก การจ่ายบิล payment->index
                $userfilter = $userfilter->whereIn('iv.status', ['invoice', 'owe']);
            } elseif ($type == 'search_history') {
                $userfilter = $userfilter->where('iv.receipt_id', "<>", 0);
            }
            $userfilter = $userfilter->select('uf.name', 'umf.meternumber', 'uf.address', 'z.zone_name')
                ->groupBy('umf.meternumber')
                ->get();
            foreach ($userfilter as $user) {
                // array_push($userArray, $user->meternumber);
                array_push($userArray, $user->name . ' - ' . ' เลขที่ ' . $user->address . ' ' . $user->zone_name . ' - ' . $user->meternumber);
            }
        } else if (preg_match('/^[ก-ฮ]/', $val)) {
            //ค้นหาจากรายชื่อ
            $userfilter = $this->searchQueryForAddresAndName($val, 'name', $type, 'aa');

            foreach ($userfilter as $user) {
                array_push($userArray, $user->name . ' - ' . ' เลขที่ ' . $user->address . ' ' . $user->zone_name . ' - ' . $user->meternumber);
            }
        } else if ($val == "all") {
            $userfilter = $this->searchQueryForAddresAndName($val, 'all', $type, 'aa');
            foreach ($userfilter as $user) {
                array_push($userArray, $user->name . ' - ' . ' เลขที่ ' . $user->address . ' ' . $user->zone_name . ' - ' . $user->meternumber);
            }
        }
        //หา ข้อมูล user

        return response()->json($userArray);
    }
    public function search2(REQUEST $request)
    {

        $val = $request->get('name');
        $type = $request->get('type');
        $val_lenght = $request->get('name_length');
        $userArray = [];
        if (intval($request->get('name')) > 0 && strpos($val, 'HS') == 0) {
            //ค้นหาโดยบ้านเลขที่
            $userfilter = $this->searchQueryForAddresAndName($val, 'address', $type, $val_lenght);
            $userArray = collect($userfilter)->pluck('aa');
        } elseif (preg_match('/[HhSs]+[0-9]/', $val)) {
            $userfilter = DB::table('user_meter_infos as umf')
                ->join('zone as z', 'umf.undertake_zone_id', '=', 'z.id')
                ->join('user_profile as uf', 'uf.user_id', '=', 'umf.user_id')
                ->join('invoice as inv', 'inv.user_id', '=', 'umf.user_id')
                ->where('umf.meternumber', 'like', $val . '%');
            $userfilter = $userfilter->select(
                DB::RAW('CONCAT(uf.address," ", z.zone_name, " - ",uf.name," - ",umf.meternumber) as aa')
            )
                ->orwhere('status', '=', 'invoice')
                ->orwhere('status', '=', 'owe')
                ->groupBy('umf.meternumber')
                ->get();
            $userArray = collect($userfilter)->pluck('aa');
        } else if (preg_match('/^[ก-ฮ]/', $val)) {
            //ค้นหาจากรายชื่อ
            $userArray = collect($this->searchQueryForAddresAndName($val, 'name', $type, $val_lenght))->pluck('aa');
        } else if ($val == "all") {
            $userfilter = $this->searchQueryForAddresAndName($val, 'all', $type, $val_lenght);
            $userArray = collect($userfilter)->pluck('aa');
        }
        return response()->json($userArray);
    }

    private function searchQueryForAddresAndName($val, $seachby, $type, $val_lenght)
    {
        $userfilter = DB::table('user_profile as uf')
            ->join('user_meter_infos as umf', 'umf.user_id', '=', 'uf.user_id')
            ->join('zone as z', 'uf.zone_id', '=', 'z.id');

        if ($seachby == 'address') {
            $userfilter = $userfilter->where('uf.address', 'like', $val . '%')
                ->select(
                    DB::RAW('CONCAT(uf.address," ", z.zone_name, " - ",uf.name," - ",umf.meternumber, " ", umf.comment) as aa')
                );
        } else if ($seachby == 'name') {
            //type == name
            $userfilter = $userfilter->where('uf.name', 'like', '%' . $val . '%')
                ->select(
                    DB::RAW('CONCAT(uf.name," ", uf.address, " - ",z.zone_name," - ",umf.meternumber, " ", umf.comment) as aa')

                );
        } else if ($seachby == 'all') {
            //type == name
            $userfilter = $userfilter->select(
                DB::RAW('CONCAT(uf.address," ", z.zone_name, " - ",uf.name," - ",umf.meternumber, " ", umf.comment) as aa')
            );
        }
        //ถ้าเป็นการชำระค่าน้ำ
        if ($type == '') {
            return $userfilter
                // ->whereIn('iv.status', ['invoice', 'owe'])
                ->groupBy('umf.meternumber')->get();
        } else {
            //ถ้าเป็นการค้าหาประวัติการชำระ
            return $userfilter->groupBy('umf.meternumber')
                ->orderBy('uf.address', 'asc')
                ->get();
        }
    }
    private function updateApiToken($id, $token)
    {
        $result = User::find($id);
        $result->remember_token = $token;
        $result->save();
    }

    private function usersInfos($subzone_id = "all")
    {
        $active_users = DB::table('user_meter_infos as umf')
            ->join('users as u', 'u.id', '=', 'umf.user_id')
            ->join('zones', 'zones.id', '=', 'u.zone_id')
            ->where('umf.status', '=', 'active')
            ->orWhere('umf.status', '=', 'inactive')
            ->select(
                'umf.meternumber',
                'umf.meter_id',
                'umf.factory_no',
                'umf.submeter_name',
                'umf.meter_address',
                'umf.user_id',
                'u.prefix',
                'u.firstname',
                'u.lastname',
                'umf.acceptance_date',
                'u.address',
                'u.created_at',
                'zones.zone_name',
            );
        if ($subzone_id != 'all') {
            $active_users = $active_users->where('u.subzone_id', '=', $subzone_id);
        }
        $active_users = $active_users->orderBy('umf.user_id', 'asc')->get();

        $arr = [];
        foreach ($active_users as $key => $user) {
            $arr[] = [
                'meternumber'       => $user->meternumber,
                'user_id'           => $user->user_id,
                'factory_no'        => $user->factory_no,
                'fullname'          => $user->prefix . "" . $user->firstname . " " . $user->lastname,
                'acceptance_date'   => $user->acceptance_date,
                'submeter_name'     => $user->submeter_name == "" ? "-" : $user->submeter_name,
                'address'           => $user->meter_address,
                'zone_name'         => $user->zone_name,
                'showLink'          => '<div class="dropstart float-lg-end ms-auto pe-0">
                                            <a href="javascript:;" class="cursor-pointer" id="dropdownTable' . $user->meter_id . '" data-bs-toggle="dropdown" aria-expanded="true">
                                            <i class="fa fa-ellipsis-h text-secondary" aria-hidden="true"></i>
                                            </a>
                                            <ul class="dropdown-menu px-2 py-3 ms-sm-n4 ms-n5 " aria-labelledby="dropdownTable' . $user->meter_id . '"  data-popper-placement="left-start">
                                                <li><a class="dropdown-item border-radius-md" href="/admin/users/' . $user->meter_id . '/edit/addmeter">เพิ่มมิเตอร์ใหม่</a></li>
                                                <li><a class="dropdown-item border-radius-md" href="/admin/users/' . $user->meter_id . '/edit">แก้ไขข้อมูล</a></li>
                                                <li>

                                                <a class="dropdown-item border-radius-md destroy" href="/admin/users/' . $user->user_id . '/destroy">ยกเลิกการใช้งาน</a>
                                                </li>
                                            </ul>
                                            </div>
                                            '

            ];
        }
        return $arr;
    }
    public function set_session_id($user_id, $session_id)
    {
        User::where('id', $user_id)->update([
            'remember_token' => $session_id,
        ]);
    }

    public function users_subzone_count($subzone_id = null)
    {
        return TwMeterInfos::where('status', 'active')
            ->where('undertake_subzone_id', $subzone_id)->count();
    }

    public function usermeter_info_get_invoice_status_count($subzone_id, $status)
    {
        $curr_inv_period = InvoicePeriod::where('status', 'active')->get('id')->first();
        $curr_inv_period_id = $curr_inv_period->id;
        $res = TwMeterInfos::where('undertake_subzone_id', $subzone_id)
            ->with(['invoice' => function ($query) use ($status, $curr_inv_period_id) {
                return $query->select('meter_id_fk')->where('status', $status)->where('inv_period_id_fk', $curr_inv_period_id);
            }])
            ->where('status', 'active')->get(['id', 'status']);
        return collect($res)->filter(function ($item) {
            return collect($item->invoice)->isNotEmpty();
        })->count();
    }
}
