<?php

namespace App\Mail;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayrollSlipMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PayrollBatch $batch,
        public PayrollBatchEmployee $employee,
    ) {}

    public function envelope(): Envelope
    {
        $replyTo = config('payroll.reply_to_address');

        return new Envelope(
            from: new Address(
                (string) config('payroll.from_address'),
                (string) config('payroll.from_name'),
            ),
            replyTo: $replyTo ? [new Address((string) $replyTo)] : [],
            subject: $this->batch->emailSubject(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payroll-slip',
            with: [
                'batch' => $this->batch,
                'employee' => $this->employee,
                'periodLabel' => $this->batch->periodLabel(),
                'companyName' => (string) config('payroll.company_name'),
                'senderName' => (string) config('payroll.sender_name'),
                'isGoogleDrive' => $this->employee->delivery_method === PayrollBatchEmployee::METHOD_GOOGLE_DRIVE,
                'googleDriveUrl' => $this->employee->google_drive_url,
            ],
        );
    }
}
