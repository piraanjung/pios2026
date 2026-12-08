<div style="font-family: 'Sarabun', sans-serif; padding: 20px; color: #1e293b;">
    @php
        $recipientName = trim(($recipient->prefix ?? '') . ($recipient->firstname ?? '') . ' ' . ($recipient->lastname ?? '')) ?: 'ผู้เกี่ยวข้อง';
        $meter = $cutmeter->usermeterinfo;
        $owner = $meter?->user;
        $ownerName = trim(($owner->prefix ?? '') . ($owner->firstname ?? '') . ' ' . ($owner->lastname ?? '')) ?: '-';
        $docNo = $cutmeter->doc_no ?: ('CUT-' . $cutmeter->id);
        $phaseLabel = ($approvalStep?->phase ?? 'cut') === 'reconnect' ? 'ขอต่อมิเตอร์น้ำประปากลับคืน' : 'ขอตัดมิเตอร์น้ำประปา';
        $actionUrl = route('cutmeter.approval_page', $cutmeter->id);
    @endphp

    <h2 style="color: #0369a1; margin-bottom: 8px;">เรียน {{ $recipientName }}</h2>

    @if($mailType === 'approved_complete')
        <p>คำขอ <strong>{{ $phaseLabel }}</strong> เลขที่เอกสาร <strong>{{ $docNo }}</strong> ได้รับการอนุมัติครบทุกขั้นตอนเรียบร้อยแล้ว เจ้าหน้าที่ภาคสนามสามารถดำเนินการต่อได้ทันที</p>
    @elseif($mailType === 'rejected')
        <p style="color: #dc2626;">คำขอ <strong>{{ $phaseLabel }}</strong> เลขที่เอกสาร <strong>{{ $docNo }}</strong> ถูกตีกลับ / ไม่อนุมัติ</p>
        @if(!empty($approvalStep?->comment))
            <p><strong>เหตุผล:</strong> {{ $approvalStep->comment }}</p>
        @endif
    @else
        <p>มีคำขอ <strong>{{ $phaseLabel }}</strong> รอการตรวจสอบและอนุมัติออนไลน์จากท่านในขั้นตอนที่ <strong>{{ $approvalStep?->step_order ?? 1 }} ({{ $approvalStep?->step_name ?? 'ผู้อนุมัติ' }})</strong></p>
    @endif

    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 14px; border-radius: 8px; margin: 14px 0;">
        <p style="margin: 4px 0;"><strong>เลขที่เอกสาร:</strong> {{ $docNo }}</p>
        <p style="margin: 4px 0;"><strong>ผู้ใช้น้ำ:</strong> {{ $ownerName }} (เลขมิเตอร์: {{ $meter?->meternumber ?? $cutmeter->meter_id_fk }})</p>
        <p style="margin: 4px 0;"><strong>ประเภทคำขอ:</strong> {{ $cutmeter->request_type === 'immediate' ? 'สั่งตัดทันที (ไม่มีเงื่อนไข)' : ($cutmeter->request_type === 'reconnect' ? 'ขอต่อมิเตอร์กลับคืน' : 'ค้างชำระเกินเกณฑ์') }}</p>
        <p style="margin: 4px 0;"><strong>เหตุผล/หมายเหตุ:</strong> {{ $cutmeter->reason ?: ($cutmeter->comment ?: '-') }}</p>
    </div>

    <p>คลิกปุ่มด้านล่างเพื่อเปิดดูเอกสาร (A4) และดำเนินการอนุมัติ/ติดตามสถานะออนไลน์:</p>
    <a href="{{ $actionUrl }}"
       style="background: #0284c7; color: #ffffff; padding: 10px 22px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: bold;">
        เปิดดูเอกสาร &amp; อนุมัติออนไลน์
    </a>

    <p style="margin-top: 24px; color: #64748b; font-size: 12px;">ระบบแจ้งเตือนอัตโนมัติ งานประปา Envsogo</p>
</div>
