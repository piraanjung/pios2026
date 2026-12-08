<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuperAdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $organizations = Organization::on('envsogo_main')
            ->with(['orgType', 'provinces', 'districts', 'tambons'])
            ->orderBy('id')
            ->get();

        $orgTypes = OrganizationType::on('envsogo_main')->orderBy('id')->get();

        $activeOrgId = (int) (session('active_org_id') ?: (Auth::user()->org_id_fk ?? 0));
        $activeOrg = $organizations->firstWhere('id', $activeOrgId);
        $isGlobalContext = !session()->has('active_org_id');

        $orgRows = [];
        $totals = [
            'orgs'              => $organizations->count(),
            'users'             => 0,
            'staff_users'       => 0,
            'meters'            => 0,
            'paid_revenue'      => 0.0,
            'unpaid_revenue'    => 0.0,
            'recycle_members'   => 0,
            'foodwaste_members' => 0,
            'annual_members'    => 0,
            'welfare_members'   => 0,
            'pending_adjust'    => 0,
            'pending_withdraws' => 0,
            'carbon_saved'      => 0.0,
            'emission_factors'  => 0,
        ];

        foreach ($organizations as $org) {
            $metrics = $this->collectOrganizationMetrics($org);
            $orgRows[] = $metrics;

            $totals['users']             += $metrics['users_count'];
            $totals['staff_users']       += $metrics['staff_count'];
            $totals['meters']            += $metrics['meters_count'];
            $totals['paid_revenue']      += $metrics['paid_revenue'];
            $totals['unpaid_revenue']    += $metrics['unpaid_revenue'];
            $totals['recycle_members']   += $metrics['recycle_count'];
            $totals['foodwaste_members'] += $metrics['foodwaste_count'];
            $totals['annual_members']    += $metrics['annual_count'];
            $totals['welfare_members']   += $metrics['welfare_count'];
            $totals['pending_adjust']    += $metrics['pending_adjust'];
            $totals['pending_withdraws'] += $metrics['pending_withdraws'];
            $totals['carbon_saved']      += $metrics['carbon_saved'];
        }

        $totals['emission_factors'] = $this->safeCount('envsogo_main', 'emission_factors');
        if ($totals['emission_factors'] === 0) {
            $totals['emission_factors'] = $this->safeCount(Config::get('database.default'), 'emission_factors');
        }

        // Fallback if organizations table had no rows but active DB has records
        if ($organizations->isEmpty()) {
            $fallbackConn = Config::get('database.default');
            $totals['users'] = $this->safeCount($fallbackConn, 'users');
            $totals['meters'] = $this->safeCount($fallbackConn, 'tw_meter_infos', ['status' => 'active']);
        }

        $focusOrgId = $activeOrg?->id ?? ($organizations->first()?->id);
        $monthlyTrend = $this->collectMonthlyTrend($activeOrg);
        $recentEvents = $this->collectRecentAuditEvents($activeOrg);

        $orgTypeBreakdown = $organizations
            ->groupBy(fn ($o) => $o->orgType?->org_type_name ?? 'อื่นๆ')
            ->map(fn ($grp, $label) => "{$label} {$grp->count()} แห่ง")
            ->values()
            ->implode(' · ');

        $readinessSummary = [
            'ready_orgs'    => collect($orgRows)->where('readiness_score', 3)->count(),
            'missing_wf'    => collect($orgRows)->where('has_workflow', false)->count(),
            'missing_qr'    => collect($orgRows)->where('has_qr', false)->count(),
            'missing_admin' => collect($orgRows)->where('has_admin', false)->count(),
        ];

        return view('superadmin.dashboard', compact(
            'organizations',
            'orgTypes',
            'orgRows',
            'activeOrg',
            'focusOrgId',
            'isGlobalContext',
            'totals',
            'monthlyTrend',
            'recentEvents',
            'orgTypeBreakdown',
            'readinessSummary'
        ));
    }

    /**
     * รวบรวมสถิติและความพร้อมขององค์กรเดียวอย่างปลอดภัย (รองรับทั้ง Tenant DB แยก และ Shared DB)
     */
    private function collectOrganizationMetrics(Organization $org): array
    {
        $conn = $this->resolveReadConnectionForOrg($org);
        $orgId = (int) $org->id;

        // Users & Admin/Staff counts live on envsogo_main (or active connection)
        $userConn = Schema::connection('envsogo_main')->hasTable('users') ? 'envsogo_main' : $conn;
        $usersCount = $this->safeCount($userConn, 'users', ['org_id_fk' => $orgId]);

        $hasOrgAdmin = false;
        $staffCount = 0;
        if (Schema::connection($userConn)->hasTable('model_has_roles') && Schema::connection($userConn)->hasTable('roles')) {
            $roleStats = DB::connection($userConn)->table('users')
                ->join('model_has_roles', function ($j) {
                    $j->on('users.id', '=', 'model_has_roles.model_id')
                        ->where('model_has_roles.model_type', '=', \App\Models\User::class);
                })
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('users.org_id_fk', $orgId)
                ->select('roles.name', DB::raw('COUNT(DISTINCT users.id) as cnt'))
                ->groupBy('roles.name')
                ->get();

            foreach ($roleStats as $r) {
                if (in_array($r->name, ['Admin', 'Super Admin'], true)) {
                    $hasOrgAdmin = true;
                }
                if (!in_array($r->name, ['User', 'Tabwater User', 'Recycle Bank User', 'Annual Trash User'], true)) {
                    $staffCount += (int) $r->cnt;
                }
            }
        }

        $metersCount = $this->safeCount($conn, 'tw_meter_infos', ['org_id_fk' => $orgId, 'status' => 'active']);
        $paidRevenue = $this->safeSum($conn, 'tw_invoice', 'totalpaid', ['org_id_fk' => $orgId, 'status' => 'paid']);
        $unpaidRevenue = Schema::connection($conn)->hasTable('tw_invoice')
            ? (float) DB::connection($conn)->table('tw_invoice')
                ->where('org_id_fk', $orgId)
                ->whereIn('status', ['invoice', 'owe'])
                ->sum('totalpaid')
            : 0.0;

        $recycleCount = $this->safeActiveMemberCount($conn, 'kp_recycle_bank_members', $orgId, 'status', '=', 'active');
        $foodwasteCount = Schema::connection($conn)->hasTable('food_waste_accounts') && Schema::connection($conn)->hasColumn('food_waste_accounts', 'org_id_fk')
            ? (int) DB::connection($conn)->table('food_waste_accounts')->where('org_id_fk', $orgId)->count()
            : $this->safeCount($conn, 'foodwaste_user_preferences', ['org_id_fk' => $orgId, 'status' => 1]);
        $annualCount = $this->safeActiveMemberCount($conn, 'annual_trash_subscriptions', $orgId, 'status', '!=', 'inactive');
        $welfareCount = $this->safeCount($conn, 'welfare_members', ['org_id_fk' => $orgId]);

        $pendingAdjust = $this->safeCount($conn, 'tw_invoice_adjustment_requests', ['org_id_fk' => $orgId, 'status' => 'pending']);
        $pendingWithdraws = $this->safeCount($conn, 'kp_money_requests', ['org_id_fk' => $orgId, 'status' => 'pending']);
        $carbonSaved = $this->safeSum($conn, 'kp_purchase_transactions', 'total_carbon_saved', ['org_id_fk' => $orgId]);

        $hasWorkflow = !empty($org->tabwater_adjust_workflow_id);
        $hasQr = !empty($org->payment_qr_type) && $org->payment_qr_type !== 'none';
        $readinessScore = (int) $hasOrgAdmin + (int) $hasWorkflow + (int) $hasQr;

        $fullName = trim(($org->orgType?->org_type_name ?? '') . ($org->org_name ?? ''));
        if ($fullName === '') {
            $fullName = $org->org_name ?? "Org #{$orgId}";
        }

        return [
            'id'                => $orgId,
            'name'              => $fullName,
            'short_name'        => $org->org_name,
            'type_name'         => $org->orgType?->org_type_name ?? 'อปท.',
            'code'              => $org->org_code ?? '-',
            'database'          => $org->org_database ?: Config::get('database.connections.envsogo_main.database'),
            'connection'        => $conn,
            'province'          => $org->provinces?->province_name ?? '-',
            'users_count'       => $usersCount,
            'staff_count'       => $staffCount,
            'meters_count'      => $metersCount,
            'paid_revenue'      => $paidRevenue,
            'unpaid_revenue'    => $unpaidRevenue,
            'recycle_count'     => $recycleCount,
            'foodwaste_count'   => $foodwasteCount,
            'annual_count'      => $annualCount,
            'welfare_count'     => $welfareCount,
            'pending_adjust'    => $pendingAdjust,
            'pending_withdraws' => $pendingWithdraws,
            'carbon_saved'      => $carbonSaved,
            'has_admin'         => $hasOrgAdmin,
            'has_workflow'      => $hasWorkflow,
            'has_qr'            => $hasQr,
            'readiness_score'   => $readinessScore,
        ];
    }

    /**
     * แนวโน้มรายรับค่าน้ำและหน่วยใช้น้ำ 6 เดือนล่าสุด
     */
    private function collectMonthlyTrend(?Organization $activeOrg): array
    {
        $conn = $activeOrg ? $this->resolveReadConnectionForOrg($activeOrg) : Config::get('database.default');
        $labels = [];
        $paidSeries = [];
        $unitsSeries = [];

        $startMonth = Carbon::now()->startOfMonth()->subMonths(5);
        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $startMonth->copy()->addMonths($i);
            $key = $m->format('Y-m');
            $buckets[$key] = [
                'label' => $m->locale('th')->translatedFormat('M y'),
                'paid'  => 0.0,
                'units' => 0.0,
            ];
        }

        if (Schema::connection($conn)->hasTable('tw_invoice')) {
            $query = DB::connection($conn)->table('tw_invoice')
                ->where('updated_at', '>=', $startMonth->toDateTimeString())
                ->select(
                    DB::raw("DATE_FORMAT(updated_at, '%Y-%m') as ym"),
                    DB::raw("SUM(CASE WHEN status = 'paid' THEN totalpaid ELSE 0 END) as paid_sum"),
                    DB::raw("SUM(COALESCE(water_used, 0)) as units_sum")
                )
                ->groupBy('ym');

            if ($activeOrg) {
                $query->where('org_id_fk', $activeOrg->id);
            }

            foreach ($query->get() as $row) {
                if (isset($buckets[$row->ym])) {
                    $buckets[$row->ym]['paid'] = round((float) $row->paid_sum, 2);
                    $buckets[$row->ym]['units'] = round((float) $row->units_sum, 0);
                }
            }
        }

        foreach ($buckets as $b) {
            $labels[] = $b['label'];
            $paidSeries[] = $b['paid'];
            $unitsSeries[] = $b['units'];
        }

        return [
            'labels' => $labels,
            'paid'   => $paidSeries,
            'units'  => $unitsSeries,
        ];
    }

    /**
     * กิจกรรมและการอนุมัติแก้ไขบิล/มิเตอร์ล่าสุด
     */
    private function collectRecentAuditEvents(?Organization $activeOrg): array
    {
        $conn = $activeOrg ? $this->resolveReadConnectionForOrg($activeOrg) : Config::get('database.default');
        $events = [];

        if (Schema::connection($conn)->hasTable('tw_adjustment_audit_logs')) {
            $query = DB::connection($conn)->table('tw_adjustment_audit_logs')
                ->orderByDesc('id')
                ->limit(6);

            if ($activeOrg) {
                $query->where('org_id_fk', $activeOrg->id);
            }

            $rows = $query->get();
            $actorIds = $rows->pluck('actor_id')->filter()->unique()->values();
            $actors = $actorIds->isNotEmpty()
                ? DB::connection('envsogo_main')->table('users')->whereIn('id', $actorIds)->get()->keyBy('id')
                : collect();

            foreach ($rows as $row) {
                $actor = $row->actor_id ? $actors->get($row->actor_id) : null;
                $actorName = $actor
                    ? (trim(($actor->firstname ?? '') . ' ' . ($actor->lastname ?? '')) ?: ($actor->username ?? 'ระบบ'))
                    : 'ระบบ';
                $actionMap = [
                    'submitted'       => ['label' => 'ส่งคำขอแก้ไขบิล/มิเตอร์', 'badge' => 'info'],
                    'step_approved'   => ['label' => 'อนุมัติตามสายงาน', 'badge' => 'primary'],
                    'final_approved'  => ['label' => 'อนุมัติและปรับยอดบิลแล้ว', 'badge' => 'success'],
                    'rejected'        => ['label' => 'ไม่อนุมัติคำขอ', 'badge' => 'danger'],
                    'cancelled'       => ['label' => 'ยกเลิกคำขอ', 'badge' => 'secondary'],
                    'direct_updated'  => ['label' => 'ปรับปรุงเลขมิเตอร์โดยตรง', 'badge' => 'warning'],
                ];
                $meta = $actionMap[$row->action] ?? ['label' => $row->action, 'badge' => 'secondary'];

                $events[] = [
                    'title'      => "{$meta['label']} ({$row->request_no})",
                    'subtitle'   => "มิเตอร์ #{$row->meter_id_fk} · โดย {$actorName}" . ($row->remark ? " · {$row->remark}" : ''),
                    'badge'      => $meta['badge'],
                    'time_human' => $row->created_at ? Carbon::parse($row->created_at)->diffForHumans() : '-',
                ];
            }
        }

        return $events;
    }

    private function resolveReadConnectionForOrg(Organization $org): string
    {
        $defaultConn = Config::get('database.default', 'envsogo_main');
        $dbName = trim((string) ($org->org_database ?? ''));

        if ($dbName === '' || in_array($dbName, ['envsogo_main', Config::get('database.connections.envsogo_main.database')], true)) {
            return $defaultConn;
        }

        $currentTenantDb = Config::get('database.connections.tenant.database');
        if ($defaultConn === 'tenant' && $currentTenantDb === $dbName) {
            return 'tenant';
        }

        try {
            Config::set('database.connections.tenant_probe', array_merge(
                Config::get('database.connections.tenant', []),
                ['database' => $dbName]
            ));
            DB::purge('tenant_probe');
            DB::connection('tenant_probe')->getPdo();
            return 'tenant_probe';
        } catch (\Throwable $e) {
            return $defaultConn;
        }
    }

    private function safeActiveMemberCount(string $conn, string $table, int $orgId, string $statusCol, string $op, mixed $statusVal): int
    {
        try {
            if (!Schema::connection($conn)->hasTable($table)) {
                return 0;
            }
            if (Schema::connection($conn)->hasTable('users')) {
                return (int) DB::connection($conn)->table("{$table} as t")
                    ->join('users as u', 'u.id', '=', 't.user_id')
                    ->where("t.{$statusCol}", $op, $statusVal)
                    ->where(fn ($q) => $q->where('t.org_id_fk', $orgId)->orWhere('u.org_id_fk', $orgId))
                    ->distinct()
                    ->count('t.user_id');
            }
            return (int) DB::connection($conn)->table($table)
                ->where('org_id_fk', $orgId)
                ->where($statusCol, $op, $statusVal)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function safeCount(string $conn, string $table, array $wheres = []): int
    {
        try {
            if (!Schema::connection($conn)->hasTable($table)) {
                return 0;
            }
            $q = DB::connection($conn)->table($table);
            foreach ($wheres as $col => $val) {
                $q->where($col, $val);
            }
            return (int) $q->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function safeSum(string $conn, string $table, string $column, array $wheres = []): float
    {
        try {
            if (!Schema::connection($conn)->hasTable($table) || !Schema::connection($conn)->hasColumn($table, $column)) {
                return 0.0;
            }
            $q = DB::connection($conn)->table($table);
            foreach ($wheres as $col => $val) {
                $q->where($col, $val);
            }
            return (float) $q->sum($column);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }
}
