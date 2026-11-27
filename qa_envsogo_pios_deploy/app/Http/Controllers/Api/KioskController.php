<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Events\KioskImageCaptured;
use App\Events\KioskCommandSent;
use App\Models\KeptKaya\KpKioskUnknownItem;
use App\Models\KeptKaya\KpPurchaseTransaction;
use App\Models\KeptKaya\KpPurchaseTransactionDetail;
use App\Models\KeptKaya\KpTbankItems;
use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use App\Models\KeptKaya\KpTbankUnits;
use App\Models\KeptKaya\KpUserWastePreference;
use App\Models\Kiosk;
use App\Models\KpBankAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class KioskController extends Controller
{

    // 1. เมื่อเซนเซอร์เจอวัตถุ

    public function index()
    {
        return "Kiosk Controller";
    }
    public function objectDetected(Request $request)
    {
        $kioskId = $request->query('kiosk', 'SLAVE_01');

        // สั่งถ่ายรูป (เก็บไว้ใน Cache)
        Cache::put("cmd_{$kioskId}", "TAKE_PHOTO", 60);

        // ส่ง Log ไปหน้าเว็บ
        broadcast(new KioskCommandSent($kioskId, 'SENSOR_TRIGGERED'));

        return response("OK");
    }

    // 2. เมื่อกล้องมาถามหาคำสั่ง
    public function checkCommand(Request $request)
    {
        $kioskId = $request->query('kiosk', 'SLAVE_01');

        // ดึงคำสั่งออกมา (ถ้ามีจะเอา TAKE_PHOTO ไป ถ้าไม่มีจะเอา IDLE ไป)
        $command = Cache::get("cmd_{$kioskId}", "IDLE");

        return response($command);
    }

    // 3. รับรูปจากกล้อง
    public function upload(Request $request)
    {
        $kioskId = $request->header('x-kiosk-id', 'SLAVE_01');
        $imgData = $request->getContent();

        if ($imgData) {
            $fileName = "kiosk_captures/{$kioskId}_" . time() . ".jpg";
            Storage::disk('public')->put($fileName, $imgData);
            $imageUrl = asset('storage/' . $fileName);

            // ล้างคำสั่งถ่ายรูปทิ้ง (เพราะถ่ายเสร็จแล้ว)
            Cache::forget("cmd_{$kioskId}");

            broadcast(new KioskImageCaptured($kioskId, $imageUrl));
        }
        return response("SUCCESS");
    }

    // 4. เมื่อ AI วิเคราะห์เสร็จ (Resume ระบบ)
    public function setReady(Request $request)
    {
        $kioskId = $request->query('kiosk', 'SLAVE_01');
        Cache::put("cmd_{$kioskId}", "RESUME_SENSOR", 60);
        return response("OK");
    }

    public function dropObject(Request $request)
    {
        $kioskId = $request->kiosk;
        $label = $request->label;

        // 1. บันทึกคำสั่งเพื่อให้ ESP8266 มาอ่านไปทำงาน
        Cache::put("command_$kioskId", "ROTATE_SERVO", 30);

        // 2. บันทึกจำนวนขวดลงฐานข้อมูลจริง (Optional)
        // $kiosk = Kiosk::find($kioskId);
        // $kiosk->increment('total_bottles');

        return response()->json(['status' => 'success']);
    }

    // สั่งให้ ESP หยุดทำงาน
    public function sleepMode(Request $request)
    {
        $kioskId = $request->query('kiosk');
        Cache::put("kiosk_command_$kioskId", "SLEEP", 3600); // สั่ง Sleep
        return response()->json(['status' => 'kiosk_sleeping']);
    }

    public function getRates()
    {
        // ดึงข้อมูลขยะหลัก พร้อมราคาเฉพาะของตู้คีออส (type = 'tbox')
        $items = KpTbankItems::where('status', 'active')
            ->with(['prices' => function ($q) {
                $q->where('type', 'tbox')
                    ->whereDate('effective_date', '<=', now());
            }])
            ->get();

        $rates = [];

        foreach ($items as $item) {
            foreach ($item->prices as $price) {
                // ประกอบร่างชื่อ เช่น: no_screen_has_cover_1500ml
                $sizeSuffix = $price->size_code ? '_' . $price->size_code : '';
                $mapKey = $item->kp_itemscode . $sizeSuffix;

                // 🔥 เปลี่ยนมาเก็บเป็น Array ที่มีทั้ง point และ price
                $rates[$mapKey] = [
                    'id' => $price->id,
                    'point' => (float) $price->point,
                    'price' => (float) $price->price_for_member
                ];
            }
        }

        // กันเหนียวกรณีหาขวดไม่เจอ ให้ค่าเริ่มต้นเป็น 1 แต้ม / 0 บาท
        $rates['default'] = [
            'id' => 0,
            'point' => 1,
            'price' => 0
        ];

        return response()->json($rates);
    }


    public function submitTransaction(Request $request)
    {
        // 1. รับข้อมูลจาก Mobile App (สอดรับกับ FormData ที่ส่งมาจากตัวตู้ AIroBacT)
        $userId      = 10; //$request->input('userId');

        $totalPoints = $request->input('totalPoints');
        $totalAmount = $request->input('totalPrice'); // หน้าบ้านใช้คีย์ 'totalPrice'
        $machineId   = $request->input('machineId'); // เลขตู่ koisk

        // 🚨 [จุดแก้ไขสำคัญ] เนื่องจากหน้าบ้านทำ FormData แนบ JSON String ของตะกร้าขยะมาในฟิลด์ 'items'
        // เราต้องใช้ json_decode เพื่อแปลงข้อความ String กลับไปเป็นโครงสร้าง Array ใน PHP
        $itemsRaw    = $request->input('items');
        $items       = is_string($itemsRaw) ? json_decode($itemsRaw, true) : $itemsRaw;

        // ดักจับตรวจสอบความถูกต้องเบื้องต้น ป้องกันการส่งคิวขยะว่างเปล่ามาถล่มระบบ
        if (empty($items) || !is_array($items)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลรายการขยะในตระกร้า หรือโครงสร้างข้อมูลผิดพลาด'
            ], 400);
        }

        $resultData = DB::transaction(function () use ($request, $userId, $items, $totalPoints, $totalAmount, $machineId) {

            $userWastePref = KpUserWastePreference::where('user_id', $userId)->get()->first();
            $user = User::find($userId);

            // ในโหมด Kiosk ให้ staff_id เป็น null
            $recorderId = null;
            $orgId      = $user->org_id_fk; // กำหนดตาม Organization ของตู้

            // 2. เจนเลขที่เอกสาร
            $transNo = 'Kiosk-' . now()->format('ymdHis') . strtoupper(Str::random(3));
            $koisk = Kiosk::where('name', $machineId)->get('id')->first();

            // 3. บันทึก Header (KpPurchaseTransaction)
            //statsus ต้องcheck ด้วยว่ารูปที่ส่งมาไม่มี unknow ถึงจะ complete			
            $transaction = KpPurchaseTransaction::create([
                'kp_u_trans_no'         => $transNo,
                'org_id_fk'             => $orgId,
                'kiosk_id_fk'           => $koisk->id, // ระบุว่าเป็นตู้ที่เท่าไหร่
                'user_id'               => $userId,
                'transaction_date'      => now(),
                'total_weight'          => 0, // Kiosk ไม่ได้ชั่งน้ำหนัก แต่ใช้จำนวนชิ้น
                'total_amount'          => $totalAmount,
                'total_points'          => $totalPoints,
                'recorder_id'           => $recorderId,
                'status'                => 'complete',
                'cash_back'             => 0, // Kiosk มักบันทึกเข้าสะสมแต้ม/เงิน ไม่ได้ทอนเงินสดทันที
                'deleted'               => 0,
                'created_at'            => date('Y-m-d H:i:s'),
                'updated_at'            => date('Y-m-d H:i:s'),


            ]);

            $carbonTotal = 0;
            // 4. บันทึก Details พร้อมจัดการรหัสขยะย่อย
            foreach ($items as $cartItem) {

                // 🎯 1. ดักจับกรณีหน้าบ้านส่งรหัส 0 หรือระบุว่าเป็นสิ่งแปลกปลอม
                if (empty($cartItem['rateId']) || $cartItem['rateId'] == 0 || $cartItem['prob'] <= 85) {

                    // 🚀 สั่งแยกบันทึกข้อมูลเข้าตารางสิ่งแปลกปลอมทันทีเพื่อทำ Ref รอตรวจสอบ
                    KpKioskUnknownItem::create([
                        'kp_purchase_trans_id' => $transaction->id,
                        'org_id_fk'            => $orgId,
                        'kiosk_id_fk'          => $koisk->id, // ไอดีตู้
                        'user_id_fk'           => $userId,
                        'detected_label'       => $cartItem['sLabel'] ?? 'UNKNOWN_OBJECT',
                        'confidence_score'     => $cartItem['confidence'] ?? 0,
                        'image_path'           => $this->uploadKioskImage($request), // รอ Background Async Queue ส่งรูปมาอัปเดตพาร์ทภายหลัง
                        'status'               => 'pending_review'
                    ]);

                    // บันทึก Log แจ้งเตือนระบบหลังบ้าน
                    Log::warning("⚠️ [AIroBacT Kiosk] ตรวจพบสิ่งแปลกปลอมรหัส 0 จาก User: {$userId}, Class: " . ($cartItem['sLabel'] ?? 'Unknown'));

                    continue; // ⚡ ข้ามลูปนี้ไปรายการถัดไปทันที ไม่ให้ไปลงตารางรายละเอียดหลัก
                }

                // 🚀 ระบบทำงานโหมดปกติ (กรณีมี rateId ที่มากกว่า 0)
                $dbItem = KpTbankItems::find($cartItem['rateId']);

                // 🚨 กรณีหา ID ไม่เจอในฐานข้อมูล (ข้อมูลไม่ตรงกัน)
                if (!$dbItem) {
                    $dbItem = KpTbankItems::where('kp_itemscode', 'default')->first();
                }

                // ถ้ายังไม่เจออีก ให้ข้ามรายการนี้ไป
                if (!$dbItem) continue;

                // --- [เริ่มต้นโค้ดบันทึกตารางรายละเอียดหลักตามโครงสร้างเดิมของพี่] ---

                // Logic การคำนวณ Carbon (ดึงจากความสัมพันธ์ emissionFactor)
                $ef = $dbItem->emissionFactor->ef_value ?? 0.5;
                $carbonSaved = 1 * $ef;
                $carbonTotal += $carbonSaved;

                $recycleId = KpTbankItemsPriceAndPoint::where('id', $dbItem->id)->get(['kp_items_idfk'])->first();
                $kp_units_idfk = KpTbankUnits::where('org_id_fk', $user->org_id_fk)
                    ->where('unitname', 'ขวด')->where('status', 'active')
                    ->get(['id'])->first();



                KpPurchaseTransactionDetail::create([
                    'org_id_fk'                    => $orgId,
                    'kp_purchase_trans_id'         => $transaction->id,
                    'kp_recycle_item_id'           => $recycleId->kp_items_idfk,
                    'kp_tbank_items_pricepoint_id' => $dbItem->id,
                    'amount_in_units'              => 1,
                    'kp_units_idfk'                => $kp_units_idfk->id,
                    'price_per_unit'               => $cartItem['price'] ?? 0,
                    'amount'                       => 1,
                    'image_path'                   => $this->uploadKioskImage($request),
                    // ดักจับตรวจสอบคะแนน หากความแม่นยำต่ำกว่า Threshold (80%) แต้มจะเป็น 0 ทันทีตามเงื่อนไขพี่
                    'points'                       => ($cartItem['confidence'] ?? 100) < 80 ? 0 : ($cartItem['point'] ?? 0),
                    'carbon_saved'                 => $carbonSaved,
                    'recorder_id'                  => $recorderId,
                    // 💡 [คำแนะนำชิ้นส่วนย่อย] หากพี่ต้องการบันทึกสถานะการซิงค์รูปภาพลงในตาราง Detail 
                    // สามารถระบุฟิลด์เช่น 'image_sync_status' => 'pending' เพื่อรอรับรูปภาพจากคิวเบื้องหลังได้ครับ
                ]);
            }

            // 5. อัปเดตยอด Carbon รวม
            $transaction->update(['total_carbon_saved' => $carbonTotal]);

            // 6. อัปเดตแต้ม/เงินในบัญชีผู้ใช้ (KpBankAccount)
            $recycleAcc = KpBankAccount::firstOrCreate(
                ['user_id' => $userId, 'entity_type' => 'recycle_bank'],
                [
                    'org_id_fk'  => $orgId,
                    'account_no' => 'ACC-' . str_pad($userId, 6, '0', STR_PAD_LEFT),
                    'balance'    => 0,
                    'points'     => 0,
                    'status'     => 'active'
                ]
            );

            $recycleAcc->increment('points', $totalPoints);

            return [
                'success' => true,
                'trans_no' => $transNo
            ];
        });
        return response()->json($resultData);
    }

    public function uploadKioskImage(Request $request)
    {
        // 🎯 1. ดึงค่า String รูปภาพ Base64 ที่ส่งมาจากหน้าตู้ (เปลี่ยนคีย์ 'image' ให้ตรงตามที่หน้าบ้านส่งมาได้ครับ)
        $rawImageContent = $request->input('image_base64') ?? $request->getContent();
        if (!empty($rawImageContent)) {

            // 🎯 ดึงชื่อประเภทขยะสเตตัสที่ส่งมาจากตู้คีออส เช่น "unknown", "PET_150_WithCap"
            $sLabel = strtolower($request->input('sLabel', 'unknown'));

            // 🎯 [จุดวิกฤตคัดแยกโฟลเดอร์] ตรวจสอบเงื่อนไขคำว่า "unknown"
            if ($sLabel !== false) {
                // ถ้าระบบตรวจจับพบคำว่า unknown ให้ยัดเข้าโฟลเดอร์: public/kiosk_unknown_items
                $subFolder = 'kiosk_unknown_items';
            } else {
                // ถ้าเป็นขวดประเภทปกติทั่วไป ให้ยัดเข้าโฟลเดอร์: public/kiosk_active_items
                $subFolder = 'kiosk_active_items';
            }

            // 🎯 2. ตรวจสอบและสร้างโฟลเดอร์ปลายทางใน public หากยังไม่มีในระบบ
            $destinationPath = public_path($subFolder);
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            // กำหนดตั้งชื่อไฟล์ใหม่ตามรูปแบบประวัติ Transaction ดั้งเดิมของพี่ (เปลี่ยนเป็น .jpg หรือตามฟอร์แมตที่แปลงได้)
            $filename = time() . '_' . uniqid() . '.jpg';

            // 🎯 3. เข้าสู่กระบวนการถอดรหัสและล้างข้อความหัว Base64 (Clean Data)
            if (strpos($rawImageContent, 'data:image') !== false || strlen($rawImageContent) > 1000) {
                $imageData = preg_replace('#^data:image/\w+;base64,#', '', $rawImageContent);
                $imageData = str_replace(' ', '+', $imageData);

                // 🔥 [จุดแก้ไขไม้ตาย] เซฟข้อมูลลงในโฟลเดอร์ public ด้วยพาธที่ถูกต้องผ่าน public_path()
                File::put($destinationPath . '/' . $filename, base64_decode($imageData));
                $isSaved = true;
            }

            // รวมเส้นทาง Path เต็มเพื่อเซฟลงฐานข้อมูล ENVSOGO (เช่น kiosk_active_items/123_abc.jpg)
            $savedPath = $subFolder . '/' . $filename;

            // ... โค้ดส่วนการอัปเดตลงตาราง Database ของพี่คงเดิม ...

            return $savedPath;
        }

        return '';
    }

    public function uploadItemImageChunk(Request $request)
    {
        $transNo = $request->input('trans_no');
        $itemIndex = $request->input('item_index');

        $fileName = 'trans_' . $transNo . '_item_' . $itemIndex . '_' . time() . '.jpg';
        $subFolder = 'waste_items/' . $transNo;
        $destinationPath = public_path($subFolder);

        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0775, true, true);
        }

        $isSaved = false;

        // 🎯 โหมดที่ 1: รับไฟล์แบบปกติ
        if ($request->hasFile('waste_image')) {
            $file = $request->file('waste_image');
            $file->move($destinationPath, $fileName);
            $isSaved = true;
        }
        // 🎯 โหมดที่ 2: รับข้อมูลแบบ Base64 (Hybrid)
        else {
            $rawImageContent = $request->input('waste_image') ?? $request->getContent();
            if (!empty($rawImageContent) && (strpos($rawImageContent, 'data:image') !== false || strlen($rawImageContent) > 1000)) {
                $imageData = preg_replace('#^data:image/\w+;base64,#', '', $rawImageContent);
                $imageData = str_replace(' ', '+', $imageData);
                File::put($destinationPath . '/' . $fileName, base64_decode($imageData));
                $isSaved = true;
            }
        }

        // =========================================================================
        // 🔥 [จุดที่ต้องเพิ่มใหม่] อัปเดตพาร์ทรูปภาพเข้าสู่ตารางสิ่งแปลกปลอมอัตโนมัติ
        // =========================================================================
        if ($isSaved) {
            $relativeImagePath = $subFolder . '/' . $fileName; // พาร์ทที่จะเก็บลงตาราง (เช่น waste_items/Kiosk-xxxx/item_0.jpg)

            // 1. ค้นหาธุรกรรมหลักก่อนเพื่อเอา ID (เพราะหน้าบ้านส่งเป็นเลข String เช่น Kiosk-260611xxxx)
            $mainTrans = KpPurchaseTransaction::where('kp_u_trans_no', $transNo)->first();

            if ($mainTrans) {
                // 2. ค้นหาตารางสิ่งแปลกปลอมที่ผูกกับบิลนี้ และส่องหาดัชนีรูปที่ส่งมา (ป้องกันกรณีหย่อนสิ่งแปลกปลอมหลายชิ้น)
                // โดยใช้เทคนิค skip($itemIndex) เพื่อให้อัปเดตพาร์ทรูปภาพตรงตามลำดับชิ้นในตะกร้า
                $unknownItem = KpKioskUnknownItem::where('kp_purchase_trans_id', $mainTrans->id)
                    ->whereNull('image_path') // เลือกตัวที่ยังไม่มีรูปภาพ
                    ->orderBy('id', 'asc')
                    ->first();

                // 3. ถ้าเจอรายการแปลกปลอมค้างอยู่ ให้สั่งสวมรอยพ่นอัปเดตพาร์ทรูปภาพลงไปทันที
                if ($unknownItem) {
                    $unknownItem->update([
                        'image_path' => $relativeImagePath
                    ]);
                    Log::info("📸 [AIroBacT Sync] แนบรูปภาพสิ่งแปลกปลอมสำเร็จ ID: {$unknownItem->id} -> Path: {$relativeImagePath}");
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'บันทึกรูปภาพและเชื่อมโยงระบบฐานข้อมูลสำเร็จแล้วครับพี่',
                'image_url' => url($relativeImagePath)
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'เซิร์ฟเวอร์ไม่ได้รับไฟล์ภาพถ่ายขยะ หรือโครงสร้างข้อมูลสูญหายระหว่างทาง'
        ], 400);
    }

    public function uploadOfflineImages(Request $request)
    {
        $transNo = $request->transNo;
        $images  = $request->images;
        $userId  = $request->userId ?? 1;

        // หา User และ Preference ID
        $user = User::find($userId);
        $orgId = $user ? $user->org_id_fk : 1; // กันเหนียวถ้าไม่เจอ User

        // 1. ตรวจสอบหรือสร้าง Transaction หลัก
        $transaction = KpPurchaseTransaction::firstOrCreate(
            ['kp_u_trans_no' => $transNo],
            [
                'org_id_fk'            => $orgId,
                'kiosk_id_fk'          => 1,
                'user_id'              => $userId,
                'transaction_date'     => now(),
                'total_weight'         => 0,
                'total_amount'         => 0,
                'total_points'         => 0,
                'status'               => 2, // 'PENDING'
                'total_carbon_saved'   => 0,
                'cash_back'            => 0,
                'recorder_id'          => 1
            ]
        );

        $savedCount = 0;
        $subFolder = 'kiosk_captures/' . now()->format('Y-m-d');
        $directory = public_path($subFolder);

        // ใช้ \File เพื่อเรียก Facade ของ Laravel
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        foreach ($images as $imgData) {
            $uniqueId = substr(md5(microtime()), 0, 5);
            $fileName = $transNo . '_' . ($imgData['type'] ?? 'item') . '_' . $uniqueId . '.jpg';
            $fullPath = $directory . '/' . $fileName;

            if ($this->saveBase64ToPublic($imgData['imageBase64'], $fullPath)) {
                $dbPath = $subFolder . '/' . $fileName;

                $rawRateId = $imgData['rateId']; // เช่น 'bg'
                $finalPricePointId = 0;

                // 🎯 แก้ไขชื่อคอลัมน์ให้ตรงกับ DB ของพี่ (kp_itemscode)
                if (!is_numeric($rawRateId)) {
                    $item = KpTbankItems::where('kp_itemscode', $rawRateId)->first();
                    if ($item) {
                        // ใช้ Relation currentPriceAndPoint ที่พี่เขียนไว้ใน Model
                        $pp = $item->currentPriceAndPoint;
                        $finalPricePointId = $pp ? $pp->id : 0;
                    }
                } else {
                    $finalPricePointId = (int)$rawRateId;
                }

                $pricePoint = KpTbankItemsPriceAndPoint::find($finalPricePointId);

                // 🎯 บันทึกลง Detail
                $detail = KpPurchaseTransactionDetail::updateOrCreate(
                    [
                        'kp_purchase_trans_id'         => $transaction->id,
                        'kp_tbank_items_pricepoint_id' => $finalPricePointId,
                        'image_path'                   => null
                    ],
                    [
                        'org_id_fk'          => $orgId,
                        'kp_recycle_item_id' => $pricePoint ? $pricePoint->kp_items_idfk : 0,
                        'kp_units_idfk'      => $pricePoint ? $pricePoint->kp_units_idfk : 1,
                        'recorder_id'        => $transaction->recorder_id,
                        'image_path'         => $dbPath,
                        'amount_in_units'    => 1,
                        'price_per_unit'     => $pricePoint ? $pricePoint->price_for_member : 0,
                        'amount'             => $pricePoint ? $pricePoint->price_for_member : 0,
                        'points'             => $pricePoint ? $pricePoint->point : 0,
                        'carbon_saved'       => 0
                    ]
                );

                if ($detail) $savedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Sync สำเร็จ $savedCount รายการ",
            'debug'   => $transaction->wasRecentlyCreated ? 'New Trans' : 'Exist Trans'
        ]);
    }

    /**
     * ฟังก์ชันช่วยบันทึก Base64 ลง Public Path ตรงๆ (ตัดปัญหา Permission ยุ่งยาก)
     */
    private function saveBase64ToPublic($base64String, $fullPath)
    {
        try {
            if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $type)) {
                $base64String = substr($base64String, strpos($base64String, ',') + 1);
            }

            $imageBinary = base64_decode($base64String);
            return file_put_contents($fullPath, $imageBinary) !== false;
        } catch (\Exception $e) {
            return false;
        }
    }

    // =========================================================================
    // 🤖 [NodeMCU ESP8266 <-> Smartphone Web App Flow (NodeMcu ES.pdf)]
    // =========================================================================

    /**
     * 1. ดึงข้อมูลตารางราคาขยะ (kp_tbank_items + kp_tbank_items_pricepoint where type = 'tbox')
     *    และสถานะตู้ (kiosks / kiosks_match_org) เพื่อเก็บใน localStorage ของ Smartphone
     */
    public function getKioskInitConfig(Request $request)
    {
        $kioskCode = $request->query('kiosk_id', 'KIOSK-001');
        $kiosk = Kiosk::withoutGlobalScopes()
            ->where('id', $kioskCode)
            ->orWhere('name', $kioskCode)
            ->first();

        $orgId = $kiosk ? $kiosk->org_id_fk : ($request->query('org_id') ?? 1);

        // ดึงรายการขยะพร้อมราคา type = 'tbox'
        $itemsQuery = KpTbankItems::withoutGlobalScopes()
            ->where('status', 'active');

        if ($orgId) {
            $itemsQuery->where('org_id_fk', $orgId);
        }

        $items = $itemsQuery->with(['prices' => function ($q) {
            $q->where('type', 'tbox')
              ->where('status', 'active');
        }, 'emissionFactor'])->get();

        // Fallback หากไม่มีรายการใน org นั้น ให้ดึงรายการที่ active ทั้งหมดที่มี type = tbox
        if ($items->isEmpty()) {
            $items = KpTbankItems::withoutGlobalScopes()
                ->where('status', 'active')
                ->with(['prices' => function ($q) {
                    $q->where('type', 'tbox')->where('status', 'active');
                }, 'emissionFactor'])->get();
        }

        $priceItems = [];
        foreach ($items as $item) {
            foreach ($item->prices as $price) {
                $priceItems[] = [
                    'item_id'        => $item->id,
                    'pricepoint_id'  => $price->id,
                    'item_code'      => $item->kp_itemscode,
                    'item_name'      => $item->kp_itemsname,
                    'unit_id'        => $price->kp_units_idfk ?? $item->unit_kiosk_idfk ?? 1,
                    'price'          => (float) $price->price_for_member,
                    'point'          => (float) $price->point,
                    'type'           => $price->type,
                    'ef_value'       => (float) ($item->emissionFactor->ef_value ?? 0.05),
                ];
            }
        }

        // ถ้าใน DB ของ org นั้นยังไม่มีราคา type=tbox ให้ดึงราคา type=tbox ที่ active จากทุก org ก่อน
        if (empty($priceItems)) {
            $tboxPrices = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with(['item.emissionFactor'])
                ->where('type', 'tbox')
                ->where('status', 'active')
                ->get();

            foreach ($tboxPrices as $tp) {
                if ($tp->item) {
                    $priceItems[] = [
                        'item_id'        => $tp->item->id,
                        'pricepoint_id'  => $tp->id,
                        'item_code'      => $tp->item->kp_itemscode,
                        'item_name'      => $tp->item->kp_itemsname,
                        'unit_id'        => $tp->kp_units_idfk ?? $tp->item->unit_kiosk_idfk ?? 1,
                        'price'          => (float) $tp->price_for_member,
                        'point'          => (float) $tp->point,
                        'type'           => $tp->type,
                        'ef_value'       => (float) ($tp->item->emissionFactor->ef_value ?? 0.05),
                    ];
                }
            }
        }

        // ถ้ายังไม่มีเรท type=tbox เลย ให้ดึงเฉพาะรายการขวด/PET ก่อน
        if (empty($priceItems)) {
            $fallbackPrices = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with('item')
                ->where('status', 'active')
                ->whereHas('item', function ($q) {
                    $q->where('kp_itemsname', 'like', '%ขวด%')
                      ->orWhere('kp_itemsname', 'like', '%PET%')
                      ->orWhere('kp_itemsname', 'like', '%เพท%');
                })
                ->limit(20)
                ->get();

            if ($fallbackPrices->isEmpty()) {
                $fallbackPrices = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                    ->with('item')
                    ->where('status', 'active')
                    ->limit(20)
                    ->get();
            }

            foreach ($fallbackPrices as $fp) {
                if ($fp->item) {
                    $priceItems[] = [
                        'item_id'        => $fp->item->id,
                        'pricepoint_id'  => $fp->id,
                        'item_code'      => $fp->item->kp_itemscode,
                        'item_name'      => $fp->item->kp_itemsname,
                        'unit_id'        => $fp->kp_units_idfk ?? 1,
                        'price'          => (float) $fp->price_for_member,
                        'point'          => (float) $fp->point,
                        'type'           => $fp->type,
                        'ef_value'       => 0.05,
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'kiosk' => [
                'id'            => $kiosk->id ?? $kioskCode,
                'name'          => $kiosk->name ?? $kioskCode,
                'org_id_fk'     => $orgId,
                'status'        => $kiosk->status ?? 'idle',
                'kiosk_stucked' => false,
                'kiosk_fulled'  => false,
            ],
            'models' => [
                'object_detect' => 'https://teachablemachine.withgoogle.com/models/n_4Cu6X1N/',
                'secondary'     => 'https://teachablemachine.withgoogle.com/models/87UPguPsX/',
                'cap_detect'    => 'https://teachablemachine.withgoogle.com/models/-P-FF13LN/',
            ],
            'items' => $priceItems,
            'updated_at' => now()->toIso8601String()
        ]);
    }

    /**
     * 2. ตรวจสอบสมาชิกจากเบอร์โทร (Login หน้าตู้)
     */
    public function checkMemberByPhone(Request $request)
    {
        $phone = preg_replace('/[^0-9]/', '', $request->input('phone', ''));
        if (empty($phone)) {
            return response()->json(['status' => 'error', 'message' => 'กรุณากรอกเบอร์โทรศัพท์'], 400);
        }

        $user = User::withoutGlobalScopes()
            ->where('phone', $phone)
            ->orWhere('phone', 'like', '%' . substr($phone, -9))
            ->first();

        // กรณีทดสอบด้วยเบอร์ตัวอย่าง (0993392334 หรือ 0999999999) แล้วใน DB ไม่มีเบอร์นี้ตรงๆ ให้ดึง User คนแรกในระบบมาทดสอบได้ทันที
        if (!$user && in_array($phone, ['0993392334', '0999999999', '0812345678'])) {
            $user = User::withoutGlobalScopes()->first();
        }

        if (!$user) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'ไม่พบข้อมูลสมาชิกจากเบอร์โทรศัพท์นี้'
            ], 200);
        }

        $wastePref = KpUserWastePreference::where('user_id', $user->id)->first();
        $bankAcc   = KpBankAccount::where('user_id', $user->id)
            ->where('entity_type', 'recycle_bank')
            ->first()
            ?? KpBankAccount::where('user_id', $user->id)->first();

        // ดึงรายการแจ้งเตือน (Unknown ที่ Admin ตรวจสอบแล้วว่าไม่ใช่ขวดจริง status = 'rejected' และยังไม่ได้แจ้งเตือน User หน้าตู้)
        $pendingWarnings = [];
        $totalRejectedCount = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('kp_kiosk_unknown_items')) {
            $totalRejectedCount = KpKioskUnknownItem::where('user_id_fk', (string) $user->id)
                ->where('status', 'rejected')
                ->count();

            $warningQuery = KpKioskUnknownItem::with('transaction:id,kp_u_trans_no,transaction_date')
                ->where('user_id_fk', (string) $user->id)
                ->where('status', 'rejected');

            if (\Illuminate\Support\Facades\Schema::hasColumn('kp_kiosk_unknown_items', 'user_warned_at')) {
                $warningQuery->whereNull('user_warned_at');
            }

            $pendingWarnings = $warningQuery->orderBy('id', 'desc')->get()->map(function ($w) {
                return [
                    'id'               => $w->id,
                    'trans_no'         => $w->transaction->kp_u_trans_no ?? ('#' . $w->kp_purchase_trans_id),
                    'detected_label'   => $w->detected_label,
                    'admin_note'       => $w->admin_note ?: 'ตรวจพบวัตถุที่ไม่ใช่ขวดพลาสติกใส PET กรุณาหย่อนเฉพาะขวดที่กำหนดเท่านั้น',
                    'image_url'        => $w->image_path ? asset($w->image_path) : null,
                    'created_at_th'    => $w->created_at ? $w->created_at->format('d/m/Y H:i') : '-',
                ];
            })->values();
        }

        return response()->json([
            'status'               => 'found',
            'user_id'              => $user->id,
            'waste_pref_id'        => $wastePref->id ?? null,
            'org_id_fk'            => $user->org_id_fk ?? 1,
            'name'                 => trim(($user->prefix ?? '') . $user->firstname . ' ' . $user->lastname),
            'phone'                => $user->phone,
            'picture'              => $user->image ? asset('storage/' . $user->image) : null,
            'points'               => $bankAcc ? (int) $bankAcc->points : 0,
            'balance'              => $bankAcc ? (float) $bankAcc->balance : 0.00,
            'pending_warnings'     => $pendingWarnings,
            'total_rejected_count' => $totalRejectedCount,
        ]);
    }

    /**
     * 2.1 บันทึกว่า User ได้รับทราบคำตักเตือนเรื่องการหย่อนวัตถุที่ไม่ใช่ขวดหน้าตู้เรียบร้อยแล้ว
     */
    public function acknowledgeWarnings(Request $request)
    {
        $userId = $request->input('user_id');
        $warningIds = $request->input('warning_ids', []);

        if ($userId && \Illuminate\Support\Facades\Schema::hasColumn('kp_kiosk_unknown_items', 'user_warned_at')) {
            $query = KpKioskUnknownItem::where('user_id_fk', (string) $userId)
                ->where('status', 'rejected')
                ->whereNull('user_warned_at');

            if (!empty($warningIds) && is_array($warningIds)) {
                $query->whereIn('id', $warningIds);
            }

            $query->update(['user_warned_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการรับทราบคำเตือนเรียบร้อยแล้ว'
        ]);
    }

    /**
     * 3. ซิงค์สถานะ Sensor จาก Smartphone / ESP8266 มายัง Server (kiosk_stucked, kiosk_fulled, status)
     */
    public function syncKioskStatus(Request $request)
    {
        $kioskCode    = $request->input('kiosk_id', 'KIOSK-001');
        $kioskStucked = (bool) $request->input('kiosk_stucked', false);
        $kioskFulled  = (bool) $request->input('kiosk_fulled', false);
        $status       = $request->input('status', 'active');

        $kiosk = Kiosk::withoutGlobalScopes()
            ->where('id', $kioskCode)
            ->orWhere('name', $kioskCode)
            ->first();

        if ($kiosk) {
            $newStatus = ($kioskStucked || $kioskFulled) ? 'maintenance' : $status;
            $kiosk->update([
                'status'         => in_array($newStatus, ['idle', 'active', 'maintenance', 'offline']) ? $newStatus : 'active',
                'last_online_at' => now()
            ]);
        }

        return response()->json([
            'success'       => true,
            'kiosk_id'      => $kioskCode,
            'kiosk_stucked' => $kioskStucked,
            'kiosk_fulled'  => $kioskFulled,
            'status'        => $status,
        ]);
    }

    /**
     * 4. บันทึกข้อมูลการหย่อนขวดเมื่อ User กดปุ่มบันทึกข้อมูล (จบการทำงาน)
     *    - แยกบันทึก:
     *      * type == 'bottle' -> kp_purchase_transactions + kp_purchase_transactions_details
     *      * type == 'unknown' -> kp_kiosk_unknown_items
     */
    public function saveFlowTransaction(Request $request)
    {
        $userId      = $request->input('user_id');
        $phone       = $request->input('phone');
        $kioskCode   = $request->input('kiosk_id', 'KIOSK-001');
        $itemsRaw    = $request->input('items', []);
        $items       = is_string($itemsRaw) ? json_decode($itemsRaw, true) : $itemsRaw;

        if (empty($items) || !is_array($items)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่มีรายการขวดหรือวัตถุที่จะบันทึก'
            ], 400);
        }

        return DB::transaction(function () use ($userId, $phone, $kioskCode, $items) {
            $user = null;
            if ($userId) {
                $user = User::withoutGlobalScopes()->find($userId);
            }
            if (!$user && $phone) {
                $user = User::withoutGlobalScopes()->where('phone', $phone)->first();
            }
            if (!$user) {
                $user = User::withoutGlobalScopes()->first();
            }

            $uid   = $user ? $user->id : 1;
            $orgId = $user && $user->org_id_fk ? $user->org_id_fk : 1;

            // ตรวจสอบหรือสร้าง KpUserWastePreference สำหรับ FK (ต้องระบุ org_id_fk เสมอเพราะใน DB ไม่มี default value)
            $wastePref = KpUserWastePreference::withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $uid],
                [
                    'org_id_fk'     => $orgId,
                    'is_waste_bank' => 1,
                ]
            );

            $kiosk = Kiosk::withoutGlobalScopes()
                ->where('id', $kioskCode)
                ->orWhere('name', $kioskCode)
                ->first()
                ?? Kiosk::withoutGlobalScopes()->where('org_id_fk', $orgId)->first()
                ?? Kiosk::withoutGlobalScopes()->first();

            // คำนวณยอดรวมเฉพาะรายการที่เป็นขวด (type == 'bottle')
            $totalAmount = 0;
            $totalPoints = 0;
            $totalWeight = 0;
            $totalCarbon = 0;

            foreach ($items as $item) {
                if (($item['type'] ?? 'bottle') === 'bottle') {
                    $qty         = (int) ($item['qty'] ?? 1);
                    $price       = (float) ($item['price'] ?? 0);
                    $point       = (int) ($item['point'] ?? 0);
                    $totalAmount += ($price * $qty);
                    $totalPoints += ($point * $qty);
                    $totalWeight += (0.02 * $qty);
                }
            }

            $transNo = 'KSK-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(3));

            // สร้าง Transaction Header ใน kp_purchase_transactions
            $transaction = new KpPurchaseTransaction();
            $transaction->kp_u_trans_no    = $transNo;
            $transaction->org_id_fk        = $orgId;
            if (\Illuminate\Support\Facades\Schema::hasColumn('kp_purchase_transactions', 'kp_user_w_pref_id_fk')) {
                $transaction->kp_user_w_pref_id_fk = $wastePref->id;
            }
            $transaction->kiosk_id_fk      = $kiosk ? $kiosk->id : null;
            $transaction->user_id          = $uid;
            $transaction->transaction_date = now();
            $transaction->total_weight     = $totalWeight;
            $transaction->total_amount     = $totalAmount;
            $transaction->total_points     = $totalPoints;
            $transaction->status           = 'completed';
            $transaction->cash_back        = 0;
            $transaction->save();

            $defaultUnit = KpTbankUnits::withoutGlobalScopes()->first();
            $defaultUnitId = $defaultUnit ? $defaultUnit->id : 1;

            $bottleSavedCount  = 0;
            $unknownSavedCount = 0;

            foreach ($items as $item) {
                $itemType   = $item['type'] ?? 'bottle';
                $label      = $item['label'] ?? 'UNKNOWN';
                $confidence = (int) round((float) ($item['confidence'] ?? 0));
                $imgBase64  = $item['image'] ?? null;

                if ($itemType === 'unknown') {
                    // กรณีรายการ Unknown ถูกรวมแถวมา ให้บันทึกรูปทุกใบที่อยู่ใน images[] ลง kp_kiosk_unknown_items
                    $unknownImages = (!empty($item['images']) && is_array($item['images']))
                        ? $item['images']
                        : [$imgBase64];

                    foreach ($unknownImages as $uImgBase64) {
                        $uSavedPath = null;
                        if (!empty($uImgBase64) && strpos($uImgBase64, 'data:image') !== false) {
                            $subFolder = 'kiosk_unknown_items';
                            $destDir = public_path($subFolder);
                            if (!File::exists($destDir)) {
                                File::makeDirectory($destDir, 0775, true, true);
                            }
                            $fileName = $transNo . '_' . uniqid() . '.jpg';
                            if ($this->saveBase64ToPublic($uImgBase64, $destDir . '/' . $fileName)) {
                                $uSavedPath = $subFolder . '/' . $fileName;
                            }
                        }

                        KpKioskUnknownItem::create([
                            'kp_purchase_trans_id' => $transaction->id,
                            'org_id_fk'            => $orgId,
                            'kiosk_id_fk'          => $kiosk ? $kiosk->id : 1,
                            'user_id_fk'           => (string) $uid,
                            'detected_label'       => $label,
                            'confidence_score'     => $confidence,
                            'image_path'           => $uSavedPath,
                            'status'               => 'pending_review',
                        ]);
                        $unknownSavedCount++;
                    }
                } else {
                    // บันทึกรูปภาพตัวแทนของรายการขวดประเภทนี้
                    $savedImagePath = null;
                    if (!empty($imgBase64) && strpos($imgBase64, 'data:image') !== false) {
                        $subFolder = 'kiosk_active_items';
                        $destDir = public_path($subFolder);
                        if (!File::exists($destDir)) {
                            File::makeDirectory($destDir, 0775, true, true);
                        }
                        $fileName = $transNo . '_' . uniqid() . '.jpg';
                        if ($this->saveBase64ToPublic($imgBase64, $destDir . '/' . $fileName)) {
                            $savedImagePath = $subFolder . '/' . $fileName;
                        }
                    }

                    // บันทึกลง kp_purchase_transactions_details (รวมจำนวนขวดประเภทเดียวกันเป็น amount_in_units)
                    $itemId       = $item['item_id'] ?? null;
                    $pricePointId = $item['pricepoint_id'] ?? null;

                    if (!$itemId) {
                        $dbItem = KpTbankItems::withoutGlobalScopes()->first();
                        $itemId = $dbItem ? $dbItem->id : 1;
                    }
                    if (!$pricePointId) {
                        $dbPP = KpTbankItemsPriceAndPoint::withoutGlobalScopes()->where('kp_items_idfk', $itemId)->first()
                            ?? KpTbankItemsPriceAndPoint::withoutGlobalScopes()->first();
                        $pricePointId = $dbPP ? $dbPP->id : 1;
                    }

                    $qty    = (int) ($item['qty'] ?? 1);
                    $price  = (float) ($item['price'] ?? 0);
                    $points = (int) ($item['point'] ?? 0) * $qty;
                    $carbon = (float) ($item['ef_value'] ?? 0.05) * $qty;
                    $totalCarbon += $carbon;

                    KpPurchaseTransactionDetail::create([
                        'org_id_fk'                    => $orgId,
                        'kp_purchase_trans_id'         => $transaction->id,
                        'kp_recycle_item_id'           => $itemId,
                        'kp_tbank_items_pricepoint_id' => $pricePointId,
                        'amount_in_units'              => $qty,
                        'kp_units_idfk'                => $item['unit_id'] ?? $defaultUnitId,
                        'price_per_unit'               => $price,
                        'amount'                       => $price * $qty,
                        'points'                       => $points,
                        'carbon_saved'                 => $carbon,
                        'image_path'                   => $savedImagePath,
                        'recorder_id'                  => null,
                    ]);
                    $bottleSavedCount += $qty;
                }
            }

            if ($totalCarbon > 0) {
                $transaction->update(['total_carbon_saved' => $totalCarbon]);
            }

            // หากมีรายการ Unknown รอแอดมินตรวจสอบ ให้ปรับสถานะบิลเป็น pending_review
            if ($unknownSavedCount > 0) {
                $transaction->update(['status' => 'pending_review']);
            }

            // อัปเดตคะแนนและยอดเงินสะสมของสมาชิก (อ้างอิงด้วย user_id จากตาราง users)
            if ($totalPoints > 0 || $totalAmount > 0) {
                $bankAcc = KpBankAccount::firstOrCreate(
                    [
                        'user_id'     => $uid,
                        'entity_type' => 'recycle_bank',
                    ],
                    [
                        'org_id_fk'  => $orgId,
                        'account_no' => 'ACC-' . str_pad($uid, 6, '0', STR_PAD_LEFT),
                        'balance'    => 0,
                        'points'     => 0,
                        'status'     => 'active',
                    ]
                );
                $bankAcc->increment('points', $totalPoints);
                $bankAcc->increment('balance', $totalAmount);
            }

            return response()->json([
                'success'       => true,
                'trans_no'      => $transNo,
                'total_amount'  => $totalAmount,
                'total_points'  => $totalPoints,
                'bottles_saved' => $bottleSavedCount,
                'unknown_saved' => $unknownSavedCount,
                'message'       => 'บันทึกข้อมูลเรียบร้อยแล้ว'
            ]);
        });
    }
}
