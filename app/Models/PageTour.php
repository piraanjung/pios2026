<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PageTour extends Model
{
    public const CACHE_KEY = 'envsogo_page_tours_manifest_v1';

    protected $fillable = [
        'tour_key',
        'parent_id',
        'menu_group',
        'route_pattern',
        'title',
        'menu_label',
        'steps',
        'is_active',
        'sort_order',
        'show_in_manual',
        'updated_by',
    ];

    protected $casts = [
        'steps' => 'array',
        'is_active' => 'boolean',
        'show_in_manual' => 'boolean',
        'sort_order' => 'integer',
        'parent_id' => 'integer',
    ];

    public const MENU_GROUPS = [
        'tabwater' => '💧 ระบบน้ำประปา',
        'keptkaya' => '♻️ ธนาคารขยะ & Kiosk',
        'welfare' => '🙏 กองทุนฌาปนกิจ',
        'mobile_acc' => '📱 แอปเจ้าหน้าที่ (/acc)',
        'admin' => '⚙️ ตั้งค่าส่วนกลาง',
    ];

    public static function normalizePath(string $path): string
    {
        $clean = '/' . trim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
        if ($clean !== '/') {
            $clean = preg_replace('#/\d+(?=/|$)#', '/*', $clean);
        }
        return $clean;
    }

    public static function cachedManifest(): array
    {
        try {
            if (!Schema::hasTable('page_tours')) {
                return ['active_patterns' => [], 'disabled_keys' => []];
            }
            return Cache::remember(self::CACHE_KEY, 3600, function () {
                $rows = self::query()->get(['tour_key', 'route_pattern', 'is_active']);
                return [
                    'active_patterns' => $rows->where('is_active', true)->pluck('route_pattern')->values()->all(),
                    'disabled_keys' => $rows->where('is_active', false)->pluck('tour_key')->values()->all(),
                ];
            });
        } catch (\Throwable $e) {
            return ['active_patterns' => [], 'disabled_keys' => []];
        }
    }

    public static function clearManifestCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function patternMatchesPath(string $pattern, string $path): bool
    {
        $normPattern = self::normalizePath($pattern);
        $normPath = self::normalizePath($path);
        if ($normPattern === $normPath) {
            return true;
        }
        $quoted = preg_quote($normPattern, '#');
        $regex = '#^' . str_replace('\*', '[^/]+', $quoted) . '$#';
        return (bool) preg_match($regex, $normPath);
    }

    public static function findForPath(?string $path, ?string $tourKey = null): ?self
    {
        try {
            if (!Schema::hasTable('page_tours')) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        if ($tourKey) {
            $byKey = self::where('tour_key', $tourKey)->first();
            if ($byKey) {
                return $byKey;
            }
        }

        if ($path) {
            $normPath = self::normalizePath($path);
            $exact = self::where('route_pattern', $normPath)->first();
            if ($exact) {
                return $exact;
            }
            foreach (self::all() as $row) {
                if (self::patternMatchesPath($row->route_pattern, $normPath)) {
                    return $row;
                }
            }
        }

        return null;
    }

    /**
     * สร้างต้นไม้เมนู (หัวข้อหลัก + Submenu) สำหรับแสดงใน /manual และหน้าจัดเรียง Super Admin
     */
    public static function buildMenuTree(?string $module = null, bool $onlyActiveManual = true): array
    {
        try {
            if (!Schema::hasTable('page_tours')) {
                return [];
            }
            $query = self::query()->orderBy('sort_order')->orderBy('id');
            if ($onlyActiveManual) {
                $query->where('is_active', true)->where('show_in_manual', true);
            }
            $rows = $query->get();
        } catch (\Throwable $e) {
            return [];
        }

        if ($module !== null) {
            // ในโหมด tabwater รวม admin เข้าไปด้วยหากยังไม่ได้แยกแท็บ admin
            $allowed = $module === 'tabwater' ? ['tabwater', 'admin'] : [$module];
            $rows = $rows->whereIn('menu_group', $allowed)->values();
        }

        $byParent = [];
        $ids = $rows->pluck('id')->all();
        foreach ($rows as $row) {
            $pid = ($row->parent_id && in_array($row->parent_id, $ids, true) && $row->parent_id !== $row->id)
                ? $row->parent_id
                : 0;
            $byParent[$pid][] = $row;
        }

        $roots = $byParent[0] ?? [];
        $tree = [];
        foreach ($roots as $root) {
            $tree[] = [
                'item' => $root,
                'children' => $byParent[$root->id] ?? [],
            ];
        }
        return $tree;
    }

    public function getDisplayLabelAttribute(): string
    {
        return trim((string) $this->menu_label) !== '' ? $this->menu_label : $this->title;
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
