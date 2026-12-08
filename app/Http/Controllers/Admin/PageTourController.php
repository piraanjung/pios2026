<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageTour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PageTourController extends Controller
{
    public function lookup(Request $request)
    {
        $path = $request->query('path');
        $key = $request->query('key');

        $tour = PageTour::findForPath($path, $key);
        if (!$tour) {
            return response()->json(['found' => false]);
        }

        if (!$tour->is_active) {
            return response()->json([
                'found' => true,
                'disabled' => true,
            ]);
        }

        return response()->json([
            'found' => true,
            'disabled' => false,
            'tour' => [
                'id' => $tour->id,
                'tour_key' => $tour->tour_key,
                'route_pattern' => $tour->route_pattern,
                'title' => $tour->title,
                'steps' => $tour->steps ?? [],
            ],
        ]);
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $tours = PageTour::with('updater:id,firstname,lastname,username')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('menu_label', 'like', "%{$search}%")
                        ->orWhere('route_pattern', 'like', "%{$search}%")
                        ->orWhere('tour_key', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $menuTree = PageTour::buildMenuTree(null, false);
        $menuGroups = PageTour::MENU_GROUPS;

        return view('admin.tours.index', compact('tours', 'search', 'menuTree', 'menuGroups'));
    }

    public function fetch(Request $request)
    {
        if ($request->filled('id')) {
            $tour = PageTour::find($request->query('id'));
        } else {
            $tour = PageTour::findForPath($request->query('path'), $request->query('tour_key'));
        }

        if (!$tour) {
            return response()->json([
                'found' => false,
                'normalized_pattern' => $request->query('path')
                    ? PageTour::normalizePath((string) $request->query('path'))
                    : '',
            ]);
        }

        return response()->json([
            'found' => true,
            'tour' => $tour,
        ]);
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:page_tours,id',
            'tour_key' => 'nullable|string|max:120',
            'parent_id' => 'nullable|integer|exists:page_tours,id',
            'menu_group' => 'nullable|string|max:60',
            'route_pattern' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'menu_label' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
            'show_in_manual' => 'nullable|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.selector' => 'required|string|max:500',
            'steps.*.title' => 'required|string|max:255',
            'steps.*.text' => 'required|string|max:2000',
            'steps.*.modal' => 'nullable|string|max:120',
        ]);

        $normalizedPattern = PageTour::normalizePath($validated['route_pattern']);
        $tourKey = trim((string) ($validated['tour_key'] ?? ''));
        if ($tourKey === '') {
            $slug = Str::slug(trim($normalizedPattern, '/'), '_');
            $tourKey = 'custom_' . ($slug !== '' ? $slug : 'home');
        }

        $cleanSteps = array_values(array_map(function ($step) {
            $item = [
                'selector' => trim((string) $step['selector']),
                'title' => trim((string) $step['title']),
                'text' => trim((string) $step['text']),
            ];
            if (!empty($step['modal'])) {
                $item['modal'] = trim((string) $step['modal']);
            }
            return $item;
        }, $validated['steps']));

        $nextSort = (int) (PageTour::max('sort_order') ?? 0) + 1;
        $attributes = [
            'route_pattern' => $normalizedPattern,
            'menu_group' => trim((string) ($validated['menu_group'] ?? 'tabwater')) ?: 'tabwater',
            'title' => trim($validated['title']),
            'menu_label' => !empty($validated['menu_label']) ? trim((string) $validated['menu_label']) : null,
            'steps' => $cleanSteps,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'show_in_manual' => array_key_exists('show_in_manual', $validated) ? (bool) $validated['show_in_manual'] : true,
            'updated_by' => Auth::id(),
        ];
        if (array_key_exists('parent_id', $validated)) {
            $attributes['parent_id'] = $validated['parent_id'];
        }
        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null) {
            $attributes['sort_order'] = (int) $validated['sort_order'];
        }

        if (!empty($validated['id'])) {
            $tour = PageTour::findOrFail($validated['id']);
            if (!empty($attributes['parent_id']) && (int) $attributes['parent_id'] === (int) $tour->id) {
                $attributes['parent_id'] = null;
            }
            $tour->update(array_merge(['tour_key' => $tourKey], $attributes));
        } else {
            $existingByRoute = PageTour::where('route_pattern', $normalizedPattern)->first();
            if ($existingByRoute) {
                $existingByRoute->update($attributes);
                $tour = $existingByRoute->fresh();
            } else {
                $attributes['sort_order'] = $attributes['sort_order'] ?? $nextSort;
                $tour = PageTour::updateOrCreate(['tour_key' => $tourKey], $attributes);
            }
        }

        PageTour::clearManifestCache();

        return response()->json([
            'success' => true,
            'message' => 'บันทึกขั้นตอนการสอนเรียบร้อยแล้ว',
            'tour' => $tour,
        ]);
    }

    /**
     * บันทึกลำดับหัวข้อ, การจัดกลุ่ม และ Submenu ใน /manual (Drag & Drop จาก Super Admin)
     */
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:page_tours,id',
            'items.*.parent_id' => 'nullable|integer|exists:page_tours,id',
            'items.*.menu_group' => 'nullable|string|max:60',
            'items.*.menu_label' => 'nullable|string|max:255',
            'items.*.sort_order' => 'required|integer|min:0',
            'items.*.show_in_manual' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['items'] as $row) {
                $id = (int) $row['id'];
                $parentId = !empty($row['parent_id']) ? (int) $row['parent_id'] : null;
                if ($parentId === $id) {
                    $parentId = null;
                }
                PageTour::where('id', $id)->update([
                    'parent_id' => $parentId,
                    'menu_group' => trim((string) ($row['menu_group'] ?? 'tabwater')) ?: 'tabwater',
                    'menu_label' => isset($row['menu_label']) && trim((string) $row['menu_label']) !== ''
                        ? trim((string) $row['menu_label'])
                        : null,
                    'sort_order' => (int) $row['sort_order'],
                    'show_in_manual' => array_key_exists('show_in_manual', $row) ? (bool) $row['show_in_manual'] : true,
                    'updated_by' => Auth::id(),
                ]);
            }
        });

        PageTour::clearManifestCache();

        return response()->json([
            'success' => true,
            'message' => 'บันทึกลำดับเมนูและ Submenu สำหรับ /manual เรียบร้อยแล้ว',
        ]);
    }

    public function toggle(PageTour $pageTour)
    {
        $pageTour->update([
            'is_active' => !$pageTour->is_active,
            'updated_by' => Auth::id(),
        ]);
        PageTour::clearManifestCache();

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'is_active' => $pageTour->is_active]);
        }

        return back()->with('success', 'อัปเดตสถานะการแสดงผลเรียบร้อยแล้ว');
    }

    public function destroy(PageTour $pageTour)
    {
        // หากหัวข้อหลักถูกลบ ให้ Submenu เลื่อนขึ้นมาเป็นหัวข้อหลักแทนไม่หายไป
        PageTour::where('parent_id', $pageTour->id)->update(['parent_id' => null]);
        $pageTour->delete();
        PageTour::clearManifestCache();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'ลบชุดขั้นตอนการสอนที่กำหนดเองแล้ว');
    }
}
