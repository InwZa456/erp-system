<?php
session_start();
include "../config.php";
include "auth_check.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>AdminLTE 3 | User List</title>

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

    <!-- Content Header -->
    <section class="content-header">

      <div class="container-fluid">

        <div class="row mb-2">

          <div class="col-sm-6">
            <h1>User Management</h1>
          </div>

          <div class="col-sm-6">

            <ol class="breadcrumb float-sm-right">

              <li class="breadcrumb-item">
                <a href="../main/index.php">Home</a>
              </li>

              <li class="breadcrumb-item active">
                User List
              </li>

            </ol>

          </div>

        </div>

      </div>

    </section>


    <!-- Main content -->
    <section class="content">

      <div class="container-fluid">

        <div class="row">

          <div class="col-12">

            <div class="card">

              <div class="card-header">

                <a
                  class="btn btn-primary"
                  href="user_form.php"
                >
                  <i class="fas fa-user-plus"></i>
                  New User
                </a>

              </div>


              <div class="card-body">

                <table
                  id="example2"
                  class="table table-bordered table-hover"
                >

                  <thead>

                    <tr>

                      <th>User ID</th>
                      <th>Username</th>
                      <th>Firstname</th>
                      <th>Lastname</th>
                      <th>Role</th>
                      <th>Edit</th>
                      <th>Delete</th>

                    </tr>

                  </thead>


                  <tbody>

                    <?php

                    $sql = "
                      SELECT
                        u.user_id,
                        u.username,
                        u.is_activate,
                        e.firstname,
                        e.lastname,
                        r.role_label AS role_name
                      FROM users AS u

                      LEFT JOIN employees AS e
                        ON u.user_id = e.user_id

                      LEFT JOIN roles AS r
                        ON u.role_id = r.role_id

                      ORDER BY u.user_id DESC
                    ";

                    $result = mysqli_query($conn, $sql);

                    while ($row = mysqli_fetch_assoc($result)) {

                    ?>

                    <tr>

                      <td>
                        <?php
                        echo htmlspecialchars(
                          $row["user_id"]
                        );
                        ?>
                      </td>


                      <td>
                        <?php
                        echo htmlspecialchars(
                          $row["username"]
                        );
                        ?>
                      </td>


                      <td>
                        <?php
                        echo htmlspecialchars(
                          $row["firstname"] ?? ""
                        );
                        ?>
                      </td>


                      <td>
                        <?php
                        echo htmlspecialchars(
                          $row["lastname"] ?? ""
                        );
                        ?>
                      </td>


                      <td>
                        <?php
                        echo htmlspecialchars(
                          $row["role_name"] ?? ""
                        );
                        ?>
                        <?php if ((int)$row["is_activate"] !== 1) { echo ' <span class="badge badge-secondary">Inactive</span>'; } ?>
                      </td>


                      <td>

                        <a
                          class="btn btn-warning"
                          href="user_edit.php?user_id=<?php echo $row["user_id"]; ?>"
                        >
                          <i class="fas fa-edit"></i>
                          Edit
                        </a>

                      </td>


                      <td>

                        <a
                          class="btn btn-danger delete"
                          href="user_delete.php?user_id=<?php echo $row["user_id"]; ?>"
                          onclick="return confirm('ต้องการลบ User นี้หรือไม่?');"
                        >
                          <i class="fas fa-trash"></i>
                          Delete
                        </a>

                      </td>

                    </tr>

                    <?php
                    }
                    ?>

                  </tbody>

                </table>

              </div>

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