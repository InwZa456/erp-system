<?php
session_start();
if (!isset($_SESSION["user_id"])) {
  header("Location: ../user/login.php");
  exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: edit_profile.php");
  exit;
}
if (!isset($_POST["csrf_token"], $_SESSION["profile_csrf"]) || !hash_equals($_SESSION["profile_csrf"], $_POST["csrf_token"])) {
  $_SESSION["profile_error"] = "คำขอไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง";
  header("Location: edit_profile.php");
  exit;
}
unset($_SESSION["profile_csrf"]);

$username = trim($_POST["username"] ?? "");
$firstname = trim($_POST["firstname"] ?? "");
$lastname = trim($_POST["lastname"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$position = trim($_POST["position"] ?? "");
if ($username === "" || $firstname === "" || $lastname === "" || strlen($username) > 100 || strlen($firstname) > 100 || strlen($lastname) > 100 || strlen($phone) > 30 || strlen($position) > 100) {
  $_SESSION["profile_error"] = "กรุณาตรวจสอบข้อมูลที่กรอก";
  header("Location: edit_profile.php");
  exit;
}

$imageName = null;
$imageType = null;
$imageData = null;
$hasNewImage = isset($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] !== UPLOAD_ERR_NO_FILE;
if ($hasNewImage) {
  $file = $_FILES["profile_image"];
  if ($file["error"] !== UPLOAD_ERR_OK || $file["size"] > 5 * 1024 * 1024 || !is_uploaded_file($file["tmp_name"])) {
    $_SESSION["profile_error"] = "อัปโหลดรูปไม่สำเร็จ หรือไฟล์มีขนาดเกิน 5 MB";
    header("Location: edit_profile.php");
    exit;
  }
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $imageType = $finfo->file($file["tmp_name"]);
  $allowedTypes = array("image/jpeg", "image/png", "image/gif", "image/webp");
  if (!in_array($imageType, $allowedTypes, true)) {
    $_SESSION["profile_error"] = "ชนิดไฟล์รูปไม่รองรับ";
    header("Location: edit_profile.php");
    exit;
  }
  $imageName = basename($file["name"]);
  $imageData = file_get_contents($file["tmp_name"]);
  if ($imageData === false) {
    $_SESSION["profile_error"] = "ไม่สามารถอ่านไฟล์รูปได้";
    header("Location: edit_profile.php");
    exit;
  }
}

require_once "../config.php";
$userId = (int)$_SESSION["user_id"];
mysqli_begin_transaction($conn);
$userStmt = mysqli_prepare($conn, "UPDATE users SET username = ? WHERE user_id = ?");
mysqli_stmt_bind_param($userStmt, "si", $username, $userId);
$userOk = mysqli_stmt_execute($userStmt);
mysqli_stmt_close($userStmt);

if ($hasNewImage) {
  $employeeStmt = mysqli_prepare($conn, "UPDATE employees SET firstname = ?, lastname = ?, phone = ?, position = ?, image_name = ?, image_type = ?, image_data = ? WHERE user_id = ?");
  mysqli_stmt_bind_param($employeeStmt, "sssssssi", $firstname, $lastname, $phone, $position, $imageName, $imageType, $imageData, $userId);
} else {
  $employeeStmt = mysqli_prepare($conn, "UPDATE employees SET firstname = ?, lastname = ?, phone = ?, position = ? WHERE user_id = ?");
  mysqli_stmt_bind_param($employeeStmt, "ssssi", $firstname, $lastname, $phone, $position, $userId);
}
$employeeOk = $employeeStmt && mysqli_stmt_execute($employeeStmt);
if ($employeeStmt) mysqli_stmt_close($employeeStmt);

if ($userOk && $employeeOk) {
  mysqli_commit($conn);
  $_SESSION["username"] = $username;
  $_SESSION["profile_success"] = "Profile updated successfully";
  header("Location: home.php");
  exit;
}
mysqli_rollback($conn);
$_SESSION["profile_error"] = "บันทึกไม่สำเร็จ ชื่อผู้ใช้อาจถูกใช้แล้ว หรือไม่พบข้อมูลพนักงาน";
header("Location: edit_profile.php");
exit;
