@extends('annual_trash.layout')

@section('nav-header', 'ตั้งค่าระบบ')
@section('nav-main', 'กลุ่มผู้ใช้งาน')
@section('nav-current', 'สร้างกลุ่มผู้ใช้งาน')
@section('page-topic', 'สร้างกลุ่มผู้ใช้งาน')

@section('content')
<div class="card border-0 shadow-sm col-lg-8 mx-auto">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-bold">เพิ่มประเภท / กลุ่มผู้ใช้งาน</h6>
    </div>
    <div class="card-body">
        <form action="{{ route('keptkayas.kp_usergroup.store') }}" method="POST">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="usergroup_name" class="form-label fw-bold">
                        ชื่อประเภทผู้ใช้งาน <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control @error('usergroup_name') is-invalid @enderror"
                        id="usergroup_name" name="usergroup_name" value="{{ old('usergroup_name') }}"
                        placeholder="ตัวอย่าง: ครัวเรือน, ร้านค้า" required>
                    @error('usergroup_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <input type="hidden" name="budgetyear_id" value="{{ optional($budgetyear->first())->id }}">
                    <button type="submit" class="btn btn-primary mb-0 flex-grow-1">บันทึก</button>
                    <a href="{{ route('keptkayas.kp_usergroup.index') }}" class="btn btn-secondary mb-0">ยกเลิก</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
