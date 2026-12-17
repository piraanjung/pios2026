@extends('annual_trash.layout')

@section('nav-header', 'จัดการอัตราค่าบริการ')
@section('nav-main')
    <a href="{{ route('keptkayas.wbin_payrate_per_months.index') }}">อัตราค่าบริการรายปี</a>
@endsection
@section('nav-current', 'แก้ไขอัตราค่าบริการ')
@section('page-topic', 'แก้ไขอัตราค่าบริการ')

@section('content')
    <div class="row mt-2">
        <div class="col-lg-8 col-md-10 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">แก้ไขอัตราค่าบริการ:
                        <span class="text-primary">{{ $payrate->kp_usergroup->usergroup_name ?? 'N/A' }}
                            ปีงบประมาณ {{ $payrate->budgetyear->budgetyear_name ?? 'N/A' }}</span>
                    </h6>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show text-white" role="alert">
                            <strong>เกิดข้อผิดพลาด!</strong> โปรดตรวจสอบข้อมูลที่กรอก:
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show text-white" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('keptkayas.wbin_payrate_per_months.update', $payrate->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="kp_usergroup_idfk" class="form-label">กลุ่มผู้ใช้ <span class="text-danger">*</span></label>
                            <select class="form-select" id="kp_usergroup_idfk" name="kp_usergroup_idfk" required>
                                <option value="">เลือกกลุ่มผู้ใช้</option>
                                @foreach ($usergroups as $group)
                                    <option value="{{ $group->id }}" {{ old('kp_usergroup_idfk', $payrate->kp_usergroup_idfk) == $group->id ? 'selected' : '' }}>
                                        {{ $group->usergroup_name ?? $group->id }}
                                    </option>
                                @endforeach
                            </select>
                            @error('kp_usergroup_idfk')
                                <div class="text-danger text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="budgetyear_idfk" class="form-label">ปีงบประมาณ <span class="text-danger">*</span></label>
                            <select class="form-select" id="budgetyear_idfk" name="budgetyear_idfk" required>
                                <option value="">เลือกปีงบประมาณ</option>
                                @foreach ($budgetYears as $year)
                                    <option value="{{ $year->id }}" {{ old('budgetyear_idfk', $payrate->budgetyear_idfk) == $year->id ? 'selected' : '' }}>
                                        {{ $year->budgetyear_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('budgetyear_idfk')
                                <div class="text-danger text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label for="payrate_permonth" class="form-label">อัตราค่าบริการต่อเดือน <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" class="form-control" id="payrate_permonth"
                                    name="payrate_permonth" value="{{ old('payrate_permonth', $payrate->payrate_permonth) }}"
                                    required placeholder="เช่น 20.00">
                                @error('payrate_permonth')
                                    <div class="text-danger text-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="payrate_peryear" class="form-label">อัตราค่าบริการรายปี (12 เดือน)</label>
                                <input type="number" step="0.01" readonly class="form-control bg-light" id="payrate_peryear"
                                    value="{{ number_format((float) old('payrate_permonth', $payrate->payrate_permonth) * 12, 2, '.', '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="vat" class="form-label">Vat (%)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="vat"
                                    name="vat" value="{{ old('vat', $payrate->vat ?? 0) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="status" class="form-label">สถานะ <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" {{ old('status', $payrate->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $payrate->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')
                                <div class="text-danger text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('keptkayas.wbin_payrate_per_months.index') }}" class="btn btn-secondary mb-0">ยกเลิก</a>
                            <button type="submit" class="btn btn-primary mb-0">บันทึกการแก้ไข</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $('#payrate_permonth').on('input change keyup', function () {
            const perMonth = parseFloat($(this).val()) || 0;
            $('#payrate_peryear').val((perMonth * 12).toFixed(2));
        });
    </script>
@endsection
