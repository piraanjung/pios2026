<div style="font-family: 'Sarabun', sans-serif; padding: 20px;">
    <h2 style="color: #2d3748;">เรียน {{ trim(($approverData->prefix ?? '') . ($approverData->firstname ?? '') . ' ' . ($approverData->lastname ?? '')) }}</h2>
    <p>มีคำขอเบิกพัสดุที่รอการตรวจสอบและอนุมัติจากท่านในขั้นตอน: <strong>{{ $stepData->step_name ?? ($stepData->role_name ?? 'ขั้นตอนที่ ' . ($stepData->step_order ?? 1)) }}</strong></p>

    <div style="background: #f7fafc; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <p><strong>เลขที่ใบเบิก (Ref No):</strong> {{ $transactions[0]->ref_no ?? '-' }}</p>
        <p><strong>ผู้ขอเบิก:</strong> {{ trim((optional($transactions[0]->requester)->prefix ?? '') . (optional($transactions[0]->requester)->firstname ?? '') . ' ' . (optional($transactions[0]->requester)->lastname ?? '')) }}</p>
        <p><strong>วัตถุประสงค์:</strong> {{ $transactions[0]->purpose ?? '-' }}</p>
        <p><strong>วันที่ขอ:</strong> {{ $transactions[0]->transaction_date ?? '-' }}</p>
        <p><strong>รายการ:</strong></p>

        @foreach ($transactions as $transaction)
            <p>• <strong>{{ optional($transaction->item)->name ?? '-' }}</strong> — {{ $transaction->quantity }} {{ optional($transaction->item)->unit ?? 'หน่วย' }}</p>
        @endforeach
    </div>

    <p>กรุณาคลิกที่ลิงก์ด้านล่างเพื่อเข้าสู่ระบบพัสดุและทำการอนุมัติออนไลน์:</p>
    <a href="{{ route('inventory.withdraw.show_ref', $transactions[0]->ref_no) }}"
       style="background: #3182ce; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">
        ตรวจสอบและอนุมัติ
    </a>

    <p style="margin-top: 30px; color: #718096; font-size: 12px;">ระบบแจ้งเตือนอัตโนมัติ คลังพัสดุออนไลน์</p>
</div>
