<?php

session_start();

include "../config.php";
include "auth_check.php";


$user_id = (int)($_GET["user_id"] ?? 0);


if ($user_id <= 0) {

    echo "<script>
        alert('ไม่พบ User');
        window.location.href = 'user_list.php';
    </script>";

    exit;
}


if ($user_id === (int)($_SESSION["user_id"] ?? 0)) {
    echo "<script>
        alert('ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้');
        window.location.href = 'user_list.php';
    </script>";
    exit;
}

mysqli_begin_transaction($conn);


try {

    /*
     * ลบ Employees
     */

    $sql_employee = "
        DELETE FROM employees
        WHERE user_id = ?
    ";


    $stmt_employee =
        mysqli_prepare(
            $conn,
            $sql_employee
        );


    mysqli_stmt_bind_param(
        $stmt_employee,
        "i",
        $user_id
    );


    if (
        !mysqli_stmt_execute(
            $stmt_employee
        )
    ) {

        throw new Exception(
            "ไม่สามารถลบข้อมูลพนักงานได้"
        );

    }


    mysqli_stmt_close(
        $stmt_employee
    );


    /*
     * ลบ Users
     */

    $sql_user = "
        DELETE FROM users
        WHERE user_id = ?
    ";


    $stmt_user =
        mysqli_prepare(
            $conn,
            $sql_user
        );


    mysqli_stmt_bind_param(
        $stmt_user,
        "i",
        $user_id
    );


    if (
        !mysqli_stmt_execute(
            $stmt_user
        )
    ) {

        throw new Exception(
            "ไม่สามารถลบ User ได้"
        );

    }


    mysqli_stmt_close(
        $stmt_user
    );


    mysqli_commit($conn);


    echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';

    echo "<script>

        document.addEventListener(
            'DOMContentLoaded',
            function() {

                Swal.fire({
                    title: 'ลบข้อมูลสำเร็จ!',
                    text: 'ลบ User เรียบร้อยแล้ว',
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

    $errMsg = ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1451)
        ? "ผู้ใช้นี้มีเอกสารในระบบอ้างอิงอยู่ ลบไม่ได้ (ให้ตั้งสถานะเป็น Inactive แทน)"
        : $e->getMessage();

    mysqli_rollback($conn);


    echo "<script>

        alert(
            'เกิดข้อผิดพลาด: " .
            htmlspecialchars(
                $errMsg,
                ENT_QUOTES,
                "UTF-8"
            ) .
            "'
        );

        history.back();

    </script>";

}

?>