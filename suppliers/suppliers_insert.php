<?php
include("../config.php");
include "../user/auth_check.php";
 
$sup_no = $_POST['sup_no'];
$sup_company = $_POST['sup_company'];
$sup_contact = $_POST['sup_contact'];
$sup_telephone = $_POST['sup_telephone'];
$sup_email = $_POST['sup_email'];
 
$sql = "SELECT * FROM suppliers WHERE sup_no='$sup_no'";
$result = mysqli_query($conn, $sql);
 
if(mysqli_num_rows($result)){
    echo "<script>
        alert('มี Primary Key นี้แล้ว');
        history.back();
    </script>";
} else {
    $sql = "INSERT INTO suppliers (sup_no, sup_company, sup_contact, sup_telephone, sup_email)
            VALUES ('$sup_no', '$sup_company', '$sup_contact', '$sup_telephone', '$sup_email')";
 
    if(mysqli_query($conn, $sql)){
        echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'บันทึกข้อมูลสำเร็จ!',
                    text: 'success!',
                    icon: 'success',
                    draggable: true
                }).then((result) => {
                    window.location.href = 'suppliers_list.php';
                });
            });
        </script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>