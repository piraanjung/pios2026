@extends('layouts.super-admin')

@section('title_page', 'สร้างสายการอนุมัติใหม่')

@section('content')
<div class="card mb-4">
<div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0">สร้างสายการอนุมัติใหม่</h6>
    <a href="{{ route('admin.workflows.index') }}" class="btn btn-sm btn-outline-secondary mb-0">
        <i class="fas fa-arrow-left me-1"></i> กลับหน้ากำหนดสายงานเอกสาร
    </a>
</div>
<div class="card-body">

    @if(!empty($bindDocMeta))
        <div class="alert alert-info text-white text-xs py-2 px-3 mb-3">
            <div><strong>สร้างสายงานเพื่อผูกกับเอกสาร:</strong> {{ $bindDocMeta['label'] }}</div>
            <div>ชื่อหัวข้อเอกสารเดิมจะยังอยู่เหมือนเดิม — เมื่อบันทึกแล้ว ระบบจะเลือกผูกสายงานนี้เข้ากับเอกสารดังกล่าวให้อัตโนมัติ</div>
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

    <form action="{{ route('admin.workflows.store') }}" method="POST">
        @csrf
        @if(!empty($bindDocType))
            <input type="hidden" name="bind_doc_type" value="{{ $bindDocType }}">
        @endif

        <div class="card card-body bg-light mb-4">
            <div class="mb-3">
                <label class="form-label">ชื่อสายการอนุมัติ (ชื่อชุดลำดับผู้เซ็น)</label>
                <input type="text" name="name" class="form-control"
                    value="{{ old('name', !empty($bindDocMeta) ? 'สายงาน - ' . $bindDocMeta['label'] : '') }}"
                    placeholder="เช่น สายงานนำส่งเงินรายวัน / สายงานอนุมัติตัดมิเตอร์" required>
            </div>
            <div class="mb-3">
                <label class="form-label">คำอธิบาย</label>
                <textarea name="description" class="form-control" placeholder="รายละเอียดเพิ่มเติม">{{ old('description') }}</textarea>
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" name="is_active" class="form-check-input" id="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">เปิดใช้งานทันที</label>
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
                <tbody></tbody>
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
    let rowIndex = 0;
    const rolesList = @json($roles ?? []);
    const usersList = @json($users ?? []);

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
