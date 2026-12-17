@extends('annual_trash.layout')

@section('nav-header', 'ตั้งค่าระบบ')
@section('nav-main', 'กลุ่มผู้ใช้งาน')
@section('nav-current', 'แก้ไขกลุ่มผู้ใช้งาน')
@section('page-topic', 'แก้ไขกลุ่มผู้ใช้งาน')

@section('content')
<div class="card border-0 shadow-sm col-lg-8 mx-auto">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-bold">แก้ไขกลุ่มผู้ใช้งาน: {{ $kp_usergroup->usergroup_name }}</h6>
    </div>
    <div class="card-body">
        <form action="{{ route('keptkayas.kp_usergroup.update', $kp_usergroup) }}" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="id" value="{{ $kp_usergroup->id }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="usergroup_name" class="form-label fw-bold">
                        ชื่อประเภทผู้ใช้งาน <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control @error('usergroup_name') is-invalid @enderror"
                        id="usergroup_name" value="{{ old('usergroup_name', $kp_usergroup->usergroup_name) }}"
                        name="usergroup_name" required>
                    @error('usergroup_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-warning mb-0 flex-grow-1">บันทึกการแก้ไข</button>
                    <a href="{{ route('keptkayas.kp_usergroup.index') }}" class="btn btn-secondary mb-0">ยกเลิก</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
