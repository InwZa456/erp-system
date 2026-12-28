<?php
include("../config.php");
include "../user/auth_check.php";

$cust_no        = $_POST["cust_no"];
$cust_name      = $_POST["cust_name"];
$cust_street    = $_POST["cust_street"];
$cust_city      = $_POST["cust_city"];
$cust_state     = $_POST["cust_state"];
$cust_zip       = $_POST["cust_zip"];
$ship_to_name   = $_POST["ship_to_name"];
$ship_to_street = $_POST["ship_to_street"];
$ship_to_city   = $_POST["ship_to_city"];
$ship_to_state  = $_POST["ship_to_state"];
$ship_to_zip    = $_POST["ship_to_zip"];
$credit_limit   = $_POST["credit_limit"];
$last_revised   = $_POST["last_revised"];
$credit_terms   = $_POST["credit_terms"];

$image_name     = $_FILES["myfile"]["name"];
$image_type     = $_FILES["myfile"]["type"];

if($image_name != ""){
    $image_data = addslashes(file_get_contents($_FILES["myfile"]["tmp_name"]));
} else {
    $image_data = "";
}

$sql = "SELECT * FROM customer WHERE cust_no = '$cust_no'";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) > 0) {
    echo "<script> alert('มี Primary Key นี้แล้ว'); history.back(); </script>";
} else {
    $sql = "INSERT INTO customer (cust_no, cust_name, cust_street, cust_city, cust_state, cust_zip, 
                                  ship_to_name, ship_to_street, ship_to_city, ship_to_state, ship_to_zip, 
                                  credit_limit, last_revised, credit_terms, image_name, image_type, image_data) 
            VALUES ('$cust_no', '$cust_name', '$cust_street', '$cust_city', '$cust_state', '$cust_zip',
                    '$ship_to_name', '$ship_to_street', '$ship_to_city', '$ship_to_state', '$ship_to_zip',
                    '$credit_limit', '$last_revised', '$credit_terms', '$image_name', '$image_type', '$image_data')";

    if(mysqli_query($conn, $sql)) {
        echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'บันทึกข้อมูลสำเร็จ!',
                    text: 'success!',
                    icon: 'success',
                    draggable: true
                }).then((result) => {
                    window.location.href = 'customer_list.php';
                });
            });
        </script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
mysqli_close($conn);
?>