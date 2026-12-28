<?php
include "../user/auth_check.php";
require_once "../config.php";

$custNo = trim($_GET["old_cust_no"] ?? "");
if ($custNo === "") {
  header("Location: customer_list.php");
  exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM customer WHERE cust_no = ? LIMIT 1");
if (!$stmt) {
  http_response_code(500);
  exit("ไม่สามารถโหลดข้อมูล Customer ได้");
}
mysqli_stmt_bind_param($stmt, "s", $custNo);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$customer = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$customer) {
  http_response_code(404);
  exit("ไม่พบข้อมูล Customer");
}

$imageSource = "";
if (!empty($customer["image_data"])) {
  $imageType = !empty($customer["image_type"]) ? $customer["image_type"] : "image/jpeg";
  $imageSource = "data:" . htmlspecialchars($imageType, ENT_QUOTES, "UTF-8") . ";base64," . base64_encode($customer["image_data"]);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Customer View</title>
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
          <div class="col-sm-6"><h1>Customer View</h1></div>
          <div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="customer_list.php">Customer</a></li><li class="breadcrumb-item active">View</li></ol></div>
        </div>
      </div>
    </section>
    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-8">
            <div class="card card-primary">
              <div class="card-header"><h3 class="card-title"><i class="fas fa-user mr-1"></i>Customer Information</h3></div>
              <div class="card-body">
                <div class="form-group"><label>Customer No</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["cust_no"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="form-group"><label>Customer Name</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["cust_name"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="form-group"><label>Street</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["cust_street"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="row">
                  <div class="col-md-4 form-group"><label>City</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["cust_city"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-4 form-group"><label>State</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["cust_state"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-4 form-group"><label>ZIP</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["cust_zip"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                </div>
                <hr><h5>Shipping Information</h5>
                <div class="form-group"><label>Ship To Name</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["ship_to_name"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="form-group"><label>Ship To Street</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["ship_to_street"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="row">
                  <div class="col-md-4 form-group"><label>Ship To City</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["ship_to_city"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-4 form-group"><label>Ship To State</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["ship_to_state"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-4 form-group"><label>Ship To ZIP</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["ship_to_zip"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                </div>
                <hr><h5>Credit &amp; Terms</h5>
                <div class="row">
                  <div class="col-md-4 form-group"><label>Credit Limit</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["credit_limit"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-4 form-group"><label>Last Revised</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["last_revised"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-4 form-group"><label>Credit Terms</label><div class="form-control-plaintext"><?php echo htmlspecialchars($customer["credit_terms"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                </div>
              </div>
              <div class="card-footer">
                <a class="btn btn-primary" href="customer_pdf.php?cust_no=<?php echo urlencode($customer["cust_no"]); ?>"><i class="fas fa-file-pdf mr-1"></i>PDF</a>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card card-info">
              <div class="card-header"><h3 class="card-title"><i class="fas fa-image mr-1"></i>Image Preview</h3></div>
              <div class="card-body text-center">
                <?php if ($imageSource !== "") { ?>
                  <img src="<?php echo $imageSource; ?>" alt="Customer image" class="img-fluid" style="max-height: 300px; object-fit: contain;">
                <?php } else { ?>
                  <div class="text-muted"><i class="fas fa-image fa-3x mb-3"></i><p>No image available</p></div>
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
</body>
</html>
