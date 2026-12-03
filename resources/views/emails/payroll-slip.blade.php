@php
    $isGoogleDrive = $isGoogleDrive ?? false;
    $googleDriveUrl = $googleDriveUrl ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $batch->emailSubject() }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#1d4ed8;padding:20px 28px;">
                            <p style="margin:0;font-size:18px;font-weight:bold;color:#ffffff;">{{ $companyName }}</p>
                            <p style="margin:4px 0 0;font-size:13px;color:#dbeafe;">Payroll Slip Distribution</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:15px;">Dear {{ $employee->employee_name }},</p>

                            @if ($isGoogleDrive)
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                    Please find your payroll slip for the period <strong>{{ $periodLabel }}</strong> through the secure link below.
                                </p>
                                <p style="margin:0 0 20px;">
                                    <a href="{{ $googleDriveUrl }}" target="_blank" rel="noopener noreferrer"
                                        style="display:inline-block;background-color:#1d4ed8;color:#ffffff;text-decoration:none;font-size:14px;font-weight:bold;padding:12px 20px;border-radius:8px;">
                                        Open Payroll Slip
                                    </a>
                                </p>
                                <p style="margin:0 0 16px;font-size:12px;color:#64748b;word-break:break-all;">
                                    {{ $googleDriveUrl }}
                                </p>
                            @else
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                    Please find attached your payroll slip for the period <strong>{{ $periodLabel }}</strong>.
                                </p>
                            @endif

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                If you have any questions regarding your payroll details, please contact the Warehouse Administration team.
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
                                Thank you for your contribution and hard work.
                            </p>
                            <p style="margin:0;font-size:14px;line-height:1.6;">
                                Best regards,<br>
                                <strong>{{ $senderName }}</strong><br>
                                {{ $companyName }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:16px 28px;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:11px;color:#64748b;">
                                This email contains confidential payroll information intended only for the named recipient.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
