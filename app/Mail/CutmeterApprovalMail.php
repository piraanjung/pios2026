<?php

namespace App\Mail;

use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwCutmeterApproval;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CutmeterApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TwCutmeter $cutmeter,
        public ?TwCutmeterApproval $approvalStep,
        public ?User $recipient,
        public string $mailType = 'pending_approval' // 'pending_approval' | 'approved_complete' | 'rejected'
    ) {
    }

    public function build()
    {
        $docNo = $this->cutmeter->doc_no ?: ('CUT-' . $this->cutmeter->id);
        $phaseLabel = ($this->approvalStep?->phase ?? 'cut') === 'reconnect' ? 'ต่อมิเตอร์น้ำประปากลับคืน' : 'ตัดมิเตอร์น้ำประปา';

        $subject = match ($this->mailType) {
            'approved_complete' => "แจ้งผล: คำขอ{$phaseLabel} ({$docNo}) ได้รับการอนุมัติครบทุกขั้นแล้ว",
            'rejected' => "แจ้งผล: คำขอ{$phaseLabel} ({$docNo}) ถูกตีกลับ / ไม่อนุมัติ",
            default => "แจ้งเตือนรออนุมัติออนไลน์: คำขอ{$phaseLabel} ({$docNo})",
        };

        return $this->subject($subject)
            ->view('emails.cutmeter_approval_notification');
    }
}
