<?php

namespace App\Http\Controllers\Kiosk; // 👈 เปลี่ยน Namespace เป็น Kiosk

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\KeptKaya\KpPurchaseTransaction;
use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use App\Models\KeptKaya\KpTbankUnits;
use App\Models\KeptKaya\KpUserWastePreference;
use App\Models\Kiosk;
use App\Models\KioskMatch;
use App\Models\KioskSensor;
use App\Services\KioskPricingService;
use App\Services\RecycleWalletService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KioskController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('filter', 'all');

        $kiosks = Kiosk::withoutGlobalScopes()
            ->when(Auth::user()?->org_id_fk && !Auth::user()->hasRole('Super Admin'), function ($q) {
                $q->where('org_id_fk', Auth::user()->org_id_fk);
            })
            ->with(['sensors', 'organization'])
            ->orderBy('id', 'asc')
            ->get();

        if ($statusFilter === 'issues') {
            $kiosks = $kiosks->filter(function ($k) {
                return in_array($k->status, ['maintenance', 'offline'], true)
                    || $k->sensors->whereIn('status', ['error', 'warning', 'offline'])->isNotEmpty();
            })->values();
        } elseif ($statusFilter === 'ready') {
            $kiosks = $kiosks->filter(fn ($k) => in_array($k->status, ['active', 'idle'], true) && $k->sensors->whereIn('status', ['error', 'offline'])->isEmpty())->values();
        }

        $allKiosks = Kiosk::withoutGlobalScopes()
            ->when(Auth::user()?->org_id_fk && !Auth::user()->hasRole('Super Admin'), function ($q) {
                $q->where('org_id_fk', Auth::user()->org_id_fk);
            })
            ->with('sensors')
            ->get();

        $summary = [
            'total' => $allKiosks->count(),
            'ready' => $allKiosks->filter(fn ($k) => in_array($k->status, ['active', 'idle'], true))->count(),
            'maintenance' => $allKiosks->where('status', 'maintenance')->count(),
            'offline' => $allKiosks->where('status', 'offline')->count(),
            'sensor_issues' => $allKiosks->sum(fn ($k) => $k->sensors->whereIn('status', ['error', 'warning', 'offline'])->count()),
        ];

        return view('kiosk.index', compact('kiosks', 'summary', 'statusFilter'));
    }

    public function mapDashboard()
    {
        $user = Auth::user();
        $kiosks = Kiosk::withoutGlobalScopes()
            ->when($user?->org_id_fk && !$user->hasRole('Super Admin'), function ($q) use ($user) {
                $q->where('org_id_fk', $user->org_id_fk);
            })
            ->with('sensors')
            ->get();

        $orgId = $user?->org_id_fk ?: (function_exists('getAuthOrgId') ? getAuthOrgId() : null);
        $org = $orgId
            ? Organization::on('envsogo_main')->with('orgType')->find($orgId)
            : Organization::on('envsogo_main')->with('orgType')->first();

        return view('kiosk.map_dashboard', compact('kiosks', 'org'));
    }

    public function login()
    {
        return view('kiosk.login');
    }

    public function create()
    {
        $orgs = Organization::on('envsogo_main')->with('orgType')->get();
        $userOrgId = Auth::user()?->org_id_fk ?: (function_exists('getAuthOrgId') ? getAuthOrgId() : null);
        $org = ($userOrgId ? Organization::on('envsogo_main')->find($userOrgId) : null)
            ?? $orgs->first();

        return view('kiosk.create', compact('orgs', 'org'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'org_id_fk' => 'required',
            'kiosks' => 'required|array|min:1',
            'kiosks.*.name' => 'required|max:191',
            'kiosks.*.address' => 'nullable|max:191',
            'kiosks.*.lat' => 'required|numeric|between:-90,90',
            'kiosks.*.lng' => 'required|numeric|between:-180,180',
        ]);

        $orgId = $request->org_id_fk;

        foreach ($request->kiosks as $kioskData) {
            $kiosk = Kiosk::withoutGlobalScopes()->create([
                'org_id_fk' => $orgId,
                'name' => trim($kioskData['name']),
                'address' => trim($kioskData['address'] ?? $kioskData['name']),
                'lat' => $kioskData['lat'],
                'lng' => $kioskData['lng'],
                'status' => 'idle',
                'total_waste_count' => 0,
                'max_bottle_capacity' => (int) ($kioskData['max_bottle_capacity'] ?? 500),
            ]);

            KioskSensorController::seedDefaultSensorsForKiosk($kiosk->id);
        }

        return redirect()->route('keptkayas.kiosks.index')->with('success', 'ลงทะเบียนสร้างตู้คีออสก์ใหม่พร้อมรายการเซ็นเซอร์มาตรฐานเรียบร้อยแล้ว');
    }

    public function edit($id)
    {
        $kiosk = Kiosk::withoutGlobalScopes()->with('sensors')->findOrFail($id);
        $orgId = $kiosk->org_id_fk ?: (Auth::user()?->org_id_fk ?: (function_exists('getAuthOrgId') ? getAuthOrgId() : null));
        $org = ($orgId ? Organization::on('envsogo_main')->find($orgId) : null)
            ?? Organization::on('envsogo_main')->first();
        $kioskConfig = $kiosk->resolvedConfig();

        return view('kiosk.edit', compact('kiosk', 'org', 'kioskConfig'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:191',
            'address' => 'nullable|max:191',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'status' => 'nullable|in:idle,active,maintenance,offline',
            'max_bottle_capacity' => 'nullable|integer|min:10',
            'cfg_ws_mode' => 'nullable|in:lan,ap,mdns,custom',
            'cfg_ws_url' => 'nullable|string|max:191',
            'cfg_admin_pin' => 'nullable|string|max:20',
            'cfg_idle_timeout_minutes' => 'nullable|integer|min:1|max:120',
            'cfg_zone_x' => 'nullable|integer|min:0|max:90',
            'cfg_zone_y' => 'nullable|integer|min:0|max:90',
            'cfg_zone_w' => 'nullable|integer|min:10|max:100',
            'cfg_zone_h' => 'nullable|integer|min:10|max:100',
            'cfg_ultrasonic_detect_cm' => 'nullable|numeric|min:1|max:200',
            'cfg_bin_empty_cm' => 'nullable|numeric|min:10|max:300',
            'cfg_bin_full_cm' => 'nullable|numeric|min:1|max:200',
            'cfg_model_main' => 'nullable|url|max:255',
            'cfg_model_secondary' => 'nullable|url|max:255',
            'cfg_model_cap' => 'nullable|url|max:255',
        ]);

        $kiosk = Kiosk::withoutGlobalScopes()->findOrFail($id);
        $currentConfig = $kiosk->resolvedConfig();

        $wsMode = $request->input('cfg_ws_mode', $currentConfig['ws_mode']);
        $wsUrl = trim((string) $request->input('cfg_ws_url', $currentConfig['ws_url']));
        if ($wsMode === 'lan' && $wsUrl === '') $wsUrl = 'ws://192.168.1.50:81';
        elseif ($wsMode === 'ap' && $wsUrl === '') $wsUrl = 'ws://192.168.4.1:81';
        elseif ($wsMode === 'mdns' && $wsUrl === '') $wsUrl = 'ws://kiosk.local:81';

        $newConfig = [
            'ws_mode' => $wsMode,
            'ws_url' => $wsUrl ?: $currentConfig['ws_url'],
            'admin_pin' => trim((string) $request->input('cfg_admin_pin', $currentConfig['admin_pin'])) ?: '123456',
            'zone_ref' => [
                'x' => (int) $request->input('cfg_zone_x', $currentConfig['zone_ref']['x']),
                'y' => (int) $request->input('cfg_zone_y', $currentConfig['zone_ref']['y']),
                'w' => (int) $request->input('cfg_zone_w', $currentConfig['zone_ref']['w']),
                'h' => (int) $request->input('cfg_zone_h', $currentConfig['zone_ref']['h']),
            ],
            'idle_timeout_minutes' => (int) $request->input('cfg_idle_timeout_minutes', $currentConfig['idle_timeout_minutes']),
            'ultrasonic_detect_cm' => (float) $request->input('cfg_ultrasonic_detect_cm', $currentConfig['ultrasonic_detect_cm']),
            'bin_empty_cm' => (float) $request->input('cfg_bin_empty_cm', $currentConfig['bin_empty_cm']),
            'bin_full_cm' => (float) $request->input('cfg_bin_full_cm', $currentConfig['bin_full_cm']),
            'models' => [
                'object_detect' => rtrim(trim((string) $request->input('cfg_model_main', $currentConfig['models']['object_detect'])), '/') . '/',
                'secondary'     => rtrim(trim((string) $request->input('cfg_model_secondary', $currentConfig['models']['secondary'])), '/') . '/',
                'cap_detect'    => rtrim(trim((string) $request->input('cfg_model_cap', $currentConfig['models']['cap_detect'])), '/') . '/',
            ],
            'config_version' => time(),
        ];

        $kiosk->update([
            'name' => $request->name,
            'address' => $request->address ?? $kiosk->address,
            'lat' => $request->lat,
            'lng' => $request->lng,
            'status' => $request->status ?? $kiosk->status,
            'max_bottle_capacity' => $request->filled('max_bottle_capacity') ? (int) $request->max_bottle_capacity : ($kiosk->max_bottle_capacity ?? 500),
            'config' => $newConfig,
        ]);

        return redirect()->route('keptkayas.kiosks.index')->with('success', 'อัปเดตข้อมูล พิกัด และการตั้งค่าออนไลน์ของตู้ Kiosk เรียบร้อยแล้ว');
    }

    public function destroy($id)
    {
        $kiosk = Kiosk::withoutGlobalScopes()->findOrFail($id);
        $kiosk->delete();
        return redirect()->route('keptkayas.kiosks.index')->with('success', 'ลบตู้เรียบร้อย');
    }

    public function userMatchKiosk(Request $request)
    {
        $kiosk = Kiosk::find($request->kiosk_id);
        $timeLimit = now()->subSeconds(30); // ยอมรับความล่าช้าได้ 30 วินาที

        // เช็ค NodeMCU
        $mcuReady = ($kiosk->mcu_last_heartbeat > $timeLimit && $kiosk->mcu_status == 'ok');
        // เช็ค ESP32-CAM
        $camReady = ($kiosk->cam_last_heartbeat > $timeLimit && $kiosk->cam_status == 'ok');

        if (!$mcuReady || !$camReady) {
            $errorMsg = !$mcuReady ? "ระบบเซนเซอร์ไม่พร้อม " : "";
            $errorMsg .= !$camReady ? "ระบบกล้องไม่พร้อม" : "";

            return response()->json([
                'status' => 'error',
                'message' => 'ตู้ไม่พร้อมใช้งาน: ' . $errorMsg
            ], 503);
        }

        // ถ้าผ่านทั้งคู่ค่อยอนุญาตให้ Match
        // ... logic matching ...
    }

    public function monitor()
    {
        // หาว่า User คนนี้ กำลังเชื่อมต่อกับตู้ไหนอยู่?
        // ใช้ withoutGlobalScopes เพื่อความชัวร์ เผื่อติดเรื่อง Org ID
        $kiosk = Kiosk::withoutGlobalScopes()->where('current_user_id', Auth::id())->first();

        // ถ้าไม่เจอตู้ที่เชื่อมต่อ (เช่น กดเข้ามาเองผ่าน URL) ให้เด้งกลับไปหน้าสแกน
        if (!$kiosk) {
            return redirect()->route('keptkayas.kiosks.noscreen.login')->with('error', 'กรุณาสแกน QR Code ก่อนใช้งาน');
        }

        return view('kiosk.monitor', compact('kiosk'));
    }

    // ฟังก์ชันสำหรับกดยกเลิกการใช้งาน (Disconnect)
    public function disconnect(Request $request)
    {
        $kiosk = Kiosk::withoutGlobalScopes()
            ->where('current_user_id', Auth::id())
            ->first();

        if ($kiosk) {
            // ใช้ Query Builder เพื่อ Update ข้าม Scope เหมือนเดิม
            Kiosk::where('id', $kiosk->id)->update([
                'status' => 'idle',      // หรือ status อื่นที่ต้องการหลังเลิกใช้
                'current_user_id' => null, // เคลียร์คนใช้งาน
                'last_online_at' => now()
            ]);
        }

        return redirect()->route('kiosk.scan');
    }
    public function storeTransaction(Request $request, KioskPricingService $pricing, RecycleWalletService $walletService)
    {
        $request->validate([
            'kioskId' => 'required',
            'inventory' => 'required|array',
        ]);

        $kioskId = $request->kioskId;
        $inventory = $request->inventory;
        $user = Auth::user();
        $kiosk = Kiosk::withoutGlobalScopes()->find($kioskId);
        if (!$kiosk) return response()->json(['status' => 'error', 'message' => 'Kiosk not found'], 404);

        $orgId = (int) ($kiosk->org_id_fk ?: ($user?->org_id_fk ?: 1));
        $rewardMode = $pricing->getRewardMode($orgId);

        $itemMapping = [
            'ขวดพลาสติก/PET0250' => 1,
            'กระป๋อง/CAN001'    => 2,
            'ขวดแก้ว/OT0001'    => 3,
        ];

        return DB::transaction(function () use ($kiosk, $user, $inventory, $itemMapping, $orgId, $rewardMode, $pricing, $walletService) {
            $detailsData = [];
            $grandTotalAmount = 0.0;
            $grandTotalPoints = 0.0;
            $grandTotalWeight = 0.0;
            $grandTotalCarbon = 0.0;

            foreach ($inventory as $label => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0 || !isset($itemMapping[$label])) continue;

                $itemId = $itemMapping[$label];
                $resolved = $pricing->resolveBottlePricing($orgId, null, $itemId, null);

                $subTotalAmount = round($resolved['unit_price'] * $qty, 2);
                $subTotalPoints = round($resolved['unit_points'] * $qty, 2);
                $subTotalCarbon = round($resolved['ef_value'] * $qty, 4);

                $grandTotalAmount += $subTotalAmount;
                $grandTotalPoints += $subTotalPoints;
                $grandTotalWeight += ($qty * 0.02);
                $grandTotalCarbon += $subTotalCarbon;

                $detailsData[] = [
                    'org_id_fk'                    => $orgId,
                    'kp_recycle_item_id'           => $itemId,
                    'kp_units_idfk'                => $resolved['unit_id'] ?? 2,
                    'kp_tbank_items_pricepoint_id' => $resolved['pricepoint_id'],
                    'amount_in_units'              => $qty,
                    'price_per_unit'               => $resolved['unit_price'],
                    'amount'                       => $subTotalAmount,
                    'points'                       => $subTotalPoints,
                    'carbon_saved'                 => $subTotalCarbon,
                    'comment'                      => "Auto-detected by AI Kiosk ({$rewardMode})",
                    'created_at'                   => now(),
                    'updated_at'                   => now(),
                ];
            }

            if (empty($detailsData)) {
                return response()->json(['status' => 'error', 'message' => 'No valid items found'], 400);
            }

            $transNo = 'TRX-' . Carbon::now()->format('YmdHis') . '-' . rand(100, 999);

            $transaction = KpPurchaseTransaction::create([
                'org_id_fk'          => $orgId,
                'kp_u_trans_no'      => $transNo,
                'user_id'            => $user->id,
                'kiosk_id_fk'        => $kiosk->id,
                'transaction_date'   => now()->toDateString(),
                'total_weight'       => $grandTotalWeight,
                'total_amount'       => $grandTotalAmount,
                'total_points'       => $grandTotalPoints,
                'total_carbon_saved' => $grandTotalCarbon,
                'status'             => 'completed',
                'recorder_id'        => $user->id,
                'cash_back'          => 0,
            ]);

            $transaction->details()->createMany($detailsData);

            if ($grandTotalAmount > 0 || $grandTotalPoints > 0) {
                $walletService->creditPurchase(
                    (int) $user->id,
                    $orgId,
                    $grandTotalAmount,
                    $grandTotalPoints,
                    'kiosk',
                    'kp_purchase_transaction',
                    (int) $transaction->id,
                    (int) $user->id,
                    "ขายขวดตู้ Kiosk {$transNo} ({$rewardMode})",
                    $grandTotalAmount > 0
                );
            }

            $kiosk->update(['status' => 'idle', 'current_user_id' => null]);

            return response()->json([
                'status'            => 'success',
                'kiosk_reward_mode' => $rewardMode,
                'message'           => 'Transaction saved',
                'trans_no'          => $transNo,
                'total_amount'      => $grandTotalAmount,
                'total_points'      => $grandTotalPoints,
            ]);
        });
    }

    public function getPrice($itemId, $unitId = null)
    {
        $q = KpTbankItemsPriceAndPoint::where('kp_items_idfk', $itemId)
            ->where('type', 'tbox')
            ->where('status', 'active')
            ->where('deleted', '0');

        if ($unitId) {
            $q->where('kp_units_idfk', $unitId);
        }

        return $q->first();
    }
    public function wakeUp(Request $request)
    {
        // $kioskId = $request->kiosk_id;

        // // อัปเดตสถานะใน Database
        // Kiosk::where('kiosk_id', $kioskId)->update(['status' => 'READY']);

        // // ส่งสัญญาณ Real-time ผ่าน Laravel Reverb หรือ Pusher
        // broadcast(new KioskReady($kioskId));

        // return response()->json(['message' => 'Acknowledged']);
    }

    public function checkStatus(Request $request)
    {
        $kioskId = $request->kiosk;

        // ดึงสถานะล่าสุดจาก Database
        $kiosk = Kiosk::where('kiosk_id', $kioskId)->first();

        // Logic การตอบกลับ
        if ($kiosk->status == 'WAITING_SCAN') {
            return "WAIT"; // บอก NodeMCU ว่ายังไม่มีใครสแกน (รอต่อไปจนครบ 15 วิ)
        } elseif ($kiosk->status == 'PAIRED') {
            return "PAIRED"; // มีคนสแกนแล้ว! (NodeMCU จะขยายเวลา)
        } elseif ($kiosk->current_command == 'OPEN') {
            // เมื่อส่งคำสั่ง OPEN แล้ว อย่าลืมเคลียร์คำสั่งทิ้งด้วย เดี๋ยวเปิดรัว
            $kiosk->current_command = null;
            $kiosk->save();
            return "OPEN";
        } elseif ($kiosk->status == 'IDLE') {
            return "FINISHED";
        }

        return "WAIT";
    }

    public function scanQr($kioskId)
    {
        // 1. หาตู้จาก ID
        $kiosk = Kiosk::where('kiosk_id', $kioskId)->firstOrFail();

        // 2. เช็คว่าตู้พร้อมไหม (ต้องอยู่ในสถานะ WAITING_SCAN เท่านั้น)
        if ($kiosk->status !== 'WAITING_SCAN') {
            return redirect()->back()->with('error', 'ตู้นี้ยังไม่พร้อม หรือมีคนใช้งานอยู่');
        }

        // 3. จับคู่ User กับตู้ (Pairing)
        $kiosk->update([
            'status' => 'PAIRED', // 🔥 ค่านี้แหละที่ NodeMCU รออยู่!
            'current_user_id' => Auth::id(),
            'last_active_at' => now(),
        ]);

        // 4. พา User ไปหน้ากล้อง AI ทันที
        return redirect()->route('kiosk.session', ['kioskId' => $kioskId]);
    }

    public function sessionPage($kioskId)
    {
        // โหลดหน้า View ที่มีกล้อง AI (Teachable Machine)
        return view('kiosk.ai-camera', compact('kioskId'));
    }

    public function matchKiosk(Request $request)
    {
        $kioskId = $request->kiosk_id;
        $userId = $request->user_id;

        // ตรวจสอบว่าเป็นสมาชิกธนาคารขยะหรือไม่
        $isMember = KpUserWastePreference::where('user_id', $userId)
            ->where('is_recycle_bank', '1')
            ->exists();

        if (!$isMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'คุณยังไม่ได้ลงทะเบียนสมาชิกธนาคารขยะ'
            ], 403);
        }

        // ถ้าผ่านการเช็คสิทธิ์ ก็ทำการบันทึกลง kiosk_matches ตามปกติ
        KioskMatch::create([
            'kiosk_id' => $kioskId,
            'user_id' => $userId,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(5)
        ]);

        return response()->json(['status' => 'success']);
    }

    // ใน KioskController.php
    public function checkTransactionStatus($kiosk_id)
    {
        // ค้นหาตู้หรือรายการ matching ล่าสุด
        $kiosk = Kiosk::where('id', $kiosk_id)->first();

        if (!$kiosk) {
            return response()->json(['status' => 'error', 'message' => 'ไม่พบตู้'], 404);
        }

        // ถ้าตู้กลับไปเป็นสถานะ idle หรือมีรายการ Transaction ใหม่เกิดขึ้น
        // สมมติว่าเมื่อทำงานเสร็จ ESP32 จะส่งค่าน้ำหนักมา และ Server จะเปลี่ยนสถานะตู้เป็น 'idle'
        if ($kiosk->status == 'idle') {
            // ดึงข้อมูลแต้มล่าสุดมาโชว์ (ตัวอย่าง)
            return response()->json([
                'status' => 'completed',
                'points' => 10, // หรือดึงจาก table points
                'message' => 'รายการเสร็จสมบูรณ์'
            ]);
        }

        // ถ้ายังทำงานไม่เสร็จ
        return response()->json([
            'status' => 'processing',
            'message' => 'กำลังรอการชั่งน้ำหนัก...'
        ]);
    }

    public function checkKioskReady($kiosk_id)
    {
        $kiosk = Kiosk::find($kiosk_id);

        // ตรวจสอบว่าทั้ง MCU และ CAM ส่ง Heartbeat มาใน 10 วินาทีล่าสุดไหม
        $isMcuReady = $kiosk->mcu_last_active > now()->subSeconds(10);
        $isCamReady = $kiosk->cam_last_active > now()->subSeconds(10);

        return response()->json([
            'ready' => ($isMcuReady && $isCamReady),
            'details' => [
                'mcu' => $isMcuReady,
                'cam' => $isCamReady
            ]
        ]);
    }
}
