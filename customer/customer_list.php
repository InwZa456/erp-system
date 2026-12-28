<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Customer List</title>
  <?php include "../comp/css.php"; 
  include "../user/auth_check.php";
   ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
  <div class="wrapper">
    <!-- Preloader -->
    <?php include "../comp/preloader.php"; ?>
    <!-- Navbar -->
    <?php include "../comp/navbar.php"; ?>
    <!-- Main Sidebar Container -->
    <?php include "../comp/aside.php"; ?>

    <div class="content-wrapper">
      <section class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
              <h1>Customer DataTables</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">Customer</li>
              </ol>
            </div>
          </div>
        </div>
      </section>

      <section class="content">
        <div class="container-fluid">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <a class='btn btn-primary' href="customer_form.php">New Customer</a>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table id="example2" class="table table-bordered table-hover">
                      <thead>
                        <tr>
                          <th>image</th>
                          <th>cust_no</th>
                          <th>name</th>
                          <th>street</th>
                          <th>city</th>
                          <th>state</th>
                          <th>zip</th>
                          <th>ship_name</th>
                          <th>ship_street</th>
                          <th>ship_city</th>
                          <th>ship_state</th>
                          <th>ship_zip</th>
                          <th>credit_limit</th>
                          <th>last_revised</th>
                          <th>credit_terms</th>
                          <th>PDF</th>
                          <th>edit</th>
                          <th>delete</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        include "../config.php";
                        $sql = "SELECT * FROM customer";
                        $result = mysqli_query($conn, $sql);
                        while ($row = mysqli_fetch_assoc($result)) {
                          echo "<tr>";
                          echo "<td>";
                          if ($row["image_data"] != "") {
                            echo "<a href='customer_view.php?old_cust_no=" . urlencode($row['cust_no']) . "'><img src='data:image/jpeg;base64," . base64_encode($row["image_data"]) . "' width='80px' style='object-fit: contain;'></a>";
                          }
                          echo "</td>";
                          echo "<td><a href='customer_view.php?old_cust_no=" . urlencode($row['cust_no']) . "'>" . htmlspecialchars($row['cust_no']) . "</a></td>";
                          echo "<td>" . htmlspecialchars($row['cust_name']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['cust_street']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['cust_city']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['cust_state']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['cust_zip']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['ship_to_name']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['ship_to_street']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['ship_to_city']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['ship_to_state']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['ship_to_zip']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['credit_limit']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['last_revised']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['credit_terms']) . "</td>";
                          echo "<td><a class='btn btn-primary btn-sm' href='customer_pdf.php?cust_no=" . urlencode($row['cust_no']) . "'><i class='fas fa-file-pdf'></i> PDF</a></td>";
                          echo "<td><a class='btn btn-warning btn-sm' href='customer_edit.php?old_cust_no=" . urlencode($row['cust_no']) . "'><i class='fas fa-edit'></i> edit</a></td>";
                          echo "<td><a class='btn btn-danger btn-sm delete' href='customer_delete.php?cust_no=" . urlencode($row['cust_no']) . "'><i class='fas fa-trash'></i> delete</a></td>";
                          echo "</tr>";
                        }
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <?php include "../comp/footer.php"; ?>
    <aside class="control-sidebar control-sidebar-dark"></aside>
  </div>
  <?php include "../comp/javascript.php"; ?>
  <!-- =====================================================
       เพิ่ม Script สำหรับ SweetAlert2 (แบบรองรับ DataTables)
       ===================================================== -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // ใช้ jQuery เพื่อดักจับ Event ของปุ่ม .delete ที่อยู่ในตาราง DataTables
    $(document).on('click', '.delete', function (e) {
      e.preventDefault(); // หยุดการทำงานของลิงก์ปกติ
      
      const href = $(this).attr('href'); // ดึงลิงก์จากปุ่มที่กด

      Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = href; // ถ้ากดยืนยัน ค่อยให้วิ่งไปหน้าลบข้อมูล
        }
      });
    });
  </script>
</body>
</html>