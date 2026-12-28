<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Supplier List</title>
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
              <h1>Supplier DataTables</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">Suppliers</li>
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
                  <a class='btn btn-primary' href="suppliers_form.php">New Supplier</a>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table id="example2" class="table table-bordered table-hover">
                      <thead>
                        <tr>
                          <th>sup_no</th>
                          <th>sup_company</th>
                          <th>sup_contact</th>
                          <th>sup_telephone</th>
                          <th>sup_email</th>
                          <th>PDF</th>
                          <th>edit</th>
                          <th>delete</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        include "../config.php";
                        $sql = "SELECT * FROM suppliers";
                        $result = mysqli_query($conn, $sql);
                        while ($row = mysqli_fetch_assoc($result)) {
                          echo "<tr>";
                          echo "<td><a href='suppliers_view.php?old_sup_no=" . urlencode($row['sup_no']) . "'>" . htmlspecialchars($row['sup_no']) . "</a></td>";
                          echo "<td>" . htmlspecialchars($row['sup_company']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['sup_contact']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['sup_telephone']) . "</td>";
                          echo "<td>" . htmlspecialchars($row['sup_email']) . "</td>";
                          echo "<td><a class='btn btn-primary btn-sm' href='suppliers_pdf.php?sup_no=" . urlencode($row['sup_no']) . "'><i class='fas fa-file-pdf'></i> PDF</a></td>";
                          echo "<td><a class='btn btn-warning btn-sm' href='suppliers_edit.php?old_sup_no=" . urlencode($row['sup_no']) . "'><i class='fas fa-edit'></i> edit</a></td>";
                          echo "<td><a class='btn btn-danger btn-sm delete' href='suppliers_delete.php?sup_no=" . urlencode($row['sup_no']) . "'><i class='fas fa-trash'></i> delete</a></td>";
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

  <!-- Script สำหรับ SweetAlert2 Delete Confirmation (รองรับ DataTables) -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    $(document).on('click', '.delete', function (e) {
      e.preventDefault(); 
      const href = $(this).attr('href'); 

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
          window.location.href = href; 
        }
      });
    });
  </script>
</body>
</html>