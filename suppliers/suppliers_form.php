<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Add Supplier</title>
  <?php include "../comp/css.php";
  include "../user/auth_check.php";
  
  ?>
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
            <div class="col-sm-6">
              <h1>Add Supplier</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">Add Supplier</li>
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
                  <h3 class="card-title">Supplier Information</h3>
                </div>
                <form action="suppliers_insert.php" method="post">
                  <div class="card-body">
                    
                    <div class="form-group">
                      <label>Supplier No</label>
                      <input type="text" name="sup_no" class="form-control" required>
                    </div>

                    <div class="form-group">
                      <label>Supplier Company</label>
                      <input type="text" name="sup_company" class="form-control" required>
                    </div>

                    <div class="form-group">
                      <label>Contact Person</label>
                      <input type="text" name="sup_contact" class="form-control">
                    </div>

                    <div class="row">
                      <div class="col-md-6 form-group">
                        <label>Telephone</label>
                        <input type="text" name="sup_telephone" class="form-control">
                      </div>
                      <div class="col-md-6 form-group">
                        <label>Email</label>
                        <input type="email" name="sup_email" class="form-control">
                      </div>
                    </div>

                  </div>
                  <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Submit</button>
                    <button type="reset" class="btn btn-secondary"><i class="fas fa-redo"></i> Reset</button>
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