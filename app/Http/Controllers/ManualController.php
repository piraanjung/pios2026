<?php

namespace App\Http\Controllers;

use App\Models\PageTour;
use Illuminate\Http\Request;

class ManualController extends Controller
{
    public function index()
    {
        return $this->show('tabwater');
    }

    public function show(string $module = 'tabwater')
    {
        $modules = $this->getModulesMeta();
        if (!array_key_exists($module, $modules)) {
            $module = 'tabwater';
        }

        $recordedMenuTree = PageTour::buildMenuTree($module, true);
        if (empty($recordedMenuTree)) {
            $recordedMenuTree = PageTour::buildMenuTree(null, true);
        }

        return view('manual.index', [
            'activeModule'     => $module,
            'modules'          => $modules,
            'recordedMenuTree' => $recordedMenuTree,
        ]);
    }

    protected function getModulesMeta(): array
    {
        return [
            'tabwater' => [
                'key'         => 'tabwater',
                'title'       => 'ระบบน้ำประปา (Tabwater)',
                'subtitle'    => 'การจัดการผู้ใช้งานกลาง, ผูกมิเตอร์ประปา, จดมิเตอร์, ออกบิล, รับชำระ และรายงาน',
                'icon'        => 'fa-droplet',
                'badge_color' => 'primary',
            ],
            'keptkaya' => [
                'key'         => 'keptkaya',
                'title'       => 'ธนาคารขยะ & ตู้ Kiosk',
                'subtitle'    => 'สมาชิกธนาคารขยะ, ราคากลาง vs ตู้ Kiosk, กระเป๋าเงิน/แต้ม และคำขอถอนเงิน',
                'icon'        => 'fa-recycle',
                'badge_color' => 'success',
            ],
            'welfare' => [
                'key'         => 'welfare',
                'title'       => 'กองทุนฌาปนกิจสงเคราะห์',
                'subtitle'    => 'สมุดบัญชีกองทุน, กำไรขายขยะล๊อตใหญ่, เงินฝากล่วงหน้า และสายการอนุมัติ',
                'icon'        => 'fa-hand-holding-heart',
                'badge_color' => 'danger',
            ],
            'mobile_acc' => [
                'key'         => 'mobile_acc',
                'title'       => 'แอปเจ้าหน้าที่ภาคสนาม (/acc)',
                'subtitle'    => 'จดมิเตอร์ออฟไลน์, รับซื้อขยะ, เก็บค่าฌาปนกิจ และพิมพ์ใบเสร็จ Bluetooth 58mm',
                'icon'        => 'fa-mobile-screen-button',
                'badge_color' => 'info',
            ],
        ];
    }
}
