<?php

namespace App\Support;

use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationSignatory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class OrgPrintHelper
{
    public static function resolve(?int $orgId = null, ?Organization $preloadedOrg = null): array
    {
        $resolvedOrgId = $orgId
            ?: (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : 0)
            ?: (int) (Auth::user()?->org_id_fk ?? 0);

        $org = $preloadedOrg;
        if ($org) {
            $org->loadMissing(['orgType', 'zones', 'tambons', 'districts', 'provinces']);
        } elseif ($resolvedOrgId > 0) {
            $org = Organization::on('envsogo_main')
                ->with(['orgType', 'zones', 'tambons', 'districts', 'provinces'])
                ->find($resolvedOrgId);
        }

        if (!$org) {
            $org = Organization::on('envsogo_main')
                ->with(['orgType', 'zones', 'tambons', 'districts', 'provinces'])
                ->first();
        }

        $effectiveOrgId = (int) ($org?->id ?? $resolvedOrgId ?? 0);
        $orgTypeName = trim((string) ($org?->orgType?->name ?? ''));
        $rawOrgName = trim((string) ($org?->org_name ?? ''));
        $orgName = trim($orgTypeName . $rawOrgName);
        $deptName = trim((string) ($org?->org_dept_name ?? '')) ?: 'กิจการประปา';

        $zoneName = trim((string) ($org?->zones?->zone_name ?? ''));
        $addressLine = trim((string) ($org?->org_address ?? ''));
        $tambon = trim((string) ($org?->tambons?->tambon_name ?? ''));
        $district = trim((string) ($org?->districts?->district_name ?? ''));
        $province = trim((string) ($org?->provinces?->province_name ?? ''));
        $zipcode = trim((string) ($org?->org_zipcode ?? ''));

        $addressParts = array_filter([
            $zoneName,
            $addressLine,
            $tambon !== '' ? 'ตำบล' . $tambon : '',
            $district !== '' ? 'อำเภอ' . $district : '',
            $province !== '' ? 'จังหวัด' . $province : '',
            $zipcode,
        ]);

        $phone = trim((string) ($org?->org_dept_phone ?: ($org?->org_phone ?? '')));
        $logoFile = trim((string) ($org?->org_logo_img ?? ''));
        $logoUrl = $logoFile !== '' ? asset('logo/' . $logoFile) : asset('logo/ko_envsogo.png');

        $billerDigits = preg_replace('/\D+/', '', (string) ($org?->payment_qr_id ?? ''));
        $rawTaxDigits = preg_replace('/\D+/', '', (string) ($org?->org_tax_id ?? ''));
        $taxDigits = $rawTaxDigits !== ''
            ? $rawTaxDigits
            : (strlen($billerDigits) >= 13 ? substr($billerDigits, 0, 13) : '');
        $taxFormatted = strlen($taxDigits) === 13
            ? sprintf(
                '%s %s %s %s %s',
                substr($taxDigits, 0, 1),
                substr($taxDigits, 1, 4),
                substr($taxDigits, 5, 5),
                substr($taxDigits, 10, 2),
                substr($taxDigits, 12, 1)
            )
            : ($taxDigits !== '' ? $taxDigits : '-');

        $signatories = self::resolveSignatories($effectiveOrgId, $org, $orgName);

        return [
            'org' => $org,
            'org_id' => $effectiveOrgId,
            'org_name' => $orgName,
            'org_type_name' => $orgTypeName,
            'raw_org_name' => $rawOrgName,
            'dept_name' => $deptName,
            'address' => $addressLine,
            'zone_name' => $zoneName,
            'tambon' => $tambon,
            'district' => $district,
            'province' => $province,
            'zipcode' => $zipcode,
            'full_address' => implode(' ', $addressParts),
            'phone' => $phone,
            'logo_img' => $logoFile,
            'logo_url' => $logoUrl,
            'biller_id' => $billerDigits,
            'tax_id' => $taxDigits,
            'tax_id_formatted' => $taxFormatted,
            'vat_percent' => (float) ($org?->vat ?? 0),
            'payment_expired_days' => (int) ($org?->payment_expired_days ?? 15),
            'receipt_print_mode' => in_array($org?->receipt_print_mode, ['preprinted', 'a4'], true)
                ? $org->receipt_print_mode
                : 'preprinted',
            'signatories' => $signatories,
        ];
    }

    private static function resolveSignatories(int $orgId, ?Organization $org, string $orgName): array
    {
        $rows = collect();
        if ($orgId > 0 && Schema::connection('envsogo_main')->hasTable('organization_signatories')) {
            $rows = OrganizationSignatory::with('user')
                ->where('org_id_fk', $orgId)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $roleStaffCache = null;
        $getRoleStaff = function () use (&$roleStaffCache, $orgId) {
            if ($roleStaffCache !== null) {
                return $roleStaffCache;
            }
            if ($orgId <= 0) {
                return $roleStaffCache = collect();
            }
            return $roleStaffCache = User::on('envsogo_main')
                ->with('roles:id,name')
                ->where('org_id_fk', $orgId)
                ->where('status', 'active')
                ->orderBy('id')
                ->get(['id', 'prefix', 'firstname', 'lastname', 'username', 'signature_img']);
        };

        $findUserByRoles = function (array $exactRoleNames, array $roleKeywords) use ($getRoleStaff): ?array {
            $users = $getRoleStaff();
            if ($users->isEmpty()) {
                return null;
            }

            $pickBest = function ($candidates) {
                if ($candidates->isEmpty()) {
                    return null;
                }
                return $candidates->first(fn ($u) => !empty($u->signature_img)) ?? $candidates->first();
            };

            foreach ($exactRoleNames as $targetRole) {
                $matched = $users->filter(fn ($u) => $u->roles->contains(fn ($r) => strcasecmp((string) $r->name, $targetRole) === 0));
                if ($best = $pickBest($matched)) {
                    $matchedRole = $best->roles->first(fn ($r) => strcasecmp((string) $r->name, $targetRole) === 0);
                    return ['user' => $best, 'role_name' => $matchedRole?->name];
                }
            }

            foreach ($roleKeywords as $kw) {
                $matched = $users->filter(fn ($u) => $u->roles->contains(fn ($r) => mb_stripos((string) $r->name, $kw) !== false));
                if ($best = $pickBest($matched)) {
                    $matchedRole = $best->roles->first(fn ($r) => mb_stripos((string) $r->name, $kw) !== false);
                    return ['user' => $best, 'role_name' => $matchedRole?->name];
                }
            }

            return null;
        };

        $pick = function (
            string $key,
            array $titleKeywords,
            ?string $fallbackName,
            ?string $fallbackImg,
            string $defaultTitle,
            array $exactRoles = [],
            array $roleKeywords = []
        ) use ($rows, $findUserByRoles) {
            $match = $rows->first(fn ($s) => $s->position_key === $key);
            if (!$match && !empty($titleKeywords)) {
                $match = $rows->first(function ($s) use ($titleKeywords) {
                    $title = (string) ($s->position_title ?? '');
                    foreach ($titleKeywords as $kw) {
                        if (str_contains($title, $kw)) {
                            return true;
                        }
                    }
                    return false;
                });
            }

            if ($match) {
                $u = $match->user;
                $userFull = $u ? trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')) : '';
                $name = trim((string) ($match->display_name ?: $userFull));
                $sigImg = $match->signature_img ?: ($u?->signature_img ?: $fallbackImg);
                if ($name !== '') {
                    return [
                        'name' => $name,
                        'position' => trim((string) ($match->position_title ?: $defaultTitle)),
                        'signature_img' => $sigImg,
                    ];
                }
            }

            $trimmedFallbackName = trim((string) ($fallbackName ?? ''));
            if ($trimmedFallbackName !== '') {
                return [
                    'name' => $trimmedFallbackName,
                    'position' => $defaultTitle,
                    'signature_img' => $fallbackImg,
                ];
            }

            // Fallback: ค้นหาเจ้าหน้าที่จาก Role ในองค์กรโดยอัตโนมัติ (พร้อม users.signature_img ถ้ามี)
            if ($roleHit = $findUserByRoles($exactRoles, $roleKeywords)) {
                $u = $roleHit['user'];
                $full = trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? ''));
                return [
                    'name' => $full !== '' ? $full : $u->username,
                    'position' => $match?->position_title ?: $defaultTitle,
                    'signature_img' => $fallbackImg ?: ($u->signature_img ?: null),
                ];
            }

            return [
                'name' => '',
                'position' => $defaultTitle,
                'signature_img' => $fallbackImg,
            ];
        };

        return [
            'org_head' => $pick(
                'org_head',
                ['นายก', 'หัวหน้าหน่วยงาน', 'ปลัด'],
                $org?->org_head_name,
                $org?->org_head_license_img,
                $orgName !== '' ? ('ผู้บริหาร' . $orgName) : 'หัวหน้าหน่วยงาน',
                ['Admin', 'ผู้บริหาร', 'นายก', 'ปลัด'],
                ['นายก', 'ปลัด', 'หัวหน้าหน่วยงาน', 'ผู้บริหาร']
            ),
            'fin_head' => $pick(
                'fin_head',
                ['คลัง', 'การเงิน', 'จัดเก็บ'],
                $org?->fin_head_name,
                $org?->fin_head_license_img,
                'ผู้อำนวยการกองคลัง',
                ['Finance Header', 'Finance Staff'],
                ['คลัง', 'การเงิน', 'จัดเก็บ']
            ),
            'tw_head' => $pick(
                'tw_head',
                ['ประปา', 'ช่าง', 'บริการ'],
                $org?->tw_head_name,
                $org?->tw_head_license_img,
                'หัวหน้างานประปา',
                ['Tabwater Header', 'Tabwater Staff'],
                ['ประปา', 'ช่าง', 'บริการ']
            ),
        ];
    }
}
