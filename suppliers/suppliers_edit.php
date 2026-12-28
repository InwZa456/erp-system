<?php
session_start();
include("../config.php");
include "../user/auth_check.php";

if (!isset($_GET['old_sup_no']) || $_GET['old_sup_no'] === '') {
    echo "<script>alert('ไม่พบ Supplier No'); window.location.href = 'suppliers_list.php';</script>";
    exit;
}
 
$old_sup_no = mysqli_real_escape_string($conn, $_GET['old_sup_no']);
$sql = "SELECT * FROM suppliers WHERE sup_no='$old_sup_no'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<script>alert('ไม่พบข้อมูล Supplier'); window.location.href = 'suppliers_list.php';</script>";
    exit;
}
 
$row = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Edit Supplier</title>
  <?php include "../comp/css.php"; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
  <div class="wrapper">
    <?php include "../comp/preloader.php"; ?>
    <?php include "../comp/navbar.php"; ?>
    <?php include "../comp/aside.php"; ?>

    <div class="content-wrapper">
      <section class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6"><h1>Edit Supplier</h1></div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">Edit Supplier</li>
              </ol>
            </div>
          </div>
        </div>
      </section>

      <section class="content">
        <div class="container-fluid">
          <div class="row justify-content-center">
            <div class="col-md-8">
              <div class="card card-primary">
                <div class="card-header">
                  <h3 class="card-title"><i class="fas fa-edit"></i> Edit Supplier Information</h3>
                </div>
                <form action="suppliers_save.php?old_sup_no=<?php echo urlencode($row['sup_no']); ?>" method="post">
                  <div class="card-body">
                    
                    <div class="form-group">
                      <label>Supplier No</label>
                      <input type="text" name="sup_no" class="form-control" value="<?php echo htmlspecialchars($row['sup_no']); ?>" required>
                    </div>

                    <div class="form-group">
                      <label>Supplier Company</label>
                      <input type="text" name="sup_company" class="form-control" value="<?php echo htmlspecialchars($row['sup_company']); ?>" required>
                    </div>

                    <div class="form-group">
                      <label>Contact Person</label>
                      <input type="text" name="sup_contact" class="form-control" value="<?php echo htmlspecialchars($row['sup_contact']); ?>">
                    </div>

                    <div class="row">
                      <div class="col-md-6 form-group">
                        <label>Telephone</label>
                        <input type="text" name="sup_telephone" class="form-control" value="<?php echo htmlspecialchars($row['sup_telephone']); ?>">
                      </div>
                      <div class="col-md-6 form-group">
                        <label>Email</label>
                        <input type="email" name="sup_email" class="form-control" value="<?php echo htmlspecialchars($row['sup_email']); ?>">
                      </div>
                    </div>

                  </div>
                  <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                    <a href="suppliers_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
                  </div>
                </form>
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
</body>
</html>