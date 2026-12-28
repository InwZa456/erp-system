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


$sql = "
    SELECT
        u.user_id,
        u.username,
        u.role_id AS role_it,
        u.is_activate,
        e.firstname,
        e.lastname
    FROM users AS u

    LEFT JOIN employees AS e
        ON u.user_id = e.user_id

    WHERE u.user_id = ?

    LIMIT 1
";


$stmt = mysqli_prepare(
    $conn,
    $sql
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $user_id
);

mysqli_stmt_execute(
    $stmt
);

$result = mysqli_stmt_get_result(
    $stmt
);

$user = mysqli_fetch_assoc(
    $result
);

mysqli_stmt_close($stmt);


if (!$user) {

    echo "<script>
        alert('ไม่พบข้อมูล User');
        window.location.href = 'user_list.php';
    </script>";

    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="utf-8">
  <meta
    name="viewport"
    content="width=device-width, initial-scale=1"
  >

  <title>AdminLTE 3 | Edit User</title>

  <?php
  include "../comp/css.php";
  ?>

</head>


<body class="hold-transition sidebar-mini layout-fixed">

<div class="wrapper">

  <?php
  include "../comp/preloader.php";
  ?>

  <?php
  include "../comp/navbar.php";
  ?>

  <?php
  include "../comp/aside.php";
  ?>


  <div class="content-wrapper">

    <section class="content-header">

      <div class="container-fluid">

        <div class="row mb-2">

          <div class="col-sm-6">

            <h1>Edit User</h1>

          </div>


          <div class="col-sm-6">

            <ol class="breadcrumb float-sm-right">

              <li class="breadcrumb-item">
                <a href="../main/index.php">
                  Home
                </a>
              </li>

              <li class="breadcrumb-item">
                <a href="user_list.php">
                  User List
                </a>
              </li>

              <li class="breadcrumb-item active">
                Edit User
              </li>

            </ol>

          </div>

        </div>

      </div>

    </section>


    <section class="content">

      <div class="container-fluid">

        <div class="row">

          <div class="col-md-8">

            <div class="card card-warning">

              <div class="card-header">

                <h3 class="card-title">
                  Edit User Information
                </h3>

              </div>


              <form
                action="user_save.php"
                method="post"
              >

                <input
                  type="hidden"
                  name="user_id"
                  value="<?php echo $user["user_id"]; ?>"
                >


                <div class="card-body">


                  <!-- Username -->
                  <div class="form-group">

                    <label>
                      Username
                    </label>

                    <input
                      type="text"
                      name="username"
                      class="form-control"
                      value="<?php
                        echo htmlspecialchars(
                          $user["username"]
                        );
                      ?>"
                      required
                    >

                  </div>


                  <!-- Password -->
                  <div class="form-group">

                    <label>
                      Password
                    </label>

                    <input
                      type="password"
                      name="pass"
                      class="form-control"
                      placeholder="กรอกเฉพาะเมื่อต้องการเปลี่ยน Password"
                    >

                    <small class="text-muted">
                      หากไม่กรอก จะใช้ Password เดิม
                    </small>

                  </div>


                  <!-- Firstname -->
                  <div class="form-group">

                    <label>
                      Firstname
                    </label>

                    <input
                      type="text"
                      name="firstname"
                      class="form-control"
                      value="<?php
                        echo htmlspecialchars(
                          $user["firstname"] ?? ""
                        );
                      ?>"
                      required
                    >

                  </div>


                  <!-- Lastname -->
                  <div class="form-group">

                    <label>
                      Lastname
                    </label>

                    <input
                      type="text"
                      name="lastname"
                      class="form-control"
                      value="<?php
                        echo htmlspecialchars(
                          $user["lastname"] ?? ""
                        );
                      ?>"
                      required
                    >

                  </div>


                  <!-- Role -->
                  <div class="form-group">

                    <label>
                      Role
                    </label>

                    <select
                      name="role_it"
                      class="form-control"
                      required
                    >

                      <option value="">
                        -- Select Role --
                      </option>

                      <?php

                      $sql_role = "
                        SELECT
                          role_id,
                          role_label AS role_name
                        FROM roles
                        ORDER BY role_id
                      ";

                      $result_role =
                        mysqli_query(
                          $conn,
                          $sql_role
                        );


                      while (
                        $role =
                        mysqli_fetch_assoc(
                          $result_role
                        )
                      ) {

                      ?>

                        <option
                          value="<?php
                            echo $role["role_id"];
                          ?>"
                          <?php
                          if (
                            $role["role_id"]
                            ==
                            $user["role_it"]
                          ) {
                            echo "selected";
                          }
                          ?>
                        >

                          <?php
                          echo htmlspecialchars(
                            $role["role_name"]
                          );
                          ?>

                        </option>

                      <?php
                      }
                      ?>

                    </select>

                  </div>
                  <!-- Status -->
                  <div class="form-group">
                    <label>Status</label>
                    <select name="is_activate" class="form-control">
                      <option value="1" <?php echo ((int)$user["is_activate"] === 1) ? "selected" : ""; ?>>Active</option>
                      <option value="0" <?php echo ((int)$user["is_activate"] !== 1) ? "selected" : ""; ?>>Inactive (ปิดการใช้งาน)</option>
                    </select>
                  </div>



                </div>


                <div class="card-footer">

                  <button
                    type="submit"
                    class="btn btn-warning"
                  >

                    <i class="fas fa-save"></i>
                    Save

                  </button>


                  <a
                    href="user_list.php"
                    class="btn btn-secondary"
                  >

                    <i class="fas fa-arrow-left"></i>
                    Cancel

                  </a>

                </div>

              </form>

            </div>

          </div>

        </div>

      </div>

    </section>

  </div>


  <?php
  include "../comp/footer.php";
  ?>


  <aside class="control-sidebar control-sidebar-dark">
  </aside>

</div>


<?php
include "../comp/javascript.php";
?>

</body>

</html>