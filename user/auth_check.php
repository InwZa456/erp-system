<?php
// user/auth_check.php — ตรวจ login + บัญชีเปิดใช้งาน + สิทธิ์ตามโมดูล (โฟลเดอร์)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../comp/roles.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../user/login.php');
    exit;
}

$stmt = $conn->prepare(
    "SELECT u.user_id, u.username, u.role_id, u.is_activate, r.role_name, r.role_label
       FROM users u
       LEFT JOIN roles r ON r.role_id = u.role_id
      WHERE u.user_id = ? LIMIT 1"
);
$authUserId = (int)$_SESSION['user_id'];
$stmt->bind_param('i', $authUserId);
$stmt->execute();
$authUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$authUser || (int)$authUser['is_activate'] !== 1) {
    session_unset();
    session_destroy();
    header('Location: ../user/login.php');
    exit;
}

$_SESSION['user_id']    = (int)$authUser['user_id'];
$_SESSION['username']   = $authUser['username'];
$_SESSION['role_id']    = (int)$authUser['role_id'];
$_SESSION['role_name']  = erp_normalize_role($authUser['role_name']);   // รหัส เช่น admin, sales
$_SESSION['role_label'] = $authUser['role_label'];                      // ชื่อแสดง เช่น Administrator

if (!function_exists('requireRole')) {
    function requireRole(string ...$roles): void
    {
        $allowed = array_map('erp_normalize_role', $roles);
        if (!in_array(erp_current_role(), $allowed, true)) {
            http_response_code(403);
            echo '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><title>403</title>'
               . '<meta name="viewport" content="width=device-width, initial-scale=1">'
               . '<link rel="stylesheet" href="../plugins/fontawesome-free/css/all.min.css">'
               . '<link rel="stylesheet" href="../dist/css/adminlte.min.css"></head>'
               . '<body class="hold-transition"><div class="container pt-5 text-center">'
               . '<h1 class="text-danger"><i class="fas fa-ban"></i> 403</h1>'
               . '<h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4>'
               . '<a class="btn btn-primary mt-3" href="../main/home.php">กลับหน้าหลัก</a>'
               . '</div></body></html>';
            exit;
        }
    }
}

// สิทธิ์ตามโมดูล: ชื่อโฟลเดอร์ของหน้าปัจจุบัน
$authModule = basename(dirname($_SERVER['SCRIPT_NAME']));
$authMap = erp_module_roles();
if (isset($authMap[$authModule])) {
    requireRole(...$authMap[$authModule]);
}
