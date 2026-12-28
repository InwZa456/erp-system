<?php
include "../config.php";
include "../user/auth_check.php";
require_once "../comp/erp_lib.php";

function inv_back(string $msg)
{
    echo "<script>
    alert(" . json_encode($msg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ");
    history.back();
    </script>";
    exit;
}

$item_no     = trim($_POST['item_no'] ?? '');
$item_name   = trim($_POST['item_name'] ?? '');
$price       = $_POST['price'] ?? '';
$location    = trim($_POST['location'] ?? '');
$qty_on_hand = $_POST['qty_on_hand'] ?? '0';
$reorder_pt  = $_POST['reorder_pt'] ?? '0';
$sup_no      = trim($_POST['sup_no'] ?? '');

if ($item_no === '' || $item_name === '' || $sup_no === '') {
    inv_back('กรุณากรอกข้อมูลให้ครบ');
}
if (!is_numeric($price) || (float)$price < 0) {
    inv_back('ราคาไม่ถูกต้อง');
}
foreach ([$qty_on_hand, $reorder_pt] as $n) {
    if (!is_numeric($n) || (float)$n < 0 || floor((float)$n) != (float)$n) {
        inv_back('จำนวนต้องเป็นจำนวนเต็มไม่ติดลบ');
    }
}

$image_name = '';
$image_type = '';
$image_data = '';
if (isset($_FILES['myfile']) && ($_FILES['myfile']['name'] ?? '') !== '') {
    $up = $_FILES['myfile'];
    if ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
        inv_back('อัปโหลดรูปไม่สำเร็จ');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $image_type = $finfo->file($up['tmp_name']);
    if (strpos((string)$image_type, 'image/') !== 0) {
        inv_back('กรุณาอัปโหลดไฟล์รูปภาพเท่านั้น');
    }
    $image_name = basename($up['name']);
    $image_data = file_get_contents($up['tmp_name']);
}

try {
    db_tx(function () use ($item_no, $item_name, $price, $location, $qty_on_hand, $reorder_pt, $sup_no, $image_name, $image_type, $image_data) {
        if (db_row("SELECT item_no FROM inventory WHERE item_no=? FOR UPDATE", 's', [$item_no])) {
            throw new ErpException('มี Primary Key นี้แล้ว');
        }
        db_exec(
            "INSERT INTO inventory (item_no, item_name, price, location, qty_on_hand, reorder_pt, sup_no, image_name, image_type, image_data)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            'ssssssssss',
            [$item_no, $item_name, $price, $location, (int)$qty_on_hand, (int)$reorder_pt, $sup_no, $image_name, $image_type, $image_data]
        );
        // สินค้าใหม่ที่มียอดตั้งต้น -> ลงประวัติสต็อกเป็นยอดยกมา เพื่อให้ยอดคงเหลือตรงกับประวัติ
        if ((int)$qty_on_hand > 0) {
            stock_move_add($item_no, 'adjust', (float)$qty_on_hand, (float)$qty_on_hand, 'OPEN', null, 'OPENING', 'ยอดยกมาตอนสร้างสินค้า', (int)$_SESSION['user_id']);
        }
    });
} catch (ErpException $e) {
    inv_back($e->getMessage());
} catch (Throwable $e) {
    inv_back('เกิดข้อผิดพลาด: ' . $e->getMessage());
}

echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'บันทึกข้อมูลสำเร็จ!',
            text: 'success!',
            icon: 'success',
            draggable: true
        }).then((result) => {
            window.location.href = 'inventory_list.php';
        });
    });
</script>";
?>
