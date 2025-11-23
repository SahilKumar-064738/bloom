<?php
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_ENV') === 'development' ? '1' : '0');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/response.php';
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/files.php';
require_once __DIR__ . '/../../lib/subjects.php';
require_once __DIR__ . '/../../lib/audit.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = preg_replace('#^/api#', '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$seg = array_values(array_filter(explode('/', $path)));
$json = in_array($method, ['POST','PATCH']) && strpos($_SERVER['CONTENT_TYPE']??'','application/json')!==false ? json_decode(file_get_contents('php://input'),true)??[] : null;

try {
    // PUBLIC
    if ($method==='GET' && $seg===['files']) Response::json(FileManager::getPublicFiles($_GET));
    if ($method==='GET' && count($seg)===2 && $seg[0]==='files') { $f=FileManager::getFile($seg[1]); $f?Response::json($f):Response::notFound(); }
    if ($method==='GET' && count($seg)===3 && $seg[0]==='files' && $seg[2]==='download') FileManager::download($seg[1]);
    if ($method==='GET' && count($seg)===3 && $seg[0]==='files' && $seg[2]==='preview') FileManager::preview($seg[1]);
    if ($method==='GET' && $seg===['subjects']) Response::json(SubjectManager::getAll($_GET));
    if ($method==='GET' && $seg===['branches']) Response::json(SubjectManager::getBranches());
    
    // AUTH
    if ($method==='POST' && $seg===['admin','login']) {
        $e=$json['email']??'';
        if (!$e||!filter_var($e,FILTER_VALIDATE_EMAIL)) Response::badRequest('Valid email required');
        Response::json(Auth::sendOTP($e));
    }
    if ($method==='POST' && $seg===['admin','verify-otp']) {
        if (empty($json['email'])||empty($json['otp'])) Response::badRequest('Email and OTP required');
        Response::json(Auth::verifyOTP($json['email'],$json['otp']));
    }
    if ($method==='POST' && $seg===['admin','logout']) { Auth::logout(); Response::success(null,'Logged out'); }
    if ($method==='GET' && $seg===['admin','session']) {
        $a=Auth::getCurrentAdmin();
        Response::json($a?['authenticated'=>true,'admin'=>$a]:['authenticated'=>false]);
    }
    
    // ADMIN PROTECTED
    if ($method==='POST' && $seg===['admin','files']) {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        if(empty($_FILES['file']))Response::badRequest('No file');
        $r=FileManager::upload($_FILES['file'],$_POST,$a['email']);
        Response::json($r,$r['success']?200:400);
    }
    if ($method==='GET' && $seg===['admin','files']) {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        Response::json(FileManager::getAllFiles($_GET));
    }
    if ($method==='PATCH' && count($seg)===3 && $seg[0]==='admin' && $seg[1]==='files') {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        $r=FileManager::update($seg[2],$json??[],$a['email']);
        Response::json($r,$r['success']?200:400);
    }
    if ($method==='DELETE' && count($seg)===3 && $seg[0]==='admin' && $seg[1]==='files') {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        $r=FileManager::delete($seg[2],$a['email']);
        Response::json($r,$r['success']?200:400);
    }
    if ($seg===['admin','subjects']) {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        if($method==='GET') Response::json(SubjectManager::getAll());
        if($method==='POST') { $r=SubjectManager::create($json??[],$a['email']); Response::json($r,$r['success']?200:400); }
    }
    if (count($seg)===3 && $seg[0]==='admin' && $seg[1]==='subjects') {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        if($method==='PATCH') { $r=SubjectManager::update($seg[2],$json??[],$a['email']); Response::json($r,$r['success']?200:400); }
        if($method==='DELETE') { $r=SubjectManager::delete($seg[2],$a['email']); Response::json($r,$r['success']?200:400); }
    }
    if ($method==='GET' && $seg===['admin','audit']) {
        $a=Auth::requireAuth(); if(isset($a['error']))Response::unauthorized($a['error']);
        Response::json(Audit::getLogs($_GET));
    }
    
    Response::notFound('Endpoint not found');
} catch (Exception $e) {
    error_log($e->getMessage());
    Response::error('Server error', 500);
}
