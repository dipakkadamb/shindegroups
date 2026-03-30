<?php
/**
 * mailer.php  –  Simple email sender (PHP mail() with optional SMTP)
 * For production, swap with PHPMailer or Symfony Mailer via Composer.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function sendOtpEmail(string $toEmail, string $toName, string $otp, string $productName): bool
{
    $subject = 'Your Access Code – ' . APP_NAME;
    $body    = <<<HTML
    <!DOCTYPE html>
    <html>
    <body style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;padding:20px">
      <h2 style="color:#1e293b">{$subject}</h2>
      <p>Hello {$toName},</p>
      <p>You requested access to documents for: <strong>{$productName}</strong></p>
      <p>Your one-time access code is:</p>
      <div style="font-size:36px;letter-spacing:8px;font-weight:bold;
                  color:#0f172a;background:#f1f5f9;padding:16px 24px;
                  border-radius:8px;text-align:center;margin:16px 0">
        {$otp}
      </div>
      <p>This code expires in <strong>{OTP_EXPIRY_MINUTES} minutes</strong>.</p>
      <p style="color:#64748b;font-size:12px">
        If you did not request this, please ignore this email.
      </p>
    </body>
    </html>
    HTML;

    $body = str_replace('{OTP_EXPIRY_MINUTES}', (string)OTP_EXPIRY_MINUTES, $body);

    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'X-Mailer: QRPortal/1.0',
    ]);

    return mail($toEmail, $subject, $body, $headers);
}
