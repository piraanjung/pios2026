<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MigrateQaTabwaterToHongzaeng extends Command
{
    protected $signature = 'migrate:qa-to-hongzaeng
                            {--source=qa_tabwater : ชื่อฐานข้อมูลต้นทาง}
                            {--target=hongzaeng : ชื่อฐานข้อมูลปลายทาง}
                            {--reference=swat : ชื่อฐานข้อมูลอ้างอิง (provinces/roles/pricing)}
                            {--org-id=1 : ID ของ organizations ปลายทาง}
                            {--dry-run : ตรวจสอบและนับจำนวนข้อมูลที่จะย้ายโดยไม่เขียนลงฐานปลายทาง}
                            {--fresh : ล้างข้อมูลในตารางเป้าหมายของฐานปลายทางก่อนย้าย}';

    protected $description = 'ย้ายข้อมูลจาก qa_tabwater (โครงสร้างเดิม) ไปยัง hongzaeng (โครงสร้างใหม่) โดยคง PK/FK เดิมและ sync ข้อมูลอ้างอิง';

    protected array $referenceTables = [
        'provinces',
        'districts',
        'tambons',
        'organization_types',
        'roles',
        'permissions',
        'role_has_permissions',
        'tw_pricing_types',
        'system_modules',
    ];

    protected array $targetClearOrder = [
        'tw_cutmeter_staffs',
        'tw_cutmeter_approvals',
        'tw_cutmeter',
        'tw_invoice',
        'tw_invoice_history',
        'tw_acc_transactions',
        'tw_meter_infos',
        'tw_meter_type_rate_tiers',
        'tw_meter_type_rate_configs',
        'tw_meter_types',
        'invoice_period',
        'budget_year',
        'accounts',
        'undertaker_subzones',
        'model_has_roles',
        'model_has_permissions',
        'staffs',
        'users',
        'subzones',
        'zones',
        'settings',
        'sequence_number',
        'organizations',
        'role_has_permissions',
        'permissions',
        'roles',
        'organization_types',
        'tw_pricing_types',
        'system_modules',
        'tambons',
        'districts',
        'provinces',
    ];

    /** map old user id -> new user id (สำหรับกลุ่ม id ที่กระโดด) */
    protected array $userMap = [];

    /** map old meter id -> new meter id (สำหรับกลุ่ม id ที่กระโดด) */
    protected array $meterMap = [];

    protected function mapUserId(?int $id): ?int
    {
        if ($id === null) {
            return null;
        }
        return $this->userMap[$id] ?? $id;
    }

    protected function mapMeterId(?int $id): ?int
    {
        if ($id === null) {
            return null;
        }
        return $this->meterMap[$id] ?? $id;
    }

    /**
     * ตรวจหากลุ่ม id ที่ "กระโดด" (มีช่องว่าง > 1000) แล้ว map กลุ่มนั้นให้รันต่อจาก max ของกลุ่มปกติ
     * @param int[] $sortedIds เรียงจากน้อยไปมาก
     * @return array<int,int> [oldId => newId]
     */
    protected function buildJumpRemap(array $sortedIds): array
    {
        $n = count($sortedIds);
        if ($n < 2) {
            return [];
        }

        $gapIdx = null;
        $maxGap = 0;
        for ($i = 1; $i < $n; $i++) {
            $gap = $sortedIds[$i] - $sortedIds[$i - 1];
            if ($gap > $maxGap) {
                $maxGap = $gap;
                $gapIdx = $i;
            }
        }

        if ($gapIdx === null || $maxGap <= 1000) {
            return [];
        }

        $normalMax = $sortedIds[$gapIdx - 1];
        $map = [];
        $next = $normalMax + 1;
        for ($i = $gapIdx; $i < $n; $i++) {
            $map[$sortedIds[$i]] = $next++;
        }
        return $map;
    }

    protected function findJunkDeletedMeterIds($srcConn): array
    {
        $rows = $srcConn->select("
            SELECT m.meter_id
            FROM user_meter_infos m
            WHERE m.status = 'deleted'
              AND NOT EXISTS (SELECT 1 FROM invoice i WHERE i.meter_id_fk = m.meter_id AND i.deleted = 0)
              AND NOT EXISTS (SELECT 1 FROM invoice_history h WHERE h.meter_id_fk = m.meter_id AND h.deleted = 0)
        ");
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->meter_id] = true;
        }
        return $out;
    }

    public function handle(): int
    {
        $sourceDb = (string) $this->option('source');
        $targetDb = (string) $this->option('target');
        $refDb = (string) $this->option('reference');
        $orgId = (int) $this->option('org-id');
        $dryRun = (bool) $this->option('dry-run');
        $fresh = (bool) $this->option('fresh');

        if ($orgId <= 0) {
            $this->error('--org-id ต้องมากกว่า 0');
            return self::FAILURE;
        }

        $srcConn = $this->makeConnection('mig_source', $sourceDb);
        $dstConn = $this->makeConnection('mig_target', $targetDb);
        $refConn = $this->makeConnection('mig_ref', $refDb);

        $this->info("Source: {$sourceDb} | Target: {$targetDb} | Reference: {$refDb} | org_id: {$orgId}");
        if ($dryRun) {
            $this->warn('[DRY-RUN MODE] จะไม่เขียนข้อมูลลงฐานข้อมูลปลายทาง');
        }

        if (!$dryRun && !$fresh && $this->targetHasExistingData($dstConn)) {
            $this->error("ฐาน {$targetDb} มีข้อมูลอยู่แล้ว กรุณาระบุ --fresh เพื่อล้างตารางเป้าหมายก่อนย้าย หรือรัน --dry-run เพื่อตรวจสอบ");
            return self::FAILURE;
        }

        // 0. ID remap: กลุ่ม id ที่กระโดด (users / meters) ให้รันต่อจาก max ของกลุ่มปกติ
        $this->userMap = $this->buildJumpRemap(
            $srcConn->table('users')->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all()
        );
        $this->meterMap = $this->buildJumpRemap(
            $srcConn->table('user_meter_infos')->orderBy('meter_id')->pluck('meter_id')->map(fn ($v) => (int) $v)->all()
        );

        // 1. Pre-compute exclusion & mapping sets from source
        $excludedUserIds = $this->findExcludedUserIds($srcConn);
        $allUsers = $srcConn->table('users')->orderBy('id')->get();
        $migratedUsers = $allUsers->reject(fn ($u) => isset($excludedUserIds[(int) $u->id]))->values();
        $validUserIds = [];
        foreach ($migratedUsers as $u) {
            $validUserIds[(int) $u->id] = true;
        }

        $fallbackAdmin = $migratedUsers->first(fn ($u) => (int) $u->role_id === 2 && (int) $u->status === 1)
            ?? $migratedUsers->first(fn ($u) => (int) $u->role_id !== 3)
            ?? $migratedUsers->first();
        $fallbackAdminId = $fallbackAdmin ? (int) $fallbackAdmin->id : 1;

        // meter ขยะ: status='deleted' และไม่มี invoice/invoice_history (deleted=0) เลย -> ข้าม
        $junkDeletedMeterIds = $this->findJunkDeletedMeterIds($srcConn);

        $allMeters = $srcConn->table('user_meter_infos')->orderBy('meter_id')->get();
        $migratedMeters = $allMeters->filter(function ($m) use ($validUserIds, $junkDeletedMeterIds) {
            $mid = (int) $m->meter_id;
            return isset($validUserIds[(int) $m->user_id]) && !isset($junkDeletedMeterIds[$mid]);
        })->values();
        $validMeterIds = [];
        foreach ($migratedMeters as $m) {
            $validMeterIds[(int) $m->meter_id] = true;
        }

        $validPeriods = $srcConn->table('invoice_period')->where('deleted', 0)->orderBy('id')->get();
        $validPeriodIds = [];
        foreach ($validPeriods as $p) {
            $validPeriodIds[(int) $p->id] = true;
        }

        $extraRoles = $migratedUsers->whereIn('role_id', [2, 4, 5])->count();
        $stats = [
            'remapped_user_ids' => count($this->userMap),
            'remapped_meter_ids' => count($this->meterMap),
            'excluded_users_rule5' => count($excludedUserIds),
            'excluded_meters_invalid_or_junk' => $allMeters->count() - $migratedMeters->count(),
            'junk_deleted_meters' => count($junkDeletedMeterIds),
            'users' => $migratedUsers->count() + 1, // + superadmin
            'superadmin_new' => 1,
            'staffs' => $migratedUsers->where('role_id', '!=', 3)->count() + 1,
            'model_has_roles' => $migratedUsers->count() + $extraRoles + 1,
            'zones' => $srcConn->table('zones')->count(),
            'subzones' => $srcConn->table('subzones')->count(),
            'undertaker_subzones' => $srcConn->table('undertaker_subzone')->count(),
            'tw_meter_types' => $srcConn->table('meter_types')->count(),
            'tw_meter_infos' => $migratedMeters->count(),
            'budget_year' => $srcConn->table('budget_year')->count(),
            'invoice_period' => $validPeriods->count(),
            'tw_invoice' => $srcConn->table('invoice')
                ->where('deleted', 0)
                ->whereIn('meter_id_fk', array_keys($validMeterIds))
                ->whereIn('inv_period_id_fk', array_keys($validPeriodIds))
                ->count(),
            'tw_invoice_history' => $srcConn->table('invoice_history')
                ->where('deleted', 0)
                ->whereIn('meter_id_fk', array_keys($validMeterIds))
                ->whereIn('inv_period_id_fk', array_keys($validPeriodIds))
                ->count(),
            'accounts' => $srcConn->table('accounts')
                ->whereIn('payee', array_keys($validUserIds))
                ->count(),
            'tw_cutmeter' => $srcConn->table('cutmeter')
                ->whereIn('meter_id_fk', array_keys($validMeterIds))
                ->count(),
        ];

        $accAggregates = $this->buildReferencedAccTransAggregates($srcConn, $validMeterIds, $validPeriodIds);
        $stats['tw_acc_transactions'] = count($accAggregates);

        $this->table(
            ['รายการ / ตาราง', 'จำนวนที่จะย้าย'],
            collect($stats)->map(fn ($v, $k) => [$k, number_format($v)])->all()
        );

        if ($dryRun) {
            $this->info('Dry-run เสร็จสมบูรณ์ ไม่มีการเปลี่ยนแปลงฐานข้อมูล');
            return self::SUCCESS;
        }

        if ($fresh) {
            $this->warn("กำลังล้างตารางเป้าหมายใน {$targetDb} (--fresh)...");
            $this->clearTargetTables($dstConn);
        }

        $dstConn->statement('SET FOREIGN_KEY_CHECKS=1');

        try {
            // Execute in strict parent -> child dependency order
            $this->syncReferenceTables($refConn, $dstConn, $refDb, $targetDb);
            $this->createOrganization($srcConn, $dstConn, $orgId, $targetDb);
            $this->migrateZonesAndSubzones($srcConn, $dstConn, $orgId);

            $staffIdByUserId = $this->migrateUsersStaffsAndRoles(
                $srcConn,
                $dstConn,
                $migratedUsers,
                $migratedMeters,
                $orgId
            );

            $this->createSuperAdmin($dstConn, $orgId);

            $this->migrateUndertakerSubzones($srcConn, $dstConn, $staffIdByUserId);
            $this->migrateMeterTypesAndRates($srcConn, $dstConn, $orgId);
            $this->migrateBudgetYearsAndPeriods($srcConn, $dstConn, $orgId, $validPeriods);

            $latestReadingByMeter = $this->findLatestMeterReadings($srcConn, $validMeterIds, $validPeriodIds);
            $this->migrateMeters($dstConn, $migratedMeters, $orgId, $validUserIds, $latestReadingByMeter);

            $this->migrateAccTransactions(
                $srcConn,
                $dstConn,
                $orgId,
                $accAggregates,
                $validUserIds,
                $fallbackAdminId
            );

            $this->migrateInvoices(
                $srcConn,
                $dstConn,
                'invoice',
                'tw_invoice',
                $orgId,
                $validMeterIds,
                $validPeriodIds,
                $validUserIds,
                $fallbackAdminId,
                true
            );

            $this->migrateInvoices(
                $srcConn,
                $dstConn,
                'invoice_history',
                'tw_invoice_history',
                $orgId,
                $validMeterIds,
                $validPeriodIds,
                $validUserIds,
                $fallbackAdminId,
                false
            );

            $this->migrateAccounts($srcConn, $dstConn, $validUserIds);
            $this->migrateCutmeter($srcConn, $dstConn, $orgId, $validMeterIds, $validUserIds);
            $this->migrateSettingsAndSequence($srcConn, $dstConn);

            $this->info('ย้ายข้อมูลเสร็จสมบูรณ์! กำลังตรวจสอบความถูกต้อง...');
            $this->verifyTargetIntegrity($dstConn, $stats);
        } catch (\Throwable $e) {
            $this->error('เกิดข้อผิดพลาดระหว่างย้ายข้อมูล: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    protected function makeConnection(string $name, string $database)
    {
        $base = Config::get('database.connections.envsogo_main');
        $base['database'] = $database;
        Config::set("database.connections.{$name}", $base);
        DB::purge($name);
        $conn = DB::connection($name);
        $conn->getPdo();
        return $conn;
    }

    protected function targetHasExistingData($dstConn): bool
    {
        foreach (['organizations', 'users', 'tw_meter_infos', 'tw_invoice'] as $t) {
            if ((int) $dstConn->table($t)->count() > 0) {
                return true;
            }
        }
        return false;
    }

    protected function clearTargetTables($dstConn): void
    {
        $dstConn->statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($this->targetClearOrder as $table) {
            $dstConn->table($table)->truncate();
        }
        $dstConn->statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * ข้อ 5: user ที่ role_id = 3, status = 0, meter status != active และไม่มีข้อมูลทั้ง invoice และ invoice_history (deleted = 0)
     */
    protected function findExcludedUserIds($srcConn): array
    {
        $rows = $srcConn->select("
            SELECT u.id
            FROM users u
            LEFT JOIN user_meter_infos m ON m.user_id = u.id
            WHERE u.role_id = 3
              AND u.status = '0'
              AND (m.meter_id IS NULL OR m.status <> 'active')
              AND NOT EXISTS (SELECT 1 FROM invoice i WHERE i.user_id = u.id AND i.deleted = 0)
              AND NOT EXISTS (SELECT 1 FROM invoice_history h WHERE h.user_id = u.id AND h.deleted = 0)
        ");

        $excluded = [];
        foreach ($rows as $r) {
            $excluded[(int) $r->id] = true;
        }
        return $excluded;
    }

    protected function buildReferencedAccTransAggregates($srcConn, array $validMeterIds, array $validPeriodIds): array
    {
        $agg = [];
        $accumulate = function (string $table) use ($srcConn, $validMeterIds, $validPeriodIds, &$agg): void {
            $stmt = $srcConn->getPdo()->query("
                SELECT acc_trans_id_fk, meter_id_fk, inv_period_id_fk, paid, vat, reserve_meter, totalpaid, recorder_id, created_at, updated_at
                FROM `{$table}`
                WHERE deleted = 0 AND acc_trans_id_fk IS NOT NULL AND acc_trans_id_fk > 0
                ORDER BY inv_id ASC
            ");
            while ($r = $stmt->fetch(\PDO::FETCH_OBJ)) {
                $meterId = (int) $r->meter_id_fk;
                $periodId = (int) $r->inv_period_id_fk;
                if (!isset($validMeterIds[$meterId]) || !isset($validPeriodIds[$periodId])) {
                    continue;
                }
                $accId = (int) $r->acc_trans_id_fk;
                if (!isset($agg[$accId])) {
                    $agg[$accId] = [
                        'id' => $accId,
                        'meter_id_fk' => $meterId,
                        'paidsum' => 0.0,
                        'vatsum' => 0.0,
                        'reserve_meter_sum' => 0.0,
                        'totalpaidsum' => 0.0,
                        'recorder_id' => (int) ($r->recorder_id ?? 0),
                        'created_at' => $r->created_at,
                        'updated_at' => $r->updated_at,
                    ];
                }
                $agg[$accId]['paidsum'] += (float) $r->paid;
                $agg[$accId]['vatsum'] += (float) $r->vat;
                $agg[$accId]['reserve_meter_sum'] += (float) $r->reserve_meter;
                $agg[$accId]['totalpaidsum'] += (float) $r->totalpaid;
                if ((int) ($r->recorder_id ?? 0) > 0) {
                    $agg[$accId]['recorder_id'] = (int) $r->recorder_id;
                }
            }
        };

        $accumulate('invoice');
        $accumulate('invoice_history');
        ksort($agg);

        return $agg;
    }

    protected function syncReferenceTables($refConn, $dstConn, string $refDb, string $targetDb): void
    {
        $this->info('-> Sync ตารางอ้างอิงจาก ' . $refDb . ' (คง PK/FK เดิม)...');
        foreach ($this->referenceTables as $table) {
            $refCols = array_map(fn ($c) => $c->Field, $refConn->select("SHOW COLUMNS FROM `{$table}`"));
            $dstCols = array_map(fn ($c) => $c->Field, $dstConn->select("SHOW COLUMNS FROM `{$table}`"));
            $common = array_values(array_intersect($refCols, $dstCols));
            $colSql = implode(', ', array_map(fn ($c) => "`{$c}`", $common));

            $dstConn->affectingStatement(
                "INSERT IGNORE INTO `{$targetDb}`.`{$table}` ({$colSql}) SELECT {$colSql} FROM `{$refDb}`.`{$table}`"
            );
        }
    }

    protected function createOrganization($srcConn, $dstConn, int $orgId, string $targetDb): void
    {
        $this->info('-> สร้างข้อมูล organizations สำหรับเทศบาลตำบลห้องแซง...');
        $settings = $srcConn->table('settings')->pluck('values', 'name');
        $tambonInfo = json_decode((string) ($settings['tambon_infos'] ?? '{}'), true) ?: [];

        $now = date('Y-m-d H:i:s');
        $address = trim((string) ($tambonInfo['address'] ?? '222') . (!empty($tambonInfo['moo']) ? ' หมู่ ' . $tambonInfo['moo'] : ''));

        $dstConn->table('organizations')->insert([
            'id' => $orgId,
            'org_code' => (string) ($settings['meternumber_code'] ?? 'HS'),
            'org_type_id' => 1,
            'org_name' => (string) ($tambonInfo['name'] ?? 'เทศบาลตำบลห้องแซง'),
            'org_address' => $address ?: '222 หมู่ 17',
            'org_zone_id_fk' => null,
            'org_tambon_id_fk' => 350805,
            'org_district_id_fk' => 3508,
            'org_province_id_fk' => 35,
            'org_route' => null,
            'org_zipcode' => (string) ($tambonInfo['postcard'] ?? '35120'),
            'org_phone' => (string) ($tambonInfo['phone'] ?? '045-234332'),
            'org_dept_name' => 'งานประปา ' . ($tambonInfo['name'] ?? 'เทศบาลตำบลห้องแซง'),
            'org_dept_short_name' => (string) ($tambonInfo['short_name'] ?? 'ทต.ห้องแซง'),
            'org_logo_img' => (string) ($tambonInfo['logo'] ?? 'img/hslogo.jpg'),
            'meternumbercode' => (string) ($settings['meternumber_code'] ?? 'HS'),
            'org_database' => $targetDb,
            'cutmeter_count' => (int) ($settings['owe_count'] ?? 3),
            'cutmeter_require_workflow' => 0,
            'payment_expired_days' => (int) ($settings['invoice_expired'] ?? 30),
            'vat' => (float) ($settings['vat'] ?? 7),
            'payment_qr_type' => 'none',
            'payment_qr_ref1_source' => 'meter_id',
            'payment_qr_ref2_source' => 'invoice_id',
            'payment_qr_ref_pad' => 18,
            'lat' => '',
            'lng' => '',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    protected function migrateZonesAndSubzones($srcConn, $dstConn, int $orgId): void
    {
        $this->info('-> ย้าย zones และ subzones...');
        $zones = $srcConn->table('zones')->orderBy('id')->get();
        $zoneRows = [];
        foreach ($zones as $z) {
            $zoneRows[] = [
                'id' => (int) $z->id,
                'org_id_fk' => $orgId,
                'zone_name' => (string) $z->zone_name,
                'location' => (string) ($z->location ?? ''),
                'status' => in_array($z->status, ['active', 'inactive'], true) ? $z->status : 'active',
                'tambon_id' => (int) ($z->tambon_id ?: 350805),
                'lat' => '',
                'long' => '',
                'created_at' => $z->created_at,
                'updated_at' => $z->updated_at,
            ];
        }
        $dstConn->table('zones')->insert($zoneRows);

        $subzones = $srcConn->table('subzones')->orderBy('id')->get();
        $subzoneRows = [];
        foreach ($subzones as $s) {
            $subzoneRows[] = [
                'id' => (int) $s->id,
                'org_id_fk' => $orgId,
                'zone_id' => (int) $s->zone_id,
                'subzone_name' => (string) $s->subzone_name,
                'status' => in_array($s->status, ['active', 'inactive'], true) ? $s->status : 'active',
                'created_at' => $s->created_at,
                'updated_at' => $s->updated_at,
            ];
        }
        $dstConn->table('subzones')->insert($subzoneRows);
    }

    protected function migrateUsersStaffsAndRoles($srcConn, $dstConn, $migratedUsers, $migratedMeters, int $orgId): array
    {
        $this->info('-> ย้าย users, สร้าง staffs, และกำหนด model_has_roles...');

        // map role เก่า(id) -> role ใหม่(id) โดยจับคู่ชื่อ (case-insensitive) + alias
        $oldRoles = $srcConn->table('roles')->pluck('name', 'id');
        $newRoleIdByName = [];
        foreach ($dstConn->table('roles')->get(['id', 'name']) as $nr) {
            $newRoleIdByName[strtolower(trim((string) $nr->name))] = (int) $nr->id;
        }
        $roleAlias = [
            'super admin' => 'super admin',
            'admin'       => 'admin',
            'user'        => 'user',
            'finance'     => 'finance staff',
            'tabwater'    => 'tabwater staff',
        ];
        $userRoleId = $newRoleIdByName['user'] ?? 7;
        $oldRoleToNewIds = [];
        foreach ($oldRoles as $oldRoleId => $oldRoleName) {
            $key = strtolower(trim((string) $oldRoleName));
            $targetKey = $roleAlias[$key] ?? $key;
            $newId = $newRoleIdByName[$targetKey] ?? null;
            if ($newId === null) {
                continue;
            }
            $ids = [$newId];
            // staff/admin (admin, tabwater, finance) ต้องมี role User ด้วย
            if (in_array($key, ['admin', 'tabwater', 'finance'], true) && $newId !== $userRoleId) {
                $ids[] = $userRoleId;
            }
            $oldRoleToNewIds[(int) $oldRoleId] = $ids;
        }
        $validZones = array_flip($dstConn->table('zones')->pluck('id')->all());
        $subzoneRows = $dstConn->table('subzones')->orderBy('id')->get(['id', 'zone_id']);
        $validSubzones = [];
        $firstSubzoneByZone = [];
        foreach ($subzoneRows as $sz) {
            $validSubzones[(int) $sz->id] = true;
            if (!isset($firstSubzoneByZone[(int) $sz->zone_id])) {
                $firstSubzoneByZone[(int) $sz->zone_id] = (int) $sz->id;
            }
        }
        $meterSubzoneByUser = [];
        foreach ($migratedMeters as $m) {
            $szId = (int) $m->undertake_subzone_id;
            if (isset($validSubzones[$szId])) {
                $meterSubzoneByUser[(int) $m->user_id] = $szId;
            }
        }

        $seenUsernames = [];
        $seenEmails = [];

        $userBatch = [];
        $staffInputs = [];
        $roleAssignments = [];

        foreach ($migratedUsers as $u) {
            $oldId = (int) $u->id;
            $newId = (int) $this->mapUserId($oldId);

            $username = trim((string) ($u->username ?? ''));
            if ($username === '' || isset($seenUsernames[strtolower($username)])) {
                $username = ($username !== '' ? $username : 'user') . '_dup' . $newId;
            }
            $seenUsernames[strtolower($username)] = true;

            $email = trim((string) ($u->email ?? ''));
            if ($email === '' || isset($seenEmails[strtolower($email)])) {
                $email = "user{$newId}@hz.lgov";
            }
            $seenEmails[strtolower($email)] = true;

            $statusStr = ((int) $u->status === 1) ? 'active' : 'inactive';
            $gender = in_array($u->gender, ['m', 'w'], true) ? $u->gender : 'w';

            $zoneId = isset($validZones[(int) $u->zone_id]) ? (int) $u->zone_id : 1;
            $subzoneId = (int) $u->subzone_id;
            if (!isset($validSubzones[$subzoneId])) {
                $subzoneId = $meterSubzoneByUser[$oldId] ?? $firstSubzoneByZone[$zoneId] ?? 1;
            }

            $userBatch[] = [
                'id' => $newId,
                'org_id_fk' => $orgId,
                'username' => mb_substr($username, 0, 191),
                'password' => (string) $u->password,
                'prefix' => $u->prefix,
                'firstname' => $u->firstname,
                'lastname' => $u->lastname,
                'email' => mb_substr($email, 0, 191),
                'zone_id' => $zoneId,
                'subzone_id' => $subzoneId,
                'tambon_code' => is_numeric($u->tambon_code) && (int) $u->tambon_code > 0 ? (int) $u->tambon_code : 350805,
                'district_code' => is_numeric($u->district_code) && (int) $u->district_code > 0 ? (int) $u->district_code : 3508,
                'province_code' => is_numeric($u->province_code) && (int) $u->province_code > 0 ? (int) $u->province_code : 35,
                'age' => 0,
                'weight' => 0,
                'height' => 0,
                'gender' => $gender,
                'line_id' => $u->line_id,
                'line_user_id' => null,
                'id_card' => $u->id_card,
                'phone' => $u->phone,
                'image' => null,
                'address' => $u->address !== null ? mb_substr((string) $u->address, 0, 191) : null,
                'email_verified_at' => $u->email_verified_at,
                'remember_token' => $u->remember_token,
                'status' => $statusStr,
                'created_at' => $u->created_at,
                'updated_at' => $u->updated_at,
            ];

            $oldRoleId = (int) $u->role_id;
            $newRoleIds = $oldRoleToNewIds[$oldRoleId] ?? [$userRoleId];

            $isStaff = false;
            foreach ($newRoleIds as $rid) {
                if ((int) $rid !== (int) $userRoleId) {
                    $isStaff = true;
                    break;
                }
            }
            if ($isStaff) {
                $staffInputs[] = [
                    'org_id_fk' => $orgId,
                    'user_id' => $newId,
                    'status' => $statusStr,
                    'deleted' => '0',
                    'created_at' => $u->created_at,
                    'updated_at' => $u->updated_at,
                    '_old_user_id' => $oldId,
                ];
            }

            foreach (array_unique($newRoleIds) as $rid) {
                $roleAssignments[] = [
                    'role_id' => (int) $rid,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $newId,
                ];
            }
        }

        foreach (array_chunk($userBatch, 500) as $chunk) {
            $dstConn->table('users')->insert($chunk);
        }

        $staffIdByUserId = [];
        foreach ($staffInputs as $staffRow) {
            $oldUserId = (int) ($staffRow['_old_user_id'] ?? $staffRow['user_id']);
            unset($staffRow['_old_user_id']);
            $staffId = $dstConn->table('staffs')->insertGetId($staffRow);
            $staffIdByUserId[$oldUserId] = (int) $staffId;
        }

        foreach (array_chunk($roleAssignments, 1000) as $chunk) {
            $dstConn->table('model_has_roles')->insert($chunk);
        }

        return $staffIdByUserId;
    }

    protected function createSuperAdmin($dstConn, int $orgId): void
    {
        $this->info('-> สร้าง Super Admin ใหม่ (username: superadmin)...');

        if ($dstConn->table('users')->where('username', 'superadmin')->exists()) {
            $this->warn('   มี user superadmin อยู่แล้ว ข้าม');
            return;
        }

        $now = date('Y-m-d H:i:s');
        $userId = (int) $dstConn->table('users')->max('id') + 1;

        $dstConn->table('users')->insert([
            'id' => $userId,
            'org_id_fk' => $orgId,
            'username' => 'superadmin',
            'password' => Hash::make('Super@1234'),
            'firstname' => 'Super',
            'lastname' => 'Admin',
            'email' => 'superadmin@hz.lgov',
            'zone_id' => 1,
            'subzone_id' => 1,
            'tambon_code' => 350805,
            'district_code' => 3508,
            'province_code' => 35,
            'age' => 0,
            'weight' => 0,
            'height' => 0,
            'gender' => 'm',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $superRoleId = (int) ($dstConn->table('roles')->where('name', 'Super Admin')->value('id') ?? 1);
        $dstConn->table('model_has_roles')->insert([
            'role_id' => $superRoleId,
            'model_type' => 'App\\Models\\User',
            'model_id' => $userId,
        ]);

        $dstConn->table('staffs')->insert([
            'org_id_fk' => $orgId,
            'user_id' => $userId,
            'status' => 'active',
            'deleted' => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    protected function migrateUndertakerSubzones($srcConn, $dstConn, array $staffIdByUserId): void
    {
        $this->info('-> ย้าย undertaker_subzones (แปลง twman_id -> staffs.id)...');
        $rows = [];
        foreach ($srcConn->table('undertaker_subzone')->orderBy('id')->get() as $r) {
            $staffId = $staffIdByUserId[(int) $r->twman_id] ?? null;
            if ($staffId === null) {
                throw new \RuntimeException("ไม่พบ staff สำหรับ twman_id={$r->twman_id}");
            }
            $rows[] = [
                'id' => (int) $r->id,
                'twman_id' => $staffId,
                'subzone_id' => (int) $r->subzone_id,
                'created_at' => $r->created_at,
                'updated_at' => $r->updated_at,
            ];
        }
        if (!empty($rows)) {
            $dstConn->table('undertaker_subzones')->insert($rows);
        }
    }

    protected function migrateMeterTypesAndRates($srcConn, $dstConn, int $orgId): void
    {
        $this->info('-> ย้าย tw_meter_types และ tw_meter_type_rate_configs...');
        $fixedPricingId = (int) ($dstConn->table('tw_pricing_types')->where('name', 'fixed')->value('id') ?? 1);
        $types = $srcConn->table('meter_types')->orderBy('id')->get();

        foreach ($types as $mt) {
            $dstConn->table('tw_meter_types')->insert([
                'id' => (int) $mt->id,
                'org_id_fk' => $orgId,
                'meter_type_name' => (string) $mt->meter_type_name,
                'description' => '',
                'metersize' => (int) $mt->metersize,
                'created_at' => $mt->created_at,
                'updated_at' => $mt->updated_at,
            ]);

            $dstConn->table('tw_meter_type_rate_configs')->insert([
                'org_id_fk' => $orgId,
                'meter_type_id_fk' => (int) $mt->id,
                'pricing_type_id' => $fixedPricingId,
                'tier_calculation_type' => 1,
                'min_usage_charge' => 0,
                'charge_min_only_zero_use' => 1,
                'vat' => 0,
                'fixed_rate_per_unit' => (float) $mt->price_per_unit,
                'effective_date' => $mt->created_at ? substr((string) $mt->created_at, 0, 10) : date('Y-m-d'),
                'end_date' => null,
                'is_active' => 1,
                'comment' => 'Migrated from qa_tabwater.meter_types',
                'created_at' => $mt->created_at,
                'updated_at' => $mt->updated_at,
            ]);
        }
    }

    protected function migrateBudgetYearsAndPeriods($srcConn, $dstConn, int $orgId, $validPeriods): void
    {
        $this->info('-> ย้าย budget_year และ invoice_period (ไม่รวม deleted=1)...');
        $years = [];
        foreach ($srcConn->table('budget_year')->orderBy('id')->get() as $by) {
            $years[] = [
                'id' => (int) $by->id,
                'org_id_fk' => $orgId,
                'budgetyear_name' => (string) $by->budgetyear_name,
                'startdate' => $by->startdate,
                'enddate' => $by->enddate,
                'status' => in_array($by->status, ['active', 'inactive'], true) ? $by->status : 'inactive',
                'created_at' => $by->created_at,
                'updated_at' => $by->updated_at,
            ];
        }
        $dstConn->table('budget_year')->insert($years);

        $periods = [];
        foreach ($validPeriods as $p) {
            $periods[] = [
                'id' => (int) $p->id,
                'org_id_fk' => $orgId,
                'inv_p_name' => (string) $p->inv_p_name,
                'budgetyear_id' => (int) $p->budgetyear_id,
                'startdate' => $p->startdate,
                'enddate' => $p->enddate,
                'status' => in_array($p->status, ['active', 'inactive'], true) ? $p->status : 'inactive',
                'created_at' => $p->created_at,
                'updated_at' => $p->updated_at,
                'old_inv_p_id' => (int) $p->id,
            ];
        }
        $dstConn->table('invoice_period')->insert($periods);
    }

    protected function findLatestMeterReadings($srcConn, array $validMeterIds, array $validPeriodIds): array
    {
        $readings = [];
        $loadTable = function (string $table) use ($srcConn, $validMeterIds, $validPeriodIds, &$readings): void {
            $stmt = $srcConn->getPdo()->query("
                SELECT meter_id_fk, inv_period_id_fk, inv_id, currentmeter
                FROM `{$table}`
                WHERE deleted = 0
                ORDER BY inv_period_id_fk ASC, inv_id ASC
            ");
            while ($r = $stmt->fetch(\PDO::FETCH_OBJ)) {
                $mId = (int) $r->meter_id_fk;
                $pId = (int) $r->inv_period_id_fk;
                if (!isset($validMeterIds[$mId]) || !isset($validPeriodIds[$pId])) {
                    continue;
                }
                if (!isset($readings[$mId]) || $pId >= $readings[$mId]['period']) {
                    $readings[$mId] = ['period' => $pId, 'val' => (int) round((float) $r->currentmeter)];
                }
            }
        };

        $loadTable('invoice_history');
        $loadTable('invoice');

        $out = [];
        foreach ($readings as $mId => $info) {
            $out[$mId] = $info['val'];
        }
        return $out;
    }

    protected function migrateMeters($dstConn, $migratedMeters, int $orgId, array $validUserIds, array $latestReadingByMeter): void
    {
        $this->info('-> ย้าย tw_meter_infos (คง id = meter_id = old_meter_id)...');
        $batch = [];
        foreach ($migratedMeters as $m) {
            $meterId = (int) $m->meter_id;              // old meter id
            $newMeterId = (int) $this->mapMeterId($meterId);
            $status = match ((string) $m->status) {
                'active' => 'active',
                'deleted' => 'deleted',
                default => 'inactive',
            };
            $recorderId = (int) ($m->recorder_id ?? 0);

            $batch[] = [
                'id' => $newMeterId,
                'meter_id' => $newMeterId,
                'old_meter_id' => $meterId,
                'org_id_fk' => $orgId,
                'user_id' => (int) $this->mapUserId((int) $m->user_id),
                'factory_no' => '',
                'submeter_name' => '',
                'meter_address' => $m->meter_address,
                'undertake_zone_id' => (int) $m->undertake_zone_id,
                'undertake_subzone_id' => (int) $m->undertake_subzone_id,
                'acceptance_date' => $m->acceptance_date,
                'status' => $status,
                'comment' => $m->comment,
                'metertype_id' => $m->metertype_id ? (int) $m->metertype_id : null,
                'owe_count' => (int) $m->owe_count,
                'cutmeter' => ((int) $m->cutmeter === 1) ? '1' : '0',
                'inv_no_index' => is_numeric($m->inv_no) ? (int) $m->inv_no : 1,
                'payment_id' => (int) $m->payment_id,
                'recorder_id' => isset($validUserIds[$recorderId]) ? $this->mapUserId($recorderId) : null,
                'last_meter_recording' => $latestReadingByMeter[$meterId] ?? 0,
                'created_at' => $m->created_at,
                'updated_at' => $m->updated_at,
            ];
        }

        foreach (array_chunk($batch, 500) as $chunk) {
            $dstConn->table('tw_meter_infos')->insert($chunk);
        }
    }

    protected function migrateAccTransactions($srcConn, $dstConn, int $orgId, array $accAggregates, array $validUserIds, int $fallbackAdminId): void
    {
        $this->info('-> ย้าย tw_acc_transactions (เฉพาะรายการที่ถูกอ้างอิงจาก invoice/invoice_history)...');
        $srcMeta = [];
        $stmt = $srcConn->getPdo()->query('SELECT id, status, cashier, created_at, updated_at FROM acc_transactions');
        while ($r = $stmt->fetch(\PDO::FETCH_OBJ)) {
            $id = (int) $r->id;
            if (!isset($accAggregates[$id])) {
                continue;
            }
            $srcMeta[$id] = [
                'status' => ((string) $r->status === '1') ? '1' : '0',
                'cashier' => (int) $r->cashier,
                'created_at' => $r->created_at,
                'updated_at' => $r->updated_at,
            ];
        }

        $batch = [];
        foreach ($accAggregates as $accId => $agg) {
            $meta = $srcMeta[$accId] ?? null;
            $cashier = $meta ? $meta['cashier'] : $agg['recorder_id'];
            if (!isset($validUserIds[$cashier])) {
                $cashier = isset($validUserIds[$agg['recorder_id']]) ? $agg['recorder_id'] : $fallbackAdminId;
            }
            $cashier = (int) $this->mapUserId((int) $cashier);

            $batch[] = [
                'id' => $accId,
                'org_id_fk' => $orgId,
                'meter_id_fk' => $this->mapMeterId((int) $agg['meter_id_fk']),
                'paidsum' => round($agg['paidsum'], 2),
                'vatsum' => round($agg['vatsum'], 2),
                'reserve_meter_sum' => round($agg['reserve_meter_sum'], 2),
                'totalpaidsum' => round($agg['totalpaidsum'], 2),
                'status' => $meta ? $meta['status'] : '1',
                'cashier' => $cashier,
                'created_at' => $meta ? $meta['created_at'] : $agg['created_at'],
                'updated_at' => $meta ? $meta['updated_at'] : $agg['updated_at'],
            ];

            if (count($batch) >= 1000) {
                $dstConn->table('tw_acc_transactions')->insert($batch);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            $dstConn->table('tw_acc_transactions')->insert($batch);
        }
    }

    protected function migrateInvoices(
        $srcConn,
        $dstConn,
        string $sourceTable,
        string $targetTable,
        int $orgId,
        array $validMeterIds,
        array $validPeriodIds,
        array $validUserIds,
        int $fallbackAdminId,
        bool $includePreviousBalance
    ): void {
        $this->info("-> ย้าย {$sourceTable} -> {$targetTable} (deleted=0)...");
        $stmt = $srcConn->getPdo()->query("SELECT * FROM `{$sourceTable}` WHERE deleted = 0 ORDER BY inv_id ASC");
        $batch = [];

        while ($r = $stmt->fetch(\PDO::FETCH_OBJ)) {
            $meterId = (int) $r->meter_id_fk;
            $periodId = (int) $r->inv_period_id_fk;
            if (!isset($validMeterIds[$meterId]) || !isset($validPeriodIds[$periodId])) {
                continue;
            }

            $accId = (int) ($r->acc_trans_id_fk ?? 0);
            $recId = (int) ($r->recorder_id ?? 0);
            $resolvedRec = isset($validUserIds[$recId])
                ? $recId
                : ($includePreviousBalance ? null : $fallbackAdminId);
            if ($resolvedRec !== null) {
                $resolvedRec = $this->mapUserId((int) $resolvedRec);
            }

            $row = [
                'id' => (int) $r->inv_id,
                'inv_no' => (string) $r->inv_no,
                'org_id_fk' => $orgId,
                'meter_id_fk' => $this->mapMeterId($meterId),
                'inv_period_id_fk' => $periodId,
                'lastmeter' => (float) $r->lastmeter,
                'currentmeter' => (float) $r->currentmeter,
                'water_used' => (float) $r->water_used,
                'inv_type' => in_array($r->inv_type, ['r', 'u'], true) ? $r->inv_type : 'u',
                'paid' => (float) $r->paid,
                'reserve_meter' => (float) ($r->reserve_meter ?? 0),
                'vat' => (float) $r->vat,
                'totalpaid' => (float) $r->totalpaid,
                'status' => in_array($r->status, ['init', 'invoice', 'paid', 'owe', 'deleted'], true) ? $r->status : 'invoice',
                'acc_trans_id_fk' => $accId > 0 ? $accId : null,
                'comment' => $r->comment,
                'recorder_id' => $resolvedRec,
                'meter_recorded_at' => $r->created_at,
                'created_at' => $r->created_at,
                'updated_at' => $r->updated_at,
            ];

            if ($includePreviousBalance) {
                $row['previous_balance'] = 0;
            }

            $batch[] = $row;
            if (count($batch) >= 1000) {
                $dstConn->table($targetTable)->insert($batch);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            $dstConn->table($targetTable)->insert($batch);
        }
    }

    protected function migrateAccounts($srcConn, $dstConn, array $validUserIds): void
    {
        $this->info('-> ย้าย accounts...');
        $batch = [];
        foreach ($srcConn->table('accounts')->orderBy('payee')->get() as $a) {
            $userId = (int) $a->payee;
            if (!isset($validUserIds[$userId])) {
                continue;
            }
            $batch[] = [
                'acc_user_id' => (int) $this->mapUserId($userId),
                'deposit' => (float) $a->deposit,
                'comment' => $a->comment,
                'created_at' => $a->created_at,
                'updated_at' => $a->updated_at,
            ];
        }
        foreach (array_chunk($batch, 500) as $chunk) {
            $dstConn->table('accounts')->insert($chunk);
        }
    }

    protected function migrateCutmeter($srcConn, $dstConn, int $orgId, array $validMeterIds, array $validUserIds): void
    {
        $this->info('-> ย้าย tw_cutmeter และ tw_cutmeter_staffs...');
        foreach ($srcConn->table('cutmeter')->orderBy('id')->get() as $c) {
            $meterId = (int) $c->meter_id_fk;
            if (!isset($validMeterIds[$meterId])) {
                continue;
            }
            $progressItems = json_decode((string) ($c->progress ?? '[]'), true) ?: [];
            $undertakerIds = [];
            foreach ($progressItems as &$item) {
                if (isset($item['undertaker']) && is_array($item['undertaker'])) {
                    $mapped = [];
                    foreach ($item['undertaker'] as $uid) {
                        if (isset($validUserIds[(int) $uid])) {
                            $newUid = (int) $this->mapUserId((int) $uid);
                            $mapped[] = $newUid;
                            $undertakerIds[] = $newUid;
                        }
                    }
                    $item['undertaker'] = array_values(array_unique($mapped));
                }
            }
            unset($item);
            $undertakerIds = array_values(array_unique($undertakerIds));
            $progressJson = json_encode($progressItems, JSON_UNESCAPED_UNICODE);

            $dstConn->table('tw_cutmeter')->insert([
                'id' => (int) $c->id,
                'org_id_fk' => $orgId,
                'doc_no' => 'CUT-OLD-' . str_pad((string) $c->id, 4, '0', STR_PAD_LEFT),
                'meter_id_fk' => $this->mapMeterId($meterId),
                'request_type' => 'warning',
                'reason' => null,
                'owe_count' => (int) $c->owe_count,
                'warning_print' => (int) $c->warning_print,
                'status' => (string) $c->status,
                'progress' => $progressJson,
                'requires_workflow' => 0,
                'reconnect_fee' => 0,
                'operate_by' => !empty($undertakerIds) ? implode(',', $undertakerIds) : null,
                'comment' => $c->comment,
                'created_at' => $c->created_at,
                'updated_at' => $c->updated_at,
            ]);

            foreach ($undertakerIds as $uid) {
                $dstConn->table('tw_cutmeter_staffs')->insert([
                    'cutmeter_id' => (int) $c->id,
                    'org_id_fk' => $orgId,
                    'user_id' => $uid,
                    'task_type' => 'cut',
                    'performed_at' => $c->created_at,
                    'created_at' => $c->created_at,
                    'updated_at' => $c->updated_at,
                ]);
            }
        }
    }

    protected function migrateSettingsAndSequence($srcConn, $dstConn): void
    {
        $this->info('-> ย้าย settings และ sequence_number...');
        $settingsRows = [];
        foreach ($srcConn->table('settings')->orderBy('id')->get() as $s) {
            $settingsRows[] = [
                'id' => (int) $s->id,
                'name' => $s->name,
                'values' => $s->values,
                'comment' => $s->comment,
                'created_at' => $s->created_at,
                'updated_at' => $s->updated_at,
            ];
        }
        if (!empty($settingsRows)) {
            $dstConn->table('settings')->insert($settingsRows);
        }

        // sequence_number: ตั้งค่าเริ่มต้นใหม่ให้ต่อจาก id สูงสุดจริง (กันชนกับ id ที่ remap/สร้างใหม่)
        $maxMeterId = (int) $dstConn->table('tw_meter_infos')->max('meter_id');
        $maxUserId = (int) $dstConn->table('users')->max('id');
        $seqRows = [];
        foreach ($srcConn->table('sequence_number')->orderBy('id')->get() as $sq) {
            $seqRows[] = [
                'id' => (int) $sq->id,
                'tabmeter' => $maxMeterId + 1,
                'user' => $maxUserId + 1,
                'created_at' => $sq->created_at,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
        }
        if (!empty($seqRows)) {
            $dstConn->table('sequence_number')->insert($seqRows);
        }
    }

    protected function verifyTargetIntegrity($dstConn, array $expected): void
    {
        $checks = [
            'users' => $dstConn->table('users')->count(),
            'staffs' => $dstConn->table('staffs')->count(),
            'undertaker_subzones' => $dstConn->table('undertaker_subzones')->count(),
            'tw_meter_infos' => $dstConn->table('tw_meter_infos')->count(),
            'budget_year' => $dstConn->table('budget_year')->count(),
            'invoice_period' => $dstConn->table('invoice_period')->count(),
            'tw_acc_transactions' => $dstConn->table('tw_acc_transactions')->count(),
            'tw_invoice' => $dstConn->table('tw_invoice')->count(),
            'tw_invoice_history' => $dstConn->table('tw_invoice_history')->count(),
            'accounts' => $dstConn->table('accounts')->count(),
            'tw_cutmeter' => $dstConn->table('tw_cutmeter')->count(),
            'model_has_roles' => $dstConn->table('model_has_roles')->count(),
        ];

        $rows = [];
        foreach ($checks as $tbl => $actual) {
            $exp = $expected[$tbl] ?? $actual;
            $status = ($actual === $exp) ? 'OK' : "MISMATCH (exp {$exp})";
            $rows[] = [$tbl, number_format($exp), number_format($actual), $status];
        }
        $this->table(['ตารางปลายทาง', 'คาดหวัง', 'ผลลัพธ์จริง', 'สถานะ'], $rows);

        $orphanInvMeter = (int) $dstConn->selectOne('SELECT COUNT(*) c FROM tw_invoice i LEFT JOIN tw_meter_infos m ON m.meter_id=i.meter_id_fk WHERE m.meter_id IS NULL')->c;
        $orphanInvAcc = (int) $dstConn->selectOne('SELECT COUNT(*) c FROM tw_invoice i LEFT JOIN tw_acc_transactions a ON a.id=i.acc_trans_id_fk WHERE i.acc_trans_id_fk IS NOT NULL AND a.id IS NULL')->c;
        $orphanHistAcc = (int) $dstConn->selectOne('SELECT COUNT(*) c FROM tw_invoice_history h LEFT JOIN tw_acc_transactions a ON a.id=h.acc_trans_id_fk WHERE h.acc_trans_id_fk IS NOT NULL AND a.id IS NULL')->c;
        $this->info("Orphan check -> invoice->meter: {$orphanInvMeter}, invoice->acc_trans: {$orphanInvAcc}, history->acc_trans: {$orphanHistAcc}");
    }
}
