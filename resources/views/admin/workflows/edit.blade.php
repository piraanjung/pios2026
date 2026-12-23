@extends('layouts.super-admin')

@section('title_page', 'แก้ไขสายการอนุมัติ')

@section('content')
<div class="card mb-4">
<div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0">{{ isset($workflow) ? 'แก้ไขสายการอนุมัติ: ' . $workflow->name : 'สร้างสายการอนุมัติใหม่' }}</h6>
    <a href="{{ route('admin.workflows.index') }}" class="btn btn-sm btn-outline-secondary mb-0">
        <i class="fas fa-arrow-left me-1"></i> กลับหน้ากำหนดสายงานเอกสาร
    </a>
</div>
<div class="card-body">

    @if(!empty($fromDocLabel) || !empty($linkedDocLabels))
        <div class="alert alert-info text-white text-xs py-2 px-3 mb-3">
            @if(!empty($fromDocLabel))
                <div><strong>เปิดจากเอกสาร:</strong> {{ $fromDocLabel }}</div>
            @endif
            @if(!empty($linkedDocLabels))
                <div><strong>เอกสาร/รายงานที่ใช้สายงานนี้ร่วมกัน:</strong> {{ implode(' · ', $linkedDocLabels) }}</div>
            @endif
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ isset($workflow) ? route('admin.workflows.update', $workflow->id) : route('admin.workflows.store') }}" method="POST">
        @csrf
        @if(isset($workflow))
            @method('PUT')
        @endif

        <div class="card card-body bg-light mb-4">
            <div class="mb-3">
                <label class="form-label">ชื่อสายการอนุมัติ</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $workflow->name ?? '') }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">คำอธิบาย</label>
                <textarea name="description" class="form-control">{{ old('description', $workflow->description ?? '') }}</textarea>
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" name="is_active" class="form-check-input" id="is_active" value="1" {{ old('is_active', $workflow->is_active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_active">เปิดใช้งาน</label>
            </div>
        </div>

        <hr>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-0">กำหนดลำดับขั้นตอนการอนุมัติ / ผู้ลงนาม (Steps)</h4>
                <small class="text-muted">สามารถระบุบทบาทบนเอกสาร ตำแหน่งที่พิมพ์ใต้ลายเซ็น และเงื่อนไขการแสดงลายเซ็นได้แยกตามองค์กร</small>
            </div>
            <button type="button" class="btn btn-primary btn-sm" id="addRowBtn">+ เพิ่มขั้นตอน</button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-4" id="stepsTable">
                <thead>
                    <tr>
                        <th style="width: 90px;">ลำดับ</th>
                        <th>บทบาทบนเอกสาร &amp; ผู้อนุมัติ / ผู้ลงนาม</th>
                        <th style="width: 75px; text-align: center;">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($workflow))
                        @foreach($workflow->steps->sortBy('step_order')->values() as $index => $step)
                            @php $sigMode = $step->signature_mode ?? 'after_approve'; @endphp
                            <tr>
                                <td>
                                    <input type="number" min="1" name="steps[{{ $index }}][step_order]" class="form-control form-control-sm" value="{{ $step->step_order }}" required>
                                </td>
                                <td>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label text-xs mb-1">ป้ายบทบาทบนเอกสาร</label>
                                            <input type="text" name="steps[{{ $index }}][action_label]" class="form-control form-control-sm" value="{{ $step->action_label ?? '' }}" placeholder="เช่น ผู้นำส่ง / ผู้ตรวจสอบ / ผู้อนุมัติ">
                                        </div>
                                        <div class="col-md-4">
                                            <x-select2-select
                                                name="steps[{{ $index }}][role_name]"
                                                id="role_name_{{ $index }}"
                                                label="Role (ตำแหน่งสิทธิ์)"
                                                :options="$roles->pluck('name', 'name')->toArray()"
                                                :selected="$step->role_name"
                                                placeholder="-- เลือก Role --"
                                            />
                                        </div>
                                        <div class="col-md-4">
                                            <x-select2-select
                                                name="steps[{{ $index }}][specific_user_id]"
                                                id="specific_user_{{ $index }}"
                                                label="หรือระบุผู้ใช้งานเฉพาะคน"
                                                :options="$users->mapWithKeys(fn($user) => [
                                                    $user->id => trim(($user->prefix ?? '') . ($user->firstname ?? '') . ' ' . ($user->lastname ?? '')) ?: $user->username
                                                ])->toArray()"
                                                :selected="$step->specific_user_id"
                                                placeholder="-- หรือระบุตัวบุคคล --"
                                            />
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-xs mb-1">ชื่อตำแหน่งที่จะพิมพ์ใต้ลายเซ็น (ไม่กรอก=ดึงจาก Role)</label>
                                            <input type="text" name="steps[{{ $index }}][position_title]" class="form-control form-control-sm" value="{{ $step->position_title ?? '' }}" placeholder="เช่น ผู้อำนวยการกองคลัง, ปลัด อบต.">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-xs mb-1">การแสดงภาพลายเซ็น</label>
                                            <select name="steps[{{ $index }}][signature_mode]" class="form-control form-control-sm">
                                                <option value="after_approve" @selected($sigMode === 'after_approve')>แสดงลายเซ็นเมื่อกดอนุมัติออนไลน์แล้ว</option>
                                                <option value="auto_profile" @selected($sigMode === 'auto_profile')>ดึงภาพลายเซ็นจากโปรไฟล์/ผู้ลงนามอัตโนมัติ</option>
                                                <option value="none" @selected($sigMode === 'none')>เว้นช่องว่างสำหรับเซ็นด้วยปากกา</option>
                                            </select>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-danger btn-sm removeRowBtn mb-0">ลบ</button>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between">
            <a href="{{ route('admin.workflows.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
            <button type="submit" class="btn bg-gradient-primary">บันทึกข้อมูลทั้งหมด</button>
        </div>
    </form>
