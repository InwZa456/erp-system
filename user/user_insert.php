<?php

session_start();

include "../config.php";
include "auth_check.php";


$username  = trim($_POST["username"] ?? "");
$pass      = $_POST["pass"] ?? "";
$firstname = trim($_POST["firstname"] ?? "");
$lastname  = trim($_POST["lastname"] ?? "");
$role_it   = (int)($_POST["role_it"] ?? 0);


// ตรวจข้อมูล
if (
    $username === "" ||
    $pass === "" ||
    $firstname === "" ||
    $lastname === "" ||
    $role_it <= 0
) {

    echo "<script>
        alert('กรุณากรอกข้อมูลให้ครบ');
        history.back();
    </script>";

    exit;
}


// ตรวจ Username ซ้ำ
$sql_check = "
    SELECT user_id
    FROM users
    WHERE username = ?
    LIMIT 1
";

$stmt_check = mysqli_prepare(
    $conn,
    $sql_check
);

mysqli_stmt_bind_param(
    $stmt_check,
    "s",
    $username
);

mysqli_stmt_execute(
    $stmt_check
);

$result_check = mysqli_stmt_get_result(
    $stmt_check
);


if (mysqli_num_rows($result_check) > 0) {

    mysqli_stmt_close($stmt_check);

    echo "<script>
        alert('Username นี้มีอยู่แล้ว');
        history.back();
    </script>";

    exit;
}

mysqli_stmt_close($stmt_check);


// เริ่ม Transaction
mysqli_begin_transaction($conn);


try {

    /*
     * เพิ่มข้อมูล Users
     */

    $sql_user = "
        INSERT INTO users
        (
            username,
            pass,
            role_id
        )
        VALUES
        (
            ?,
            ?,
            ?
        )
    ";

    $stmt_user = mysqli_prepare(
        $conn,
        $sql_user
    );


    /*
     * เข้ารหัส Password
     */
    $password_hash = password_hash(
        $pass,
        PASSWORD_DEFAULT
    );


    mysqli_stmt_bind_param(
        $stmt_user,
        "ssi",
        $username,
        $password_hash,
        $role_it
    );


    if (
        !mysqli_stmt_execute(
            $stmt_user
        )
    ) {

        throw new Exception(
            "ไม่สามารถเพิ่ม Users ได้"
        );

    }


    // รับ user_id ที่เพิ่งสร้าง
    $user_id = mysqli_insert_id($conn);


    mysqli_stmt_close($stmt_user);


    /*
     * เพิ่มข้อมูล Employees
     */

    $sql_employee = "
        INSERT INTO employees
        (
            user_id,
            firstname,
            lastname
        )
        VALUES
        (
            ?,
            ?,
            ?
        )
    ";

    $stmt_employee = mysqli_prepare(
        $conn,
        $sql_employee
    );


    mysqli_stmt_bind_param(
        $stmt_employee,
        "iss",
        $user_id,
        $firstname,
        $lastname
    );


    if (
        !mysqli_stmt_execute(
            $stmt_employee
        )
    ) {

        throw new Exception(
            "ไม่สามารถเพิ่ม Employees ได้"
        );

    }


    mysqli_stmt_close(
        $stmt_employee
    );


    // ยืนยัน Transaction
    mysqli_commit($conn);


    echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';

    echo "<script>

        document.addEventListener(
            'DOMContentLoaded',
            function() {

                Swal.fire({
                    title: 'บันทึกข้อมูลสำเร็จ!',
                    text: 'สร้าง User ใหม่เรียบร้อยแล้ว',
                    icon: 'success',
                    draggable: true
                }).then(() => {

                    window.location.href =
                        'user_list.php';

                });

            }
        );

    </script>";


}
catch (Exception $e) {

    // ยกเลิกทั้งหมด
    mysqli_rollback($conn);


    echo "<script>

        alert(
            'เกิดข้อผิดพลาด: " .
            htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                "UTF-8"
            ) .
            "'
        );

        history.back();

    </script>";

}

?>