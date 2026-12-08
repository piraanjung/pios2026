<div style="font-family: 'Sarabun', sans-serif; padding: 20px; color: #1e293b;">
    @php
        $recipientName = trim(($recipient->prefix ?? '') . ($recipient->firstname ?? '') . ' ' . ($recipient->lastname ?? '')) ?: 'ผู้เกี่ยวข้อง';
        $batchNo = $batch->batch_no ?: ('OWE-' . $batch->id);
        $actionUrl = route('admin.owepaper.approval_page', $batch->id);
    @endphp

    <h2 style="color: #0369a1; margin-bottom: 8px;">เรียน {{ $recipientName }}</h2>

    @if($mailType === 'approved_complete')
        <p>ชุดหนังสือแจ้งเตือนชำระหนี้ค่าน้ำประปา เลขที่อ้างอิง <strong>{{ $batchNo }}</strong> ได้รับการอนุมัติครบทุกขั้นตอนเรียบร้อยแล้ว สามารถสั่งพิมพ์หนังสือแจ้งเตือนได้ทันที</p>
    @elseif($mailType === 'rejected')
        <p style="color: #dc2626;">ชุดหนังสือแจ้งเตือนชำระหนี้ค่าน้ำประปา เลขที่อ้างอิง <strong>{{ $batchNo }}</strong> ถูกตีกลับ / ไม่อนุมัติ</p>
        @if(!empty($approvalStep?->comment))
            <p><strong>เหตุผล:</strong> {{ $approvalStep->comment }}</p>
        @endif
    @else
        <p>มีคำขอออก <strong>หนังสือแจ้งเตือนชำระหนี้ค่าน้ำประปา</strong> รอการตรวจสอบและอนุมัติออนไลน์จากท่านในขั้นตอนที่ <strong>{{ $approvalStep?->step_order ?? 1 }} ({{ $approvalStep?->step_name ?? 'ผู้อนุมัติ' }})</strong></p>
    @endif

    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 14px; border-radius: 8px; margin: 14px 0;">
        <p style="margin: 4px 0;"><strong>เลขที่อ้างอิงชุดเอกสาร:</strong> {{ $batchNo }}</p>
        <p style="margin: 4px 0;"><strong>ที่หนังสือ:</strong> {{ $batch->doc_prefix ?: '-' }}</p>
        <p style="margin: 4px 0;"><strong>จำนวนผู้ใช้น้ำ:</strong> {{ number_format($batch->total_meters) }} ราย</p>
        <p style="margin: 4px 0;"><strong>ยอดหนี้ค้างชำระรวม:</strong> {{ number_format($batch->total_amount, 2) }} บาท</p>
        <p style="margin: 4px 0;"><strong>ผู้ลงนาม:</strong> {{ $batch->signer_name ?: '-' }} ({{ $batch->signer_position ?: '-' }})</p>
    </div>

    <p>คลิกปุ่มด้านล่างเพื่อเปิดตรวจสอบหนังสือแจ้งเตือน (A4) และดำเนินการอนุมัติ/ติดตามสถานะออนไลน์:</p>
    <a href="{{ $actionUrl }}"
       style="background: #0284c7; color: #ffffff; padding: 10px 22px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: bold;">
        เปิดดูหนังสือแจ้งเตือน &amp; อนุมัติออนไลน์
    </a>

    <p style="margin-top: 24px; color: #64748b; font-size: 12px;">ระบบแจ้งเตือนอัตโนมัติ งานประปา Envsogo</p>
</div>
