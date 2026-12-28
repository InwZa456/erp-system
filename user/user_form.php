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

  <title>AdminLTE 3 | Add User</title>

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

            <h1>Add User</h1>

          </div>


          <div class="col-sm-6">

            <ol class="breadcrumb float-sm-right">

              <li class="breadcrumb-item">
                <a href="../main/index.php">Home</a>
              </li>

              <li class="breadcrumb-item">
                <a href="user_list.php">User List</a>
              </li>

              <li class="breadcrumb-item active">
                Add User
              </li>

            </ol>

          </div>

        </div>

      </div>

    </section>


    <!-- Main Content -->
    <section class="content">

      <div class="container-fluid">

        <div class="row">

          <div class="col-md-8">

            <div class="card card-primary">

              <div class="card-header">

                <h3 class="card-title">
                  User Information
                </h3>

              </div>


              <form
                action="user_insert.php"
                method="post"
              >

                <div class="card-body">


                  <!-- Username -->
                  <div class="form-group">

                    <label for="username">
                      Username
                    </label>

                    <input
                      type="text"
                      name="username"
                      id="username"
                      class="form-control"
                      placeholder="Enter username"
                      required
                    >

                  </div>


                  <!-- Password -->
                  <div class="form-group">

                    <label for="pass">
                      Password
                    </label>

                    <input
                      type="password"
                      name="pass"
                      id="pass"
                      class="form-control"
                      placeholder="Enter password"
                      required
                    >

                  </div>


                  <!-- Firstname -->
                  <div class="form-group">

                    <label for="firstname">
                      Firstname
                    </label>

                    <input
                      type="text"
                      name="firstname"
                      id="firstname"
                      class="form-control"
                      placeholder="Enter firstname"
                      required
                    >

                  </div>


                  <!-- Lastname -->
                  <div class="form-group">

                    <label for="lastname">
                      Lastname
                    </label>

                    <input
                      type="text"
                      name="lastname"
                      id="lastname"
                      class="form-control"
                      placeholder="Enter lastname"
                      required
                    >

                  </div>


                  <!-- Role -->
                  <div class="form-group">

                    <label for="role_it">
                      Role
                    </label>

                    <select
                      name="role_it"
                      id="role_it"
                      class="form-control"
                      required
                    >

                      <option value="">
                        -- Select Role --
                      </option>

                      <?php

                      $sql_role = "
                        SELECT role_id, role_label AS role_name
                        FROM roles
                        ORDER BY role_id
                      ";

                      $result_role = mysqli_query(
                        $conn,
                        $sql_role
                      );

                      while (
                        $role = mysqli_fetch_assoc(
                          $result_role
                        )
                      ) {

                      ?>

                        <option
                          value="<?php echo $role["role_id"]; ?>"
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


                </div>


                <!-- Card Footer -->
                <div class="card-footer">

                  <button
                    type="submit"
                    class="btn btn-primary"
                  >

                    <i class="fas fa-save"></i>
                    Submit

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