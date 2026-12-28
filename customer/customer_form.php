<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Add Customer</title>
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
              <h1>Add Customer</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">Add Customer</li>
              </ol>
            </div>
          </div>
        </div>
      </section>

      <section class="content">
        <div class="container-fluid">
          <div class="row">
            <div class="col-md-8">
              <div class="card card-primary">
                <div class="card-header">
                  <h3 class="card-title">Customer Information</h3>
                </div>
                <form action="customer_insert.php" method="post" enctype="multipart/form-data">
                  <div class="card-body">
                    
                    <div class="row">
                      <div class="col-md-6 form-group">
                        <label>Customer No</label>
                        <input type="text" name="cust_no" class="form-control" required>
                      </div>
                      <div class="col-md-6 form-group">
                        <label>Customer Name</label>
                        <input type="text" name="cust_name" class="form-control" required>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-12 form-group">
                        <label>Street</label>
                        <input type="text" name="cust_street" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>City</label>
                        <input type="text" name="cust_city" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>State</label>
                        <input type="text" name="cust_state" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Zip (Max 4)</label>
                        <input type="text" name="cust_zip" class="form-control" maxlength="4">
                      </div>
                    </div>

                    <hr><h5>Shipping Information</h5>
                    <div class="row">
                      <div class="col-md-6 form-group">
                        <label>Ship To Name</label>
                        <input type="text" name="ship_to_name" class="form-control">
                      </div>
                      <div class="col-md-6 form-group">
                        <label>Ship To Street</label>
                        <input type="text" name="ship_to_street" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Ship To City</label>
                        <input type="text" name="ship_to_city" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Ship To State</label>
                        <input type="text" name="ship_to_state" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Ship To Zip (Max 4)</label>
                        <input type="text" name="ship_to_zip" class="form-control" maxlength="4">
                      </div>
                    </div>

                    <hr><h5>Credit & Terms</h5>
                    <div class="row">
                      <div class="col-md-4 form-group">
                        <label>Credit Limit</label>
                        <input type="number" step="any" name="credit_limit" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Last Revised</label>
                        <input type="date" name="last_revised" class="form-control">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Credit Terms</label>
                        <input type="text" name="credit_terms" class="form-control">
                      </div>
                    </div>

                    <div class="form-group">
                      <label>Image</label>
                      <div class="custom-file">
                        <input type="file" name="myfile" class="custom-file-input" id="uploadimage" accept="image/*" onchange="previewimage();">
                        <label class="custom-file-label" for="uploadimage">Choose image</label>
                      </div>
                    </div>

                    <div class="form-group">
                      <label>Image Preview</label>
                      <div>
                        <img id="uploadpreview" src="" alt="Image Preview" style="max-width: 200px; max-height: 200px; display: none; border: 1px solid #ddd; padding: 5px;">
                      </div>
                    </div>

                  </div>
                  <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Submit</button>
                    <button type="reset" class="btn btn-secondary" onclick="clearPreview();"><i class="fas fa-redo"></i> Reset</button>
                  </div>
                </form>
              </div>
            </div>

            <div class="col-md-4">
              <div class="card card-info">
                <div class="card-header"><h3 class="card-title">Image Preview</h3></div>
                <div class="card-body text-center">
                  <img id="uploadpreview2" src="" alt="Preview" style="width: 100%; max-height: 300px; object-fit: contain; display: none;">
                  <div id="noImageText" class="text-muted">
                    <i class="fas fa-image fa-3x mb-3"></i><p>No image selected</p>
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

  <script>
    function previewimage() {
      var file = document.getElementById("uploadimage").files[0];
      if (file) {
        var reader = new FileReader();
        reader.onload = function(event) {
          var preview = document.getElementById("uploadpreview");
          preview.src = event.target.result;
          preview.style.display = "block";

          var preview2 = document.getElementById("uploadpreview2");
          preview2.src = event.target.result;
          preview2.style.display = "block";

          document.getElementById("noImageText").style.display = "none";
        };
        reader.readAsDataURL(file);
      }
    }

    function clearPreview() {
      document.getElementById("uploadpreview").src = "";
      document.getElementById("uploadpreview").style.display = "none";
      document.getElementById("uploadpreview2").src = "";
      document.getElementById("uploadpreview2").style.display = "none";
      document.getElementById("noImageText").style.display = "block";
      document.querySelector('.custom-file-label').innerText = "Choose image";
    }

    document.getElementById("uploadimage").addEventListener("change", function(e) {
      var fileName = e.target.files[0] ? e.target.files[0].name : "Choose image";
      e.target.nextElementSibling.innerText = fileName;
    });
  </script>
</body>
</html>