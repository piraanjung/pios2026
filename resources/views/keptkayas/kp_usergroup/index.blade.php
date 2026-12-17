@extends('annual_trash.layout')

@section('nav-header', 'ตั้งค่าระบบ')
@section('nav-main', 'กลุ่มผู้ใช้งาน')
@section('nav-current', 'ตารางกลุ่มผู้ใช้งาน')
@section('page-topic', 'ตารางกลุ่มผู้ใช้งาน')
@section('nav-keptkayas.kp_usergroup', 'active')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0 fw-bold">กลุ่มผู้ใช้งาน / ประเภทผู้เสียค่าธรรมเนียม</h6>
                <small class="text-secondary">กำหนดกลุ่มผู้ใช้เพื่อนำไปผูกกับอัตราค่าขยะรายเดือน</small>
            </div>
            <a href="{{ route('keptkayas.kp_usergroup.create') }}" class="btn btn-primary btn-sm mb-0">
                <i class="fas fa-plus me-1"></i> เพิ่มกลุ่มผู้ใช้งาน
            </a>
        </div>
        <div class="card-body pb-3">
            @if (session('error'))
                <div class="alert alert-danger text-white py-2 text-sm">{{ session('error') }}</div>
            @endif
            @if (session('success'))
                <div class="alert alert-success text-white py-2 text-sm">{{ session('success') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table align-items-center mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="text-center" style="width: 70px;">ID</th>
                            <th>ชื่อกลุ่มผู้ใช้งาน</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usergroups as $usergroup)
                            <tr>
                                <td class="text-center">{{ $usergroup->id }}</td>
                                <td>
                                    <h6 class="mb-0 text-sm">{{ $usergroup->usergroup_name }}</h6>
                                </td>
                                <td class="text-center">
                                    @if ($usergroup->deleted == '0' && $usergroup->status == 'active')
                                        <span class="badge bg-gradient-success">ใช้งานอยู่</span>
                                    @else
                                        <span class="badge bg-gradient-secondary">ปิดใช้งาน</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-warning mb-0 me-1"
                                        href="{{ route('keptkayas.kp_usergroup.edit', $usergroup) }}">
                                        <i class="fas fa-edit me-1"></i> แก้ไข
                                    </a>
                                    @if ($usergroup->deleted == 0)
                                        <form action="{{ route('keptkayas.kp_usergroup.destroy', $usergroup) }}"
                                            method="POST" class="d-inline"
                                            onsubmit="return confirm('ยืนยันการลบกลุ่มผู้ใช้งาน {{ $usergroup->usergroup_name }} ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger mb-0">
                                                <i class="fas fa-trash me-1"></i> ลบ
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-secondary py-4">ยังไม่มีข้อมูลกลุ่มผู้ใช้งาน</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
