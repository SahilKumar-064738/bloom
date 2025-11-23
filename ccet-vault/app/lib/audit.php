<?php
require_once __DIR__ . '/db.php';
class Audit {
    public static function log(string $actor, string $action, string $type, ?string $id = null, ?array $details = null): void {
        try {
            Database::insert('audit_log', [
                'actor_email' => $actor, 'action' => $action, 'object_type' => $type, 'object_id' => $id,
                'details' => $details ? json_encode($details) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null, 'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (Exception $e) { error_log("Audit: " . $e->getMessage()); }
    }
    public static function getLogs(array $f = []): array {
        $limit = min((int)($f['limit'] ?? 50), 100);
        $offset = max((int)($f['offset'] ?? 0), 0);
        $where = $f['action'] ?? null ? "WHERE action = :action" : "";
        $params = $f['action'] ?? null ? ['action' => $f['action']] : [];
        $logs = Database::fetchAll("SELECT * FROM audit_log {$where} ORDER BY created_at DESC LIMIT {$limit} OFFSET {$offset}", $params);
        $total = Database::fetch("SELECT COUNT(*) as c FROM audit_log {$where}", $params)['c'];
        return ['logs' => array_map(fn($l) => array_merge($l, ['details' => $l['details'] ? json_decode($l['details'], true) : null]), $logs), 'total' => (int)$total];
    }
    
}
