@php
    $existingMeters = isset($user) ? ($user->usermeterinfos ?? collect()) : collect();
    $activeMeterCount = $existingMeters->where('status', 'active')->count();
    $totalMeterCount = $existingMeters->count();
    $canManageTabwater = auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'Tabwater Staff', 'Tabwater Header']);
    $isTabwaterChecked = old('svc_tabwater') !== null
        ? (bool) old('svc_tabwater')
        : ($activeMeterCount > 0);
@endphp

<div class="mb-4 p-3 bg-gray-100 rounded-3 border-start border-primary border-4">
    <div class="form-check form-switch ps-0 mb-0">
        <input class="form-check-input ms-0" type="checkbox" name="svc_tabwater" id="svc_tabwater" value="1"
               {{ $isTabwaterChecked ? 'checked' : '' }}
               {{ $canManageTabwater ? '' : 'disabled' }}>
        <label class="form-check-label fw-bold ms-4" for="svc_tabwater">
            💧 งานประปา (น้ำประปา)
        </label>
        <p class="text-xxs mb-0 ms-4 text-muted">
            @if($totalMeterCount > 0)
                มีมิเตอร์ในระบบ {{ $totalMeterCount }} เครื่อง (ใช้งาน {{ $activeMeterCount }} เครื่อง) — ปิดสวิตช์เพื่อระงับชั่วคราว (ไม่ลบประวัติบิล)
            @else
                เปิดสวิตช์เพื่อเพิ่มผู้ใช้นี้เข้างานประปาและสร้างมิเตอร์อัตโนมัติ
            @endif
        </p>
    </div>

    @if($totalMeterCount === 0 && $canManageTabwater)
        <div id="tabwaterQuickFields" class="mt-3 pt-3 border-top border-light" style="{{ $isTabwaterChecked ? '' : 'display: none;' }}">
            <div class="mb-2">
                <label class="form-label text-xs fw-bold mb-1">ประเภทมิเตอร์</label>
                <select name="tw_metertype_id" class="form-select form-select-sm">
                    @foreach($meterTypes ?? [] as $type)
                        <option value="{{ $type->id }}" {{ old('tw_metertype_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->meter_type_name ?? $type->name ?? 'ทั่วไป' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label text-xs fw-bold mb-1">เลขมิเตอร์เริ่มต้น</label>
                    <input type="number" min="0" name="tw_last_meter_recording" class="form-control form-control-sm"
                           value="{{ old('tw_last_meter_recording', 0) }}" placeholder="0">
                </div>
                <div class="col-6">
                    <label class="form-label text-xs fw-bold mb-1">รหัสโรงงาน (ถ้ามี)</label>
                    <input type="text" name="tw_factory_no" class="form-control form-control-sm"
                           value="{{ old('tw_factory_no') }}" placeholder="เช่น M-001">
                </div>
            </div>
            <p class="text-xxs text-info mb-0 mt-2">
                <i class="fas fa-info-circle me-1"></i> ใช้โซน/ซอย และบ้านเลขที่จากข้อมูลสมาชิกด้านซ้ายโดยอัตโนมัติ
            </p>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var sw = document.getElementById('svc_tabwater');
    var box = document.getElementById('tabwaterQuickFields');
    if (sw && box) {
        sw.addEventListener('change', function () {
            box.style.display = sw.checked ? '' : 'none';
        });
    }
});
</script>
