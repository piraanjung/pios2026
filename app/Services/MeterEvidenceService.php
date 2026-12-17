<?php

namespace App\Services;

use App\Models\Tabwater\TwInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MeterEvidenceService
{
    public const KEEP_BILLING_PERIODS = 2;
    public const TARGET_MAX_BYTES = 22528; // ~22 KB (target ~20 KB with slight header margin)

    /**
     * Save compressed meter reading evidence photo to public/uploads/meter_evidence/...
     * and return the relative URL path stored in meter_photo_url.
     */
    public static function storeBase64Evidence(TwInvoice $invoice, ?string $base64Data): ?string
    {
        if (empty($base64Data) || !is_string($base64Data)) {
            return null;
        }

        $payload = trim($base64Data);
        if (str_contains($payload, ',')) {
            [, $payload] = explode(',', $payload, 2);
        }

        $binary = base64_decode($payload, true);
        if ($binary === false || $binary === '') {
            return null;
        }

        $imgInfo = @getimagesizefromstring($binary);
        if (!$imgInfo || !in_array($imgInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        // Server-side safety net: if GD is available and image is PNG/WebP or > 30 KB, normalize to small JPEG (~20 KB)
        $ext = 'jpg';
        if (function_exists('imagecreatefromstring') && (strlen($binary) > 30720 || ($imgInfo['mime'] ?? '') !== 'image/jpeg')) {
            $normalized = self::recompressToSmallJpeg($binary, self::TARGET_MAX_BYTES);
            if ($normalized !== null) {
                $binary = $normalized;
            } else {
                $ext = match ($imgInfo['mime']) {
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };
            }
        } elseif (($imgInfo['mime'] ?? '') !== 'image/jpeg') {
            $ext = $imgInfo['mime'] === 'image/png' ? 'png' : 'webp';
        }

        $orgId = (int) ($invoice->org_id_fk ?: 0);
        $periodId = (int) ($invoice->inv_period_id_fk ?: 0);
        $relativeDir = "uploads/meter_evidence/org_{$orgId}/period_{$periodId}";
        $absDir = public_path($relativeDir);
        File::ensureDirectoryExists($absDir);

        $fileName = sprintf('inv_%d_%s_%s.%s', $invoice->id, now()->format('YmdHis'), Str::lower(Str::random(4)), $ext);
        $relativePath = "{$relativeDir}/{$fileName}";

        if ($invoice->meter_photo_url && $invoice->meter_photo_url !== 'complete') {
            self::deletePhysicalFile($invoice->meter_photo_url);
        }

        File::put(public_path($relativePath), $binary);

        return $relativePath;
    }

    /**
     * Recompress raw image binary using GD so file size stays around <= ~20 KB.
     */
    private static function recompressToSmallJpeg(string $binary, int $targetBytes): ?string
    {
        $src = @imagecreatefromstring($binary);
        if (!$src) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return null;
        }

        $maxWidths = [480, 380, 320, 260];
        $qualities = [70, 55, 42, 30];
        $bestOutput = null;

        foreach ($maxWidths as $maxW) {
            $scale = $origW > $maxW ? ($maxW / $origW) : 1.0;
            $dstW = max(1, (int) round($origW * $scale));
            $dstH = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($dstW, $dstH);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);

            foreach ($qualities as $q) {
                ob_start();
                imagejpeg($dst, null, $q);
                $out = ob_get_clean();

                if ($out !== false) {
                    $bestOutput = $out;
                    if (strlen($out) <= $targetBytes) {
                        imagedestroy($dst);
                        imagedestroy($src);
                        return $out;
                    }
                }
            }

            imagedestroy($dst);
        }

        imagedestroy($src);
        return $bestOutput;
    }

    /**
     * Delete physical meter photo evidence safely if inside uploads/meter_evidence.
     */
    public static function deletePhysicalFile(?string $relativePath): bool
    {
        $clean = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if ($clean === '' || $clean === 'complete' || !str_starts_with($clean, 'uploads/meter_evidence/')) {
            return false;
        }

        $absPath = public_path($clean);
        if (File::exists($absPath) && is_file($absPath)) {
            File::delete($absPath);
            $parentDir = dirname($absPath);
            if (File::isDirectory($parentDir) && count(File::allFiles($parentDir)) === 0) {
                @rmdir($parentDir);
            }
            return true;
        }

        return false;
    }

    /**
     * When billing periods exceed KEEP_BILLING_PERIODS (2), delete older photo files
     * and update meter_photo_url column to 'complete' in tw_invoice and tw_invoice_history.
     */
    public static function cleanupExpiredEvidenceForOrg(?int $orgId, int $keepPeriods = self::KEEP_BILLING_PERIODS): array
    {
        $summary = [
            'org_id' => $orgId,
            'kept_period_ids' => [],
            'expired_period_ids' => [],
            'deleted_files' => 0,
            'updated_rows' => 0,
        ];

        $hasMainCol = Schema::hasTable('tw_invoice') && Schema::hasColumn('tw_invoice', 'meter_photo_url');
        $hasHistCol = Schema::hasTable('tw_invoice_history') && Schema::hasColumn('tw_invoice_history', 'meter_photo_url');
        if (!$hasMainCol && !$hasHistCol) {
            return $summary;
        }

        $periodIds = collect();
        if (Schema::hasTable('tw_invoice')) {
            $periodIds = $periodIds->merge(
                DB::table('tw_invoice')
                    ->when($orgId !== null, fn ($q) => $q->where('org_id_fk', $orgId))
                    ->whereNotNull('inv_period_id_fk')
                    ->distinct()
                    ->pluck('inv_period_id_fk')
            );
        }
        if (Schema::hasTable('tw_invoice_history')) {
            $periodIds = $periodIds->merge(
                DB::table('tw_invoice_history')
                    ->when($orgId !== null, fn ($q) => $q->where('org_id_fk', $orgId))
                    ->whereNotNull('inv_period_id_fk')
                    ->distinct()
                    ->pluck('inv_period_id_fk')
            );
        }

        $uniquePeriodIds = $periodIds->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->values();
        if ($uniquePeriodIds->count() <= $keepPeriods) {
            $summary['kept_period_ids'] = $uniquePeriodIds->all();
            return $summary;
        }

        // Order billed periods newest -> oldest using invoice_period startdate, then id
        $orderedPeriodIds = DB::table('invoice_period')
            ->whereIn('id', $uniquePeriodIds->all())
            ->orderByDesc('startdate')
            ->orderByDesc('id')
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->values();

        // Append any orphan period IDs not found in invoice_period table (ordered desc)
        $missingIds = $uniquePeriodIds->diff($orderedPeriodIds)->sortDesc()->values();
        $orderedAll = $orderedPeriodIds->merge($missingIds)->values()->all();

        $kept = array_slice($orderedAll, 0, $keepPeriods);
        $expired = array_slice($orderedAll, $keepPeriods);

        $summary['kept_period_ids'] = $kept;
        $summary['expired_period_ids'] = $expired;

        if (empty($expired)) {
            return $summary;
        }

        $tablesToClean = [];
        if ($hasMainCol) {
            $tablesToClean[] = 'tw_invoice';
        }
        if ($hasHistCol) {
            $tablesToClean[] = 'tw_invoice_history';
        }

        foreach ($tablesToClean as $table) {
            $rows = DB::table($table)
                ->when($orgId !== null, fn ($q) => $q->where('org_id_fk', $orgId))
                ->whereIn('inv_period_id_fk', $expired)
                ->whereNotNull('meter_photo_url')
                ->where('meter_photo_url', '!=', '')
                ->where('meter_photo_url', '!=', 'complete')
                ->get(['id', 'meter_photo_url']);

            if ($rows->isEmpty()) {
                continue;
            }

            foreach ($rows as $row) {
                try {
                    if (self::deletePhysicalFile($row->meter_photo_url)) {
                        $summary['deleted_files']++;
                    }
                } catch (\Throwable $e) {
                    Log::warning("MeterEvidenceService: failed to delete {$row->meter_photo_url}: " . $e->getMessage());
                }
            }

            $ids = $rows->pluck('id')->all();
            $affected = DB::table($table)
                ->whereIn('id', $ids)
                ->update(['meter_photo_url' => 'complete']);

            $summary['updated_rows'] += $affected;
        }

        return $summary;
    }

    /**
     * Clean expired evidence photos across all organizations present in invoice tables.
     */
    public static function cleanupAllOrgs(int $keepPeriods = self::KEEP_BILLING_PERIODS): array
    {
        $orgIds = collect();
        foreach (['tw_invoice', 'tw_invoice_history'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'meter_photo_url')) {
                $orgIds = $orgIds->merge(
                    DB::table($table)
                        ->whereNotNull('meter_photo_url')
                        ->where('meter_photo_url', '!=', '')
                        ->where('meter_photo_url', '!=', 'complete')
                        ->distinct()
                        ->pluck('org_id_fk')
                );
            }
        }

        $uniqueOrgIds = $orgIds->unique()->values();
        $results = [];
        foreach ($uniqueOrgIds as $orgId) {
            $results[] = self::cleanupExpiredEvidenceForOrg($orgId !== null ? (int) $orgId : null, $keepPeriods);
        }

        return $results;
    }
}
