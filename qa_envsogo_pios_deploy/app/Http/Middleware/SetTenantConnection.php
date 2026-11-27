<?php

namespace App\Http\Middleware;

use App\Models\Admin\Organization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class SetTenantConnection
{
    /**
     * สลับ Database Connection ตามองค์กร (1 องค์กร ต่อ 1 Database)
     * หากองค์กรมีค่า org_database ในตาราง organizations ระบบจะสลับไปใช้ connection 'tenant' อัตโนมัติ
     * หาก org_database ยังว่างอยู่ (NULL) ระบบจะใช้ฐานข้อมูลกลาง (envsogo_main) ตามปกติ
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // 0. ตรวจสอบการหมดอายุของ Session และการเข้าใช้งานซ้อนจากหลายอุปกรณ์ (Single-Device Check ด้วย users.remember_token)
        if (Auth::check() && $request->hasSession() && !$request->is('logout', 'logout_staff', 'superadmin/logout')) {
            $now = time();
            $today = now()->toDateString();
            $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
            $lastActivity = $request->session()->get('last_activity_at');
            $loggedInDate = $request->session()->get('logged_in_date');
            $sessionDeviceToken = $request->session()->get('device_session_token');

            $userId = Auth::id();
            $centralUser = $userId
                ? \App\Models\User::on('envsogo_main')->select(['id', 'remember_token'])->find($userId)
                : null;
            $dbDeviceToken = $centralUser ? $centralUser->remember_token : null;

            $isLoggedInElsewhere = empty($sessionDeviceToken)
                || empty($dbDeviceToken)
                || !hash_equals((string) $dbDeviceToken, (string) $sessionDeviceToken);

            $isExpiredByInactivity = !$lastActivity || (($now - (int) $lastActivity) > $lifetimeSeconds);
            $isExpiredByNewDay = !$loggedInDate || ($loggedInDate !== $today);

            if ($isLoggedInElsewhere || $isExpiredByInactivity || $isExpiredByNewDay) {
                // ล้าง remember_token ใน DB เฉพาะกรณีหมดเวลาเอง (หากล็อกอินซ้อนจากเครื่องอื่น ห้ามล้าง Token ของเครื่องใหม่)
                if (!$isLoggedInElsewhere && $userId && $sessionDeviceToken) {
                    \App\Models\User::on('envsogo_main')
                        ->where('id', $userId)
                        ->where('remember_token', $sessionDeviceToken)
                        ->update(['remember_token' => null]);
                }

                Auth::guard('web')->logoutCurrentDevice();
                $request->session()->flush();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                \Illuminate\Support\Facades\Cookie::queue(
                    \Illuminate\Support\Facades\Cookie::forget(config('session.cookie'))
                );
                \Illuminate\Support\Facades\Cookie::queue(
                    \Illuminate\Support\Facades\Cookie::forget(Auth::guard('web')->getRecallerName())
                );

                $errorMsg = $isLoggedInElsewhere
                    ? 'บัญชีนี้มีการเข้าสู่ระบบจากอุปกรณ์หรือเบราว์เซอร์อื่น ระบบจึงออกจากเซสชันนี้โดยอัตโนมัติ'
                    : 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $errorMsg], 401);
                }

                return redirect('/')->withErrors(['username' => $errorMsg]);
            }

            $request->session()->put('last_activity_at', $now);
        }

        // 1. โหลด User และสิทธิ์ (Roles/Permissions) จาก Central DB (envsogo_main) เก็บไว้ใน Memory ก่อนสลับ DB
        $user = null;
        if (Auth::check()) {
            $user = Auth::user();
            $user->loadMissing(['roles', 'permissions']);
        }

        // 2. หารหัสองค์กร (org_id) จากลำดับความสำคัญ:
        //    - Session ที่ Super Admin เลือกสลับองค์กร (active_org_id)
        //    - Header 'X-Org-Id' สำหรับ API / IoT / Kiosk
        //    - สังกัดของผู้ใช้ที่ล็อกอินอยู่ ($user->org_id_fk)
        $sessionOrgId = $request->hasSession() ? $request->session()->get('active_org_id') : null;
        $headerOrgId = $request->header('X-Org-Id');
        $orgId = $sessionOrgId ?: ($headerOrgId ?: ($user ? $user->org_id_fk : null));

        if ($orgId) {
            // ถ้า Super Admin สลับองค์กรผ่าน Session ให้จำค่า org_id_fk ใน Memory ของ $user ด้วย
            if ($user && $sessionOrgId) {
                $user->org_id_fk = (int) $sessionOrgId;
            }

            // ดึงชื่อ Database ขององค์กรจาก Central DB (envsogo_main) โดยตรงเสมอ
            // เพื่อป้องกันปัญหาค่าเก่าค้างใน Session เมื่อมีการแก้ค่า org_database ในตาราง organizations
            $org = Organization::on('envsogo_main')
                ->select(['id', 'org_database'])
                ->find($orgId);

            $tenantDbName = $org && is_string($org->org_database) ? trim($org->org_database) : null;
            $centralDbName = Config::get('database.connections.envsogo_main.database');

            // รายชื่อค่าที่หมายถึงให้ใช้ฐานข้อมูลกลาง (Central DB: envsogo_main)
            $centralAliases = array_filter([
                $centralDbName,
                'envsogo_main',
                'envsogo_super_admin',
                'mysql',
                'null',
                'NULL',
            ]);

            $useTenantDb = !empty($tenantDbName) && !in_array($tenantDbName, $centralAliases, true);

            // 3. สลับ Default Database Connection ไปที่ฐานข้อมูลขององค์กร (ถ้ามีการระบุแยก Database ไว้และเชื่อมต่อได้จริง)
            if ($useTenantDb) {
                Config::set('database.connections.tenant.database', $tenantDbName);
                DB::purge('tenant');

                try {
                    DB::connection('tenant')->getPdo();
                    Config::set('database.default', 'tenant');
                } catch (\Throwable $e) {
                    // หากยังไม่ได้สร้าง Database แยกขององค์กรใน MySQL ให้สลับกลับมาใช้ envsogo_main เพื่อป้องกัน Error 500
                    \Illuminate\Support\Facades\Log::warning("SetTenantConnection: Cannot connect to tenant database '{$tenantDbName}' for org_id={$orgId}, falling back to envsogo_main. Error: " . $e->getMessage());
                    Config::set('database.default', 'envsogo_main');
                }
            } else {
                Config::set('database.default', 'envsogo_main');
            }

            if ($request->hasSession()) {
                $request->session()->put('active_org_database', $tenantDbName);
                $request->session()->put('db_conn', Config::get('database.default'));
            }
        } else {
            Config::set('database.default', 'envsogo_main');
            if ($request->hasSession()) {
                $request->session()->put('db_conn', 'envsogo_main');
            }
        }

        $response = $next($request);

        // ป้องกัน Browser เก็บ Cache หน้าเว็บที่ต้อง Login เพื่อไม่ให้กดย้อนกลับหรือเปิด Browser ใหม่แล้วเห็นหน้าเดิมโดยไม่ผ่าน Server
        if (Auth::check() && method_exists($response, 'header') && !$request->expectsJson()) {
            $contentType = $response->headers->get('Content-Type', '');
            if (empty($contentType) || str_contains($contentType, 'text/html')) {
                $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
            }
        }

        return $response;
    }
}
