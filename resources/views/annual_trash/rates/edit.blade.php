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
                                    <option value="{{ $year->id }}"
                                        data-budgetyear="{{ $year->budgetyear_name }}"
                                        {{ old('budgetyear_idfk', $payrate->budgetyear_idfk) == $year->id ? 'selected' : '' }}>
                                        {{ $year->budgetyear_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('budgetyear_idfk')
                                <div class="text-danger text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        @php
                            $rateMode = old('rate_mode', $payrate->rate_mode ?? 'equal');
                            $selectedBudgetYearId = old('budgetyear_idfk', $payrate->budgetyear_idfk);
                            $selectedBudgetYearName = optional($budgetYears->firstWhere('id', $selectedBudgetYearId))->budgetyear_name
                                ?? ($payrate->budgetyear->budgetyear_name ?? null);
                            $fiscalMonths = \App\Models\AnnualTrash\AnnualTrashPayratePerMonth::fiscalMonths($selectedBudgetYearName);
                            $monthlyRates = $payrate->monthlyRates();
                            $oldMonthlyRates = (array) old('monthly_rates', $monthlyRates);
                        @endphp

                        <div class="mb-3">
                            <label class="form-label">รูปแบบอัตราค่าบริการ <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="rate_mode" id="rate_mode_equal"
                                        value="equal" {{ $rateMode !== 'custom' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="rate_mode_equal">ค่าเดียวกันทุกเดือน (ค่าเริ่มต้น)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="rate_mode" id="rate_mode_custom"
                                        value="custom" {{ $rateMode === 'custom' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="rate_mode_custom">กำหนดแยกแต่ละเดือน</label>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3" id="equalRateBlock">
                            <div class="col-12 col-md-4">
                                <label for="payrate_permonth" class="form-label">อัตราค่าบริการต่อเดือน <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" class="form-control" id="payrate_permonth"
                                    name="payrate_permonth" value="{{ old('payrate_permonth', $payrate->payrate_permonth) }}"
                                    required placeholder="เช่น 20.00">
                                @error('payrate_permonth')<div class="text-danger text-sm mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="payrate_peryear" class="form-label">อัตราค่าบริการรายปี (12 เดือน)</label>
                                <input type="number" step="0.01" readonly class="form-control bg-light" id="payrate_peryear"
                                    value="{{ number_format((float) old('payrate_permonth', $payrate->payrate_permonth) * 12, 2, '.', '') }}">
                            </div>
                        </div>

                        <div class="mb-3" id="customRateBlock" style="display: none;">
                            <div class="alert alert-light border py-2 px-3 mb-2 text-sm">
                                กรอกอัตราค่าบริการของแต่ละเดือน เรียงตามปีงบประมาณ (ต.ค. – ก.ย.)
                                เดือนไหนเท่ากันก็กรอกค่าเดียวกัน ยอดรายปีคำนวณจากผลรวม 12 เดือน
                            </div>
                            <div class="row g-2">
                                @foreach ($fiscalMonths as $monthNum => $monthLabel)
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <label class="form-label mb-1 month-rate-label" for="monthly_rates_{{ $monthNum }}"
                                            data-month="{{ $monthNum }}"
                                            data-month-name="{{ \App\Models\AnnualTrash\AnnualTrashPayratePerMonth::MONTH_LABELS[$monthNum] }}">{{ $monthLabel }}</label>
                                        <input type="number" step="0.01" min="0" class="form-control monthly-rate-input"
                                            id="monthly_rates_{{ $monthNum }}" name="monthly_rates[{{ $monthNum }}]"
                                            value="{{ $oldMonthlyRates[$monthNum] ?? ($oldMonthlyRates[(string) $monthNum] ?? 0) }}">
                                    </div>
                                @endforeach
                            </div>
                            <div class="row mt-3">
                                <div class="col-12 col-md-4">
                                    <label for="payrate_peryear_custom" class="form-label">อัตราค่าบริการรายปี (รวม 12 เดือน)</label>
                                    <input type="number" readonly class="form-control bg-light" id="payrate_peryear_custom"
                                        value="{{ number_format($payrate->annualTotal(), 2, '.', '') }}">
                                </div>
                            </div>
                            @error('monthly_rates')<div class="text-danger text-sm mt-1">{{ $message }}</div>@enderror
                            @error('monthly_rates.*')<div class="text-danger text-sm mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <div class="row">
                                <div class="col-12 col-md-4">
                                    <label for="vat" class="form-label">Vat (%)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="vat"
                                        name="vat" value="{{ old('vat', $payrate->vat ?? 0) }}">
                                </div>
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
        function currentRateMode() {
            return $('input[name="rate_mode"]:checked').val() || 'equal';
        }

        function calcRateYearly() {
            if (currentRateMode() === 'custom') {
                let total = 0;
                $('.monthly-rate-input').each(function () {
                    total += parseFloat($(this).val()) || 0;
                });
                $('#payrate_peryear_custom').val(total.toFixed(2));
            } else {
                const perMonth = parseFloat($('#payrate_permonth').val()) || 0;
                $('#payrate_peryear').val((perMonth * 12).toFixed(2));
            }
        }

        function toggleRateMode() {
            const isCustom = currentRateMode() === 'custom';
            $('#equalRateBlock').toggle(!isCustom);
            $('#customRateBlock').toggle(isCustom);
            $('#payrate_permonth').prop('disabled', isCustom).prop('required', !isCustom);
            $('.monthly-rate-input').prop('disabled', !isCustom);
            calcRateYearly();
        }

        function updateFiscalMonthLabels() {
            const opt = $('#budgetyear_idfk option:selected');
            const budgetYear = parseInt(String(opt.data('budgetyear') || '').replace(/\D/g, ''), 10);
            if (!budgetYear) return;
            $('.month-rate-label').each(function () {
                const month = parseInt($(this).data('month'), 10);
                const beYear = month >= 10 ? (budgetYear - 1) : budgetYear;
                $(this).text($(this).data('month-name') + ' ' + String(beYear).slice(-2));
            });
        }

        $(document).ready(function () {
            $('input[name="rate_mode"]').on('change', toggleRateMode);
            $('#budgetyear_idfk').on('change', updateFiscalMonthLabels);
            $(document).on('input change keyup', '#payrate_permonth, .monthly-rate-input', calcRateYearly);
            toggleRateMode();
            updateFiscalMonthLabels();
        });
    </script>
@endsection
