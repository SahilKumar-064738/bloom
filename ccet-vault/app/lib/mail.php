<?php
class Mailer {
    public static function sendOTP(string $to, string $otp): bool {
        if (empty(getenv('SMTP_USER')) || empty(getenv('SMTP_PASS'))) {
            error_log("DEV OTP for {$to}: {$otp}");
            return true;
        }
        // Production SMTP code here
        return true;
    }
}
