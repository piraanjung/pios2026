<section class="card mb-4" id="organization_registry">
    <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <p class="text-xs text-primary text-uppercase mb-1">Organization profile</p>
            <h5 class="mb-1">ทะเบียนข้อมูลองค์กร</h5>
            <p class="text-sm text-secondary mb-0">บันทึกลงตาราง organizations โดยตรง</p>
        </div>
        <span class="badge bg-light text-dark border">องค์กร {{ $organization->org_code }}</span>
    </div>
    <div class="card-body">
        @if(session('organization_success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('organization_success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="ปิด"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.organization.update') }}" enctype="multipart/form-data" id="organizationProfileForm">
            @csrf
            <div class="row g-3">
                <div class="col-12"><h6 class="border-bottom pb-2 mb-0">ข้อมูลหน่วยงาน</h6></div>
                <div class="col-md-4">
                    <label class="form-label" for="org_code">รหัสองค์กร</label>
                    <input class="form-control @error('org_code') is-invalid @enderror" id="org_code" name="org_code" value="{{ old('org_code', $organization->org_code) }}" required maxlength="50">
                    @error('org_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="org_type_id">ประเภทองค์กร</label>
                    <select class="form-select" id="org_type_id" name="org_type_id">
                        <option value="">ไม่ระบุ</option>
                        @foreach($organizationTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) old('org_type_id', $organization->org_type_id) === (string) $type->id)>{{ $type->name }} ({{ $type->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="org_name">ชื่อองค์กร</label>
                    <input class="form-control" id="org_name" name="org_name" value="{{ old('org_name', $organization->org_name) }}" required maxlength="255">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="org_dept_name">ชื่อหน่วยงาน/กอง</label>
                    <input class="form-control" id="org_dept_name" name="org_dept_name" value="{{ old('org_dept_name', $organization->org_dept_name) }}" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_tax_id">เลขที่ผู้เสียภาษีองค์กร (13 หลัก)</label>
                    <input class="form-control" id="org_tax_id" name="org_tax_id" value="{{ old('org_tax_id', $organization->org_tax_id) }}" maxlength="30" placeholder="เช่น 0994000354029">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="org_dept_short_name">ชื่อย่อหน่วยงาน</label>
                    <input class="form-control" id="org_dept_short_name" name="org_dept_short_name" value="{{ old('org_dept_short_name', $organization->org_dept_short_name) }}" maxlength="100">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_dept_phone">โทรศัพท์หน่วยงาน</label>
                    <input class="form-control" id="org_dept_phone" name="org_dept_phone" value="{{ old('org_dept_phone', $organization->org_dept_phone) }}" maxlength="50">
                </div>

                <div class="col-12 mt-4"><h6 class="border-bottom pb-2 mb-0">ที่อยู่และพื้นที่รับผิดชอบ</h6></div>
                <div class="col-md-6">
                    <label class="form-label" for="org_address">ที่อยู่</label>
                    <textarea class="form-control" id="org_address" name="org_address" rows="2" maxlength="2000">{{ old('org_address', $organization->org_address) }}</textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_route">ถนน/เส้นทาง</label>
                    <input class="form-control" id="org_route" name="org_route" value="{{ old('org_route', $organization->org_route) }}" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_zipcode">รหัสไปรษณีย์</label>
                    <input class="form-control" id="org_zipcode" name="org_zipcode" value="{{ old('org_zipcode', $organization->org_zipcode) }}" maxlength="10">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_province_id_fk">จังหวัด</label>
                    <select class="form-select" id="org_province_id_fk" name="org_province_id_fk">
                        <option value="">เลือกจังหวัด</option>
                        @foreach($provinces as $province)
                            <option value="{{ $province->id }}" @selected((string) old('org_province_id_fk', $organization->org_province_id_fk) === (string) $province->id)>{{ $province->province_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_district_id_fk">อำเภอ</label>
                    <select class="form-select" id="org_district_id_fk" name="org_district_id_fk">
                        <option value="">เลือกอำเภอ</option>
                        @foreach($districts as $district)
                            <option value="{{ $district->id }}" @selected((string) old('org_district_id_fk', $organization->org_district_id_fk) === (string) $district->id)>{{ $district->district_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_tambon_id_fk">ตำบล</label>
                    <select class="form-select" id="org_tambon_id_fk" name="org_tambon_id_fk">
                        <option value="">เลือกตำบล</option>
                        @foreach($tambons as $tambon)
                            <option value="{{ $tambon->id }}" @selected((string) old('org_tambon_id_fk', $organization->org_tambon_id_fk) === (string) $tambon->id)>{{ $tambon->tambon_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org_zone_id_fk">โซน/หมู่</label>
                    <select class="form-select" id="org_zone_id_fk" name="org_zone_id_fk">
                        <option value="">เลือกโซน</option>
                        @foreach($zones as $zone)
                            <option value="{{ $zone->id }}" @selected((string) old('org_zone_id_fk', $organization->org_zone_id_fk) === (string) $zone->id)>{{ $zone->zone_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="org_phone">โทรศัพท์องค์กร</label>
                    <input class="form-control" id="org_phone" name="org_phone" value="{{ old('org_phone', $organization->org_phone) }}" maxlength="50">
                </div>

                <div class="col-12 mt-4">
                    <div class="border-bottom pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="mb-0">ผู้รับผิดชอบและลายเซ็นเจ้าหน้าที่</h6>
                            <small class="text-secondary">เลือกตำแหน่ง (Role) และเจ้าหน้าที่จากระบบ พร้อมอัปโหลดลายเซ็นในรายการเดียวกัน (เพิ่ม/ลบได้ไม่จำกัด)</small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-toggle="modal" data-bs-target="#quickAddRoleModal">
                                <i class="fas fa-user-tag me-1"></i> เพิ่มตำแหน่ง (Role)
                            </button>
                            <a href="{{ route('admin.users.create') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info mb-0">
                                <i class="fas fa-user-plus me-1"></i> เพิ่มเจ้าหน้าที่ใหม่
                            </a>
                            <button type="button" class="btn btn-sm btn-primary mb-0" id="btnAddSignatoryRow">
                                <i class="fas fa-plus me-1"></i> เพิ่มผู้รับผิดชอบ / ลายเซ็น
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="row g-3" id="signatoriesContainer">
                        @foreach($signatories as $idx => $sig)
                            @php
                                $sigImg = $sig->signature_img ?? '';
                                $sigUrl = $sigImg !== '' ? asset($sigImg) : '';
                                $sigIsPdf = $sigUrl !== '' && \Illuminate\Support\Str::endsWith(strtolower($sigImg), '.pdf');
                            @endphp
                            <div class="col-12 col-xl-6 signatory-item-card" data-index="{{ $idx }}">
                                <div class="card border shadow-none h-100 bg-light bg-opacity-25">
                                    <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center border-bottom">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 signatory-order-badge">
                                            ลำดับที่ {{ $loop->iteration }}
                                        </span>
                                        <button type="button" class="btn btn-xs btn-outline-danger mb-0 btn-remove-signatory" title="ลบรายการนี้">
                                            <i class="fas fa-trash-alt me-1"></i> ลบ
                                        </button>
                                    </div>
                                    <div class="card-body p-3">
                                        <input type="hidden" name="signatories[{{ $idx }}][position_key]" value="{{ old("signatories.{$idx}.position_key", $sig->position_key ?? '') }}">
                                        <input type="hidden" class="signatory-existing-input" name="signatories[{{ $idx }}][existing_signature]" value="{{ old("signatories.{$idx}.existing_signature", $sigImg) }}">

                                        <div class="row g-2 align-items-start">
                                            <div class="col-md-7">
                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold mb-1">ตำแหน่งในระบบ (Role)</label>
                                                    <select class="form-select form-select-sm signatory-role-select" name="signatories[{{ $idx }}][role_id]">
                                                        <option value="">-- เลือกตำแหน่ง (Role) --</option>
                                                        @foreach($roles as $role)
                                                            <option value="{{ $role->id }}" data-role-name="{{ $role->name }}"
                                                                @selected((string) old("signatories.{$idx}.role_id", $sig->role_id ?? '') === (string) $role->id)>
                                                                {{ $role->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold mb-1">ชื่อตำแหน่งแสดงบนเอกสาร</label>
                                                    <input type="text" class="form-control form-control-sm signatory-title-input"
                                                        name="signatories[{{ $idx }}][position_title]"
                                                        value="{{ old("signatories.{$idx}.position_title", $sig->position_title ?? '') }}"
                                                        placeholder="เช่น นายก อบต., หัวหน้าฝ่ายบริการ" maxlength="191">
                                                </div>

                                                <div>
                                                    <label class="form-label small fw-bold mb-1">เจ้าหน้าที่ผู้รับผิดชอบ (จากระบบ)</label>
                                                    <select class="form-select form-select-sm signatory-user-select" name="signatories[{{ $idx }}][user_id]">
                                                        <option value="">-- เลือกเจ้าหน้าที่ --</option>
                                                        @foreach($staffUsers as $su)
                                                            @php
                                                                $fullName = trim(($su->prefix ?? '') . ($su->firstname ?? '') . ' ' . ($su->lastname ?? ''));
                                                                $displayLabel = $fullName !== '' ? $fullName : $su->username;
                                                                $uRoles = $su->roles->pluck('name')->implode(', ');
                                                            @endphp
                                                            <option value="{{ $su->id }}"
                                                                data-signature="{{ $su->signature_img ?? '' }}"
                                                                @selected((string) old("signatories.{$idx}.user_id", $sig->user_id ?? '') === (string) $su->id)>
                                                                {{ $displayLabel }} ({{ $su->username }}){{ $uRoles !== '' ? ' [' . $uRoles . ']' : '' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-5">
                                                <label class="form-label small fw-bold mb-1">ลายเซ็น / เอกสารประจำตัว</label>
                                                <div class="border rounded-3 bg-white d-flex flex-column align-items-center justify-content-center p-2 mb-2 text-center signatory-preview-box" style="min-height: 112px;">
                                                    @if($sigUrl !== '' && !$sigIsPdf)
                                                        <a href="{{ $sigUrl }}" target="_blank" rel="noopener" class="signatory-preview-link">
                                                            <img src="{{ $sigUrl }}" alt="ลายเซ็น" class="img-fluid rounded signatory-preview-img" style="max-height: 92px; object-fit: contain;">
                                                        </a>
                                                        <div class="text-muted small signatory-preview-empty" style="display:none;"></div>
                                                    @elseif($sigIsPdf)
                                                        <img src="" alt="ลายเซ็น" class="img-fluid rounded signatory-preview-img" style="max-height: 92px; object-fit: contain; display:none;">
                                                        <div class="text-danger signatory-preview-empty">
                                                            <i class="fas fa-file-pdf fa-2x mb-1 d-block"></i>
                                                            <span class="small fw-bold">ไฟล์ PDF ปัจจุบัน</span>
                                                        </div>
                                                    @else
                                                        <img src="" alt="ลายเซ็น" class="img-fluid rounded signatory-preview-img" style="max-height: 92px; object-fit: contain; display:none;">
                                                        <div class="text-muted small signatory-preview-empty">
                                                            <i class="fas fa-signature fa-2x mb-1 d-block opacity-50"></i>
                                                            ยังไม่มีลายเซ็น
                                                        </div>
                                                    @endif
                                                </div>
                                                <input type="file" class="form-control form-control-sm signatory-file-input"
                                                    name="signatories[{{ $idx }}][signature_file]" accept="image/*,.pdf">
                                                @if($sigUrl !== '')
                                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                                        <a class="small text-primary text-decoration-none" href="{{ $sigUrl }}" target="_blank" rel="noopener">
                                                            <i class="fas fa-external-link-alt me-1"></i>เปิดไฟล์
                                                        </a>
                                                        <label class="form-check-label small text-danger d-flex align-items-center gap-1" style="cursor:pointer;">
                                                            <input type="checkbox" class="form-check-input mt-0" name="signatories[{{ $idx }}][remove_signature]" value="1">
                                                            ลบลายเซ็น
                                                        </label>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-12 mt-4 d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 gap-2">
                    <h6 class="mb-0">ตั้งค่าระบบงานประปาและการตัด/ต่อมิเตอร์</h6>
                    <a href="{{ route('admin.workflows.index') }}" class="btn btn-xs btn-outline-info mb-0">
                        <i class="fas fa-sitemap me-1"></i> ตั้งค่าสายงานอนุมัติรายงาน/เอกสารทั้งหมด
                    </a>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="meternumbercode">รหัสเลขมิเตอร์</label>
                    <input class="form-control" id="meternumbercode" name="meternumbercode" value="{{ old('meternumbercode', $organization->meternumbercode) }}" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="cutmeter_count">จำนวนครั้งค้างก่อนตัดบริการ</label>
                    <input class="form-control" id="cutmeter_count" name="cutmeter_count" type="number" min="0" value="{{ old('cutmeter_count', $organization->cutmeter_count ?? 0) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="cutmeter_require_workflow">ขั้นตอนการตัด/ต่อมิเตอร์</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="cutmeter_require_workflow" name="cutmeter_require_workflow" value="1" @checked(old('cutmeter_require_workflow', $organization->cutmeter_require_workflow ?? false))>
                        <label class="form-check-label small fw-bold" for="cutmeter_require_workflow">ต้องอนุมัติตาม Workflow (พร้อมเอกสาร A4 &amp; อีเมล)</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="cutmeter_workflow_id">สายการอนุมัติตัด/ต่อมิเตอร์</label>
                    <select class="form-select" id="cutmeter_workflow_id" name="cutmeter_workflow_id">
                        <option value="">-- อัตโนมัติ (ใช้สายงานแรกที่เปิดใช้งาน) --</option>
                        @foreach($workflows ?? [] as $wf)
                            <option value="{{ $wf->id }}" @selected((string) old('cutmeter_workflow_id', $organization->cutmeter_workflow_id) === (string) $wf->id)>{{ $wf->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="owepaper_require_workflow">ขั้นตอนออกใบแจ้งเตือนหนี้ค้าง</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="owepaper_require_workflow" name="owepaper_require_workflow" value="1" @checked(old('owepaper_require_workflow', $organization->owepaper_require_workflow ?? false))>
                        <label class="form-check-label small fw-bold" for="owepaper_require_workflow">ต้องอนุมัติตาม Workflow ก่อนพิมพ์</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="owepaper_workflow_id">สายการอนุมัติใบแจ้งเตือนค้างชำระ</label>
                    <select class="form-select" id="owepaper_workflow_id" name="owepaper_workflow_id">
                        <option value="">-- อัตโนมัติ (ใช้สายงานแรกที่เปิดใช้งาน) --</option>
                        @foreach($workflows ?? [] as $wf)
                            <option value="{{ $wf->id }}" @selected((string) old('owepaper_workflow_id', $organization->owepaper_workflow_id) === (string) $wf->id)>{{ $wf->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="owepaper_doc_prefix">เลขที่หนังสือแจ้งเตือนเริ่มต้น</label>
                    <input class="form-control" id="owepaper_doc_prefix" name="owepaper_doc_prefix" value="{{ old('owepaper_doc_prefix', $organization->owepaper_doc_prefix) }}" placeholder="เช่น ที่ ยส 53002/" maxlength="100">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="payment_expired_days">กำหนดชำระหลังออกใบแจ้งหนี้ (วัน)</label>
                    <input class="form-control" id="payment_expired_days" name="payment_expired_days" type="number" min="0" max="365" value="{{ old('payment_expired_days', $organization->payment_expired_days ?? 15) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="vat">VAT (%)</label>
                    <input class="form-control" id="vat" name="vat" type="number" min="0" max="100" step="0.01" value="{{ old('vat', $organization->vat ?? 0) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="receipt_print_mode">รูปแบบพิมพ์ใบเสร็จรับเงิน</label>
                    @php $receiptPrintMode = old('receipt_print_mode', $organization->receipt_print_mode ?? 'preprinted'); @endphp
                    <select class="form-select" id="receipt_print_mode" name="receipt_print_mode">
                        <option value="preprinted" @selected($receiptPrintMode === 'preprinted')>กระดาษใบเสร็จสำเร็จรูป (พิมพ์เฉพาะข้อมูล 2 สำเนา/แผ่น)</option>
                        <option value="a4" @selected($receiptPrintMode === 'a4')>กระดาษ A4 (พิมพ์หัวข้อ+เส้นตาราง+ข้อมูลเต็ม 1 ใบเสร็จ/แผ่น)</option>
                    </select>
                    <small class="text-secondary">โหมดการพิมพ์ใบเสร็จทั้งหมดกำหนดจากหน้านี้ (องค์กรที่ไม่มีฟอร์มใบเสร็จสำเร็จรูปให้เลือกแบบ A4)</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lat">ละติจูดองค์กร</label>
                    <input class="form-control" id="lat" name="lat" type="number" min="-90" max="90" step="any" value="{{ old('lat', $organization->lat) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lng">ลองจิจูดองค์กร</label>
                    <input class="form-control" id="lng" name="lng" type="number" min="-180" max="180" step="any" value="{{ old('lng', $organization->lng) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="org_database">ฐานข้อมูลขององค์กร</label>
                    <input class="form-control" id="org_database" value="{{ $organization->org_database }}" readonly>
                    <small class="text-secondary">แก้ไขฐานข้อมูลผ่านผู้ดูแลระบบเท่านั้น</small>
                </div>

                <div class="col-12 mt-4"><h6 class="border-bottom pb-2 mb-0">การรับชำระเงินและ QR Code ท้ายใบแจ้งหนี้</h6></div>
                <div class="col-md-4">
                    <label class="form-label" for="payment_qr_type">รูปแบบ QR Code ชำระเงิน</label>
                    <select class="form-select" id="payment_qr_type" name="payment_qr_type">
                        @php $qrType = old('payment_qr_type', $organization->payment_qr_type ?? 'none'); @endphp
                        <option value="none" @selected($qrType === 'none')>ไม่มี QR Code (ซ่อนส่วนสแกนจ่าย)</option>
                        <option value="promptpay" @selected($qrType === 'promptpay')>PromptPay (สร้างยอดอัตโนมัติจากรหัสพร้อมเพย์)</option>
                        <option value="bill_payment" @selected($qrType === 'bill_payment')>Cross-Bank Bill Payment มาตรฐาน (Biller ID 15 หลัก)</option>
                        <option value="bank_format" @selected($qrType === 'bank_format')>รูปแบบของธนาคาร (กำหนด Format: Biller + Ref1 + Ref2 + ยอดเงิน)</option>
                        <option value="static_image" @selected($qrType === 'static_image')>รูปภาพ QR Code (อัปโหลดรูป)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="payment_qr_id">รหัสพร้อมเพย์ / Biller ID ธนาคาร</label>
                    <input class="form-control" id="payment_qr_id" name="payment_qr_id" value="{{ old('payment_qr_id', $organization->payment_qr_id) }}" maxlength="50" placeholder="เช่น 099400035262000 หรือเบอร์พร้อมเพย์">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="payment_qr_label">คำอธิบายใต้ QR Code (ถ้ามี)</label>
                    <input class="form-control" id="payment_qr_label" name="payment_qr_label" value="{{ old('payment_qr_label', $organization->payment_qr_label) }}" maxlength="191" placeholder="เช่น ธ.กรุงไทย บัญชี อบต. ...">
                </div>

                <!-- ตั้งค่า Format เฉพาะของธนาคาร (รวม Ref1 + Ref2 + ยอดเงินจากฐานข้อมูลก่อนแปลงเป็น QR) -->
                <div class="col-12 mt-3" id="bankFormatConfigBox" style="{{ $qrType === 'bank_format' ? '' : 'display:none;' }}">
                    <div class="card border border-primary bg-light bg-opacity-50 rounded-3">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                                <div>
                                    <h6 class="fw-bold text-primary mb-0"><i class="fas fa-qrcode me-1"></i> กำหนด Format ของธนาคาร (รวม Ref1 + Ref2 + จำนวนเงิน จาก DB)</h6>
                                    <small class="text-muted">ระบุ Pattern ที่ธนาคารให้มา ระบบจะดึงข้อมูล Ref1, Ref2 และยอดเงินจากบิลจริงมาต่อรวมกันก่อนสร้างเป็น QR Code</small>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary mb-0" onclick="applyBankQrPreset('bot')">รูปแบบ BOT (ขึ้นบรรทัดใหม่)</button>
                                    <button type="button" class="btn btn-outline-secondary mb-0" onclick="applyBankQrPreset('compact')">รูปแบบต่อติดกัน</button>
                                </div>
                            </div>

                            <div class="row g-3 align-items-start">
                                <div class="col-lg-8">
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold" for="payment_qr_ref1_source">Ref 1 ดึงจากฐานข้อมูล</label>
                                            @php $r1 = old('payment_qr_ref1_source', $organization->payment_qr_ref1_source ?? 'meter_id'); @endphp
                                            <select class="form-select form-select-sm" id="payment_qr_ref1_source" name="payment_qr_ref1_source">
                                                <option value="meter_id" @selected($r1 === 'meter_id')>meter_id (รหัสประจำมิเตอร์)</option>
                                                <option value="meternumber" @selected($r1 === 'meternumber')>meternumber (เลขที่มิเตอร์)</option>
                                                <option value="user_id" @selected($r1 === 'user_id')>user_id (รหัสสมาชิก)</option>
                                                <option value="id_card" @selected($r1 === 'id_card')>id_card (เลขบัตรประชาชน)</option>
                                                <option value="org_code" @selected($r1 === 'org_code')>org_code (รหัสองค์กร)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold" for="payment_qr_ref2_source">Ref 2 ดึงจากฐานข้อมูล</label>
                                            @php $r2 = old('payment_qr_ref2_source', $organization->payment_qr_ref2_source ?? 'invoice_id'); @endphp
                                            <select class="form-select form-select-sm" id="payment_qr_ref2_source" name="payment_qr_ref2_source">
                                                <option value="invoice_id" @selected($r2 === 'invoice_id')>invoice_id (เลขที่ใบแจ้งหนี้)</option>
                                                <option value="acc_trans_id_fk" @selected($r2 === 'acc_trans_id_fk')>acc_trans_id_fk (รหัสธุรกรรม)</option>
                                                <option value="inv_no" @selected($r2 === 'inv_no')>inv_no (เลขที่บิล)</option>
                                                <option value="inv_period_id" @selected($r2 === 'inv_period_id')>inv_period_id (รหัสรอบบิล)</option>
                                                <option value="org_code" @selected($r2 === 'org_code')>org_code (รหัสองค์กร)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold" for="payment_qr_ref_pad">ความยาว Padding 0 (หลัก)</label>
                                            <input class="form-control form-control-sm" type="number" min="0" max="32" id="payment_qr_ref_pad" name="payment_qr_ref_pad"
                                                value="{{ old('payment_qr_ref_pad', $organization->payment_qr_ref_pad ?? 18) }}">
                                            <small class="text-muted" style="font-size: 11px;">ใส่ 0 หากไม่ต้องการเติมเลข 0 นำหน้า</small>
                                        </div>
                                    </div>

                                    <label class="form-label small fw-bold" for="payment_qr_format">Format String ของธนาคาร</label>
                                    <textarea class="form-control font-monospace text-sm" id="payment_qr_format" name="payment_qr_format" rows="4"
                                        placeholder="|{biller_id}&#10;{ref1}&#10;{ref2}&#10;{amount_satang}">{{ old('payment_qr_format', $organization->payment_qr_format ?: "|{biller_id}\n{ref1}\n{ref2}\n{amount_satang}") }}</textarea>

                                    <div class="mt-2 d-flex flex-wrap gap-1 align-items-center">
                                        <span class="small text-muted me-1">แทรกตัวแปร:</span>
                                        @foreach(['{biller_id}', '{ref1}', '{ref2}', '{ref1_raw}', '{ref2_raw}', '{amount_satang}', '{amount}', '{amount_pad10}', '{org_code}'] as $token)
                                            <button type="button" class="badge bg-white text-dark border mb-0" style="cursor:pointer;" onclick="insertQrToken('{{ $token }}')">{{ $token }}</button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <div class="bg-white border rounded-3 p-3 text-center h-100">
                                        <div class="small fw-bold text-dark mb-2">ตัวอย่าง QR &amp; ข้อมูลที่รวมแล้ว (ยอด 250.00 บ.)</div>
                                        <div id="bankQrPreviewBox" class="d-flex justify-content-center mb-2" style="min-height: 132px;"></div>
                                        <pre id="bankQrPayloadText" class="bg-light border rounded p-2 text-start font-monospace mb-0" style="font-size: 11px; white-space: pre-wrap; word-break: break-all;"></pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 mt-4"><h6 class="border-bottom pb-2 mb-0">โลโก้และ QR Code ชำระเงิน</h6></div>
                @foreach([
                    'org_logo_upload' => ['label' => 'โลโก้องค์กร', 'current' => $organization->org_logo_img, 'accept' => 'image/*', 'dir' => 'logo/'],
                    'payment_qr_img_upload' => ['label' => 'รูปภาพ QR Code (กรณีเลือกรูปภาพ)', 'current' => $organization->payment_qr_img, 'accept' => 'image/*', 'dir' => ''],
                ] as $field => $file)
                    @php
                        $fileUrl = $file['current'] ? asset($file['dir'] . $file['current']) : '';
                        $isPdf = $fileUrl !== '' && \Illuminate\Support\Str::endsWith(strtolower($file['current']), '.pdf');
                    @endphp
                    <div class="col-md-6">
                        <div class="card border shadow-none h-100">
                            <div class="card-body p-3">
                                <label class="form-label fw-bold mb-2" for="{{ $field }}">{{ $file['label'] }}</label>
                                <div class="border rounded-3 bg-light d-flex flex-column align-items-center justify-content-center p-2 mb-2 text-center" style="min-height: 150px;" id="preview_wrap_{{ $field }}">
                                    @if($fileUrl !== '' && !$isPdf)
                                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener">
                                            <img id="preview_img_{{ $field }}" src="{{ $fileUrl }}" alt="{{ $file['label'] }}" class="img-fluid rounded shadow-sm" style="max-height: 135px; object-fit: contain;"
                                                onerror="this.style.display='none'; document.getElementById('preview_empty_{{ $field }}').style.display='block';">
                                        </a>
                                        <div id="preview_empty_{{ $field }}" class="text-muted small" style="display:none;">ไม่สามารถโหลดภาพได้</div>
                                    @elseif($isPdf)
                                        <img id="preview_img_{{ $field }}" src="" alt="{{ $file['label'] }}" class="img-fluid rounded shadow-sm" style="max-height: 135px; object-fit: contain; display:none;">
                                        <div id="preview_empty_{{ $field }}" class="text-danger">
                                            <i class="fas fa-file-pdf fa-3x mb-2 d-block"></i>
                                            <span class="small fw-bold">ไฟล์เอกสาร PDF ปัจจุบัน</span>
                                        </div>
                                    @else
                                        <img id="preview_img_{{ $field }}" src="" alt="{{ $file['label'] }}" class="img-fluid rounded shadow-sm" style="max-height: 135px; object-fit: contain; display:none;">
                                        <div id="preview_empty_{{ $field }}" class="text-muted small">
                                            <i class="far fa-image fa-2x mb-1 d-block opacity-50"></i>
                                            ยังไม่มีรูปภาพหรือเอกสาร
                                        </div>
                                    @endif
                                </div>
                                <input class="form-control form-control-sm org-file-preview-input" id="{{ $field }}" name="{{ $field }}" type="file" accept="{{ $file['accept'] }}" data-preview-target="{{ $field }}">
                                @if($fileUrl !== '')
                                    <div class="mt-2 d-flex justify-content-between align-items-center">
                                        <small class="text-muted text-truncate me-2">{{ basename($file['current']) }}</small>
                                        <a class="btn btn-xs btn-outline-primary mb-0" href="{{ $fileUrl }}" target="_blank" rel="noopener">
                                            <i class="fas fa-external-link-alt me-1"></i> เปิดไฟล์เต็ม
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="col-12 d-flex justify-content-end mt-4">
                    <button class="btn btn-primary mb-0" type="submit"><i class="fas fa-save me-1"></i> บันทึกทะเบียนองค์กร</button>
                </div>
            </div>
        </form>
    </div>
</section>

