<?php
include "../config.php";
include "../user/auth_check.php";
$sup_no = $_GET['sup_no'];
$sql = "SELECT * FROM suppliers WHERE sup_no ='$sup_no'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);
if($row){
    echo $row['sup_no']."<br>".$row['sup_company']."<br>Telephone: ".$row['sup_telephone']."<br>Email: ".$row['sup_email'];
}else{
    echo "ไม่พบข้อมูล";
}
?>