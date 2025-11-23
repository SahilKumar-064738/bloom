<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/audit.php';

class FileManager {
    const BASE = '/var/www/html/uploads';
    const MAX = 20971520;
    const MIMES = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','text/plain'=>'txt'];
    
    public static function upload(array $file, array $m, string $up): array {
        if ($file['error'] !== UPLOAD_ERR_OK) return ['success' => false, 'error' => 'Upload error'];
        if ($file['size'] > self::MAX) return ['success' => false, 'error' => 'File too large'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::MIMES[$mime])) return ['success' => false, 'error' => 'Invalid file type'];
        if (empty($m['title'])) return ['success' => false, 'error' => 'Title required'];
        if (empty($m['branch'])) return ['success' => false, 'error' => 'Branch required'];
        $year = (int)($m['year'] ?? 0);
        if ($year < 1 || $year > 4) return ['success' => false, 'error' => 'Invalid year'];
        
        $uuid = bin2hex(random_bytes(16));
        $path = preg_replace('/[^a-zA-Z0-9_-]/','_',$m['branch'])."/{$year}/{$uuid}.".self::MIMES[$mime];
        $full = self::BASE."/{$path}";
        @mkdir(dirname($full), 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $full)) return ['success' => false, 'error' => 'Save failed'];
        
        $id = Database::insert('files', [
            'title'=>trim($m['title']),'description'=>trim($m['description']??''),'uploader_email'=>$up,
            'subject_id'=>$m['subject_id']?:null,'file_path'=>$path,'original_filename'=>$file['name'],
            'mime_type'=>$mime,'file_size'=>$file['size'],'file_type'=>$m['file_type']??'other',
            'branch'=>$m['branch'],'year'=>$year,'teacher_name'=>trim($m['teacher_name']??''),'is_approved'=>true
        ]);
        Audit::log($up,'file_uploaded','files',$id);
        return ['success'=>true,'file_id'=>$id];
    }
    
    public static function getPublicFiles(array $f=[]): array { return self::getFiles($f,true); }
    public static function getAllFiles(array $f=[]): array { return self::getFiles($f,false); }
    
    private static function getFiles(array $f, bool $pub): array {
        $where = $pub ? ["f.is_approved = TRUE"] : [];
        $params = [];
        if (!empty($f['branch'])) { $where[]="f.branch=:branch"; $params['branch']=$f['branch']; }
        if (!empty($f['year'])) { $where[]="f.year=:year"; $params['year']=(int)$f['year']; }
        if (!empty($f['subject_id'])) { $where[]="f.subject_id=:subject_id"; $params['subject_id']=$f['subject_id']; }
        if (!empty($f['file_type'])) { $where[]="f.file_type=:file_type"; $params['file_type']=$f['file_type']; }
        if (!empty($f['q'])) { $where[]="(f.title ILIKE :q OR f.description ILIKE :q2)"; $params['q']='%'.$f['q'].'%'; $params['q2']='%'.$f['q'].'%'; }
        
        $w = empty($where)?'1=1':implode(' AND ',$where);
        $page = max(1,(int)($f['page']??1));
        $limit = min(50,max(1,(int)($f['limit']??20)));
        $offset = ($page-1)*$limit;
        
        $files = Database::fetchAll("SELECT f.*,s.name as subject_name FROM files f LEFT JOIN subjects s ON f.subject_id=s.id WHERE {$w} ORDER BY f.uploaded_at DESC LIMIT {$limit} OFFSET {$offset}",$params);
        $total = (int)Database::fetch("SELECT COUNT(*) as c FROM files f WHERE {$w}",$params)['c'];
        if ($pub) $files = array_map(function($f){unset($f['file_path'],$f['uploader_email']);return $f;},$files);
        return ['files'=>$files,'total'=>$total,'page'=>$page,'limit'=>$limit,'pages'=>ceil($total/$limit)];
    }
    
    public static function getFile(string $id, bool $pub=true): ?array {
        $w = $pub ? "AND is_approved=TRUE" : "";
        $f = Database::fetch("SELECT f.*,s.name as subject_name FROM files f LEFT JOIN subjects s ON f.subject_id=s.id WHERE f.id=:id {$w}",['id'=>$id]);
        if ($f && $pub) { unset($f['file_path'],$f['uploader_email']); }
        return $f;
    }
    
    public static function download(string $id, bool $pub=true): void {
        $w = $pub ? "AND is_approved=TRUE" : "";
        $f = Database::fetch("SELECT file_path,original_filename,mime_type,file_size FROM files WHERE id=:id {$w}",['id'=>$id]);
        if (!$f) { http_response_code(404); echo '{"error":"Not found"}'; exit; }
        $path = self::BASE.'/'.$f['file_path'];
        if (!file_exists($path)) { http_response_code(404); exit; }
        Database::query("UPDATE files SET download_count=download_count+1 WHERE id=:id",['id'=>$id]);
        header('Content-Type:'.$f['mime_type']);
        header('Content-Disposition:attachment;filename="'.$f['original_filename'].'"');
        header('Content-Length:'.$f['file_size']);
        readfile($path);
        exit;
    }
    
    public static function preview(string $id, bool $pub=true): void {
        $w = $pub ? "AND is_approved=TRUE" : "";
        $f = Database::fetch("SELECT file_path,mime_type,file_size FROM files WHERE id=:id {$w}",['id'=>$id]);
        if (!$f || !in_array($f['mime_type'],['application/pdf','image/jpeg','image/png','image/gif'])) { http_response_code(404); exit; }
        $path = self::BASE.'/'.$f['file_path'];
        if (!file_exists($path)) { http_response_code(404); exit; }
        header('Content-Type:'.$f['mime_type']);
        header('Content-Length:'.$f['file_size']);
        readfile($path);
        exit;
    }
    
    public static function update(string $id, array $d, string $admin): array {
        $allowed = ['title','description','subject_id','file_type','branch','year','teacher_name','is_approved'];
        $updates = array_intersect_key($d,array_flip($allowed));
        if (empty($updates)) return ['success'=>false,'error'=>'No fields'];
        if (isset($updates['year'])) $updates['year']=(int)$updates['year'];
        if (isset($updates['is_approved'])) $updates['is_approved']=(bool)$updates['is_approved'];
        Database::update('files',$updates,'id=:id',['id'=>$id]);
        Audit::log($admin,'file_updated','files',$id);
        return ['success'=>true];
    }
    
    public static function delete(string $id, string $admin): array {
        $f = Database::fetch("SELECT file_path,title FROM files WHERE id=:id",['id'=>$id]);
        if (!$f) return ['success'=>false,'error'=>'Not found'];
        @unlink(self::BASE.'/'.$f['file_path']);
        Database::delete('files','id=:id',['id'=>$id]);
        Audit::log($admin,'file_deleted','files',$id);
        return ['success'=>true];
    }
    
    public static function getBranches(): array {
        return Database::fetchAll("SELECT DISTINCT branch FROM files WHERE is_approved=TRUE ORDER BY branch");
    }
}
