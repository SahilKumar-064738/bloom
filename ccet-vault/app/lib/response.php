<?php
class Response {
    public static function json($data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    public static function success($data = null, string $msg = 'Success'): void {
        self::json(['success' => true, 'message' => $msg, 'data' => $data]);
    }
    public static function error(string $msg, int $code = 400): void {
        self::json(['success' => false, 'error' => $msg], $code);
    }
    public static function notFound(string $msg = 'Not found'): void { self::error($msg, 404); }
    public static function unauthorized(string $msg = 'Auth required'): void { self::error($msg, 401); }
    public static function badRequest(string $msg = 'Bad request'): void { self::error($msg, 400); }
}
