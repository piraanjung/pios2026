<?php

namespace App\Http\Controllers\KeptKaya;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\FoodWaste\FoodAnnualTrash;
use App\Models\FoodWaste\FoodAnnualTrashStocks;
use App\Models\FoodWaste\FoodwastIotbox; // ต้องใช้ Model ของ IoT Box เพื่อดึงข้อมูลมาแสดงในฟอร์ม
use App\Models\FoodWaste\FoodWasteUserPreference;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BinsController extends Controller
{
    public function index(Request $request)
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $orgInfos = Organization::getOrgName($orgId);
        $binPrefix = trim((string) $request->input('prefix', ($orgInfos['org_code'] ?? 'ORG') . '-B'));

        $query = FoodAnnualTrashStocks::with('foodwaste_bin', 'foodwaste_bin.fw_user_preference', 'foodwaste_bin.fw_user_preference.user')
            ->where('org_id_fk', $orgId)
            ->where('bin_type', 'annual');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('bin_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $summaryQuery = FoodAnnualTrashStocks::where('org_id_fk', $orgId)->where('bin_type', 'annual');
        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'available' => (clone $summaryQuery)->where('status', 'pending')->count(),
            'active' => (clone $summaryQuery)->where('status', 'active')->count(),
            'issues' => (clone $summaryQuery)->whereIn('status', ['damaged', 'removed'])->count(),
        ];

        $bins = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $nextCode = $binPrefix . str_pad($this->nextRunNumber($binPrefix), 4, '0', STR_PAD_LEFT);

        return view('keptkayas.bins.index', compact('bins', 'summary', 'binPrefix', 'nextCode'));
    }

    public function create()
    {
        return redirect()->route('keptkayas.bins.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'prefix' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
            'quantity' => 'required|integer|min:1|max:500',
            'description' => 'nullable|string|max:191',
            'status' => 'required|in:active,pending,damaged,removed',
        ]);

        $prefix = $validated['prefix'];
        $quantity = (int) $validated['quantity'];

        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $created = DB::transaction(function () use ($validated, $prefix, $quantity, $orgId) {
            $startNumber = $this->nextRunNumber($prefix, $orgId);
            $codes = collect(range($startNumber, $startNumber + $quantity - 1))
                ->map(fn($number) => $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT));

            if (FoodAnnualTrashStocks::whereIn('bin_code', $codes)->exists()) {
                throw ValidationException::withMessages([
                    'prefix' => 'พบรหัสถังซ้ำในชุดที่จะสร้าง กรุณาลองใหม่อีกครั้ง',
                ]);
            }

            foreach ($codes as $code) {
                FoodAnnualTrashStocks::create([
                    'bin_code' => $code,
                    'bin_type' => 'annual',
                    'org_id_fk' => $orgId,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'],
                ]);
            }

            return [$codes->first(), $codes->last()];
        });

        return redirect()->route('keptkayas.bins.index')
            ->with('success', 'สร้างรหัสถัง ' . $quantity . ' ใบ ตั้งแต่ ' . $created[0] . ' ถึง ' . $created[1]);
    }

    public function previewCodes(Request $request)
    {
        $validated = $request->validate([
            'prefix' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
            'quantity' => 'required|integer|min:1|max:500',
        ]);

        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $startNumber = $this->nextRunNumber($validated['prefix'], $orgId);
        $endNumber = $startNumber + (int) $validated['quantity'] - 1;

        return response()->json([
            'start_code' => $validated['prefix'] . str_pad((string) $startNumber, 4, '0', STR_PAD_LEFT),
            'end_code' => $validated['prefix'] . str_pad((string) $endNumber, 4, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * รายชื่อผู้ใช้สำหรับ Select2 ค้นหา (AJAX) ในหน้า /keptkayas/bins
     */
    public function userOptions(Request $request)
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $search = trim((string) $request->input('q', ''));

        $users = User::query()
            ->where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('firstname', 'like', $like)
                        ->orWhere('lastname', 'like', $like)
                        ->orWhere('username', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('address', 'like', $like);
                });
            })
            ->orderBy('firstname')
            ->orderBy('lastname')
            ->limit(30)
            ->get(['id', 'prefix', 'firstname', 'lastname', 'phone', 'address']);

        return response()->json([
            'results' => $users->map(function ($user) {
                $name = trim(($user->prefix ?? '') . ($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));
                $extra = array_filter([
                    $user->phone ?: null,
                    $user->address ?: null,
                ]);

                return [
                    'id' => $user->id,
                    'text' => $name . (count($extra) ? ' · ' . implode(' · ', $extra) : ''),
                ];
            })->values(),
        ]);
    }

    /**
     * ผูกผู้ใช้กับถังขยะ (foodwaste_bin_stocks -> foodwaste_bins + foodwaste_user_preferences)
     */
    public function bindUser(Request $request, $bin)
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);

        $request->validate([
            'user_id' => 'required|integer',
        ], [
            'user_id.required' => 'กรุณาเลือกผู้ใช้ที่ต้องการผูกกับถัง',
        ]);

        $stock = FoodAnnualTrashStocks::where('org_id_fk', $orgId)->findOrFail($bin);
        $user = User::where('org_id_fk', $orgId)->findOrFail($request->integer('user_id'));

        DB::transaction(function () use ($stock, $user, $orgId) {
            $pref = FoodWasteUserPreference::firstOrCreate(
                ['org_id_fk' => $orgId, 'user_id' => $user->id],
                ['status' => 1]
            );

            $foodBin = FoodAnnualTrash::where('org_id_fk', $orgId)
                ->where('bin_code', $stock->bin_code)
                ->first();

            if ($foodBin) {
                $foodBin->update([
                    'u_pref_id_fk' => $pref->id,
                    'bin_code_fk' => $stock->id,
                ]);
            } else {
                FoodAnnualTrash::create([
                    'org_id_fk' => $orgId,
                    'u_pref_id_fk' => $pref->id,
                    'bin_code_fk' => $stock->id,
                    'bin_code' => $stock->bin_code,
                    'bin_type' => $stock->bin_type ?: 'annual',
                    'status' => 'active',
                ]);
            }

            if ($stock->status === 'pending') {
                $stock->update(['status' => 'active']);
            }
        });

        $userName = trim(($user->prefix ?? '') . ($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));

        return redirect()->route('keptkayas.bins.index')
            ->with('success', 'ผูกผู้ใช้ ' . ($userName !== '' ? $userName : $user->username) . ' กับถัง ' . $stock->bin_code . ' เรียบร้อยแล้ว');
    }

    private function nextRunNumber(string $prefix, ?int $orgId = null): int
    {
        $escapedPrefix = addcslashes($prefix, '%_\\');

        return (int) FoodAnnualTrashStocks::where('bin_type', 'annual')
            ->when($orgId, fn($q) => $q->where('org_id_fk', $orgId))
            ->where('bin_code', 'like', $escapedPrefix . '%')
            ->pluck('bin_code')
            ->map(function ($code) use ($prefix) {
                if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', $code, $matches)) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max() + 1;
    }

    public function show(FoodAnnualTrashStocks $bin)
    {
        // ยังไม่มีหน้ารายละเอียดถัง ให้กลับไปหน้ารายการ
        return redirect()->route('keptkayas.bins.index');
    }

    public function edit(FoodAnnualTrashStocks $bin)
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        abort_unless((int) $bin->org_id_fk === $orgId, 404);
        $iotboxes = FoodwastIotbox::all();
        return view('foodwaste.bins.edit', compact('bin', 'iotboxes'));
    }

    public function update(Request $request, FoodAnnualTrashStocks $bin)
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        abort_unless((int) $bin->org_id_fk === $orgId, 404);

        // 1. Validation
        $request->validate([
            'bin_code' => 'required|string|unique:foodwaste_bin_stocks,bin_code,' . $bin->id . '|max:191',
            'status' => 'nullable|in:active,pending,damaged,removed',
            'description' => 'nullable|string|max:191',
        ]);

        // 2. อัปเดตข้อมูล
        $bin->update($request->only(['bin_code', 'status', 'description', 'bin_type']));

        return redirect()->route('keptkayas.bins.index')->with('success', 'อัปเดตข้อมูลสำเร็จ');
    }

    public function destroy(FoodAnnualTrashStocks $bin)
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        abort_unless((int) $bin->org_id_fk === $orgId, 404);
        $bin->delete();
        return redirect()->route('keptkayas.bins.index')->with('success', 'ลบข้อมูลสำเร็จ');
    }
}
