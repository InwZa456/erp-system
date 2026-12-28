<?php
require_once "../config.php";
include "../user/auth_check.php";

$itemNo = trim($_POST["item_no"] ?? "");
$itemName = trim($_POST["item_name"] ?? "");
$price = $_POST["price"] ?? "";
$location = trim($_POST["location"] ?? "");
// qty_on_hand แก้ผ่าน Stock Adjustment เท่านั้น (เพื่อให้ประวัติสต็อกตรงกับยอดจริง)
$reorderPoint = $_POST["reorder_pt"] ?? "";
$supplierNo = trim($_POST["sup_no"] ?? "");
$oldItemNo = trim($_GET["old_item_no"] ?? "");

if ($itemNo === "" || $oldItemNo === "" || $supplierNo === "") {
  http_response_code(400);
  exit("Missing required inventory information.");
}

if ($itemNo !== $oldItemNo) {
  $checkStmt = mysqli_prepare($conn, "SELECT item_no FROM inventory WHERE item_no = ? LIMIT 1");
  mysqli_stmt_bind_param($checkStmt, "s", $itemNo);
  mysqli_stmt_execute($checkStmt);
  mysqli_stmt_store_result($checkStmt);
  $duplicateItem = mysqli_stmt_num_rows($checkStmt) > 0;
  mysqli_stmt_close($checkStmt);
  if ($duplicateItem) {
    echo "<script>alert('Item No already exists'); history.back();</script>";
    exit;
  }
}

$hasImage = isset($_FILES["myfile"]) && $_FILES["myfile"]["error"] !== UPLOAD_ERR_NO_FILE;
if ($hasImage) {
  $upload = $_FILES["myfile"];
  if ($upload["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($upload["tmp_name"])) {
    http_response_code(400);
    exit("Image upload failed.");
  }
  $imageName = basename($upload["name"]);
  $imageData = file_get_contents($upload["tmp_name"]);
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $imageType = $finfo->file($upload["tmp_name"]);
  if ($imageData === false || strpos($imageType, "image/") !== 0) {
    http_response_code(400);
    exit("Please upload a valid image.");
  }

  $sql = "UPDATE inventory
    SET item_no = ?, item_name = ?, price = ?, location = ?, reorder_pt = ?, sup_no = ?, image_name = ?, image_type = ?, image_data = ?
    WHERE item_no = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ssssssssss", $itemNo, $itemName, $price, $location, $reorderPoint, $supplierNo, $imageName, $imageType, $imageData, $oldItemNo);
} else {
  $sql = "UPDATE inventory
    SET item_no = ?, item_name = ?, price = ?, location = ?, reorder_pt = ?, sup_no = ?
    WHERE item_no = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "sssssss", $itemNo, $itemName, $price, $location, $reorderPoint, $supplierNo, $oldItemNo);
}

if ($stmt && mysqli_stmt_execute($stmt)) {
  mysqli_stmt_close($stmt);
  header("Location: inventory_list.php?updated=1");
  exit;
}

if ($stmt) mysqli_stmt_close($stmt);
http_response_code(500);
echo "Unable to update inventory: " . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, "UTF-8");
?>
