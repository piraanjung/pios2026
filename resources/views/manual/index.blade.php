<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คู่มือการใช้งานระบบ EnvSoGo | {{ $modules[$activeModule]['title'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset('logo/ko_envsogo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; background: #f4f7fb; color: #1e293b; }
        .manual-hero {
            background: linear-gradient(135deg, #0f172a 0%, #0369a1 65%, #0ea5e9 100%);
            color: #fff;
            border-bottom-left-radius: 20px;
            border-bottom-right-radius: 20px;
        }
        .sidebar-sticky { position: sticky; top: 16px; }
        .toc-link {
            display: flex; align-items: center; gap: 8px;
            padding: 7px 10px; border-radius: 8px; color: #334155;
            text-decoration: none; font-size: 0.9rem; font-weight: 500;
        }
        .toc-link:hover, .toc-link.active { background: #e0f2fe; color: #0369a1; font-weight: 700; }
        .dep-step {
            display: flex; align-items: center; gap: 8px;
            padding: 8px 12px; border-radius: 12px; border: 1px solid #cbd5e1;
            background: #fff; text-decoration: none; color: #0f172a;
            font-size: 0.84rem; font-weight: 600; transition: all .15s ease;
        }
        .dep-step:hover { border-color: #0284c7; background: #f0f9ff; transform: translateY(-1px); }
        .dep-num {
            width: 24px; height: 24px; min-width: 24px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.75rem; font-weight: 700; color: #fff;
        }
        .step-card { border-left: 5px solid #0284c7 !important; }
        .step-card-green { border-left: 5px solid #10b981 !important; }
        .step-card-pink { border-left: 5px solid #be185d !important; }
        .step-card-info { border-left: 5px solid #0891b2 !important; }
        .req-badge { font-size: 0.76rem; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 3px 8px; border-radius: 6px; display: inline-block; }
        .ok-badge { font-size: 0.76rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 3px 8px; border-radius: 6px; display: inline-block; }
        .ui-mockup { border: 1px solid #cbd5e1; border-radius: 12px; background: #fff; overflow: hidden; }
        .ui-mockup-bar { background: #f1f5f9; padding: 6px 12px; border-bottom: 1px solid #e2e8f0; font-size: 11px; color: #475569; }
        .hotspot-pill {
            display: inline-flex; align-items: center; justify-content: center;
            width: 22px; height: 22px; border-radius: 50%; background: #ef4444; color: #fff;
            font-size: 11px; font-weight: 700; cursor: pointer; border: none;
            box-shadow: 0 0 0 3px rgba(239,68,68,.22);
        }
        .hotspot-pill.active, .hotspot-pill:hover { background: #991b1b; transform: scale(1.08); }
        .callout-row { padding: 8px 10px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; cursor: pointer; font-size: 0.85rem; }
        .callout-row.active, .callout-row:hover { border-color: #ef4444; background: #fef2f2; }
        /* Real UI Button / Switch Replicas */
        .ui-btn-pink {
            display: inline-flex; align-items: center; gap: 4px;
            background: linear-gradient(310deg, #7928CA 0%, #FF0080 100%);
            color: #fff; font-weight: 700; font-size: 11px; padding: 3px 10px;
            border-radius: 6px; box-shadow: 0 2px 5px rgba(255,0,128,.25); vertical-align: middle;
        }
        .ui-btn-info {
            display: inline-flex; align-items: center; gap: 4px;
            background: linear-gradient(310deg, #2152ff 0%, #21d4fd 100%);
            color: #fff; font-weight: 700; font-size: 11px; padding: 3px 10px;
            border-radius: 6px; vertical-align: middle;
        }
        .ui-btn-primary {
            display: inline-flex; align-items: center; gap: 4px;
            background: #0d6efd; color: #fff; font-weight: 700; font-size: 11px;
            padding: 3px 10px; border-radius: 6px; vertical-align: middle;
        }
        .ui-btn-green {
            display: inline-flex; align-items: center; gap: 4px;
            background: linear-gradient(310deg, #17ad37 0%, #7ad327 100%);
            color: #fff; font-weight: 700; font-size: 11px; padding: 3px 10px;
            border-radius: 6px; vertical-align: middle;
        }
        .ui-btn-red {
            display: inline-flex; align-items: center; gap: 4px;
            background: #dc3545; color: #fff; font-weight: 700; font-size: 11px;
            padding: 3px 10px; border-radius: 6px; vertical-align: middle;
        }
        .ui-btn-warn {
            display: inline-flex; align-items: center; gap: 4px;
            background: #ffc107; color: #000; font-weight: 700; font-size: 11px;
            padding: 3px 10px; border-radius: 6px; vertical-align: middle;
        }
        .ui-btn-pill-dark {
            display: inline-flex; align-items: center; gap: 4px;
            background: #1e293b; color: #fff; font-weight: 700; font-size: 11px;
            padding: 3px 10px; border-radius: 999px; vertical-align: middle;
        }
        .ui-pill-light {
            display: inline-flex; align-items: center; gap: 4px;
            background: #fff; color: #0f172a; border: 1px solid #cbd5e1;
            font-weight: 600; font-size: 11px; padding: 2px 9px; border-radius: 999px; vertical-align: middle;
        }
        .ui-switch-demo {
            background: #f8f9fa; border-radius: 10px; padding: 9px 12px;
            border-left: 4px solid #cb0c9f;
        }
        .ui-switch-demo.border-green { border-left-color: #198754; }
        .ui-switch-demo .form-check-input:checked {
            background-color: #1e293b; border-color: #1e293b;
        }
        .mob-card-mini {
            border-radius: 14px; padding: 10px 12px; color: #fff; font-weight: 700; font-size: 12px;
            display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 3px 8px rgba(0,0,0,.12);
        }
        .manual-card.search-hidden { display: none !important; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body>

    <header class="manual-hero py-3 mb-4 shadow-sm">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('logo/ko_envsogo.png') }}" alt="EnvSoGo" class="bg-white rounded-circle p-1" width="44" height="44" style="object-fit: contain;">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-primary rounded-pill">คู่มือออนไลน์ (สาธารณะ)</span>
                            <small class="text-white-50">ไม่ต้อง Login ก็ดูได้</small>
                        </div>
                        <h4 class="fw-bold mb-0">คู่มือระบบ EnvSoGo — เรียงตามลำดับขั้นตอน</h4>
                    </div>
                </div>
                <div class="d-flex gap-2 no-print">
                    <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fas fa-print me-1"></i> พิมพ์</button>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm rounded-pill px-3 fw-bold text-primary">กลับระบบ</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-light btn-sm rounded-pill px-3 fw-bold text-primary">Login จนท.</a>
                    @endauth
                </div>
            </div>

            <div class="row g-2 align-items-center mt-1 no-print">
                <div class="col-lg-8 d-flex flex-wrap gap-2">
                    @foreach($modules as $m)
                        <a href="{{ route('manual.show', $m['key']) }}"
                           class="btn btn-sm rounded-pill px-3 fw-bold {{ $activeModule === $m['key'] ? 'btn-warning text-dark' : 'btn-outline-light' }}">
                            <i class="fas {{ $m['icon'] }} me-1"></i> {{ $m['title'] }}
                        </a>
                    @endforeach
                </div>
                <div class="col-lg-4">
                    <input type="text" id="manualSearchInput" class="form-control form-control-sm rounded-pill border-0 px-3"
                           placeholder="🔍 ค้นหาคำสำคัญ เช่น ปีงบ, รอบบิล, Kiosk, QR...">
                </div>
            </div>
        </div>
    </header>

    <div class="container pb-5">
        <div class="row g-4">

            <!-- Left TOC -->
            <div class="col-lg-3 no-print">
                <div class="sidebar-sticky">
                    <div class="card border-0 shadow-sm rounded-4 mb-3">
                        <div class="card-body p-3">
                            <h6 class="fw-bold mb-2"><i class="fas fa-list-ol text-primary me-1"></i> ลำดับขั้นตอน</h6>
                            <nav class="d-flex flex-column gap-1" id="manualToc">
                                @if($activeModule === 'tabwater')
                                    <a href="#dep-map" class="toc-link active">🗺️ แผนผังลำดับบังคับ (0–5)</a>
                                    <a href="#step-0" class="toc-link">0. ตั้งค่าองค์กร &amp; โซน/สาย</a>
                                    <a href="#step-1" class="toc-link">1. ประเภทมิเตอร์ &amp; เรทค่าน้ำ</a>
                                    <a href="#step-2" class="toc-link">2. เพิ่ม User กลาง &amp; ผูกมิเตอร์</a>
                                    <a href="#step-3" class="toc-link">3. ปีงบ &rarr; รอบบิล &rarr; Invoice</a>
                                    <a href="#step-4" class="toc-link">4. จดมิเตอร์ &amp; รับชำระเงิน</a>
                                    <a href="#step-5" class="toc-link">5. แก้บิล, ตัดมิเตอร์ &amp; รายงาน</a>
                                    <a href="#faq-tabwater" class="toc-link">❓ ติดปัญหาทำไง (FAQ)</a>
                                @elseif($activeModule === 'keptkaya')
                                    <a href="#kp-dep" class="toc-link active">🗺️ ลำดับบังคับ (0–4)</a>
                                    <a href="#kp-0" class="toc-link">0. ตั้งค่าขยะ &amp; ราคารับซื้อ</a>
                                    <a href="#kp-1" class="toc-link">1. เพิ่ม User กลาง &rarr; สมาชิกขยะ</a>
                                    <a href="#kp-2" class="toc-link">2. รับซื้อหน้างาน vs ตู้ Kiosk</a>
                                    <a href="#kp-3" class="toc-link">3. โอนแต้ม / ร้านค้า / ถอนเงิน</a>
                                    <a href="#kp-4" class="toc-link">4. ขายล๊อตใหญ่ (ส่งเข้าฌาปนกิจ)</a>
                                @elseif($activeModule === 'welfare')
                                    <a href="#wf-dep" class="toc-link active">🗺️ ลำดับบังคับ (0–4)</a>
                                    <a href="#wf-0" class="toc-link">0. สายอนุมัติ &amp; ตั้งค่านโยบาย 3 ส่วน</a>
                                    <a href="#wf-1" class="toc-link">1. สมัครสมาชิกกองทุน (2 กลุ่ม)</a>
                                    <a href="#wf-2" class="toc-link">2. จัดการบัญชีกองทุน &amp; ฝากล่วงหน้า</a>
                                    <a href="#wf-3" class="toc-link">3. ยื่นเบิก &rarr; อนุมัติ &rarr; หักเงิน</a>
                                    <a href="#wf-4" class="toc-link">4. เจ้าหน้าที่เก็บส่วนต่างหน้างาน</a>
                                @else
                                    <a href="#mob-dep" class="toc-link active">🗺️ ขั้นตอนใช้งานแอป /acc</a>
                                    <a href="#mob-1" class="toc-link">1. ล็อกอิน &amp; เชื่อมเครื่องพิมพ์ 58mm</a>
                                    <a href="#mob-2" class="toc-link">2. 💧 งานประปา (Online/Offline)</a>
                                    <a href="#mob-3" class="toc-link">3. ♻️ ธนาคารขยะ (สแกน &amp; รับซื้อ)</a>
                                    <a href="#mob-4" class="toc-link">4. 🙏 กองทุนฌาปนกิจภาคสนาม</a>
                                @endif
                            </nav>
                        </div>
                    </div>

                    @if($activeModule === 'tabwater')
                        <div class="card border-0 shadow-sm rounded-4 mb-3">
                            <div class="card-body p-3">
                                <h6 class="fw-bold small mb-2">กรองตามหน้าที่</h6>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-xs btn-dark rounded-pill role-filter-btn" data-role="all">ทั้งหมด</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary rounded-pill role-filter-btn" data-role="admin">Admin</button>
                                    <button type="button" class="btn btn-xs btn-outline-info rounded-pill role-filter-btn" data-role="staff">จนท.จด</button>
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill role-filter-btn" data-role="finance">การเงิน</button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(!empty($recordedMenuTree) || (auth()->check() && auth()->user()->hasRole('Super Admin')))
                        <div class="card border-0 shadow-sm rounded-4" id="recordedManualSidebar">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold small mb-0 text-primary"><i class="fas fa-route me-1"></i> เมนูจากที่บันทึกไว้</h6>
                                    @if(auth()->check() && auth()->user()->hasRole('Super Admin'))
                                        <a href="{{ route('admin.tours.index') }}" target="_blank" class="badge bg-warning text-dark text-decoration-none" title="ลากปรับลำดับหัวข้อและ Submenu">
                                            ⚙️ จัดลำดับ
                                        </a>
                                    @endif
                                </div>

                                @if(!empty($recordedMenuTree))
                                    <nav class="d-flex flex-column gap-1 small">
                                        @foreach($recordedMenuTree as $node)
                                            @php $root = $node['item']; @endphp
                                            <a href="#rec-tour-{{ $root->id }}" class="toc-link fw-bold py-1">
                                                • {{ $root->display_label }}
                                            </a>
                                            @if(!empty($node['children']))
                                                <div class="ms-3 ps-2 border-start border-2 border-primary-subtle d-flex flex-column gap-1">
                                                    @foreach($node['children'] as $child)
                                                        <a href="#rec-tour-{{ $child->id }}" class="toc-link py-1 text-muted" style="font-size: 12px;">
                                                            ↳ {{ $child->display_label }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endforeach
                                    </nav>
                                @else
                                    <p class="text-muted mb-0" style="font-size: 12px;">
                                        ยังไม่มีเมนูที่บันทึกเอง — กด <a href="{{ route('admin.tours.index') }}" target="_blank">จัดการสอนใช้งาน</a> เพื่อนำเข้าหรืออัดเพิ่มจากหน้าจริง
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">

                @if(!empty($recordedMenuTree))
                    <section id="recorded-tours-section" class="card border-0 shadow-sm rounded-4 mb-3 manual-card border-start border-primary border-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold text-primary mb-0">🎬 เมนูขั้นตอนการใช้งาน (บันทึกจากการใช้งานจริง)</h5>
                                    <small class="text-muted">คลิกดูลำดับขั้นหรือกดปุ่มเพื่อเปิดหน้าจอพร้อมระบบ Spotlight จับมือทำทีละขั้น</small>
                                </div>
                                @if(auth()->check() && auth()->user()->hasRole('Super Admin'))
                                    <a href="{{ route('admin.tours.index') }}" target="_blank" class="btn btn-sm btn-outline-warning text-dark rounded-pill fw-bold">
                                        <i class="fas fa-arrows-alt me-1"></i> ลากปรับลำดับ &amp; Submenu
                                    </a>
                                @endif
                            </div>

                            <div class="d-flex flex-column gap-3">
                                @foreach($recordedMenuTree as $node)
                                    @php $root = $node['item']; @endphp
                                    <div id="rec-tour-{{ $root->id }}" class="border rounded-3 p-3 bg-light">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                            <div>
                                                <h6 class="fw-bold mb-0 text-dark">{{ $root->display_label }}</h6>
                                                <code class="text-xs text-muted">{{ $root->route_pattern }}</code>
                                            </div>
                                            @if(!str_contains($root->route_pattern, '*'))
                                                <a href="{{ url($root->route_pattern . '?tour=' . $root->tour_key) }}" target="_blank" class="btn btn-sm btn-primary rounded-pill px-3" style="font-size:12px;">
                                                    🎯 พาไปทำทีละขั้น
                                                </a>
                                            @endif
                                        </div>

                                        @if(is_array($root->steps) && count($root->steps) > 0)
                                            <ol class="small text-secondary ps-3 mb-0 d-flex flex-column gap-1">
                                                @foreach($root->steps as $st)
                                                    <li>
                                                        <strong class="text-dark">{{ $st['title'] ?? '' }}</strong>
                                                        @if(!empty($st['modal']))
                                                            <span class="badge bg-secondary" style="font-size:10px;">ใน Pop-up</span>
                                                        @endif
                                                        @if(!empty($st['text']))
                                                            — {{ $st['text'] }}
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @endif

                                        @if(!empty($node['children']))
                                            <div class="mt-3 ms-md-4 ps-3 border-start border-3 border-primary d-flex flex-column gap-2">
                                                @foreach($node['children'] as $child)
                                                    <div id="rec-tour-{{ $child->id }}" class="bg-white border rounded-3 p-2 p-md-3">
                                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                                            <div>
                                                                <span class="fw-bold text-primary small">↳ {{ $child->display_label }}</span>
                                                                <code class="text-xs text-muted ms-1">{{ $child->route_pattern }}</code>
                                                            </div>
                                                            @if(!str_contains($child->route_pattern, '*'))
                                                                <a href="{{ url($child->route_pattern . '?tour=' . $child->tour_key) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0" style="font-size:11px;">
                                                                    🎯 พาไปทำทีละขั้น
                                                                </a>
                                                            @endif
                                                        </div>
                                                        @if(is_array($child->steps) && count($child->steps) > 0)
                                                            <ol class="small text-secondary ps-3 mb-0">
                                                                @foreach($child->steps as $st)
                                                                    <li>
                                                                        <strong class="text-dark">{{ $st['title'] ?? '' }}</strong>
                                                                        @if(!empty($st['modal']))
                                                                            <span class="badge bg-secondary" style="font-size:10px;">ใน Pop-up</span>
                                                                        @endif
                                                                        @if(!empty($st['text']))
                                                                            — {{ $st['text'] }}
                                                                        @endif
                                                                    </li>
                                                                @endforeach
                                                            </ol>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

                @if($activeModule === 'tabwater')
                    <!-- ==================== TABWATER MANUAL ==================== -->
                    <section id="dep-map" class="card border-0 shadow-sm rounded-4 mb-3 manual-card" data-roles="admin staff finance">
                        <div class="card-body p-3 p-md-4">
                            <h5 class="fw-bold mb-1">🗺️ ลำดับบังคับของระบบน้ำประปา (ทำตามขั้น 0 &rarr; 5 ห้ามข้าม)</h5>
                            <p class="text-muted small mb-3">กดที่แต่ละขั้นเพื่อดูหน้าตาปุ่มจริงและเงื่อนไขที่ระบบบังคับก่อนทำงาน</p>
                            <div class="row g-2">
                                <div class="col-6 col-md-4"><a href="#step-0" class="dep-step"><span class="dep-num bg-secondary">0</span> องค์กร + โซน + สายจด</a></div>
                                <div class="col-6 col-md-4"><a href="#step-1" class="dep-step"><span class="dep-num bg-dark">1</span> ประเภทมิเตอร์ + เรท</a></div>
                                <div class="col-6 col-md-4"><a href="#step-2" class="dep-step"><span class="dep-num bg-info text-dark">2</span> User กลาง + ผูกมิเตอร์</a></div>
                                <div class="col-6 col-md-4"><a href="#step-3" class="dep-step"><span class="dep-num bg-danger">3</span> ปีงบ &rarr; รอบบิล &rarr; บิล</a></div>
                                <div class="col-6 col-md-4"><a href="#step-4" class="dep-step"><span class="dep-num bg-primary">4</span> จดมิเตอร์ &rarr; รับชำระ</a></div>
                                <div class="col-6 col-md-4"><a href="#step-5" class="dep-step"><span class="dep-num bg-success">5</span> แก้บิล / ตัดมิเตอร์ / รายงาน</a></div>
                            </div>
                        </div>
                    </section>

                    <!-- STEP 0 -->
                    <section id="step-0" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card" data-roles="admin">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h5 class="fw-bold mb-0"><span class="badge bg-secondary me-1">ขั้น 0</span> ตั้งค่าองค์กร, โซนหมู่บ้าน และสายจดมิเตอร์</h5>
                                <span class="badge bg-light text-dark border">ทำครั้งแรกครั้งเดียว</span>
                            </div>
                            <ul class="small text-secondary mb-2 ps-3 d-flex flex-column gap-2">
                                <li><strong>ตั้งค่าองค์กร:</strong> <a href="{{ url('/admin/settings') }}" target="_blank">/admin/settings</a> <a href="{{ url('/admin/settings?tour=org_settings_qr') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาไปทำทีละขั้น</a> กรอกชื่อ, VAT, วันครบกำหนดจ่าย และ QR Code ธนาคาร &rarr; กดปุ่ม <span class="ui-btn-primary"><i class="fas fa-save"></i> บันทึกทะเบียนองค์กร</span></li>
                                <li><strong>หมู่บ้าน (Zone) &amp; สายจด (Subzone):</strong> <a href="{{ url('/admin/zone') }}" target="_blank">/admin/zone</a> <a href="{{ url('/admin/zone?tour=zone_index') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> สร้างหมู่บ้านและซอย/สายให้ครบ</li>
                                <li><strong>ผูกเจ้าหน้าที่รับผิดชอบสาย:</strong> <a href="{{ url('/admin/undertaker_subzone') }}" target="_blank">/admin/undertaker_subzone</a> <a href="{{ url('/admin/undertaker_subzone?tour=undertaker_subzone') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> เลือกผู้ใช้สิทธิ์ <code>Tabwater Staff</code> ประจำสายจด</li>
                            </ul>
                            <div class="req-badge">⛔ ถ้าข้ามขั้นนี้: เพิ่ม User ลงหมู่บ้านไม่ได้ และแอปมือถือ (/acc) จะไม่เห็นรายชื่อสายจด</div>
                        </div>
                    </section>

                    <!-- STEP 1 -->
                    <section id="step-1" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card" data-roles="admin">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-dark me-1">ขั้น 1</span> สร้างประเภทมิเตอร์ &rarr; กำหนดอัตราค่าน้ำ</h5>
                            <ul class="small text-secondary mb-2 ps-3 d-flex flex-column gap-2">
                                <li><strong>1.1 ประเภทมิเตอร์:</strong> <a href="{{ url('/admin/metertype') }}" target="_blank">/admin/metertype</a> <a href="{{ url('/admin/metertype?tour=metertype_index') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> เพิ่มประเภท (เช่น บ้านอยู่อาศัย / ร้านค้า)</li>
                                <li><strong>1.2 อัตราค่าน้ำ:</strong> <a href="{{ url('/admin/meter_rates') }}" target="_blank">/admin/meter_rates</a> <a href="{{ url('/admin/meter_rates?tour=meter_rates_index') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> เลือกประเภทมิเตอร์ที่สร้าง &rarr; ตั้งราคาต่อหน่วย / ขั้นบันได &rarr; กดปุ่มบันทึก</li>
                            </ul>
                            <div class="req-badge">⛔ ถ้าข้ามขั้นนี้: หน้ารอบบิลจะขึ้นแจ้งเตือน <strong>"ยังไม่ได้ตั้งค่า ประเภทผู้ใช้น้ำ / อัตราค่าน้ำ"</strong> และกดสร้างบิลไม่ได้</div>
                        </div>
                    </section>

                    <!-- STEP 2 -->
                    <section id="step-2" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card" data-roles="admin">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h5 class="fw-bold mb-0"><span class="badge bg-info text-dark me-1">ขั้น 2</span> เพิ่ม "User กลาง" &rarr; นำมาเป็น "User น้ำประปา"</h5>
                                <span class="badge bg-info-subtle text-info">สำคัญ: 1 คน มี 1 User กลาง</span>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <div class="fw-bold text-success small mb-2">🅰️ ยังไม่มีชื่อในระบบเลย (คนใหม่)</div>
                                        <ol class="small text-secondary ps-3 mb-2 d-flex flex-column gap-2">
                                            <li>เข้า <a href="{{ url('/admin/users/create') }}" target="_blank">/admin/users/create</a> <a href="{{ url('/admin/users/create?tour=add_user') }}" target="_blank" class="btn btn-sm btn-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาไปทำทีละขั้น</a> กรอกข้อมูลแล้วบันทึก</li>
                                            <li>
                                                เปิดหน้าแก้ไข &rarr; เปิดสวิตช์
                                                <div class="ui-switch-demo mt-1 border">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" id="demoTabSwitch" checked onchange="document.getElementById('demoMeterFields').style.display = this.checked ? 'flex' : 'none';">
                                                        <label class="form-check-label fw-bold text-dark" for="demoTabSwitch" style="font-size: 12px;">💧 งานประปา (น้ำประปา)</label>
                                                    </div>
                                                    <div id="demoMeterFields" class="row g-1 mt-1 pt-1 border-top">
                                                        <div class="col-6"><span class="badge bg-white text-dark border w-100 text-start">ประเภทมิเตอร์</span></div>
                                                        <div class="col-6"><span class="badge bg-white text-dark border w-100 text-start">เลขเริ่มต้น: 0</span></div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li>กดปุ่ม <span class="ui-btn-pink">อัปเดตข้อมูล</span> หรือ <span class="ui-btn-info"><i class="fas fa-plus"></i> ผูกมิเตอร์น้ำประปาใหม่</span></li>
                                        </ol>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <div class="fw-bold text-primary small mb-2">🅱️ มีชื่อในส่วนกลางแล้ว (เช่น สมาชิกขยะเดิม)</div>
                                        <ol class="small text-secondary ps-3 mb-2 d-flex flex-column gap-2">
                                            <li><strong>ดึงหลายคน:</strong> เข้า <a href="{{ url('/tabwater/members/add') }}" target="_blank">/tabwater/members/add</a> <a href="{{ url('/tabwater/members/add?tour=bulk_tabwater_member') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาไปทำทีละขั้น</a> ☑️ ติ๊กเลือกชื่อ &rarr; เลือกประเภทมิเตอร์ &rarr; กดบันทึก</li>
                                            <li><strong>เปิดรายคน:</strong> เข้า <code>/admin/users/{id}/edit</code> &rarr; เปิดสวิตช์ <strong>💧 งานประปา</strong> &rarr; กด <span class="ui-btn-pink">อัปเดตข้อมูล</span></li>
                                            <li><strong>เพิ่มมิเตอร์เครื่องที่ 2:</strong> กดปุ่ม <span class="ui-btn-info"><i class="fas fa-plus"></i> ผูกมิเตอร์น้ำประปาใหม่</span> &rarr; <span class="ui-btn-info">บันทึกผูกมิเตอร์</span></li>
                                        </ol>
                                    </div>
                                </div>
                            </div>

                            <!-- Interactive Hotspot -->
                            <div class="row g-2 align-items-center mb-2">
                                <div class="col-lg-7">
                                    <div class="ui-mockup">
                                        <div class="ui-mockup-bar">จำลองหน้า <code>/admin/users/{id}/edit</code> (คลิกเลขเพื่อดูคำอธิบาย)</div>
                                        <div class="p-2 bg-light">
                                            <div class="row g-2">
                                                <div class="col-7">
                                                    <div class="bg-white rounded p-2 border h-100">
                                                        <div class="d-flex justify-content-between mb-1"><small class="fw-bold">ข้อมูล User กลาง</small><button type="button" class="hotspot-pill active" data-spot="1">1</button></div>
                                                        <div class="text-muted" style="font-size:11px;">ชื่อ / เบอร์ / เลขบัตรประชาชน</div>
                                                        <div class="d-flex justify-content-between mt-2"><small class="fw-bold">โซน / สาย (Subzone)</small><button type="button" class="hotspot-pill" data-spot="2">2</button></div>
                                                        <div class="text-muted" style="font-size:10px;">หมู่ 7 &rarr; ซอย/ชุมชน: หมู่ 7</div>
                                                    </div>
                                                </div>
                                                <div class="col-5">
                                                    <div class="bg-white rounded p-2 border">
                                                        <div class="d-flex justify-content-between align-items-center mb-1"><small class="fw-bold">สถานะบริการ</small><button type="button" class="hotspot-pill" data-spot="3">3</button></div>
                                                        <div class="p-1 mb-1 bg-light rounded border-start border-success border-3" style="font-size:10px;">⚪ ธนาคารขยะรีไซเคิล</div>
                                                        <div class="p-1 mb-1 bg-light rounded border-start border-warning border-3" style="font-size:10px;">🔘 ค่าขยะรายปี (เทศบาล)</div>
                                                        <div class="p-1 mb-2 rounded bg-light border-start border-primary border-3 d-flex justify-content-between align-items-center" style="font-size:10px;">
                                                            <strong class="text-dark">🔘 💧 งานประปา</strong>
                                                            <button type="button" class="hotspot-pill" style="width:18px;height:18px;font-size:10px;" data-spot="4">4</button>
                                                        </div>
                                                        <div class="text-center"><span class="ui-btn-pink w-100 justify-content-center">อัปเดตข้อมูล</span></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-5 d-flex flex-column gap-1">
                                    <div class="callout-row active" data-spot="1"><strong>1. ประวัติกลาง:</strong> ใช้ร่วมทุกบริการ ห้ามสร้างชื่อซ้ำ</div>
                                    <div class="callout-row" data-spot="2"><strong>2. โซน/สาย:</strong> ต้องตรงสายที่ Staff รับผิดชอบ</div>
                                    <div class="callout-row" data-spot="3"><strong>3. สวิตช์ขยะ:</strong> เปิดเฉพาะบริการที่สมัครจริง</div>
                                    <div class="callout-row" data-spot="4"><strong>4. สวิตช์ประปา:</strong> เปิด=สร้างมิเตอร์ / ปิด=ระงับชั่วคราว (ไม่ลบบิล)</div>
                                </div>
                            </div>
                            <div class="req-badge">⛔ ถ้าข้ามขั้นนี้ (ไม่มีมิเตอร์ <code>active</code>): เวลากดสร้างบิล จะไม่พบรายชื่อผู้ใช้น้ำในรอบบิล</div>
                        </div>
                    </section>

                    <!-- STEP 3 -->
                    <section id="step-3" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card" data-roles="admin">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h5 class="fw-bold mb-0"><span class="badge bg-danger me-1">ขั้น 3</span> สายโซ่รอบบิล: ปีงบประมาณ &rarr; รอบบิล &rarr; สร้าง Invoice</h5>
                                <span class="badge bg-danger-subtle text-danger">ต้องทำเรียง 3.1 &rarr; 3.2 &rarr; 3.3</span>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 h-100 bg-light">
                                        <div class="fw-bold text-dark small mb-1">3.1 ปีงบประมาณ</div>
                                        <div class="small text-secondary mb-2">เข้า <a href="{{ url('/admin/budgetyear') }}" target="_blank">/admin/budgetyear</a> <a href="{{ url('/admin/budgetyear?tour=budgetyear_to_period') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> กด <span class="ui-btn-primary">สร้างปีงบประมาณ</span> แล้วตั้งสถานะ <code>active</code></div>
                                        <div class="req-badge">ถ้าไม่ทำ: สร้างรอบบิลไม่ได้</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 h-100 bg-light">
                                        <div class="fw-bold text-dark small mb-1">3.2 รอบบิลประจำเดือน</div>
                                        <div class="small text-secondary mb-2">เข้า <a href="{{ url('/admin/invoice_period') }}" target="_blank">/admin/invoice_period</a> <a href="{{ url('/admin/invoice_period?tour=invoice_period') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> เปิดเดือนที่ต้องการเป็น <span class="badge bg-primary">รอบบิลปัจจุบัน (Active)</span></div>
                                        <div class="req-badge">ถ้าไม่ทำ: หน้า /invoice เด้งออก</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 h-100 bg-light">
                                        <div class="fw-bold text-dark small mb-1">3.3 สร้างใบแจ้งหนี้ประจำรอบ</div>
                                        <div class="small text-secondary mb-2">กดปุ่ม <span class="ui-btn-green"><i class="fas fa-plus-circle"></i> สร้างใบแจ้งหนี้</span> เพื่อออกเลข <code>inv_no</code> ให้ทุกมิเตอร์</div>
                                        <div class="req-badge">ถ้าไม่ทำ: จดมิเตอร์ไม่ได้</div>
                                    </div>
                                </div>
                            </div>
                            <div class="ok-badge">✅ หมายเหตุ: เลขที่ใบแจ้งหนี้ (inv_no) รันต่อเนื่องใน 1 ปีงบประมาณ และรีเซ็ตเป็น 00001 อัตโนมัติเมื่อขึ้นปีงบใหม่</div>
                        </div>
                    </section>

                    <!-- STEP 4 -->
                    <section id="step-4" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card" data-roles="staff finance">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-primary me-1">ขั้น 4</span> จดมิเตอร์, ออกบิล และรับชำระเงิน</h5>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 h-100 bg-light">
                                        <div class="fw-bold text-info small mb-1">📱 4.1 จดเลขมิเตอร์ &amp; พิมพ์ใบแจ้งหนี้</div>
                                        <p class="small text-secondary mb-2">จดผ่านแอป <a href="{{ url('/acc') }}" target="_blank">/acc</a> กดการ์ด <span class="mob-card-mini" style="background: linear-gradient(135deg,#0284c7,#38bdf8);">💧 งานประปา</span> &rarr; <span class="ui-pill-light">จดมิเตอร์ประปา</span> หรือบนเว็บ <a href="{{ url('/invoice') }}" target="_blank">/invoice</a> <a href="{{ url('/invoice?tour=invoice_index') }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาดูหน้า /invoice</a></p>
                                        <span class="req-badge">ต้องผ่านขั้น 0, 1, 2, 3 ก่อน</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 h-100 bg-light">
                                        <div class="fw-bold text-success small mb-1">💵 4.2 รับชำระค่าน้ำประปา</div>
                                        <p class="small text-secondary mb-2">เข้า <a href="{{ url('/payment') }}" target="_blank">/payment</a> <a href="{{ url('/payment?tour=payment_collect') }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาไปทำทีละขั้น</a> ค้นหาจากเลขมิเตอร์/ชื่อ &rarr; กดปุ่ม <span class="ui-btn-green">รับชำระเงิน</span> หรือเลือกหลายบิลแล้วกด <span class="ui-btn-info">ชำระหลายรายการ</span></p>
                                        <span class="req-badge">ต้องมีบิลที่จดเลขแล้ว (ขั้น 4.1)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- STEP 5 -->
                    <section id="step-5" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card" data-roles="admin finance">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-success me-1">ขั้น 5</span> แก้บิล, ติดตามหนี้ &amp; รายงานส่งคลัง</h5>
                            <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                                <li><strong>ขอแก้ไขเลขมิเตอร์/บิล:</strong> <a href="{{ url('/tabwater/members') }}" target="_blank">/tabwater/members</a> <a href="{{ url('/tabwater/members?tour=tabwater_members') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> กดขอแก้ไข &rarr; รออนุมัติที่ <a href="{{ url('/tabwater/adjustments') }}" target="_blank">/tabwater/adjustments</a> <a href="{{ url('/tabwater/adjustments?tour=tabwater_adjustments') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาตรวจ</a></li>
                                <li><strong>ค้างเกินเกณฑ์ (cutmeter_count):</strong> ออกใบเตือน <a href="{{ url('/admin/owepaper/index') }}" target="_blank">/admin/owepaper/index</a> <a href="{{ url('/admin/owepaper/index?tour=owepaper_index') }}" target="_blank" class="btn btn-sm btn-outline-warning text-dark rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> &rarr; สั่งตัด/ต่อมิเตอร์ <a href="{{ url('/cutmeter') }}" target="_blank">/cutmeter</a> <a href="{{ url('/cutmeter?tour=cutmeter_index') }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> กด <span class="ui-btn-primary">พิมพ์เอกสาร</span> / <span class="ui-btn-info">Export Excel</span></li>
                                <li><strong>รายงาน:</strong> สมุดอ่านมาตร (ป.31) <code>/reports/meter_record_history</code>, สมุดคุม (ป.17) <code>/reports/p17</code></li>
                            </ul>
                        </div>
                    </section>

                    <!-- FAQ -->
                    <section id="faq-tabwater" class="card border-0 shadow-sm rounded-4 manual-card" data-roles="admin staff finance">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-3">❓ ติดปัญหาทำไง (FAQ ฉบับย่อ)</h5>
                            <div class="accordion accordion-flush small" id="tabwaterFaq">
                                <div class="accordion-item">
                                    <h2 class="accordion-header"><button class="accordion-button fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">เพิ่ม User แล้ว แต่ไม่มีรายชื่อในรอบบิล / แอปจดมิเตอร์?</button></h2>
                                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#tabwaterFaq">
                                        <div class="accordion-body text-secondary">เช็ก 3 ข้อ: (1) มิเตอร์เป็น <code>active</code> หรือยัง (2) Subzone ตรงกับที่ผูกใน <code>/admin/undertaker_subzone</code> ไหม (3) กด <span class="ui-btn-green">+ สร้างใบแจ้งหนี้</span> ของรอบเดือนนั้นหรือยัง</div>
                                    </div>
                                </div>
                                <div class="accordion-item">
                                    <h2 class="accordion-header"><button class="accordion-button collapsed fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">ชาวบ้าน 1 คน มี 2 หลัง (2 มิเตอร์) ทำยังไง?</button></h2>
                                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#tabwaterFaq">
                                        <div class="accordion-body text-secondary">ไม่ต้องสร้าง User ใหม่ ให้เข้า <code>/admin/users/{id}/edit</code> แล้วกดปุ่ม <span class="ui-btn-info"><i class="fas fa-plus"></i> ผูกมิเตอร์น้ำประปาใหม่</span> ได้เลย</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                @elseif($activeModule === 'keptkaya')
                    <!-- ==================== KEPTKAYA & KIOSK MANUAL ==================== -->
                    <section id="kp-dep" class="card border-0 shadow-sm rounded-4 mb-3 manual-card">
                        <div class="card-body p-3 p-md-4">
                            <h5 class="fw-bold mb-1 text-success">🗺️ ลำดับบังคับ: ธนาคารขยะรีไซเคิล &amp; ตู้ Kiosk (0 &rarr; 4)</h5>
                            <p class="text-muted small mb-3">ทำเรียงขั้นเพื่อให้ราคารับซื้อ คะแนนสะสม และบัญชีสมาชิกตรงกันทั้งหน้างานและตู้ Kiosk</p>
                            <div class="row g-2">
                                <div class="col-6 col-md-3"><a href="#kp-0" class="dep-step"><span class="dep-num bg-secondary">0</span> ตั้งค่าขยะ &amp; ราคา</a></div>
                                <div class="col-6 col-md-3"><a href="#kp-1" class="dep-step"><span class="dep-num bg-success">1</span> เปิดสิทธิ์สมาชิกขยะ</a></div>
                                <div class="col-6 col-md-3"><a href="#kp-2" class="dep-step"><span class="dep-num bg-primary">2</span> รับซื้อ (หน้างาน/Kiosk)</a></div>
                                <div class="col-6 col-md-3"><a href="#kp-3" class="dep-step"><span class="dep-num bg-dark">3</span> แต้ม / ร้านค้า / ถอนเงิน</a></div>
                            </div>
                        </div>
                    </section>

                    <section id="kp-0" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-green">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-secondary me-1">ขั้น 0</span> ตั้งค่าวัสดุ &amp; ราคารับซื้อ (แยกเรทธนาคารขยะ vs ตู้ Kiosk)</h5>
                            <ul class="small text-secondary mb-2 ps-3 d-flex flex-column gap-2">
                                <li>ตั้ง <strong>กลุ่มขยะ &rarr; หน่วยนับ &rarr; รายการขยะ</strong> ก่อนตั้งราคา (<a href="{{ url('/keptkayas/tbank/items') }}" target="_blank">/keptkayas/tbank/items</a>)</li>
                                <li>
                                    <strong>กำหนดราคาแยก 2 ประเภท (สำคัญ):</strong>
                                    <div class="mt-1 d-flex flex-wrap gap-2">
                                        <span class="badge bg-success-subtle text-success border border-success"><code>type = tbank</code> ชั่งกิโล (ธนาคารขยะหน้างาน)</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary"><code>type = tbox</code> คิดต่อขวด/ชิ้น (ตู้ Kiosk)</span>
                                    </div>
                                </li>
                                <li><strong>เงื่อนไของค์กร:</strong> เข้า <a href="{{ url('/keptkayas/settings') }}" target="_blank">เงื่อนไขธนาคารขยะ</a> <a href="{{ url('/keptkayas/settings?tour=keptkayas_settings') }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> เลือกโหมดตู้ Kiosk (<span class="ui-pill-light">เงิน+แต้ม</span> / <span class="ui-pill-light">เฉพาะเงิน</span> / <span class="ui-pill-light">เฉพาะแต้ม</span>)</li>
                            </ul>
                            <div class="req-badge">⛔ ถ้าข้ามขั้นนี้: หน้าแอป <code>/acc</code> จะไม่มีรายการขยะให้เลือกซื้อ และตู้ Kiosk จะคำนวณราคา/แต้มไม่ได้</div>
                        </div>
                    </section>

                    <section id="kp-1" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-green">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-success me-1">ขั้น 1</span> เปิดสิทธิ์ "ธนาคารขยะรีไซเคิล" จาก User กลาง</h5>
                            <div class="row g-2 align-items-center mb-2">
                                <div class="col-md-7 small text-secondary">
                                    <ol class="ps-3 mb-0 d-flex flex-column gap-1">
                                        <li>เข้า <code>/admin/users/{id}/edit</code> หรือสร้างใหม่ที่ <a href="{{ url('/admin/users/create') }}" target="_blank">/admin/users/create</a> <a href="{{ url('/admin/users/create?tour=add_user') }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาไปทำทีละขั้น</a></li>
                                        <li>เปิดสวิตช์สีเขียวด้านขวา &rarr; กดปุ่ม <span class="ui-btn-pink">อัปเดตข้อมูล</span></li>
                                        <li>ระบบสร้างเลขสมุดบัญชี + QR ประจำตัวสมาชิกให้อัตโนมัติ</li>
                                    </ol>
                                </div>
                                <div class="col-md-5">
                                    <div class="ui-switch-demo border-green border">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="demoRecycleSwitch" checked>
                                            <label class="form-check-label fw-bold text-dark" for="demoRecycleSwitch" style="font-size: 12px;">♻️ ธนาคารขยะรีไซเคิล</label>
                                        </div>
                                        <div class="mt-2"><span class="ui-btn-pink w-100 justify-content-center">อัปเดตข้อมูล</span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="req-badge">⛔ ถ้าไม่เปิดสวิตช์นี้: ค้นหาชื่อในหน้าสมาชิกธนาคารขยะและแอป <code>/acc</code> ไม่เจอ (และหน้า <code>/admin/users</code> จะไม่โชว์ป้าย <span class="badge bg-success">รีไซเคิล</span>)</div>
                        </div>
                    </section>

                    <section id="kp-2" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-green">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-primary me-1">ขั้น 2</span> รับซื้อขยะหน้างาน &amp; หยอดขวดผ่านตู้ Kiosk</h5>
                            <ul class="small text-secondary mb-2 ps-3 d-flex flex-column gap-2">
                                <li><strong>หน้างาน/รถรับซื้อ:</strong> เปิดแอป <a href="{{ url('/acc') }}" target="_blank">/acc</a> กด <span class="mob-card-mini" style="background: linear-gradient(135deg,#16a34a,#22c55e);">♻️ ธนาคารขยะ</span> &rarr; กด <span class="ui-btn-primary">📷 สแกน</span> QR สมาชิก &rarr; กด <span class="ui-btn-green">💰 รับซื้อขยะ</span></li>
                                <li><strong>ตู้ Kiosk อัตโนมัติ:</strong> จัดการพิกัดตู้บนแผนที่และค้นหาสถานที่ได้ที่ <a href="{{ url('/keptkayas/kiosks/dashboard') }}" target="_blank">/keptkayas/kiosks/dashboard</a> <a href="{{ url('/keptkayas/kiosks/dashboard?tour=kiosk_map_search') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำบนแผนที่</a> (มีช่อง 🔍 ค้นหาชื่อสถานที่ฟรีบนแผนที่)</li>
                            </ul>
                            <div class="ok-badge">✅ ยอดเงิน &amp; แต้มจะเข้าสมุดบัญชี Ledger (<code>kp_wallet_transactions</code>) แบบ Atomic ป้องกันยอดเพี้ยน</div>
                        </div>
                    </section>

                    <section id="kp-3" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-green">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-dark me-1">ขั้น 3</span> โอนแต้ม, แลกสินค้าร้านค้า และถอนเงินเป็นรอบ (Batch)</h5>
                            <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                                <li><strong>ขอถอนเงิน:</strong> ระบบอายัดยอดเงินที่ขอถอนไว้ใน <code>held_balance</code> อัตโนมัติ (ป้องกันกดถอนซ้ำซ้อนระหว่างรออนุมัติ)</li>
                                <li><strong>เจ้าหน้าที่จ่ายเงินเป็นรอบ:</strong> เข้าเมนู <strong>รายการรอจ่ายเงิน</strong> &rarr; รวบคำขอตั้งเป็น Batch &rarr; อนุมัติจ่าย (หากปฏิเสธ ระบบคืนยอดอายัดให้อัตโนมัติ)</li>
                            </ul>
                        </div>
                    </section>

                    <section id="kp-4" class="card border-0 shadow-sm rounded-4 manual-card step-card-green">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-warning text-dark me-1">ขั้น 4</span> ขายขยะล๊อตใหญ่ &rarr; ส่งกำไรเข้ากองทุนฌาปนกิจ</h5>
                            <p class="small text-secondary mb-0">เมื่อ อบต./เทศบาล นำขยะไปขายร้านรับซื้อ (<a href="{{ url('/admin/bulk-sales/create') }}" target="_blank">/admin/bulk-sales/create</a>) ระบบนำ <strong>ส่วนต่างกำไร</strong> ซิงค์เข้าสมุดบัญชีกองทุนฌาปนกิจให้อัตโนมัติทันที</p>
                        </div>
                    </section>

                @elseif($activeModule === 'welfare')
                    <!-- ==================== WELFARE MANUAL ==================== -->
                    <section id="wf-dep" class="card border-0 shadow-sm rounded-4 mb-3 manual-card">
                        <div class="card-body p-3 p-md-4">
                            <h5 class="fw-bold mb-1 text-danger">🗺️ ลำดับบังคับ: กองทุนฌาปนกิจสงเคราะห์ (0 &rarr; 4)</h5>
                            <p class="text-muted small mb-3">ทำเรียงขั้นเพื่อให้ระบบ Workflow อนุมัติ และระบบตัดเงิน 3 ทาง (กองทุนกลาง + ธนาคารขยะ + เงินสด) ทำงานครบ</p>
                            <div class="row g-2">
                                <div class="col-6 col-md-3"><a href="#wf-0" class="dep-step"><span class="dep-num bg-secondary">0</span> สายอนุมัติ &amp; นโยบาย</a></div>
                                <div class="col-6 col-md-3"><a href="#wf-1" class="dep-step"><span class="dep-num bg-danger">1</span> สมาชิกกองทุน (2 กลุ่ม)</a></div>
                                <div class="col-6 col-md-3"><a href="#wf-2" class="dep-step"><span class="dep-num bg-success">2</span> ฝากล่วงหน้า / โอนเงิน</a></div>
                                <div class="col-6 col-md-3"><a href="#wf-3" class="dep-step"><span class="dep-num bg-primary">3</span> ยื่นเบิก &rarr; อนุมัติ &rarr; เก็บเงิน</a></div>
                            </div>
                        </div>
                    </section>

                    <section id="wf-0" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-pink">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-secondary me-1">ขั้น 0</span> สร้างสายอนุมัติ (Workflow) &rarr; ตั้งค่านโยบายกองทุน</h5>
                            <ul class="small text-secondary mb-2 ps-3 d-flex flex-column gap-2">
                                <li><strong>0.1 สร้างสายอนุมัติ:</strong> <a href="{{ url('/admin/workflows') }}" target="_blank">/admin/workflows</a> <a href="{{ url('/admin/workflows?tour=workflows_index') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> กำหนดลำดับขั้นและตำแหน่งผู้มีสิทธิ์ (เช่น <code>Finance Staff</code> &rarr; <code>Finance Header</code>)</li>
                                <li><strong>0.2 ตั้งค่าเกณฑ์กองทุน:</strong> <a href="{{ url('/admin/welfare/config') }}" target="_blank">/admin/welfare/config</a> <a href="{{ url('/admin/welfare/config?tour=welfare_config') }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> เลือก Workflow, ยอดช่วยเหลือมาตรฐาน, ยอดสำรองกระเป๋าขยะ และ <strong>สัดส่วน % กำไรขายขยะเข้ากองทุน</strong> &rarr; กด <span class="ui-btn-primary"><i class="fas fa-save"></i> บันทึกการตั้งค่าทั้งหมด</span></li>
                            </ul>
                            <div class="req-badge">⛔ ถ้าข้ามขั้นนี้: เวลายื่นเรื่องขอเบิก ระบบจะแจ้งเตือนว่ายังไม่ได้กำหนดสายการอนุมัติ</div>
                        </div>
                    </section>

                    <section id="wf-1" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-pink">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-danger me-1">ขั้น 1</span> ลงทะเบียนสมาชิกกองทุน (ดึงจาก User กลาง)</h5>
                            <ul class="small text-secondary mb-2 ps-3 d-flex flex-column gap-1">
                                <li>เข้า <a href="{{ url('/admin/welfare/members/add') }}" target="_blank">/admin/welfare/members/add</a> <a href="{{ url('/admin/welfare/members/add?tour=welfare_members_add') }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> ☑️ ติ๊กเลือก User กลาง</li>
                                <li>เลือกประเภท: <span class="badge bg-primary-subtle text-primary">ขายขยะ + สมทบฌาปนกิจ</span> (หักกระเป๋าขยะได้) หรือ <span class="badge bg-info-subtle text-info">สมทบอย่างเดียว</span> (ไม่ขายขยะ ใช้ฝากล่วงหน้า/เก็บเงินสด)</li>
                            </ul>
                            <div class="req-badge">⛔ ถ้ายังไม่สมัครขั้นนี้: ไม่สามารถเลือกชื่อเพื่อยื่นขอเบิก หรือรับฝากเงินล่วงหน้าเข้ากองทุนได้</div>
                        </div>
                    </section>

                    <section id="wf-2" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-pink">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-success me-1">ขั้น 2</span> บริหารสมุดบัญชีกองทุน, ฝากล่วงหน้า &amp; โอนจากกระเป๋าขยะ</h5>
                            <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                                <li>เข้า <a href="{{ url('/admin/welfare/dashboard') }}" target="_blank">/admin/welfare/dashboard</a> <a href="{{ url('/admin/welfare/dashboard?tour=welfare_ops') }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาไปทำทีละขั้น</a> กดปุ่ม:
                                    <div class="mt-1 d-flex flex-wrap gap-2">
                                        <span class="ui-pill-light border-success text-success fw-bold">🐷 รับฝากล่วงหน้า / โอนจากขยะ</span>
                                        <span class="ui-pill-light border-dark fw-bold">⇄ ฝาก / ถอน / โอนเงินกองทุน</span>
                                    </div>
                                </li>
                                <li><strong>รับฝากล่วงหน้า / โอนจากขยะ:</strong> เลือกแหล่งเงิน (<span class="ui-pill-light">💵 เงินสด</span> / <span class="ui-pill-light">🏦 โอน</span> / <span class="ui-pill-light">♻️ โอนจากกระเป๋าขยะ</span>) ระบบหักหนี้ค้างให้อัตโนมัติได้ทันที</li>
                                <li><strong>จัดการกองทุนกลาง:</strong> ฝากเงินอุดหนุนเข้า, เบิกถอนบริหาร หรือโอนย้าย <code>เงินสดหน้างาน &harr; บัญชีธนาคาร</code> พร้อมสลิป</li>
                            </ul>
                        </div>
                    </section>

                    <section id="wf-3" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-pink">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-primary me-1">ขั้น 3–4</span> ยื่นเบิก &rarr; อนุมัติตามสิทธิ์ &rarr; หักเงิน &amp; เก็บส่วนต่าง</h5>
                            <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                                <li><strong>ยื่นคำร้อง:</strong> กด <span class="ui-btn-primary">+ ยื่นขอเบิกจ่ายสวัสดิการ</span> (เลือกชื่อเพื่อตรวจเกณฑ์อายุสมาชิก/น้ำหนักขยะอัตโนมัติ)</li>
                                <li><strong>อนุมัติตาม Workflow จริง:</strong> เฉพาะผู้มีสิทธิ์ในขั้นนั้นกด <span class="ui-btn-green">✅ อนุมัติขั้นตอนนี้</span> / <span class="ui-btn-warn">↩️ ตีกลับให้แก้ไข</span> / <span class="ui-btn-red">❌ ปฏิเสธ</span></li>
                                <li><strong>เมื่ออนุมัติครบทุกขั้น:</strong> ระบบออกใบสำคัญจ่าย <code>WF-VCH-...</code> &rarr; หัก <strong>เงินฝากล่วงหน้า</strong> &rarr; หัก <strong>กระเป๋าขยะ</strong> (เหลือขั้นต่ำไว้) &rarr; ยอดที่ยังขาดส่งเข้า <strong>รายการรอจัดเก็บ</strong> (<a href="{{ url('/admin/welfare/collections') }}" target="_blank">/admin/welfare/collections</a> <a href="{{ url('/admin/welfare/collections?tour=welfare_collections') }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 ms-1" style="font-size:11px;">🎯 พาทำ</a> และแอปมือถือ <code>/acc</code>)</li>
                            </ul>
                        </div>
                    </section>

                @else
                    <!-- ==================== MOBILE STAFF /ACC MANUAL ==================== -->
                    <section id="mob-dep" class="card border-0 shadow-sm rounded-4 mb-3 manual-card">
                        <div class="card-body p-3 p-md-4">
                            <h5 class="fw-bold mb-1 text-info">🗺️ ลำดับใช้งานแอปเจ้าหน้าที่ภาคสนาม (<a href="{{ url('/acc') }}" target="_blank">/acc</a>)</h5>
                            <p class="text-muted small mb-3">ทำตามลำดับ: ล็อกอิน &amp; เชื่อมเครื่องพิมพ์ 58mm ก่อนลงพื้นที่จริง</p>
                            <div class="row g-2">
                                <div class="col-6 col-md-3"><a href="#mob-1" class="dep-step"><span class="dep-num bg-dark">1</span> เชื่อมเครื่องพิมพ์ 58mm</a></div>
                                <div class="col-6 col-md-3"><a href="#mob-2" class="dep-step"><span class="dep-num bg-primary">2</span> 💧 จดมิเตอร์ประปา</a></div>
                                <div class="col-6 col-md-3"><a href="#mob-3" class="dep-step"><span class="dep-num bg-success">3</span> ♻️ รับซื้อขยะ</a></div>
                                <div class="col-6 col-md-3"><a href="#mob-4" class="dep-step"><span class="dep-num bg-danger">4</span> 🙏 เก็บฌาปนกิจ</a></div>
                            </div>
                        </div>
                    </section>

                    <section id="mob-1" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-info">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-dark me-1">ขั้น 1</span> ล็อกอินเจ้าหน้าที่ &amp; จับคู่เครื่องพิมพ์ Bluetooth 58mm</h5>
                            <ol class="small text-secondary ps-3 mb-2 d-flex flex-column gap-1">
                                <li>เปิด <a href="{{ url('/acc') }}" target="_blank">/acc</a> (หรือเปิดจากแอป Envsogo Staff) แล้วล็อกอินด้วย User ที่มีสิทธิ์ในตาราง Staff</li>
                                <li>แตะการ์ด <span class="mob-card-mini" style="background: linear-gradient(135deg,#f59e0b,#ea580c);">🖨️ เครื่องพิมพ์ใบเสร็จ 58mm</span> &rarr; กดเชื่อมต่อ Bluetooth 1 ครั้ง (ระบบจำเครื่องให้อัตโนมัติ)</li>
                            </ol>
                            <div class="req-badge">⛔ ถ้าไม่ล็อกอินด้วย User ที่ผูก <code>staffs</code>: ระบบจะไม่ให้เข้าใช้งานเมนูภาคสนาม</div>
                        </div>
                    </section>

                    <section id="mob-2" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-info">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-primary me-1">ขั้น 2</span> งานประปา (จดมิเตอร์น้ำ Online / Offline)</h5>
                            <ul class="small text-secondary ps-3 mb-2 d-flex flex-column gap-2">
                                <li>แตะ <span class="mob-card-mini" style="background: linear-gradient(135deg,#0284c7,#38bdf8);">💧 งานประปา</span> &rarr; แตะ <span class="mob-card-mini" style="background: linear-gradient(135deg,#ec4899,#db2777);">จดมิเตอร์ประปา</span></li>
                                <li>
                                    <strong>กรณีลงพื้นที่จุดอับสัญญาณ (Offline):</strong> สลับเป็น
                                    <span class="badge bg-warning text-dark border">🟠 ออฟไลน์</span> แล้วกด <span class="ui-btn-primary">📥 โหลดข้อมูลไว้ใช้งาน Offline</span> ก่อนออกจากสำนักงาน
                                </li>
                                <li>กรอกเลขครั้งนี้ &rarr; ระบบคำนวณยอด+QR ธนาคาร &rarr; พิมพ์ใบแจ้งหนี้ 58mm ทันที (เมื่อกลับมามีเน็ต กด <span class="ui-btn-green">☁️ ส่งข้อมูล</span>)</li>
                            </ul>
                            <div class="req-badge">⛔ ต้องมีรอบบิล <code>Active</code> + กดสร้าง Invoice + ผูกสายจด (ขั้น 0 &amp; ขั้น 3 ประปา) ก่อนจึงจะเห็นรายชื่อ</div>
                        </div>
                    </section>

                    <section id="mob-3" class="card border-0 shadow-sm rounded-4 mb-3 manual-card step-card-info">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-success me-1">ขั้น 3</span> ธนาคารขยะรีไซเคิล (สแกน QR &amp; รับซื้อ)</h5>
                            <ul class="small text-secondary ps-3 mb-0 d-flex flex-column gap-2">
                                <li>แตะ <span class="mob-card-mini" style="background: linear-gradient(135deg,#16a34a,#22c55e);">♻️ ธนาคารขยะ</span></li>
                                <li>ค้นหาชื่อ หรือกด <span class="ui-btn-primary">📷 สแกน</span> QR สมาชิก &rarr; กด <span class="ui-btn-green">💰 รับซื้อขยะ</span> &rarr; เลือกวัสดุ+น้ำหนัก &rarr; บันทึกและพิมพ์สลิป 58mm</li>
                            </ul>
                        </div>
                    </section>

                    <section id="mob-4" class="card border-0 shadow-sm rounded-4 manual-card step-card-info">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-2"><span class="badge bg-danger me-1">ขั้น 4</span> กองทุนฌาปนกิจภาคสนาม (เก็บสมทบ / ฝากล่วงหน้า / แจ้งเบิก)</h5>
                            <ul class="small text-secondary ps-3 mb-0 d-flex flex-column gap-2">
                                <li>แตะ <span class="mob-card-mini" style="background: linear-gradient(135deg,#be185d,#db2777);">🙏 กองทุนฌาปนกิจ</span></li>
                                <li><strong>แท็บ</strong> <span class="ui-btn-primary">⏳ รอเก็บสมทบ</span>: เลือกโซน &rarr; กด <span class="ui-btn-green">💵 รับเงินสด</span> หรือ <span class="ui-btn-primary">🏦 โอนเงิน</span> + พิมพ์ใบเสร็จ 58mm</li>
                                <li><strong>แท็บ</strong> <span class="ui-pill-light">🪙 สมาชิก/ฝากเงิน</span>: รับเงินสด/โอนฝากล่วงหน้า หรือโอนยอดจากกระเป๋าขยะเข้าฌาปนกิจ (ตัดหนี้ค้างอัตโนมัติได้)</li>
                                <li><strong>แท็บ</strong> <span class="ui-pill-light">📋 แจ้งขอเบิก</span>: กด <span class="ui-btn-red">➕ ยื่นเรื่องแจ้งเสียชีวิต / ขอเบิกสวัสดิการ</span> จากภาคสนาม</li>
                            </ul>
                        </div>
                    </section>
                @endif

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const searchInput = document.getElementById('manualSearchInput');
            const cards = document.querySelectorAll('.manual-card');
            let currentRole = 'all';

            function applyFilters() {
                const q = (searchInput?.value || '').trim().toLowerCase();
                cards.forEach(card => {
                    const text = (card.innerText || '').toLowerCase();
                    const rolesAttr = (card.getAttribute('data-roles') || 'all').split(' ');
                    const matchText = !q || text.includes(q);
                    const matchRole = currentRole === 'all' || !card.hasAttribute('data-roles') || rolesAttr.includes(currentRole);
                    card.classList.toggle('search-hidden', !(matchText && matchRole));
                });
            }

            searchInput?.addEventListener('input', applyFilters);

            document.querySelectorAll('.role-filter-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    currentRole = btn.getAttribute('data-role') || 'all';
                    document.querySelectorAll('.role-filter-btn').forEach(b => b.classList.remove('btn-dark'));
                    btn.classList.add('btn-dark');
                    applyFilters();
                });
            });

            function activateHotspot(spotId) {
                document.querySelectorAll('.hotspot-pill').forEach(p => p.classList.toggle('active', p.getAttribute('data-spot') === spotId));
                document.querySelectorAll('.callout-row').forEach(c => c.classList.toggle('active', c.getAttribute('data-spot') === spotId));
            }
            document.querySelectorAll('.hotspot-pill, .callout-row').forEach(el => {
                el.addEventListener('click', () => activateHotspot(el.getAttribute('data-spot')));
            });
            document.querySelectorAll('#manualToc .toc-link').forEach(link => {
                link.addEventListener('click', () => {
                    document.querySelectorAll('#manualToc .toc-link').forEach(l => l.classList.remove('active'));
                    link.classList.add('active');
                });
            });
        })();
    </script>
</body>
</html>
