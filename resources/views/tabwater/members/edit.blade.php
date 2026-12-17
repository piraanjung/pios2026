@extends('layouts.admin1')

@section('title_page', 'แก้ไขข้อมูลมิเตอร์ประปา')

@section('content')
@php
    $acceptanceDateThaiNumeric = '';
    $acceptanceDateThaiFull = '-';
    if (!empty($meter->acceptance_date)) {
        try {
            $accCarbon = \Carbon\Carbon::parse($meter->acceptance_date);
            $beYear = (int) $accCarbon->format('Y') + 543;
            $acceptanceDateThaiNumeric = $accCarbon->format('d/m/') . $beYear;
            $acceptanceDateThaiFull = (int) $accCarbon->format('j') . ' ' . \App\Http\Controllers\Api\FunctionsController::fullThaiMonth($accCarbon->format('m')) . ' ' . $beYear;
        } catch (\Throwable $e) {
            $acceptanceDateThaiNumeric = (string) $meter->acceptance_date;
            $acceptanceDateThaiFull = (string) $meter->acceptance_date;
        }
    }
@endphp
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">⚙️ แก้ไขข้อมูลมิเตอร์ประปา</h2>
            <p class="text-muted mb-0">
                เลขทะเบียนมิเตอร์: <strong class="text-primary">{{ $meter->meternumber }}</strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('usermeter_infos.edit_invoices', $meter->meter_id) }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="fas fa-file-invoice me-1"></i> ประวัติค่าน้ำ / ขอแก้ไขเลขมิเตอร์
            </a>
            <a href="{{ route('tabwater.members.index') }}" class="btn btn-light rounded-pill px-4 shadow-sm">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้ารายชื่อผู้ใช้น้ำ
            </a>
        </div>
    </div>

    <!-- กล่องแสดงข้อมูลผู้ใช้เจ้าของมิเตอร์ -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-primary text-white">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                    <i class="fas fa-user fs-4"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1">{{ $meter->user->prefix }}{{ $meter->user->firstname }} {{ $meter->user->lastname }}</h5>
                    <p class="mb-0 small opacity-75">
                        <i class="fas fa-phone me-1"></i> {{ $meter->user->phone ?? '-' }} | 
                        <i class="fas fa-home me-1"></i> ที่อยู่หลัก: {{ $meter->user->address ?? '-' }} |
                        <i class="fas fa-calendar-check me-1"></i> วันที่ติดตั้ง/อนุมัติมิเตอร์: {{ $acceptanceDateThaiFull }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- ฟอร์มแก้ไขข้อมูลมิเตอร์ -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form action="{{ route('tabwater.members.update', $meter->meter_id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">เลขทะเบียนมิเตอร์ (Meter No.)</label>
                        <input type="text" class="form-control bg-light border-0 py-2 fw-bold text-primary" value="{{ $meter->meternumber }}" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">ชื่อมิเตอร์</label>
                        <input type="text" name="submeter_name" class="form-control bg-light border-0 py-2" placeholder="ระบุเลขซีเรียลมิเตอร์ (ถ้ามี)" value="{{ old('submeter_name', $meter->submeter_name) }}">
                    </div>

                    <div class="col-md-4">  
                        <label class="form-label text-muted small fw-bold">เลขซีเรียลโรงงาน (Factory No.)</label>
                        <input type="text" name="factory_no" class="form-control bg-light border-0 py-2" value="{{ old('factory_no', $meter->factory_no) }}" placeholder="ระบุเลขซีเรียล">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-bold">ประเภทมิเตอร์ <span class="text-danger">*</span></label>
                        <select name="metertype_id" class="form-select bg-light border-0 py-2" required>
                            @foreach($meterTypes as $type)
                                <option value="{{ $type->id }}" {{ old('metertype_id', $meter->metertype_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->name ?? $type->meter_type_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-bold">เขตจัดเก็บ (Zone) <span class="text-danger">*</span></label>
                        <select name="undertake_zone_id" class="form-select bg-light border-0 py-2" required>
                            @foreach($zones as $zone)
                                <option value="{{ $zone->id }}" {{ old('undertake_zone_id', $meter->undertake_zone_id) == $zone->id ? 'selected' : '' }}>
                                    {{ $zone->zone_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">เลขจดครั้งล่าสุด <span class="text-danger">*</span></label>
                        <input type="number" step="1" name="last_meter_recording" class="form-control bg-light border-0 py-2" value="{{ old('last_meter_recording', $meter->last_meter_recording) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">วันที่ติดตั้ง/อนุมัติมิเตอร์ (พ.ศ.)</label>
                        <input type="text" name="acceptance_date" id="acceptance_date" class="form-control bg-light border-0 py-2 thai-datepicker"
                            value="{{ old('acceptance_date', $acceptanceDateThaiNumeric) }}"
                            placeholder="วว/ดด/ปปปป (เช่น 16/11/2569)" autocomplete="off">
                        <small class="text-muted">รูปแบบไทย: {{ $acceptanceDateThaiFull }}</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">สถานะการใช้งาน <span class="text-danger">*</span></label>
                        <select name="status" class="form-select bg-light border-0 py-2" required>
                            <option value="active" {{ old('status', $meter->status) == 'active' ? 'selected' : '' }}>ใช้งานปกติ (active)</option>
                            <option value="inactive" {{ old('status', $meter->status) == 'inactive' ? 'selected' : '' }}>ระงับการใช้งาน (inactive)</option>
                            <option value="deleted" {{ old('status', $meter->status) == 'deleted' ? 'selected' : '' }}>ยกเลิกการใช้งาน / เก็บประวัติ (deleted)</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-muted small fw-bold">สถานที่ติดตั้งมิเตอร์</label>
                        <input type="text" name="meter_address" class="form-control bg-light border-0 py-2" value="{{ old('meter_address', $meter->meter_address) }}">
                    </div>
                </div>

                <hr class="my-4 text-muted opacity-25">

                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm">
                            <i class="fas fa-save me-1"></i> บันทึกการแก้ไข
                        </button>
                        <a href="{{ route('tabwater.members.index') }}" class="btn btn-light rounded-pill px-4 ms-2">ยกเลิก</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ส่วนโซนอันตราย: สำหรับยกเลิกมิเตอร์ (Soft Delete) -->
    @if($meter->status === 'deleted')
    <div class="card border-secondary shadow-sm rounded-4 bg-light">
        <div class="card-body p-4 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold text-secondary mb-1"><i class="fas fa-archive me-1"></i> มิเตอร์นี้ถูกยกเลิกแล้ว (status: deleted)</h6>
                <p class="text-muted small mb-0">ข้อมูลมิเตอร์และประวัติใบแจ้งหนี้/ใบเสร็จรับเงินยังคงถูกเก็บไว้ในฐานข้อมูลเพื่อการค้นหาย้อนหลัง</p>
            </div>
            <span class="badge bg-danger rounded-pill px-3 py-2">ยกเลิกแล้ว (deleted)</span>
        </div>
    </div>
    @else
    <div class="card border-danger shadow-sm rounded-4 bg-danger-subtle">
        <div class="card-body p-4 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold text-danger mb-1"><i class="fas fa-exclamation-triangle me-1"></i> ยกเลิกมิเตอร์รายการนี้</h6>
                <p class="text-muted small mb-0">ระบบจะเปลี่ยนสถานะมิเตอร์ (tw_meter_infos) และบิลที่ยังไม่ชำระ (tw_invoice) เป็น <strong>deleted</strong> โดยไม่ลบแถวข้อมูล เพื่อให้สามารถค้นหาย้อนหลังและตรวจสอบประวัติใบเสร็จรับเงินเดิมได้ (หากไม่มีมิเตอร์ใช้งานอื่นเหลืออยู่ ระบบจะถอน Role สมาชิกให้อัตโนมัติ)</p>
            </div>
            <form action="{{ route('tabwater.members.destroy', $meter->meter_id) }}" method="POST" onsubmit="return confirm('คุณแน่ใจหรือไม่ว่าต้องการยกเลิกมิเตอร์เครื่องนี้? (ข้อมูลจะถูกเปลี่ยนสถานะเป็น deleted โดยไม่ลบออกจากฐานข้อมูล)');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger rounded-pill px-4 shadow-sm">
                    <i class="fas fa-ban me-1"></i> ยกเลิกมิเตอร์นี้
                </button>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection

@section('script')
    <link rel="stylesheet" href="{{ asset('js/bootstrap-datepicker/css/datepicker.css') }}">
    <script type="text/javascript" src="{{ asset('js/bootstrap-datepicker/js/bootstrap-datepicker-thai.js') }}"></script>
    <script type="text/javascript" src="{{ asset('js/bootstrap-datepicker/js/locales/bootstrap-datepicker.th.js') }}"></script>
    <script>
        $(document).ready(function () {
            if ($.fn.datepicker) {
                $('.thai-datepicker').datepicker({
                    format: 'dd/mm/yyyy',
                    todayBtn: true,
                    language: 'th',
                    thaiyear: true,
                    autoclose: true
                });
            }
        });
    </script>
@endsection