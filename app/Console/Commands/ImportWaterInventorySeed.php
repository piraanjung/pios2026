<?php

namespace App\Console\Commands;

use App\Models\InvCategory;
use App\Models\InvItem;
use App\Models\InvItemDetail;
use App\Models\InvLocation;
use App\Models\InvUnit;
use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportWaterInventorySeed extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'inv:import-water-seed
                            {--file= : Path to the HTML file containing const SEED}
                            {--org-id=1 : Target organization ID (organizations.id)}';

    /**
     * The console command description.
     */
    protected $description = 'Import material registry SEED data from water stock HTML file into inv_ tables';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->option('file')
            ?: 'C:\Users\Lenovo\Desktop\ระบบบริหารวัสดุคงคลัง กิจการประปา (2).html';

        if (!is_file($filePath)) {
            $this->error("ไม่พบไฟล์: {$filePath}");
            return self::FAILURE;
        }

        $html = file_get_contents($filePath);
        if ($html === false || !preg_match('/const\s+SEED\s*=\s*(\{.*?\});/s', $html, $matches)) {
            $this->error('ไม่พบข้อมูล const SEED = {...}; ในไฟล์ HTML');
            return self::FAILURE;
        }

        $seed = json_decode($matches[1], true);
        if (!is_array($seed) || empty($seed['items'])) {
            $this->error('ไม่สามารถแปลงข้อมูล SEED JSON ได้ หรือไม่มีรายการวัสดุ');
            return self::FAILURE;
        }

        $orgId = (int) $this->option('org-id');
        if (!DB::table('organizations')->where('id', $orgId)->exists()) {
            $this->error("ไม่พบ organization id={$orgId} ในตาราง organizations");
            return self::FAILURE;
        }

        $fy = $seed['org']['fy'] ?? '2570';
        $openingLot = "OPENING-{$fy}";

        $stats = [
            'units' => 0,
            'categories' => 0,
            'items' => 0,
            'opening_lots' => 0,
        ];

        DB::transaction(function () use ($seed, $orgId, $openingLot, &$stats) {
            // 1. Units
            $unitNames = collect($seed['lists']['units'] ?? [])
                ->merge(collect($seed['items'])->pluck('unit'))
                ->map(fn ($u) => trim((string) $u))
                ->filter()
                ->unique();

            $unitMap = [];
            foreach ($unitNames as $unitName) {
                $unit = InvUnit::firstOrCreate([
                    'org_id_fk' => $orgId,
                    'name' => $unitName,
                ]);
                if ($unit->wasRecentlyCreated) {
                    $stats['units']++;
                }
                $unitMap[$unitName] = $unit->id;
            }

            // 2. Categories
            $defaultWorkflowId = DB::table('approval_workflows')
                ->where('org_id_fk', $orgId)
                ->value('id') ?? DB::table('approval_workflows')->value('id');

            $catMap = [];
            foreach ($seed['cats'] ?? [] as $cat) {
                $dbCat = InvCategory::firstOrCreate(
                    [
                        'org_id_fk' => $orgId,
                        'name' => trim((string) $cat['name']),
                    ],
                    [
                        'approval_workflow_id' => $defaultWorkflowId,
                    ]
                );
                if ($dbCat->wasRecentlyCreated) {
                    $stats['categories']++;
                }
                $catMap[$cat['id']] = [
                    'id' => $dbCat->id,
                    'pre' => $cat['pre'] ?? '',
                ];
            }

            // 3. Default Supplier, Location, Receiver for Opening Stock Lots
            $defaultSupplierId = Supplier::where('org_id_fk', $orgId)->value('id')
                ?? Supplier::create([
                    'org_id_fk' => $orgId,
                    'department' => 'กิจการประปา',
                    'name' => 'ยอดยกมา / คลังพัสดุกิจการประปา',
                ])->id;

            $defaultLocationId = InvLocation::where('org_id_fk', $orgId)->value('id')
                ?? InvLocation::create([
                    'org_id_fk' => $orgId,
                    'department' => 'กิจการประปา',
                    'location' => 'คลังพัสดุกิจการประปา',
                    'description' => 'สถานที่จัดเก็บวัสดุเริ่มต้น',
                ])->id;

            $defaultReceiverId = DB::table('users')
                ->where('org_id_fk', $orgId)
                ->value('id') ?? DB::table('users')->value('id');

            // 4. Items & Opening Stock Lots
            foreach ($seed['items'] as $item) {
                $catInfo = $catMap[$item['cat']] ?? null;
                $isChemical = ($catInfo['pre'] ?? '') === 'SC';
                $unitName = trim((string) ($item['unit'] ?? ''));
                $unitPrice = (float) ($item['price'] ?? 0);

                $dbItem = InvItem::updateOrCreate(
                    [
                        'org_id_fk' => $orgId,
                        'code' => trim((string) $item['code']),
                    ],
                    [
                        'inv_category_id_fk' => $catInfo['id'] ?? null,
                        'inv_unit_id_fk' => $unitMap[$unitName] ?? null,
                        'name' => trim((string) $item['name']),
                        'unit' => $unitName,
                        'unit_price' => $unitPrice,
                        'min_stock' => (int) ($item['min'] ?? 0),
                        'is_chemical' => $isChemical,
                        'return_required' => false,
                    ]
                );
                $stats['items']++;

                $openQty = (float) ($item['open'] ?? 0);
                if ($openQty > 0) {
                    $detail = InvItemDetail::updateOrCreate(
                        [
                            'inv_item_id_fk' => $dbItem->id,
                            'lot_number' => $openingLot,
                        ],
                        [
                            'supplier_id_fk' => $defaultSupplierId,
                            'location_id_fk' => $defaultLocationId,
                            'received_by' => $defaultReceiverId,
                            'reference_doc' => 'ยอดยกมา',
                            'initial_qty' => $openQty,
                            'current_qty' => $openQty,
                            'unit_price' => $unitPrice,
                            'conversion_rate' => 1,
                            'received_date' => now()->toDateString(),
                            'status' => 'ACTIVE',
                        ]
                    );
                    if ($detail->wasRecentlyCreated) {
                        $stats['opening_lots']++;
                    }
                }
            }
        });

        $this->info("นำเข้าข้อมูลสำเร็จ (org_id_fk={$orgId}):");
        $this->line("- หน่วยนับ (inv_units) เพิ่มใหม่: {$stats['units']}");
        $this->line("- หมวดหมู่ (inv_categories) เพิ่มใหม่: {$stats['categories']}");
        $this->line("- รายการวัสดุ (inv_items) ทั้งหมด: {$stats['items']}");
        $this->line("- ยอดยกมา (inv_item_details, {$openingLot}) เพิ่มใหม่: {$stats['opening_lots']}");

        return self::SUCCESS;
    }
}
