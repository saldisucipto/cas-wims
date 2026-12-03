<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollBatchEmployee extends Model
{
    public const EMAIL_MISSING = 'MISSING';

    public const EMAIL_VALID = 'VALID';

    public const EMAIL_INVALID = 'INVALID';

    public const METHOD_ATTACHMENT = 'attachment';

    public const METHOD_GOOGLE_DRIVE = 'google_drive';

    public const METHODS = [self::METHOD_ATTACHMENT, self::METHOD_GOOGLE_DRIVE];

    public const FILE_PENDING = 'PENDING';

    public const FILE_UPLOADED = 'UPLOADED';

    public const FILE_MISSING = 'MISSING';

    public const EMAIL_DRAFT = 'DRAFT';

    public const EMAIL_READY = 'READY';

    public const EMAIL_QUEUED = 'QUEUED';

    public const EMAIL_SENT = 'SENT';

    public const EMAIL_FAILED = 'FAILED';

    public const EMAIL_SKIPPED = 'SKIPPED';

    public const EMAIL_RESENT = 'RESENT';

    public const EMAIL_STATUSES = [
        self::EMAIL_DRAFT,
        self::EMAIL_READY,
        self::EMAIL_QUEUED,
        self::EMAIL_SENT,
        self::EMAIL_FAILED,
        self::EMAIL_SKIPPED,
        self::EMAIL_RESENT,
    ];

    protected $fillable = [
        'payroll_batch_id',
        'daily_worker_id',
        'employee_name',
        'employee_email',
        'email_validation_status',
        'delivery_method',
        'payroll_slip_path',
        'payroll_slip_original_name',
        'payroll_slip_size',
        'google_drive_url',
        'file_status',
        'email_status',
        'email_status_original',
        'sent_at',
        'retry_count',
        'last_error',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'retry_count' => 'integer',
            'payroll_slip_size' => 'integer',
        ];
    }

    public function batch()
    {
        return $this->belongsTo(PayrollBatch::class, 'payroll_batch_id');
    }

    public function dailyWorker()
    {
        return $this->belongsTo(DailyWorker::class);
    }

    public function emailLogs()
    {
        return $this->hasMany(PayrollEmailLog::class);
    }

    public function hasValidEmail(): bool
    {
        return $this->employee_email !== null
            && $this->email_validation_status === self::EMAIL_VALID
            && filter_var($this->employee_email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function hasSlip(): bool
    {
        if ($this->delivery_method === self::METHOD_GOOGLE_DRIVE) {
            return $this->isValidGoogleDriveUrl($this->google_drive_url);
        }

        return $this->payroll_slip_path !== null && $this->payroll_slip_path !== '';
    }

    public function isReadyForEmail(): bool
    {
        return $this->hasValidEmail()
            && $this->hasSlip()
            && ! in_array($this->email_status, [self::EMAIL_QUEUED, self::EMAIL_SENT, self::EMAIL_RESENT, self::EMAIL_SKIPPED], true);
    }

    public function wasSent(): bool
    {
        return in_array($this->email_status, [self::EMAIL_SENT, self::EMAIL_RESENT], true);
    }

    public function isValidGoogleDriveUrl(?string $url): bool
    {
        return $this->isValidGoogleDriveUrlStatic($url);
    }

    public static function isValidGoogleDriveUrlStatic(?string $url): bool
    {
        if ($url === null || trim($url) === '') {
            return false;
        }

        $parts = parse_url(trim($url));

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parts['host']);

        return in_array($host, ['drive.google.com', 'docs.google.com'], true);
    }

    public function fileStatusLabel(): string
    {
        return match ($this->file_status) {
            self::FILE_UPLOADED => 'Uploaded',
            self::FILE_MISSING => 'Missing',
            default => 'Pending',
        };
    }

    public function emailStatusLabel(): string
    {
        return match ($this->email_status) {
            self::EMAIL_READY => 'Ready',
            self::EMAIL_QUEUED => 'Queued',
            self::EMAIL_SENT => 'Sent',
            self::EMAIL_FAILED => 'Failed',
            self::EMAIL_SKIPPED => 'Skipped',
            self::EMAIL_RESENT => 'Resent',
            default => 'Draft',
        };
    }

    public function slipReference(): ?string
    {
        if ($this->delivery_method === self::METHOD_GOOGLE_DRIVE) {
            return $this->google_drive_url;
        }

        return $this->payroll_slip_original_name;
    }
}
