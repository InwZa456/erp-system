<?php

require __DIR__ . '/config.local.php';

$conn = mysqli_connect($db_host,$db_name,$db_pass,$db_user);

if(!$conn){
    echo "disconnect";
}

?>