<?php
session_start();
include "../config.php";
include "../user/auth_check.php";

if (!isset($_GET['old_cust_no']) || $_GET['old_cust_no'] === '') {
    echo "<script>alert('ไม่พบ Customer No'); window.location.href = 'customer_list.php';</script>";
    exit;
}
$old_cust_no = mysqli_real_escape_string($conn, $_GET['old_cust_no']);
$sql = "SELECT * FROM customer WHERE cust_no = '$old_cust_no'";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    echo "<script>alert('ไม่พบข้อมูล Customer'); window.location.href = 'customer_list.php';</script>";
    exit;
}
$row = mysqli_fetch_assoc($result);

$has_image = !empty($row['image_data']);
$image_src = '';
if ($has_image) {
    $image_type = !empty($row['image_type']) ? $row['image_type'] : 'image/jpeg';
    $image_src = "data:" . htmlspecialchars($image_type, ENT_QUOTES, 'UTF-8') . ";base64," . base64_encode($row['image_data']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Edit Customer</title>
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
            <div class="col-sm-6"><h1>Edit Customer</h1></div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active">Edit Customer</li>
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
                  <h3 class="card-title"><i class="fas fa-edit"></i> Edit Customer Information</h3>
                </div>
                <form action="customer_save.php?old_cust_no=<?php echo urlencode($row['cust_no']); ?>" method="post" enctype="multipart/form-data">
                  <div class="card-body">
                    
                    <div class="row">
                      <div class="col-md-6 form-group">
                        <label>Customer No</label>
                        <input type="text" name="cust_no" class="form-control" value="<?php echo htmlspecialchars($row['cust_no']); ?>" required>
                      </div>
                      <div class="col-md-6 form-group">
                        <label>Customer Name</label>
                        <input type="text" name="cust_name" class="form-control" value="<?php echo htmlspecialchars($row['cust_name']); ?>" required>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-12 form-group">
                        <label>Street</label>
                        <input type="text" name="cust_street" class="form-control" value="<?php echo htmlspecialchars($row['cust_street']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>City</label>
                        <input type="text" name="cust_city" class="form-control" value="<?php echo htmlspecialchars($row['cust_city']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>State</label>
                        <input type="text" name="cust_state" class="form-control" value="<?php echo htmlspecialchars($row['cust_state']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Zip</label>
                        <input type="text" name="cust_zip" class="form-control" maxlength="4" value="<?php echo htmlspecialchars($row['cust_zip']); ?>">
                      </div>
                    </div>

                    <hr><h5>Shipping Information</h5>
                    <div class="row">
                      <div class="col-md-6 form-group">
                        <label>Ship To Name</label>
                        <input type="text" name="ship_to_name" class="form-control" value="<?php echo htmlspecialchars($row['ship_to_name']); ?>">
                      </div>
                      <div class="col-md-6 form-group">
                        <label>Ship To Street</label>
                        <input type="text" name="ship_to_street" class="form-control" value="<?php echo htmlspecialchars($row['ship_to_street']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Ship To City</label>
                        <input type="text" name="ship_to_city" class="form-control" value="<?php echo htmlspecialchars($row['ship_to_city']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Ship To State</label>
                        <input type="text" name="ship_to_state" class="form-control" value="<?php echo htmlspecialchars($row['ship_to_state']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Ship To Zip</label>
                        <input type="text" name="ship_to_zip" class="form-control" maxlength="4" value="<?php echo htmlspecialchars($row['ship_to_zip']); ?>">
                      </div>
                    </div>

                    <hr><h5>Credit & Terms</h5>
                    <div class="row">
                      <div class="col-md-4 form-group">
                        <label>Credit Limit</label>
                        <input type="number" step="any" name="credit_limit" class="form-control" value="<?php echo htmlspecialchars($row['credit_limit']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Last Revised</label>
                        <input type="date" name="last_revised" class="form-control" value="<?php echo htmlspecialchars($row['last_revised']); ?>">
                      </div>
                      <div class="col-md-4 form-group">
                        <label>Credit Terms</label>
                        <input type="text" name="credit_terms" class="form-control" value="<?php echo htmlspecialchars($row['credit_terms']); ?>">
                      </div>
                    </div>

                    <div class="form-group">
                      <label>Image</label>
                      <div class="custom-file">
                        <input type="file" name="myfile" class="custom-file-input" id="uploadimage" accept="image/*">
                        <label class="custom-file-label" for="uploadimage">Choose new image</label>
                      </div>
                      <small class="form-text text-muted">ถ้าไม่เลือกรูปใหม่ ระบบจะใช้รูปเดิม</small>
                    </div>

                    <div class="form-group">
                      <label>Image Preview</label>
                      <div class="border rounded p-3 text-center" style="min-height: 220px;">
                        <?php if ($has_image) { ?>
                          <img id="uploadpreview" src="<?php echo $image_src; ?>" alt="Image Preview" style="max-width: 300px; max-height: 250px; object-fit: contain; border: 1px solid #ddd; padding: 5px;">
                          <div id="noImageText" class="text-muted" style="display: none;">
                            <i class="fas fa-image fa-3x mb-3"></i><p>No image selected</p>
                          </div>
                        <?php } else { ?>
                          <img id="uploadpreview" src="" alt="Image Preview" style="max-width: 300px; max-height: 250px; object-fit: contain; border: 1px solid #ddd; padding: 5px; display: none;">
                          <div id="noImageText" class="text-muted">
                            <i class="fas fa-image fa-3x mb-3"></i><p>No image available</p>
                          </div>
                        <?php } ?>
                      </div>
                    </div>

                  </div>
                  <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                    <a href="customer_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
                  </div>
                </form>
              </div>
            </div>

            <div class="col-md-4">
              <div class="card card-info">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-image"></i> Image Preview</h3></div>
                <div class="card-body text-center">
                  <?php if ($has_image) { ?>
                    <img id="uploadpreview2" src="<?php echo $image_src; ?>" alt="Preview" style="width: 100%; max-height: 300px; object-fit: contain;">
                    <div id="noImageText2" class="text-muted" style="display: none;">
                      <i class="fas fa-image fa-3x mb-3"></i><p>No image selected</p>
                    </div>
                  <?php } else { ?>
                    <img id="uploadpreview2" src="" alt="Preview" style="width: 100%; max-height: 300px; object-fit: contain; display: none;">
                    <div id="noImageText2" class="text-muted">
                      <i class="fas fa-image fa-3x mb-3"></i><p>No image available</p>
                    </div>
                  <?php } ?>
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
      var fileInput = document.getElementById("uploadimage");
      var file = fileInput.files[0];
      if (file) {
        var reader = new FileReader();
        reader.onload = function(event) {
          var preview = document.getElementById("uploadpreview");
          preview.src = event.target.result;
          preview.style.display = "block";

          var preview2 = document.getElementById("uploadpreview2");
          preview2.src = event.target.result;
          preview2.style.display = "block";

          if (document.getElementById("noImageText")) document.getElementById("noImageText").style.display = "none";
          if (document.getElementById("noImageText2")) document.getElementById("noImageText2").style.display = "none";
        };
        reader.readAsDataURL(file);
      }
    }

    document.getElementById("uploadimage").addEventListener("change", function(e) {
      var fileName = e.target.files[0] ? e.target.files[0].name : "Choose new image";
      if (e.target.nextElementSibling) e.target.nextElementSibling.innerText = fileName;
      if (e.target.files[0]) previewimage();
    });
  </script>
</body>
</html>