<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaymentSearchNullSafetyTest extends TestCase
{
    public function test_payment_search_view_renders_safely_when_meter_info_or_budgetyear_is_null(): void
    {
        $invByBudgetYear = collect([
            collect([
                [
                    'id' => 216,
                    'inv_no' => 'SWAT17000216',
                    'full_inv_no' => 'SWAT17000216',
                    'acc_trans_id_fk' => 99,
                    'updated_at' => '2026-12-16 10:00:00',
                    'lastmeter' => 10,
                    'currentmeter' => 25,
                    'water_used' => 15,
                    'inv_type' => 'u',
                    'paid' => 75,
                    'vat' => 0,
                    'totalpaid' => 75,
                    'status' => 'paid',
                    'tw_meter_infos' => null,
                    'invoice_period' => [
                        'id' => 1,
                        'inv_p_name' => 'ธ.ค. 2569',
                        'budgetyear_id' => 17,
                        'budgetyear' => null,
                    ],
                ],
            ]),
        ]);

        $html = view('payment.search', [
            'zones' => collect(),
            'invoice_period' => null,
            'inv_periods' => collect(),
            'users' => collect(),
            'orgInfos' => ['org_name' => 'เทศบาลทดสอบ'],
            'searchMode' => 'user',
            'statusFilter' => 'paid',
            'searchedMeter' => null,
            'periodReceipts' => collect(),
            'periodSubzones' => collect(),
            'deletedRecords' => collect(),
            'deletedSubzones' => collect(),
            'selectedPeriod' => null,
            'inv_by_budgetyear' => $invByBudgetYear,
        ])->render();

        $this->assertStringContainsString('SWAT17000216', $html);
        $this->assertStringContainsString('75.00', $html);
    }

    public function test_payment_search_view_renders_deleted_mode_and_deleted_badges(): void
    {
        $deletedRecords = collect([
            [
                'meter_id' => 8099,
                'meternumber' => 'TW-0001-8099',
                'submeter_name' => '',
                'meter_status' => 'deleted',
                'user_name' => 'นายทดสอบ ยกเลิก',
                'address' => '99/1',
                'zone_id' => 2,
                'zone_name' => 'หมู่ 8',
                'subzone_id' => 2,
                'subzone_name' => 'หมู่ 8',
                'last_meter_recording' => 450,
                'deleted_invoice_count' => 1,
                'paid_invoice_count' => 2,
                'deleted_total' => 120.0,
                'updated_at' => '16/12/2026 15:00',
                'items' => [
                    [
                        'id' => 901,
                        'inv_no' => 'INV6900901',
                        'period_name' => 'ธ.ค. 2569',
                        'lastmeter' => 440,
                        'currentmeter' => 450,
                        'water_used' => 10,
                        'totalpaid' => 120.0,
                    ],
                ],
            ],
        ]);

        $deletedModeHtml = view('payment.search', [
            'zones' => collect(),
            'invoice_period' => null,
            'inv_periods' => collect(),
            'users' => collect(),
            'orgInfos' => ['org_name' => 'เทศบาลทดสอบ'],
            'searchMode' => 'deleted',
            'statusFilter' => 'deleted',
            'searchedMeter' => null,
            'periodReceipts' => collect(),
            'periodSubzones' => collect(),
            'deletedRecords' => $deletedRecords,
            'deletedSubzones' => collect([['id' => 2, 'label' => 'หมู่ 8 / หมู่ 8']]),
            'selectedPeriod' => null,
            'inv_by_budgetyear' => [],
        ])->render();

        $this->assertStringContainsString('TW-0001-8099', $deletedModeHtml);
        $this->assertStringContainsString('นายทดสอบ ยกเลิก', $deletedModeHtml);
        $this->assertStringContainsString('ยกเลิกมิเตอร์ (deleted)', $deletedModeHtml);
        $this->assertStringContainsString('ดูประวัติย้อนหลัง', $deletedModeHtml);

        $deletedInvoiceHtml = view('payment.search', [
            'zones' => collect(),
            'invoice_period' => null,
            'inv_periods' => collect(),
            'users' => collect(),
            'orgInfos' => ['org_name' => 'เทศบาลทดสอบ'],
            'searchMode' => 'user',
            'statusFilter' => 'all',
            'searchedMeter' => null,
            'periodReceipts' => collect(),
            'periodSubzones' => collect(),
            'deletedRecords' => collect(),
            'deletedSubzones' => collect(),
            'selectedPeriod' => null,
            'inv_by_budgetyear' => collect([
                collect([
                    [
                        'id' => 901,
                        'inv_no' => 'INV6900901',
                        'full_inv_no' => 'INV6900901',
                        'acc_trans_id_fk' => null,
                        'updated_at' => '2026-12-16 15:00:00',
                        'lastmeter' => 440,
                        'currentmeter' => 450,
                        'water_used' => 10,
                        'inv_type' => 'u',
                        'paid' => 120,
                        'vat' => 0,
                        'totalpaid' => 120,
                        'status' => 'deleted',
                        'tw_meter_infos' => [
                            'meter_id' => 8099,
                            'meternumber' => 'TW-0001-8099',
                            'status' => 'deleted',
                            'meter_address' => '99/1',
                            'user' => [
                                'firstname' => 'นายทดสอบ',
                                'lastname' => 'ยกเลิก',
                                'address' => '99/1',
                            ],
                        ],
                        'invoice_period' => [
                            'id' => 1,
                            'inv_p_name' => 'ธ.ค. 2569',
                            'budgetyear_id' => 17,
                            'budgetyear' => [
                                'id' => 17,
                                'budgetyear_name' => '2569',
                                'status' => 'active',
                            ],
                        ],
                    ],
                ]),
            ]),
        ])->render();

        $this->assertStringContainsString('มิเตอร์นี้ถูกยกเลิกแล้ว (Status: deleted)', $deletedInvoiceHtml);
        $this->assertStringContainsString('ข้อมูลอ้างอิงย้อนหลัง (ไม่สามารถพิมพ์ใบเสร็จได้)', $deletedInvoiceHtml);
    }
}
