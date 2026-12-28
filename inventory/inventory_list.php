<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
 
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Dashboard</title>
  <?php
  include "../comp/css.php";
  include "../user/auth_check.php";
  requireRole("warehouse", "admin");
  ?>
 
</head>
 
<body class="hold-transition sidebar-mini layout-fixed">
  <div class="wrapper">
 
    <!-- Preloader -->
    <?php
    include "../comp/preloader.php";
    ?>
 
    <!-- Navbar -->
    <?php
    include "../comp/navbar.php";
    ?>
    <!-- /.navbar -->
 
    <!-- Main Sidebar Container -->
    <?php
    include "../comp/aside.php";
    ?>
 
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
      <!-- Content Header (Page header) -->
      <section class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
              <h1>DataTables</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">DataTables</li>
              </ol>
            </div>
          </div>
        </div><!-- /.container-fluid -->
      </section>
 
      <!-- Main content -->
      <section class="content">
        <div class="container-fluid">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <a class='btn btn-primary' href="inventory_form.php">New Inventory</a>
                </div>
                <!-- /.card-header -->
                <div class="card-body">
                  <table id="example2" class="table table-bordered table-hover">
                    <thead>
                      <tr>
                        <th>item_image</th>
                        <th>item_no</th>
                        <th>item_name</th>
                        <th>price</th>
                        <th>location</th>
                        <th>qty_on_hand</th>
                        <th>reorder_pt</th>
                        <th>sup_company</th>
                        <th>edit</th>
                        <th>delete</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      include "../config.php";
                      $sql = "SELECT * FROM inventory LEFT JOIN suppliers ON inventory.sup_no = suppliers.sup_no";
                      $result = mysqli_query($conn, $sql);
                      while ($row = mysqli_fetch_assoc($result)) {
                        echo "<tr>";
                        echo "<td>";
                        if ($row["image_data"] != "") {
                          echo "<a href= 'inventory_view.php?old_item_no=" . $row["item_no"] . "'> <img src = 'data:image/jpeg;base64," . base64_encode($row["image_data"]) . "' width = '100px'>";
                        }
                        echo "</td>";
                        echo "<td>".'<a href= "inventory_view.php?old_item_no=' . $row["item_no"] . '">' . $row["item_no"] . "</a></td>";
                        echo "<td>" . $row['item_name'] . "</td>";
                        echo "<td>" . $row['price'] . "</td>";
                        echo "<td>" . $row['location'] . "</td>";
                        echo "<td>" . $row['qty_on_hand'] . "</td>";
                        echo "<td>" . $row['reorder_pt'] . "</td>";
                        echo "<td>" . $row['sup_company'] . "</td>";
                        echo "<td><a class = 'btn btn-warning' href='inventory_edit.php?old_item_no=" . $row['item_no'] . "'>edit</a></td>";
                        echo "<td><a class = 'btn btn-danger delete' href='inventory_delete.php?item_no=" . $row['item_no'] . "'>delete</a></td>";

                        echo "</tr>";
                      }
 
                      ?>
                    </tbody>
 
                  </table>
                </div>
                <!-- /.card-body -->
              </div>
              <!-- /.card -->
 
 
              <!-- /.card -->
            </div>
            <!-- /.col -->
          </div>
          <!-- /.row -->
        </div>
        <!-- /.container-fluid -->
      </section>
      <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
    <?php
    include "../comp/footer.php";
    ?>
 
    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
      <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
  </div>
  <!-- ./wrapper -->
  <?php
  include "../comp/javascript.php";
  ?>
 
</body>
 
</html>
 