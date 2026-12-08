<?php

namespace App\Http\Controllers\Kiosk;

use App\Http\Controllers\Controller;
use App\Models\Kiosk;
use App\Models\KioskSensor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KioskSensorController extends Controller
{
    /**
     * แสดงรายการเซ็นเซอร์ทั้งหมดของตู้ Kiosk
     */
    public function index($kiosk_id)
    {
        $kiosk = Kiosk::withoutGlobalScopes()->findOrFail($kiosk_id);
        $sensors = KioskSensor::where('kiosk_id', $kiosk_id)->get();

        return view('kiosk.sensors.index', compact('kiosk', 'sensors'));
    }

    /**
     * บันทึกการเพิ่มเซ็นเซอร์ใหม่ประจำตู้
     */
    public function store(Request $request, $kiosk_id)
    {
        $request->validate([
            'sensor_code' => 'required|string|max:50',
            'sensor_name' => 'required|string|max:100',
            'sensor_type' => 'required|in:mcu_sensor,actuator,camera,system',
            'status' => 'required|in:ok,warning,error,offline',
        ]);

        $kiosk = Kiosk::withoutGlobalScopes()->findOrFail($kiosk_id);

        // ตรวจสอบ sensor_code ซ้ำในตู้เดียวกัน
        $exists = KioskSensor::where('kiosk_id', $kiosk_id)
            ->where('sensor_code', $request->sensor_code)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'รหัสเซ็นเซอร์นี้มีอยู่แล้วในตู้ใบนี้');
        }

        KioskSensor::create([
            'kiosk_id' => $kiosk->id,
            'sensor_code' => $request->sensor_code,
            'sensor_name' => $request->sensor_name,
            'sensor_type' => $request->sensor_type,
            'status' => $request->status,
            'last_val' => $request->last_val ?? 'NORMAL',
            'last_ping_at' => now(),
        ]);

        return redirect()->back()->with('success', 'เพิ่มเซ็นเซอร์เรียบร้อยแล้ว');
    }

    /**
     * อัปเดตข้อมูลเซ็นเซอร์
     */
    public function update(Request $request, $kiosk_id, $id)
    {
        $request->validate([
            'sensor_name' => 'required|string|max:100',
            'sensor_type' => 'required|in:mcu_sensor,actuator,camera,system',
            'status' => 'required|in:ok,warning,error,offline',
        ]);

        $sensor = KioskSensor::where('kiosk_id', $kiosk_id)->findOrFail($id);

        $sensor->update([
            'sensor_name' => $request->sensor_name,
            'sensor_type' => $request->sensor_type,
            'status' => $request->status,
            'last_val' => $request->last_val,
            'error_message' => $request->error_message,
        ]);

        return redirect()->back()->with('success', 'อัปเดตข้อมูลเซ็นเซอร์เรียบร้อยแล้ว');
    }

    /**
     * ลบเซ็นเซอร์ประจำตู้
     */
    public function destroy($kiosk_id, $id)
    {
        $sensor = KioskSensor::where('kiosk_id', $kiosk_id)->findOrFail($id);
        $sensor->delete();

        return redirect()->back()->with('success', 'ลบเซ็นเซอร์เรียบร้อยแล้ว');
    }

    public function seedDefaults($kiosk_id)
    {
        $kiosk = Kiosk::withoutGlobalScopes()->findOrFail($kiosk_id);
        $created = self::seedDefaultSensorsForKiosk($kiosk->id);

        return redirect()->back()->with('success', "เพิ่มเซ็นเซอร์มาตรฐานครบชุดสำเร็จ ({$created} รายการใหม่)");
    }

    public static function seedDefaultSensorsForKiosk($kioskId): int
    {
        $defaults = [
            ['sensor_code' => 'ULTRASONIC_BIN',   'sensor_name' => 'Ultrasonic วัดระดับถังเก็บขวดเต็ม (D3/D0)', 'sensor_type' => 'mcu_sensor', 'last_val' => 'NORMAL'],
            ['sensor_code' => 'ULTRASONIC_CHUTE', 'sensor_name' => 'Ultrasonic ตรวจจับการหย่อนขวด (D5/D6)',   'sensor_type' => 'mcu_sensor', 'last_val' => 'READY'],
            ['sensor_code' => 'SERVO_TOP',        'sensor_name' => 'Servo ฝาเปิด-ปิดด้านบน (D1)',             'sensor_type' => 'actuator',   'last_val' => '0°'],
            ['sensor_code' => 'SERVO_BOTTOM',     'sensor_name' => 'Servo ช่องปล่อยขวดด้านล่าง (D2)',        'sensor_type' => 'actuator',   'last_val' => '0°'],
            ['sensor_code' => 'NODEMCU_WS',       'sensor_name' => 'การเชื่อมต่อ NodeMCU WebSocket (Port 81)', 'sensor_type' => 'system',     'last_val' => 'STANDBY'],
            ['sensor_code' => 'CAMERA_AI',        'sensor_name' => 'กล้องและโมเดล AI จำแนกขวด',               'sensor_type' => 'camera',     'last_val' => 'READY'],
        ];

        $createdCount = 0;
        foreach ($defaults as $item) {
            $exists = KioskSensor::where('kiosk_id', $kioskId)
                ->where('sensor_code', $item['sensor_code'])
                ->exists();
            if (!$exists) {
                KioskSensor::create([
                    'kiosk_id' => $kioskId,
                    'sensor_code' => $item['sensor_code'],
                    'sensor_name' => $item['sensor_name'],
                    'sensor_type' => $item['sensor_type'],
                    'status' => 'ok',
                    'last_val' => $item['last_val'],
                    'last_ping_at' => now(),
                ]);
                $createdCount++;
            }
        }
        return $createdCount;
    }

    public function sensorAlerts()
    {
        $user = Auth::user();
        $userOrgId = $user?->org_id_fk;

        $problematicSensors = KioskSensor::whereHas('kiosk', function ($query) use ($userOrgId, $user) {
                if ($userOrgId && !$user?->hasRole('Super Admin')) {
                    $query->where('org_id_fk', $userOrgId);
                }
            })
            ->whereIn('status', ['error', 'warning', 'offline'])
            ->with('kiosk')
            ->orderByRaw("FIELD(status, 'error', 'offline', 'warning')")
            ->orderBy('updated_at', 'desc')
            ->get();

        $errorCount = $problematicSensors->whereIn('status', ['error', 'offline'])->count();
        $warningCount = $problematicSensors->where('status', 'warning')->count();

        return view('kiosk.sensors.alert', compact('problematicSensors', 'errorCount', 'warningCount'));
    }
}