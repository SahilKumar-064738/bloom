<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/audit.php';

class Auth {
    public static function isValidAdmin(string $email): bool {
        return Database::fetch("SELECT id FROM admin_users WHERE email = :e AND is_active = TRUE", ['e' => strtolower(trim($email))]) !== null;
    }
    
    public static function sendOTP(string $email): array {
        $email = strtolower(trim($email));
        if (!self::isValidAdmin($email)) return ['success' => false, 'error' => 'Invalid admin email'];
        
        Database::query("UPDATE admin_otps SET used = TRUE WHERE email = :e AND used = FALSE", ['e' => $email]);
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Database::insert('admin_otps', ['email' => $email, 'otp_hash' => password_hash($otp, PASSWORD_BCRYPT), 'expires_at' => date('Y-m-d H:i:s', strtotime('+10 minutes'))]);
        
        Mailer::sendOTP($email, $otp);
        Audit::log($email, 'otp_requested', 'admin_otps');
        
        $result = ['success' => true, 'message' => 'OTP sent'];
        if (getenv('APP_ENV') === 'development') $result['dev_otp'] = $otp;
        return $result;
    }
    
    public static function verifyOTP(string $email, string $otp): array {
        $email = strtolower(trim($email));
        $record = Database::fetch("SELECT id, otp_hash FROM admin_otps WHERE email = :e AND used = FALSE AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1", ['e' => $email]);
        
        if (!$record || !password_verify($otp, $record['otp_hash'])) return ['success' => false, 'error' => 'Invalid or expired OTP'];
        
        Database::query("UPDATE admin_otps SET used = TRUE WHERE id = :id", ['id' => $record['id']]);
        $admin = Database::fetch("SELECT id, email, name FROM admin_users WHERE email = :e", ['e' => $email]);
        
        if (session_status() === PHP_SESSION_NONE) session_start();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['login_time'] = time();
        
        Audit::log($email, 'login_success', 'admin_users', $admin['id']);
        return ['success' => true, 'admin' => ['email' => $admin['email'], 'name' => $admin['name']]];
    }
    
    public static function isAuthenticated(): bool {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return isset($_SESSION['admin_id']) && (time() - ($_SESSION['login_time'] ?? 0) < 7200);
    }
    
    public static function getCurrentAdmin(): ?array {
        if (!self::isAuthenticated()) return null;
        return ['id' => $_SESSION['admin_id'], 'email' => $_SESSION['admin_email'], 'name' => $_SESSION['admin_name']];
    }
    
    public static function requireAuth(): array {
        if (!self::isAuthenticated()) { http_response_code(401); return ['error' => 'Auth required']; }
        return self::getCurrentAdmin();
    }
    
    public static function logout(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (isset($_SESSION['admin_id'])) Audit::log($_SESSION['admin_email'] ?? '', 'logout', 'admin_users');
        $_SESSION = [];
        session_destroy();
    }
}
