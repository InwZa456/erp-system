<?php
include("../config.php");
include "../user/auth_check.php";
$sup_no = $_GET['sup_no'];

// เปิดโหมด Exception เพื่อให้ PHP โยน Error เข้า try-catch ได้
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $sql = "DELETE FROM suppliers WHERE sup_no='$sup_no'";
    if(mysqli_query($conn, $sql)){
        echo "<script>
        window.location.href = 'suppliers_list.php';
        </script>";
    }
} catch (mysqli_sql_exception $e) {
    // รหัส 1451 คือ Error ที่เกิดจากการติด Foreign Key
    if ($e->getCode() == 1451) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'ไม่สามารถลบได้!',
                    text: 'เนื่องจากมีสินค้าใน Inventory ที่ผูกกับ Supplier เจ้านี้อยู่ กรุณาแก้ไขหรือลบสินค้านั้นก่อน',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                }).then(() => {
                    window.location.href = 'suppliers_list.php';
                });
            });
        </script>";
    } else {
        // ถ้าเป็น Error อื่นๆ ให้แสดงข้อความปกติ
        echo "Error: " . $e->getMessage();
    }
}
?>