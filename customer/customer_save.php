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
$old_cust_no    = $_GET["old_cust_no"];

$image_name = $_FILES["myfile"]["name"];
$image_type = $_FILES["myfile"]["type"];

if($image_name != ""){
    $image_data = addslashes(file_get_contents($_FILES["myfile"]["tmp_name"]));
} else {
    $image_data = "";
}
 
if ($cust_no != $old_cust_no){
    $sql_check = "SELECT * FROM customer WHERE cust_no = '$cust_no'";
    $result = mysqli_query($conn, $sql_check);
   
    if(mysqli_num_rows($result)) {
        echo "<script> alert('มี Primary Key ซ้ำแล้ว'); history.back(); </script>";
    } else {
        if($image_data != ""){
            $sql = "UPDATE `customer` SET `cust_no`='$cust_no', `cust_name`='$cust_name', `cust_street`='$cust_street', 
                    `cust_city`='$cust_city', `cust_state`='$cust_state', `cust_zip`='$cust_zip', `ship_to_name`='$ship_to_name', 
                    `ship_to_street`='$ship_to_street', `ship_to_city`='$ship_to_city', `ship_to_state`='$ship_to_state', 
                    `ship_to_zip`='$ship_to_zip', `credit_limit`='$credit_limit', `last_revised`='$last_revised', 
                    `credit_terms`='$credit_terms', image_name = '$image_name', image_data = '$image_data' 
                    WHERE cust_no = '$old_cust_no'";
        } else {
            $sql = "UPDATE `customer` SET `cust_no`='$cust_no', `cust_name`='$cust_name', `cust_street`='$cust_street', 
                    `cust_city`='$cust_city', `cust_state`='$cust_state', `cust_zip`='$cust_zip', `ship_to_name`='$ship_to_name', 
                    `ship_to_street`='$ship_to_street', `ship_to_city`='$ship_to_city', `ship_to_state`='$ship_to_state', 
                    `ship_to_zip`='$ship_to_zip', `credit_limit`='$credit_limit', `last_revised`='$last_revised', 
                    `credit_terms`='$credit_terms' 
                    WHERE cust_no = '$old_cust_no'";
        }
       
        if(mysqli_query($conn, $sql)){
            echo "<script> alert('แก้ไขข้อมูลเรียบร้อย'); window.location.href = 'customer_list.php'; </script>";
        }
    }
} else {
    if($image_data != ""){
        $sql = "UPDATE `customer` SET `cust_name`='$cust_name', `cust_street`='$cust_street', `cust_city`='$cust_city', 
                `cust_state`='$cust_state', `cust_zip`='$cust_zip', `ship_to_name`='$ship_to_name', `ship_to_street`='$ship_to_street', 
                `ship_to_city`='$ship_to_city', `ship_to_state`='$ship_to_state', `ship_to_zip`='$ship_to_zip', 
                `credit_limit`='$credit_limit', `last_revised`='$last_revised', `credit_terms`='$credit_terms', 
                image_name = '$image_name', image_data = '$image_data' 
                WHERE cust_no = '$old_cust_no'";
    } else {
        $sql = "UPDATE `customer` SET `cust_name`='$cust_name', `cust_street`='$cust_street', `cust_city`='$cust_city', 
                `cust_state`='$cust_state', `cust_zip`='$cust_zip', `ship_to_name`='$ship_to_name', `ship_to_street`='$ship_to_street', 
                `ship_to_city`='$ship_to_city', `ship_to_state`='$ship_to_state', `ship_to_zip`='$ship_to_zip', 
                `credit_limit`='$credit_limit', `last_revised`='$last_revised', `credit_terms`='$credit_terms' 
                WHERE cust_no = '$old_cust_no'";
    }
       
    if(mysqli_query($conn, $sql)){
        echo "<script> alert('แก้ไขข้อมูลเรียบร้อย'); window.location.href = 'customer_list.php'; </script>";
    }
}
mysqli_close($conn);
?>