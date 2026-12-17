@extends('layouts.super-admin')

@section('title_page', 'จัดการสายการอนุมัติ')

@section('content')
@if(session('success'))
    <div class="alert alert-success text-white text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger text-white text-sm">{{ session('error') }}</div>
@endif

{{-- ตารางผูกสายงานอนุมัติตามประเภทเอกสาร & รายงาน Tabwater ขององค์กร --}}
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-xs border">
            <div class="card-header pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="mb-0">💧🗑️ กำหนดสายงานอนุมัติและผู้ลงนามตามประเภทเอกสาร/รายงาน ({{ $org->org_name ?? 'องค์กรปัจจุบัน' }})</h6>
                    <p class="text-xs text-secondary mb-0">
                        ตั้งค่าแยกได้ทุกองค์กรทั้งระบบประปาและระบบจัดเก็บขยะรายปี — ระบบจะดึงลำดับผู้ลงนาม ตำแหน่ง และลายเซ็นจากสายงานที่เลือกไปแสดงในเอกสาร/รายงานนั้นอัตโนมัติ
                    </p>
                </div>
                <a href="{{ route('tabwater.adjustments.index') }}" class="btn btn-sm btn-outline-primary mb-0">
                    ไปศูนย์อนุมัติแก้ไขบิลประปา
                </a>
            </div>
            <div class="card-body pt-2">
                <form action="{{ route('admin.workflows.save_document_workflows') }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-3">
                            <thead class="table-light text-xs">
                                <tr>
                                    <th style="width: 24%;">ประเภทเอกสาร / รายงาน</th>
                                    <th style="width: 24%;">สายงานอนุมัติ (Workflow)</th>
                                    <th style="width: 17%;" class="text-center">โหมดการทำงาน</th>
                                    <th style="width: 23%;">ช่องผู้จัดทำ / ผู้รับเงิน</th>
                                    <th style="width: 12%;">การจัดวาง</th>
                                </tr>
                            </thead>
                            <tbody class="text-xs">
                                @php $lastCat = null; @endphp
                                @foreach($docConfigRows as $docType => $cfgRow)
                                    @php
                                        $meta = $cfgRow['meta'];
                                        $cat = $meta['category'] ?? '';
                                    @endphp
                                    @if($cat !== $lastCat)
                                        @php $lastCat = $cat; @endphp
                                        <tr class="table-secondary">
                                            <td colspan="5" class="fw-bold text-dark py-1">{{ $cat }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td class="fw-bold text-dark">{{ $meta['label'] }}</td>
                                        <td>
                                            @php
                                                $selectedWfId = !empty($cfgRow['workflow_id']) ? (int) $cfgRow['workflow_id'] : null;
                                                $editHref = $selectedWfId
                                                    ? route('admin.workflows.edit', ['workflow' => $selectedWfId, 'doc_type' => $docType])
                                                    : route('admin.workflows.create', ['doc_type' => $docType]);
                                            @endphp
                                            <div class="d-flex align-items-center gap-1">
                                                <select name="mappings[{{ $docType }}][workflow_id]"
                                                        class="form-select form-select-sm js-doc-workflow-select"
                                                        data-doc-type="{{ $docType }}">
                                                    <option value="">-- ค่าพื้นฐานระบบ (ยังไม่ได้ผูกสายงาน) --</option>
                                                    @foreach($orgWorkflows ?? [] as $owf)
                                                        <option value="{{ $owf->id }}" @selected($selectedWfId === (int) $owf->id)>
                                                            {{ $owf->name }} ({{ $owf->steps()->count() }} ขั้น)
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <a href="{{ $editHref }}"
                                                   class="btn btn-sm mb-0 px-2 text-nowrap js-wf-shortcut {{ $selectedWfId ? 'btn-outline-primary' : 'btn-outline-success' }}"
                                                   data-edit-template="{{ route('admin.workflows.edit', ['workflow' => '__ID__']) }}"
                                                   data-create-url="{{ route('admin.workflows.create', ['doc_type' => $docType]) }}"
                                                   data-doc-type="{{ $docType }}"
                                                   title="{{ $selectedWfId ? 'แก้ไขขั้นตอน / ผู้ลงนามของสายงานนี้' : 'สร้างสายงานอนุมัติใหม่สำหรับเอกสารนี้' }}">
                                                    <i class="fas {{ $selectedWfId ? 'fa-edit' : 'fa-plus' }} me-1"></i><span>{{ $selectedWfId ? 'แก้ไข' : 'สร้าง' }}</span>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if(!empty($meta['supports_online_approval']))
                                                <div class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0">
                                                    <input type="checkbox"
                                                           class="form-check-input"
                                                           id="req_online_{{ $docType }}"
                                                           name="mappings[{{ $docType }}][require_online_approval]"
                                                           value="1"
                                                           @checked($cfgRow['require_online_approval'])>
                                                    <label class="form-check-label text-xs" for="req_online_{{ $docType }}">บังคับอนุมัติออนไลน์</label>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-dark border">วาดช่องลงนามอัตโนมัติ</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <input type="checkbox"
                                                       class="form-check-input mt-0"
                                                       name="mappings[{{ $docType }}][include_requester]"
                                                       value="1"
                                                       @checked($cfgRow['include_requester'])
                                                       title="แสดงช่องผู้จัดทำ/ผู้รับเงินเป็นช่องแรก">
                                                <input type="text"
                                                       class="form-control form-control-sm"
                                                       name="mappings[{{ $docType }}][requester_label]"
                                                       value="{{ $cfgRow['requester_label'] }}"
                                                       placeholder="ป้ายชื่อช่องแรก">
                                            </div>
                                        </td>
                                        <td>
                                            <select name="mappings[{{ $docType }}][sign_layout]" class="form-select form-select-sm">
                                                <option value="horizontal" @selected($cfgRow['sign_layout'] === 'horizontal')>แนวนอน</option>
                                                <option value="vertical" @selected($cfgRow['sign_layout'] === 'vertical')>แนวตั้ง</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-sm bg-gradient-info mb-0">
                            <i class="fas fa-save me-1"></i> บันทึกการตั้งค่าเอกสารทั้งหมด
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- รายการ Workflows --}}
<div class="row">
    <div class="col-12">
        <div class="card mb-4">
            <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0">จัดการสายการอนุมัติ (Workflows)</h6>
                    <p class="text-sm text-secondary mb-0">กำหนดลำดับผู้อนุมัติ บทบาท ตำแหน่ง และรูปแบบการลงนามสำหรับใช้ร่วมกันทั้งพัสดุและ Tabwater</p>
                </div>
                <a href="{{ route('admin.workflows.create') }}" class="btn bg-gradient-primary btn-sm mb-0">
                    <i class="fas fa-plus me-1"></i> สร้างสายอนุมัติใหม่
                </a>
            </div>
            <div class="card-body px-0 pt-0 pb-2">
                <div class="table-responsive p-0">
                    <table class="table align-items-center mb-0">
                        <thead>
                            <tr>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">ชื่อสายการอนุมัติ</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">คำอธิบาย</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">ขั้นตอน</th>
                                <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">สถานะ</th>
                                <th class="text-secondary opacity-7"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($workflows as $wf)
                                <tr>
                                    <td class="ps-4"><h6 class="mb-0 text-sm">{{ $wf->name }}</h6></td>
                                    <td><p class="text-xs text-secondary mb-0">{{ $wf->description ?: '-' }}</p></td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-1">{{ $wf->steps_count }} ขั้นตอน</p>
                                        @foreach ($wf->steps as $step)
                                            @php
                                                $stepWho = $step->specificUser
                                                    ? trim(($step->specificUser->firstname ?? '') . ' ' . ($step->specificUser->lastname ?? ''))
                                                    : ($step->role_name ?: '-');
                                                $stepLbl = !empty($step->action_label) ? "[{$step->action_label}] " : '';
                                            @endphp
                                            <span class="badge badge-sm bg-gradient-info me-1 mb-1">
                                                {{ $step->step_order }}. {{ $stepLbl }}{{ $stepWho }}
                                                @if(!empty($step->position_title))
                                                    ({{ $step->position_title }})
                                                @endif
                                            </span>
                                        @endforeach
                                    </td>
                                    <td class="align-middle text-center text-sm">
                                        <span class="badge badge-sm bg-gradient-{{ $wf->is_active ? 'success' : 'secondary' }}">
                                            {{ $wf->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                        </span>
                                    </td>
                                    <td class="align-middle text-end pe-4">
                                        <a href="{{ route('admin.workflows.edit', $wf->id) }}"
                                            class="text-secondary font-weight-bold text-xs me-3">
                                            <i class="fas fa-edit me-1"></i> ตั้งค่าขั้นตอน / แก้ไข
                                        </a>
                                        <form action="{{ route('admin.workflows.destroy', $wf->id) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('ยืนยันการลบสายการอนุมัติ &quot;{{ $wf->name }}&quot; ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link text-danger font-weight-bold text-xs p-0 mb-0">
                                                <i class="fas fa-trash me-1"></i> ลบ
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">ยังไม่มีข้อมูลสายการอนุมัติ</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-doc-workflow-select').forEach(function (select) {
            select.addEventListener('change', function () {
                const container = this.closest('td');
                const link = container ? container.querySelector('.js-wf-shortcut') : null;
                if (!link) return;

                const icon = link.querySelector('i');
                const text = link.querySelector('span');
                const wfId = this.value;
                const docType = link.dataset.docType || '';

                if (wfId) {
                    const baseEdit = link.dataset.editTemplate.replace('__ID__', encodeURIComponent(wfId));
                    link.href = docType ? `${baseEdit}?doc_type=${encodeURIComponent(docType)}` : baseEdit;
                    link.classList.remove('btn-outline-success');
                    link.classList.add('btn-outline-primary');
                    link.title = 'แก้ไขขั้นตอน / ผู้ลงนามของสายงานนี้';
                    if (icon) icon.className = 'fas fa-edit me-1';
                    if (text) text.textContent = 'แก้ไข';
                } else {
                    link.href = link.dataset.createUrl;
                    link.classList.remove('btn-outline-primary');
                    link.classList.add('btn-outline-success');
                    link.title = 'สร้างสายงานอนุมัติใหม่สำหรับเอกสารนี้';
                    if (icon) icon.className = 'fas fa-plus me-1';
                    if (text) text.textContent = 'สร้าง';
                }
            });
        });
    });
</script>
@endsection
