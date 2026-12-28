<?php

session_start();

include "../config.php";
include "auth_check.php";


$user_id   = (int)($_POST["user_id"] ?? 0);
$username  = trim($_POST["username"] ?? "");
$pass      = $_POST["pass"] ?? "";
$firstname = trim($_POST["firstname"] ?? "");
$lastname  = trim($_POST["lastname"] ?? "");
$role_it   = (int)($_POST["role_it"] ?? 0);
$is_activate = ((int)($_POST["is_activate"] ?? 1) === 1) ? 1 : 0;
if ($user_id === (int)($_SESSION["user_id"] ?? 0)) {
    $is_activate = 1;   // ปิดบัญชีตัวเองไม่ได้
}


if (
    $user_id <= 0 ||
    $username === "" ||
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


/*
 * ตรวจ Username ซ้ำ
 * แต่ไม่ตรวจ User ตัวเอง
 */

$sql_check = "
    SELECT user_id
    FROM users
    WHERE username = ?
    AND user_id <> ?
    LIMIT 1
";


$stmt_check = mysqli_prepare(
    $conn,
    $sql_check
);


mysqli_stmt_bind_param(
    $stmt_check,
    "si",
    $username,
    $user_id
);


mysqli_stmt_execute(
    $stmt_check
);


$result_check =
    mysqli_stmt_get_result(
        $stmt_check
    );


if (
    mysqli_num_rows(
        $result_check
    ) > 0
) {

    mysqli_stmt_close(
        $stmt_check
    );

    echo "<script>
        alert('Username นี้มีอยู่แล้ว');
        history.back();
    </script>";

    exit;
}


mysqli_stmt_close(
    $stmt_check
);


mysqli_begin_transaction($conn);


try {

    /*
     * Update users
     */

    if ($pass !== "") {

        $password_hash =
            password_hash(
                $pass,
                PASSWORD_DEFAULT
            );


        $sql_user = "
            UPDATE users
            SET
                username = ?,
                pass = ?,
                role_id = ?,
                is_activate = ?
            WHERE user_id = ?
        ";


        $stmt_user =
            mysqli_prepare(
                $conn,
                $sql_user
            );


        mysqli_stmt_bind_param(
            $stmt_user,
            "ssiii",
            $username,
            $password_hash,
            $role_it,
            $is_activate,
            $user_id
        );

    }
    else {

        $sql_user = "
            UPDATE users
            SET
                username = ?,
                role_id = ?,
                is_activate = ?
            WHERE user_id = ?
        ";


        $stmt_user =
            mysqli_prepare(
                $conn,
                $sql_user
            );


        mysqli_stmt_bind_param(
            $stmt_user,
            "siii",
            $username,
            $role_it,
            $is_activate,
            $user_id
        );

    }


    if (
        !mysqli_stmt_execute(
            $stmt_user
        )
    ) {

        throw new Exception(
            "ไม่สามารถแก้ไข Users ได้"
        );

    }


    mysqli_stmt_close(
        $stmt_user
    );


    /*
     * Update Employees
     */

    $sql_employee = "
        UPDATE employees
        SET
            firstname = ?,
            lastname = ?
        WHERE user_id = ?
    ";


    $stmt_employee =
        mysqli_prepare(
            $conn,
            $sql_employee
        );


    mysqli_stmt_bind_param(
        $stmt_employee,
        "ssi",
        $firstname,
        $lastname,
        $user_id
    );


    if (
        !mysqli_stmt_execute(
            $stmt_employee
        )
    ) {

        throw new Exception(
            "ไม่สามารถแก้ไข Employees ได้"
        );

    }


    mysqli_stmt_close(
        $stmt_employee
    );


    mysqli_commit($conn);


    echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';

    echo "<script>

        document.addEventListener(
            'DOMContentLoaded',
            function() {

                Swal.fire({
                    title: 'แก้ไขข้อมูลสำเร็จ!',
                    text: 'User ถูกแก้ไขเรียบร้อยแล้ว',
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