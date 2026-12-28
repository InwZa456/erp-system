<?php
include("../config.php");
include "../user/auth_check.php";
 
$sup_no = $_POST['sup_no'];
$sup_company = $_POST['sup_company'];
$sup_contact = $_POST['sup_contact'];
$sup_telephone = $_POST['sup_telephone'];
$sup_email = $_POST['sup_email'];
 
$old_sup_no = $_GET['old_sup_no'];
 
if($sup_no != $old_sup_no){
    $sql = "SELECT * FROM suppliers WHERE sup_no='$sup_no'";
    $result = mysqli_query($conn, $sql);
 
    if(mysqli_num_rows($result)){
        echo "<script>
            alert('มี Primary Key นี้แล้ว');
            history.back();
        </script>";
    } else {
        $sql = "UPDATE suppliers SET 
                sup_no='$sup_no', sup_company='$sup_company', sup_contact='$sup_contact', 
                sup_telephone='$sup_telephone', sup_email='$sup_email' 
                WHERE sup_no='$old_sup_no'";
 
        if(mysqli_query($conn, $sql)){
            echo "<script>
                alert('แก้ไขข้อมูลเรียบร้อย');
                window.location.href='suppliers_list.php';
            </script>";
        }
    }
} else {
    $sql = "UPDATE suppliers SET 
            sup_company='$sup_company', sup_contact='$sup_contact', 
            sup_telephone='$sup_telephone', sup_email='$sup_email' 
            WHERE sup_no='$old_sup_no'";
 
    if(mysqli_query($conn, $sql)){
        echo "<script>
            alert('แก้ไขข้อมูลเรียบร้อย');
            window.location.href='suppliers_list.php';
        </script>";
    }
}
?>