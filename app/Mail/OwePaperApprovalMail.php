<?php

namespace App\Mail;

use App\Models\Tabwater\TwOwePaperApproval;
use App\Models\Tabwater\TwOwePaperBatch;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OwePaperApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TwOwePaperBatch $batch,
        public ?TwOwePaperApproval $approvalStep,
        public ?User $recipient,
        public string $mailType = 'pending_approval'
    ) {
    }

    public function build()
    {
        $batchNo = $this->batch->batch_no ?: ('OWE-' . $this->batch->id);
        $subject = match ($this->mailType) {
            'approved_complete' => "แจ้งผล: หนังสือแจ้งเตือนชำระหนี้ ({$batchNo}) ได้รับการอนุมัติครบทุกขั้นแล้ว",
            'rejected' => "แจ้งผล: หนังสือแจ้งเตือนชำระหนี้ ({$batchNo}) ถูกตีกลับ / ไม่อนุมัติ",
            default => "แจ้งเตือนรออนุมัติออนไลน์: หนังสือแจ้งเตือนชำระหนี้ ({$batchNo})",
        };

        return $this->subject($subject)
            ->view('emails.owepaper_approval_notification');
    }
}
