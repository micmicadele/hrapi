<!DOCTYPE HTML
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>HR Approver Assignment</title>

    <style type="text/css">
        body {
            margin: 0;
            padding: 0;
            background-color: #f8f8fc;
            font-family: Arial, Helvetica, sans-serif;
            color: #333333;
            -webkit-text-size-adjust: 100%;
        }

        table {
            border-collapse: collapse;
            border-spacing: 0;
        }

        @media only screen and (max-width: 620px) {
            .email-container {
                width: 100% !important;
            }

            .email-content {
                padding: 30px 24px !important;
            }

            .email-footer {
                padding: 25px 15px !important;
            }

            .header-logo {
                max-width: 200px !important;
            }
        }
    </style>
</head>

<body style="margin:0; padding:0; background-color:#f8f8fc;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#f8f8fc;">
        <tr>
            <td align="center" style="padding:20px 10px 0;">

                <!-- Email Header -->
                <table role="presentation" class="email-container" width="600" cellpadding="0" cellspacing="0"
                    border="0" style="width:100%; max-width:600px;">

                    <tr>
                        <td height="12" style="background-color:#dde7fe; font-size:0; line-height:0;">
                            &nbsp;
                        </td>
                    </tr>

                    <!-- Logo Section -->
                    <tr>
                        <td align="center" style="padding:28px 20px;">
                            <img src="{{ $message->embed(public_path() . '/eg_group.png') }}" alt="Eternal Gardens"
                                width="480" class="header-logo"
                                style="display:block; width:480px; max-width:100%; height:auto; border:0;">
                        </td>
                    </tr>

                    <!-- Main Content -->

                    <tr>
                        <td class="email-content" style="background-color:#ffffff; padding:45px 50px 20px;">

                            <p style="font-size:16px; line-height:24px; margin:0 0 24px;">
                                <strong>Dear {{ $mail->approver }},</strong>
                            </p>

                            <h2 style="font-size:22px; line-height:30px; color:#2457A7; margin:0 0 20px;">
                                {{ $mail->status === 'assigned' ? 'HR Filing Approver Assignment' : 'HR Filing Approver Removal' }}
                            </h2>

                            @if ($mail->status === 'assigned')
                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    We would like to inform you that you have been designated
                                    as an <strong>approver for HR filings for {{ $mail->employee }}</strong>.
                                </p>

                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    As an assigned approver, you may receive email notifications
                                    regarding {{ $mail->employee }}'s HR filing applications
                                    that require your review and approval.
                                </p>

                                <!-- Information Highlight -->
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                    style="margin:25px 0; background-color:#f1f5fd;
                border-left:4px solid #2457A7;">
                                    <tr>
                                        <td style="padding:18px 20px;">
                                            <p
                                                style="font-size:14px; line-height:22px;
                            margin:0; color:#26364a;">
                                                <strong>What to expect</strong><br>
                                                You will receive future email notifications
                                                containing application details and information
                                                about the actions required from you.
                                            </p>
                                        </td>
                                    </tr>
                                </table>

                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    Please check your email regularly to ensure that pending
                                    applications are reviewed and processed in a timely manner.
                                </p>

                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    Thank you for your cooperation and support. If you have
                                    any questions regarding your responsibilities as an
                                    approver, please contact the HR department.
                                </p>
                            @elseif ($mail->status === 'removed')
                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    We would like to inform you that you have been removed
                                    as an <strong>approver for HR filings for {{ $mail->employee }}</strong>.
                                </p>

                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    Effective immediately, you will no longer be responsible
                                    for reviewing or approving HR filing applications
                                    associated with {{ $mail->employee }} under this assignment.
                                </p>

                                <!-- Information Highlight -->
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                    style="margin:25px 0; background-color:#f1f5fd;
                border-left:4px solid #2457A7;">
                                    <tr>
                                        <td style="padding:18px 20px;">
                                            <p
                                                style="font-size:14px; line-height:22px;
                            margin:0; color:#26364a;">
                                                <strong>What this means</strong><br>
                                                You will no longer receive new email notifications
                                                for HR filing applications requiring your approval
                                                under this assignment, unless you are assigned again.
                                            </p>
                                        </td>
                                    </tr>
                                </table>

                                <p style="font-size:14px; line-height:23px; margin:0 0 20px;">
                                    If you have any questions regarding this change, please
                                    contact the HR department.
                                </p>
                            @endif

                        </td>
                    </tr>

                    <!-- Regards -->
                    <tr>
                        <td style="background-color:#ffffff; padding:10px 50px 45px;" class="email-content">

                            <p style="font-size:14px; line-height:23px; margin:0 0 12px;">
                                Best regards,
                            </p>

                            <p style="font-size:14px; line-height:23px; margin:0;">
                                <strong>HRMD</strong><br>
                                Eternal Gardens Group
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding:30px 20px 15px;">

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" style="padding:0 8px;">
                                        <a href="https://www.facebook.com/EternalGardens" target="_blank">
                                            <img src="{{ $message->embed(public_path() . '/fb.png') }}" alt="Facebook"
                                                width="32" height="32" style="display:block; border:0;">
                                        </a>
                                    </td>

                                    <td align="center" style="padding:0 8px;">
                                        <a href="https://www.instagram.com/eternalgardens/" target="_blank">
                                            <img src="{{ $message->embed(public_path() . '/ig.png') }}" alt="Instagram"
                                                width="32" height="32" style="display:block; border:0;">
                                        </a>
                                    </td>

                                    <td align="center" style="padding:0 8px;">
                                        <a href="https://eternalgardens.ph/" target="_blank">
                                            <img src="{{ $message->embed(public_path() . '/web.png') }}" alt="Website"
                                                width="32" height="32" style="display:block; border:0;">
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p
                                style="font-size:15px; line-height:24px;
                                margin:25px 0 10px;">
                                <a href="https://eternalgardens.ph/" target="_blank"
                                    style="color:#333333; text-decoration:none;">
                                    <strong>Eternal Gardens Group</strong>
                                </a>
                            </p>

                            <p
                                style="font-size:11px; line-height:18px;
                                color:#888888; margin:0 0 20px;">
                                This is an automated notification from the
                                HR Management System. Please do not reply
                                directly to this email.
                            </p>

                        </td>
                    </tr>

                </table>
                <!-- End Email Container -->

            </td>
        </tr>
    </table>

</body>

</html>