</div>
</div>

<script>
    let rowIndex = {{ isset($workflow) ? $workflow->steps->count() : 0 }};
    const rolesList = @json($roles);
    const usersList = @json($users);

    function formatUserDisplay(user) {
        const full = `${user.prefix || ''}${user.firstname || ''} ${user.lastname || ''}`.trim();
        return full || user.username || `User #${user.id}`;
    }

    function initializeSelect2(container) {
        // Initialize all select2 elements in the container
        $(container).find('.select2-init').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    theme: 'bootstrap-5',
                    allowClear: true,
                    placeholder: $(this).data('placeholder') || 'กรุณาเลือก',
                    language: 'th'
                });
            }
        });
    }

    document.getElementById('addRowBtn').addEventListener('click', function () {
        let tableBody = document.querySelector('#stepsTable tbody');

        let roleOptions = '<option value="">-- เลือก Role --</option>';
        rolesList.forEach(role => {
            roleOptions += `<option value="${role.name}">${role.name}</option>`;
        });

        let userOptions = '<option value="">-- หรือระบุตัวบุคคล --</option>';
        usersList.forEach(user => {
            userOptions += `<option value="${user.id}">${formatUserDisplay(user)}</option>`;
        });

        let newRow = `
            <tr>
                <td>
                    <input type="number" min="1" name="steps[${rowIndex}][step_order]" class="form-control form-control-sm" value="${rowIndex + 1}" required>
                </td>
                <td>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label text-xs mb-1">ป้ายบทบาทบนเอกสาร</label>
                            <input type="text" name="steps[${rowIndex}][action_label]" class="form-control form-control-sm" placeholder="เช่น ผู้นำส่ง / ผู้ตรวจสอบ / ผู้อนุมัติ">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-xs mb-1">Role (ตำแหน่งสิทธิ์)</label>
                            <select name="steps[${rowIndex}][role_name]" class="form-control form-control-sm select2-init" data-placeholder="-- เลือก Role --">
                                ${roleOptions}
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-xs mb-1">หรือระบุผู้ใช้งานเฉพาะคน</label>
                            <select name="steps[${rowIndex}][specific_user_id]" class="form-control form-control-sm select2-init" data-placeholder="-- หรือระบุตัวบุคคล --">
                                ${userOptions}
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs mb-1">ชื่อตำแหน่งที่จะพิมพ์ใต้ลายเซ็น (ไม่กรอก=ดึงจาก Role)</label>
                            <input type="text" name="steps[${rowIndex}][position_title]" class="form-control form-control-sm" placeholder="เช่น ผู้อำนวยการกองคลัง, ปลัด อบต.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-xs mb-1">การแสดงภาพลายเซ็น</label>
                            <select name="steps[${rowIndex}][signature_mode]" class="form-control form-control-sm">
                                <option value="after_approve">แสดงลายเซ็นเมื่อกดอนุมัติออนไลน์แล้ว</option>
                                <option value="auto_profile">ดึงภาพลายเซ็นจากโปรไฟล์/ผู้ลงนามอัตโนมัติ</option>
                                <option value="none">เว้นช่องว่างสำหรับเซ็นด้วยปากกา</option>
                            </select>
                        </div>
                    </div>
                </td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-danger btn-sm removeRowBtn mb-0">ลบ</button>
                </td>
            </tr>
        `;

        tableBody.insertAdjacentHTML('beforeend', newRow);
        
        // Initialize Select2 for the newly added row
        const newRowElement = tableBody.querySelector('tr:last-child');
        initializeSelect2(newRowElement);
        
        rowIndex++;
    });

    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('removeRowBtn')) {
            const $select = $(e.target.closest('tr')).find('.select2-init');
            if ($select.length) {
                $select.select2('destroy');
            }
            e.target.closest('tr').remove();
        }
    });

    // Initialize Select2 on page load
    document.addEventListener('DOMContentLoaded', function() {
        initializeSelect2(document.body);
    });
</script>
@endsection
