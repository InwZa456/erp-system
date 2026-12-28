<?php
include('../config.php');
include "../user/auth_check.php";

$item_no = trim($_GET['item_no'] ?? '');

try {
    $stmt = mysqli_prepare($conn, "DELETE FROM inventory WHERE item_no = ?");
    mysqli_stmt_bind_param($stmt, "s", $item_no);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo "<script>
        window.location.href = 'inventory_list.php';
        </script>";
} catch (mysqli_sql_exception $e) {
    $msg = ((int)$e->getCode() === 1451)
        ? 'ลบไม่ได้ สินค้านี้มีเอกสาร/ประวัติสต็อกอ้างอิงอยู่'
        : 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    echo "<script>
        alert(" . json_encode($msg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ");
        window.location.href = 'inventory_list.php';
        </script>";
}
?>
