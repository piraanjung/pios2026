@extends('layouts.super-admin')

@section('nav-header', 'ตั้งค่าคำแนะนำการใช้งาน (Coachmark)')
@section('nav-current', 'จัดการขั้นตอนสอน & เมนู /manual')

@section('style')
<style>
    .tree-item-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        transition: all .15s ease;
        cursor: grab;
    }
    .tree-item-card.is-root {
        border-left: 5px solid #0284c7;
        background: #f8fafc;
    }
    .tree-item-card.is-child {
        margin-left: 34px;
        border-left: 4px solid #8b5cf6;
        background: #ffffff;
    }
    .tree-item-card.drag-over {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.22);
        background: #eff6ff;
    }
    .drag-handle { cursor: grab; color: #64748b; user-select: none; font-size: 16px; }
</style>
@endsection

@section('content')
<div class="row g-3">
    <!-- Section 1: Drag & Drop Menu & Submenu Organizer for /manual -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">🗂️ จัดลำดับหัวข้อเมนู &amp; Submenu หน้าคู่มือ (<a href="{{ route('manual.index') }}" target="_blank">/manual</a>)</h5>
                        <p class="text-muted small mb-0">
                            ลาก-วางเพื่อสลับลำดับหัวข้อ หรือกด <code>↳ ทำเป็น Submenu</code> / <code>↰ เป็นหัวข้อหลัก</code> จากนั้นกดบันทึก
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill mb-0" onclick="importBuiltInMenuDefaults()">
                            <i class="fas fa-download me-1"></i> นำเข้าชุดสอนมาตรฐานที่ยังไม่มี
                        </button>
                        <button type="button" class="btn btn-sm btn-success rounded-pill mb-0" onclick="saveMenuHierarchy()" id="btnSaveTree">
                            <i class="fas fa-save me-1"></i> บันทึกลำดับเมนู &amp; Submenu
                        </button>
                    </div>
                </div>

                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-4">
                        <select id="filterMenuGroup" class="form-select form-select-sm" onchange="renderTreeOrganizer()">
                            <option value="all">-- แสดงทุกหมวดหมู่ --</option>
                            @foreach($menuGroups as $gKey => $gLabel)
                                <option value="{{ $gKey }}">{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8 text-muted small">
                        💡 จับที่ไอคอน <strong>⠿</strong> แล้วลากสลับขึ้น-ลง หรือเลือกย้ายเป็น Submenu ใต้หัวข้อหลักที่ต้องการได้ทันที
                    </div>
                </div>

                <div id="menuTreeOrganizer" class="d-flex flex-column gap-2"></div>
            </div>
        </div>
    </div>

    <!-- Section 2: Database Tours Table & Built-in Library -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">🎯 รายการขั้นตอนสอนทั้งหมดในระบบ</h5>
                        <p class="text-muted small mb-0">
                            ไปที่หน้าจริง (เช่น <code>/payment</code> หรือ <code>/invoice</code>) แล้วกด <strong>🔴 อัดวิธีใช้หน้านี้</strong> รองรับทั้งบนหน้าหลักและภายใน Modal
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ url('/payment') }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill mb-0">
                            <i class="fas fa-circle me-1"></i> ไปหน้า /payment
                        </a>
                        <a href="{{ url('/invoice') }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill mb-0">
                            <i class="fas fa-circle me-1"></i> ไปหน้า /invoice
                        </a>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill mb-0" onclick="openModalForNewTour()">
                            <i class="fas fa-plus me-1"></i> สร้างทัวร์ใหม่
                        </button>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.tours.index') }}" class="row g-2 mb-3">
                    <div class="col-md-5">
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="ค้นหาตาม URL path, key หรือชื่อทัวร์...">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-dark mb-0">ค้นหา</button>
                        @if($search !== '')
                            <a href="{{ route('admin.tours.index') }}" class="btn btn-sm btn-outline-secondary mb-0">ล้าง</a>
                        @endif
                    </div>
                </form>

                <h6 class="fw-bold text-primary mb-2">📌 ชุดขั้นตอนที่บันทึกในฐานข้อมูล ({{ $tours->count() }} หน้า)</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-hover align-middle text-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>หมวด / URL Pattern</th>
                                <th>ชื่อเมนู &amp; ชุดการสอน</th>
                                <th class="text-center">จำนวนขั้น</th>
                                <th class="text-center">สถานะ</th>
                                <th>อัปเดตล่าสุด</th>
                                <th class="text-end">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tours as $tour)
                                <tr>
                                    <td>
                                        <span class="badge bg-light text-dark border mb-1">{{ $menuGroups[$tour->menu_group] ?? $tour->menu_group }}</span>
                                        @if($tour->parent_id)
                                            <span class="badge bg-purple text-white" style="background:#7c3aed;">Submenu</span>
                                        @endif
                                        <div><code>{{ $tour->route_pattern }}</code></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $tour->display_label }}</div>
                                        @if($tour->menu_label && $tour->menu_label !== $tour->title)
                                            <div class="text-xs text-muted">{{ $tour->title }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info text-dark">{{ is_array($tour->steps) ? count($tour->steps) : 0 }} ขั้น</span>
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route('admin.tours.toggle', $tour->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm py-0 px-2 {{ $tour->is_active ? 'btn-success' : 'btn-secondary' }} rounded-pill mb-0">
                                                {{ $tour->is_active ? 'เปิดใช้งาน' : 'ปิดชั่วคราว' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-xs text-muted">
                                        {{ $tour->updated_at?->format('d/m/Y H:i') }}
                                        @if($tour->updater)
                                            <div>โดย {{ trim(($tour->updater->firstname ?? '') . ' ' . ($tour->updater->lastname ?? '')) ?: $tour->updater->username }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm py-0 px-2 btn-warning text-dark mb-0"
                                            onclick='openTourEditorModal(@json($tour))'>
                                            <i class="fas fa-edit"></i> แก้ไขขั้นตอน
                                        </button>
                                        @if(!str_contains($tour->route_pattern, '*'))
                                            <a href="{{ url($tour->route_pattern . '?tour=' . $tour->tour_key) }}" target="_blank" class="btn btn-sm py-0 px-2 btn-outline-primary mb-0">
                                                <i class="fas fa-external-link-alt"></i> เปิดหน้าจริง
                                            </a>
                                        @endif
                                        <form action="{{ route('admin.tours.destroy', $tour->id) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('ลบชุดขั้นตอนนี้ออกจากฐานข้อมูล?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm py-0 px-2 btn-outline-danger mb-0">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        ยังไม่มีขั้นตอนที่บันทึกเองในฐานข้อมูล — เปิดหน้าจริงแล้วกด <strong>🔴 อัดวิธีใช้หน้านี้</strong> หรือกด <strong>📥 นำเข้าชุดสอนมาตรฐานที่ยังไม่มี</strong> ด้านบนได้เลย
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <h6 class="fw-bold text-secondary mb-2">📚 แม่แบบค่าเริ่มต้นของระบบ (ดึงมาแก้ไข/ปรับข้อความได้)</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle text-xs mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tour Key</th>
                                <th>Route มาตรฐาน</th>
                                <th>หัวข้อ</th>
                                <th class="text-center">จำนวนขั้น</th>
                                <th class="text-end">ปรับแก้</th>
                            </tr>
                        </thead>
                        <tbody id="builtInToursBody">
                            <tr><td colspan="5" class="text-center text-muted py-3">กำลังโหลดรายการ...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal แก้ไขขั้นตอนจากหน้า Admin -->
<div class="modal fade" id="adminTourEditorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">📝 แก้ไข / เพิ่ม / ลบ ขั้นตอนการสอน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="admTourId">
                <div class="row g-2 mb-3">
                    <div class="col-md-3">
                        <label class="form-label text-xs fw-bold">หมวดหมู่ /manual</label>
                        <select id="admTourGroup" class="form-select form-select-sm">
                            @foreach($menuGroups as $gKey => $gLabel)
                                <option value="{{ $gKey }}">{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs fw-bold">Route Pattern</label>
                        <input type="text" id="admTourRoute" class="form-control form-control-sm font-monospace" placeholder="/invoice">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs fw-bold">Tour Key</label>
                        <input type="text" id="admTourKey" class="form-control form-control-sm font-monospace" placeholder="invoice_index">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs fw-bold">ชื่อเมนูสั้นใน /manual</label>
                        <input type="text" id="admTourMenuLabel" class="form-control form-control-sm" placeholder="ชื่อเมนู (ถ้าต่างจากหัวข้อ)">
                    </div>
                    <div class="col-12">
                        <label class="form-label text-xs fw-bold">ชื่อชุดการสอน (Title)</label>
                        <input type="text" id="admTourTitle" class="form-control form-control-sm" placeholder="ขั้นตอนใช้งานหน้านี้">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small">ลำดับขั้นตอน (<span id="admStepCount">0</span>)</span>
                    <button type="button" class="btn btn-sm py-0 px-2 btn-success mb-0" onclick="addAdminStep()">
                        <i class="fas fa-plus me-1"></i> เพิ่มขั้นตอนใหม่
                    </button>
                </div>

                <div id="admStepsList" class="d-flex flex-column gap-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-sm btn-primary mb-0" onclick="saveAdminTour()">
                    <i class="fas fa-save me-1"></i> บันทึกลงระบบ
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ asset('js/envsogo-tour.js') }}?v=4"></script>
<script>
    const MENU_GROUPS = @json($menuGroups);
    let treeFlatItems = @json($tours->values());
    let dragSourceIndex = null;
    let editingSteps = [];
    let modalInstance = null;

    function detectDefaultGroup(routePattern) {
        const p = String(routePattern || '');
        if (/keptkaya|kiosk|recycle|annual|waste|purchase|sell|batches/.test(p)) return 'keptkaya';
        if (/welfare/.test(p)) return 'welfare';
        if (/acc/.test(p)) return 'mobile_acc';
        if (/admin\/(users|zone|settings|workflows|metertype|meter_rates|budgetyear|invoice_period|undertaker)/.test(p)) return 'admin';
        return 'tabwater';
    }

    function buildVisualOrder(items) {
        const byParent = {};
        const ids = new Set(items.map(i => Number(i.id)));
        items.forEach(item => {
            const pid = (item.parent_id && ids.has(Number(item.parent_id)) && Number(item.parent_id) !== Number(item.id))
                ? Number(item.parent_id)
                : 0;
            if (!byParent[pid]) byParent[pid] = [];
            byParent[pid].push(item);
        });
        const ordered = [];
        (byParent[0] || []).forEach(root => {
            ordered.push(root);
            (byParent[Number(root.id)] || []).forEach(child => ordered.push(child));
        });
        return ordered;
    }

    treeFlatItems = buildVisualOrder(treeFlatItems);

    function renderTreeOrganizer() {
        const container = document.getElementById('menuTreeOrganizer');
        const filterGroup = document.getElementById('filterMenuGroup').value;
        container.innerHTML = '';

        const visibleItems = treeFlatItems.filter(it => filterGroup === 'all' || (it.menu_group || 'tabwater') === filterGroup);
        if (visibleItems.length === 0) {
            container.innerHTML = `<div class="text-center text-muted small py-4 border rounded-3 bg-light">ยังไม่มีรายการเมนูสำหรับจัดเรียง — กด <strong>"นำเข้าชุดสอนมาตรฐานที่ยังไม่มี"</strong> หรืออัดขั้นตอนใหม่บนหน้าเว็บ</div>`;
            return;
        }

        const rootOptions = treeFlatItems.filter(it => !it.parent_id);

        visibleItems.forEach((item) => {
            const realIdx = treeFlatItems.findIndex(x => Number(x.id) === Number(item.id));
            const isChild = !!item.parent_id;

            const card = document.createElement('div');
            card.className = `tree-item-card ${isChild ? 'is-child' : 'is-root'}`;
            card.draggable = true;
            card.dataset.index = realIdx;

            const groupOptionsHtml = Object.entries(MENU_GROUPS).map(([k, v]) =>
                `<option value="${k}" ${(item.menu_group || 'tabwater') === k ? 'selected' : ''}>${v}</option>`
            ).join('');

            const parentSelectOptions = `<option value="">-- หัวข้อหลัก (เมนูชั้นนอก) --</option>` +
                rootOptions
                    .filter(r => Number(r.id) !== Number(item.id))
                    .map(r => `<option value="${r.id}" ${Number(item.parent_id) === Number(r.id) ? 'selected' : ''}>↳ Submenu ของ: ${(r.menu_label || r.title).slice(0, 32)}</option>`)
                    .join('');

            card.innerHTML = `
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="drag-handle px-1" title="ลากเพื่อย้ายลำดับ">⠿</span>
                    <span class="badge ${isChild ? 'bg-secondary' : 'bg-primary'}" style="font-size:10px;">
                        ${isChild ? 'Submenu' : 'หัวข้อหลัก'}
                    </span>
                    <input type="text" class="form-control form-control-sm fw-bold item-label-in" style="min-width:190px;max-width:250px;"
                        placeholder="ชื่อเมนูใน /manual" value="">
                    <code class="text-xs text-muted">${item.route_pattern}</code>
                    <select class="form-select form-select-sm item-group-sel" style="width:auto;font-size:12px;">
                        ${groupOptionsHtml}
                    </select>
                    <select class="form-select form-select-sm item-parent-sel" style="max-width:230px;font-size:12px;">
                        ${parentSelectOptions}
                    </select>
                    <label class="form-check form-switch mb-0 ms-auto d-flex align-items-center gap-1" style="font-size:12px;">
                        <input class="form-check-input item-show-chk" type="checkbox" ${item.show_in_manual !== false ? 'checked' : ''}>
                        <span>แสดงใน /manual</span>
                    </label>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 btn-indent" title="${isChild ? 'เลื่อนเป็นหัวข้อหลัก' : 'ย้ายเป็น Submenu ภายใต้หัวข้อข้างบน'}">
                            ${isChild ? '↰ หลัก' : '↳ ย่อย'}
                        </button>
                    </div>
                </div>
            `;

            const lblIn = card.querySelector('.item-label-in');
            lblIn.value = item.menu_label || item.title || '';
            lblIn.oninput = () => { treeFlatItems[realIdx].menu_label = lblIn.value; };

            card.querySelector('.item-group-sel').onchange = (e) => {
                treeFlatItems[realIdx].menu_group = e.target.value;
            };

            card.querySelector('.item-parent-sel').onchange = (e) => {
                const newPid = e.target.value ? Number(e.target.value) : null;
                treeFlatItems[realIdx].parent_id = newPid;
                if (newPid) {
                    const parentObj = treeFlatItems.find(x => Number(x.id) === newPid);
                    if (parentObj) treeFlatItems[realIdx].menu_group = parentObj.menu_group;
                }
                treeFlatItems = buildVisualOrder(treeFlatItems);
                renderTreeOrganizer();
            };

            card.querySelector('.item-show-chk').onchange = (e) => {
                treeFlatItems[realIdx].show_in_manual = e.target.checked;
            };

            card.querySelector('.btn-indent').onclick = () => {
                if (isChild) {
                    treeFlatItems[realIdx].parent_id = null;
                } else {
                    // หาหัวข้อหลักที่อยู่ก่อนหน้า
                    let prevRoot = null;
                    for (let j = realIdx - 1; j >= 0; j--) {
                        if (!treeFlatItems[j].parent_id) {
                            prevRoot = treeFlatItems[j];
                            break;
                        }
                    }
                    if (!prevRoot) {
                        alert('กรุณาลากรายการนี้ไปวางไว้ใต้หัวข้อหลักที่ต้องการก่อน หรือเลือกจากช่อง dropdown "Submenu ของ"');
                        return;
                    }
                    // ป้องกันกรณีตัวนี้มีลูกอยู่แล้ว
                    treeFlatItems.forEach(x => {
                        if (Number(x.parent_id) === Number(item.id)) x.parent_id = prevRoot.id;
                    });
                    treeFlatItems[realIdx].parent_id = Number(prevRoot.id);
                    treeFlatItems[realIdx].menu_group = prevRoot.menu_group;
                }
                treeFlatItems = buildVisualOrder(treeFlatItems);
                renderTreeOrganizer();
            };

            // HTML5 Drag & Drop Events
            card.addEventListener('dragstart', (e) => {
                dragSourceIndex = realIdx;
                e.dataTransfer.effectAllowed = 'move';
            });
            card.addEventListener('dragover', (e) => {
                e.preventDefault();
                card.classList.add('drag-over');
            });
            card.addEventListener('dragleave', () => {
                card.classList.remove('drag-over');
            });
            card.addEventListener('drop', (e) => {
                e.preventDefault();
                card.classList.remove('drag-over');
                if (dragSourceIndex === null || dragSourceIndex === realIdx) return;

                const moved = treeFlatItems.splice(dragSourceIndex, 1)[0];
                const newTargetIdx = treeFlatItems.findIndex(x => Number(x.id) === Number(item.id));
                const rect = card.getBoundingClientRect();
                const insertAfter = (e.clientY - rect.top) > (rect.height / 2);

                // ถ้าลากไปวางบน Submenu ให้สังกัดหัวข้อแม่เดียวกันโดยอัตโนมัติ
                if (item.parent_id) {
                    moved.parent_id = Number(item.parent_id);
                    moved.menu_group = item.menu_group;
                }
                treeFlatItems.splice(insertAfter ? newTargetIdx + 1 : newTargetIdx, 0, moved);
                dragSourceIndex = null;
                renderTreeOrganizer();
            });

            container.appendChild(card);
        });
    }

    async function saveMenuHierarchy() {
        const btn = document.getElementById('btnSaveTree');
        btn.disabled = true;
        const payload = treeFlatItems.map((it, i) => ({
            id: Number(it.id),
            parent_id: it.parent_id ? Number(it.parent_id) : null,
            menu_group: it.menu_group || 'tabwater',
            menu_label: (it.menu_label || it.title || '').trim(),
            sort_order: (i + 1) * 10,
            show_in_manual: it.show_in_manual !== false
        }));

        const res = await fetch('{{ route("admin.tours.reorder") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ items: payload })
        });
        btn.disabled = false;

        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            alert(err.message || 'บันทึกลำดับเมนูไม่สำเร็จ');
            return;
        }
        alert('✅ บันทึกลำดับเมนูและ Submenu เรียบร้อยแล้ว! เปิดดูผลลัพธ์ที่หน้า /manual ได้ทันที');
    }

    async function importBuiltInMenuDefaults() {
        if (!window.EnvsogoTour || !window.EnvsogoTour.getBuiltInTours) return;
        const builtIns = window.EnvsogoTour.getBuiltInTours();
        const existingKeys = new Set(treeFlatItems.map(x => x.tour_key));
        const missing = Object.entries(builtIns).filter(([k]) => !existingKeys.has(k));

        if (missing.length === 0) {
            alert('นำเข้าชุดสอนมาตรฐานครบทุกรายการแล้วครับ');
            return;
        }
        if (!confirm(`ต้องการนำเข้าแม่แบบสอนใช้งานอีก ${missing.length} หน้า เพื่อนำมาจัดลำดับใน /manual หรือไม่?`)) {
            return;
        }

        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        for (const [key, cfg] of missing) {
            await fetch('{{ route("admin.tours.save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    tour_key: key,
                    route_pattern: cfg.defaultRoute || '/',
                    menu_group: detectDefaultGroup(cfg.defaultRoute || ''),
                    title: cfg.title || key,
                    steps: cfg.steps || [],
                    is_active: true,
                    show_in_manual: true
                })
            });
        }
        location.reload();
    }

    function renderBuiltInTable() {
        const tbody = document.getElementById('builtInToursBody');
        if (!window.EnvsogoTour || !window.EnvsogoTour.getBuiltInTours) return;
        const builtIns = window.EnvsogoTour.getBuiltInTours();
        tbody.innerHTML = '';

        Object.entries(builtIns).forEach(([key, cfg]) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><code>${key}</code></td>
                <td><code>${cfg.defaultRoute || '-'}</code></td>
                <td>${cfg.title || ''}</td>
                <td class="text-center"><span class="badge bg-light text-dark border">${(cfg.steps || []).length} ขั้น</span></td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm py-0 px-2 btn-outline-primary mb-0" data-key="${key}">
                        📥 ดึงมาแก้ไข / เพิ่ม-ลบขั้น
                    </button>
                </td>
            `;
            tr.querySelector('button').onclick = () => {
                openTourEditorModal({
                    id: null,
                    tour_key: key,
                    menu_group: detectDefaultGroup(cfg.defaultRoute || ''),
                    route_pattern: cfg.defaultRoute || '/',
                    title: cfg.title || '',
                    menu_label: cfg.title || '',
                    steps: JSON.parse(JSON.stringify(cfg.steps || []))
                });
            };
            tbody.appendChild(tr);
        });
    }

    function openModalForNewTour() {
        openTourEditorModal({
            id: null,
            tour_key: '',
            menu_group: 'tabwater',
            route_pattern: '/',
            title: 'แนะนำการใช้งานหน้าจอ',
            menu_label: '',
            steps: [{ selector: '', title: 'ขั้นที่ 1', text: '' }]
        });
    }

    function openTourEditorModal(tour) {
        document.getElementById('admTourId').value = tour.id || '';
        document.getElementById('admTourGroup').value = tour.menu_group || detectDefaultGroup(tour.route_pattern);
        document.getElementById('admTourRoute').value = tour.route_pattern || '/';
        document.getElementById('admTourKey').value = tour.tour_key || '';
        document.getElementById('admTourMenuLabel').value = tour.menu_label || '';
        document.getElementById('admTourTitle').value = tour.title || '';
        editingSteps = Array.isArray(tour.steps) ? JSON.parse(JSON.stringify(tour.steps)) : [];
        renderAdminSteps();

        if (!modalInstance) {
            modalInstance = new bootstrap.Modal(document.getElementById('adminTourEditorModal'));
        }
        modalInstance.show();
    }

    function addAdminStep() {
        editingSteps.push({ selector: '', title: `ขั้นที่ ${editingSteps.length + 1}`, text: '' });
        renderAdminSteps();
    }

    function moveAdminStep(index, dir) {
        const target = index + dir;
        if (target < 0 || target >= editingSteps.length) return;
        const tmp = editingSteps[index];
        editingSteps[index] = editingSteps[target];
        editingSteps[target] = tmp;
        renderAdminSteps();
    }

    function removeAdminStep(index) {
        editingSteps.splice(index, 1);
        renderAdminSteps();
    }

    function renderAdminSteps() {
        const container = document.getElementById('admStepsList');
        document.getElementById('admStepCount').textContent = editingSteps.length;
        container.innerHTML = '';

        editingSteps.forEach((step, idx) => {
            const card = document.createElement('div');
            card.className = 'card border bg-light p-2';
            const modalTag = step.modal ? `<span class="badge bg-secondary ms-1" style="font-size:10px;">ใน Modal: ${step.modal}</span>` : '';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div><span class="badge bg-dark">ขั้นที่ ${idx + 1}</span>${modalTag}</div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" ${idx === 0 ? 'disabled' : ''} data-act="up">⬆</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" ${idx === editingSteps.length - 1 ? 'disabled' : ''} data-act="down">⬇</button>
                        <button type="button" class="btn btn-outline-danger py-0 px-2" data-act="del">🗑️ ลบ</button>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label text-xs mb-0">หัวข้อขั้นตอนนี้</label>
                        <input type="text" class="form-control form-control-sm step-title" value="">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label text-xs mb-0">CSS Selector (เป้าหมายบนหน้าจอ)</label>
                        <input type="text" class="form-control form-control-sm font-monospace step-selector" value="">
                    </div>
                    <div class="col-12">
                        <label class="form-label text-xs mb-0">คำอธิบายให้ผู้ใช้</label>
                        <textarea class="form-control form-control-sm step-text" rows="2"></textarea>
                    </div>
                </div>
            `;
            const titleEl = card.querySelector('.step-title');
            const selEl = card.querySelector('.step-selector');
            const textEl = card.querySelector('.step-text');
            titleEl.value = step.title || '';
            selEl.value = step.selector || '';
            textEl.value = step.text || '';

            titleEl.oninput = () => { editingSteps[idx].title = titleEl.value; };
            selEl.oninput = () => { editingSteps[idx].selector = selEl.value; };
            textEl.oninput = () => { editingSteps[idx].text = textEl.value; };

            card.querySelector('[data-act="up"]').onclick = () => moveAdminStep(idx, -1);
            card.querySelector('[data-act="down"]').onclick = () => moveAdminStep(idx, 1);
            card.querySelector('[data-act="del"]').onclick = () => removeAdminStep(idx);

            container.appendChild(card);
        });
    }

    async function saveAdminTour() {
        const menuGroup = document.getElementById('admTourGroup').value;
        const routePattern = document.getElementById('admTourRoute').value.trim();
        const tourKey = document.getElementById('admTourKey').value.trim();
        const menuLabel = document.getElementById('admTourMenuLabel').value.trim();
        const title = document.getElementById('admTourTitle').value.trim();
        const id = document.getElementById('admTourId').value || null;

        if (!routePattern || !title || editingSteps.length === 0) {
            alert('กรุณากรอก Route Pattern, ชื่อชุดการสอน และมีอย่างน้อย 1 ขั้นตอน');
            return;
        }
        const emptyStep = editingSteps.find(s => !s.selector.trim() || !s.title.trim() || !s.text.trim());
        if (emptyStep) {
            alert('กรุณากรอก หัวข้อ, Selector และคำอธิบายให้ครบทุกขั้นตอน');
            return;
        }

        const res = await fetch('{{ route("admin.tours.save") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                id: id ? Number(id) : null,
                tour_key: tourKey,
                menu_group: menuGroup,
                route_pattern: routePattern,
                menu_label: menuLabel || null,
                title: title,
                steps: editingSteps
            })
        });

        const data = await res.json();
        if (!res.ok) {
            alert(data.message || 'บันทึกไม่สำเร็จ');
            return;
        }
        location.reload();
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderTreeOrganizer();
        renderBuiltInTable();
    });
</script>
@endsection
