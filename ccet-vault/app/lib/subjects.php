<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/audit.php';

class SubjectManager {
    public static function getAll(array $f = []): array {
        $where = ["is_active = TRUE"];
        $params = [];
        if (!empty($f['branch'])) { $where[] = "branch = :branch"; $params['branch'] = $f['branch']; }
        if (!empty($f['year'])) { $where[] = "year = :year"; $params['year'] = (int)$f['year']; }
        return Database::fetchAll("SELECT * FROM subjects WHERE " . implode(' AND ', $where) . " ORDER BY branch, year, name", $params);
    }
    
    public static function create(array $d, string $admin): array {
        if (empty($d['name'])) return ['success' => false, 'error' => 'Name required'];
        if (empty($d['branch'])) return ['success' => false, 'error' => 'Branch required'];
        $year = (int)($d['year'] ?? 0);
        if ($year < 1 || $year > 4) return ['success' => false, 'error' => 'Invalid year'];
        
        $id = Database::insert('subjects', ['name' => trim($d['name']), 'code' => trim($d['code'] ?? ''), 'branch' => $d['branch'], 'year' => $year, 'semester' => $d['semester'] ?? null]);
        Audit::log($admin, 'subject_created', 'subjects', $id);
        return ['success' => true, 'id' => $id];
    }
    
    public static function update(string $id, array $d, string $admin): array {
        $allowed = ['name', 'code', 'branch', 'year', 'semester', 'is_active'];
        $updates = array_intersect_key($d, array_flip($allowed));
        if (empty($updates)) return ['success' => false, 'error' => 'No fields'];
        if (isset($updates['year'])) $updates['year'] = (int)$updates['year'];
        Database::update('subjects', $updates, 'id = :id', ['id' => $id]);
        Audit::log($admin, 'subject_updated', 'subjects', $id);
        return ['success' => true];
    }
    
    public static function delete(string $id, string $admin): array {
        $count = Database::fetch("SELECT COUNT(*) as c FROM files WHERE subject_id = :id", ['id' => $id])['c'];
        if ($count > 0) {
            Database::update('subjects', ['is_active' => false], 'id = :id', ['id' => $id]);
        } else {
            Database::delete('subjects', 'id = :id', ['id' => $id]);
        }
        Audit::log($admin, 'subject_deleted', 'subjects', $id);
        return ['success' => true];
    }
    
    public static function getBranches(): array {
        return Database::fetchAll("SELECT DISTINCT branch FROM subjects WHERE is_active = TRUE ORDER BY branch");
    }
}
