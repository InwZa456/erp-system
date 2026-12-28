<?php
session_start();
require_once "../config.php";
include "../user/auth_check.php";

$supNo = trim($_GET["old_sup_no"] ?? "");
if ($supNo === "") {
  header("Location: suppliers_list.php");
  exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM suppliers WHERE sup_no = ? LIMIT 1");
if (!$stmt) {
  http_response_code(500);
  exit("ไม่สามารถโหลดข้อมูล Supplier ได้");
}
mysqli_stmt_bind_param($stmt, "s", $supNo);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$supplier = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$supplier) {
  http_response_code(404);
  exit("ไม่พบข้อมูล Supplier");
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Supplier View</title>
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
          <div class="col-sm-6"><h1>Supplier View</h1></div>
          <div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="suppliers_list.php">Suppliers</a></li><li class="breadcrumb-item active">View</li></ol></div>
        </div>
      </div>
    </section>
    <section class="content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-md-8">
            <div class="card card-primary">
              <div class="card-header"><h3 class="card-title"><i class="fas fa-truck mr-1"></i>Supplier Information</h3></div>
              <div class="card-body">
                <div class="form-group"><label>Supplier No</label><div class="form-control-plaintext"><?php echo htmlspecialchars($supplier["sup_no"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="form-group"><label>Supplier Company</label><div class="form-control-plaintext"><?php echo htmlspecialchars($supplier["sup_company"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="form-group"><label>Contact Person</label><div class="form-control-plaintext"><?php echo htmlspecialchars($supplier["sup_contact"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                <div class="row">
                  <div class="col-md-6 form-group"><label>Telephone</label><div class="form-control-plaintext"><?php echo htmlspecialchars($supplier["sup_telephone"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                  <div class="col-md-6 form-group"><label>Email</label><div class="form-control-plaintext"><?php echo htmlspecialchars($supplier["sup_email"] ?? "", ENT_QUOTES, "UTF-8"); ?></div></div>
                </div>
              </div>
              <div class="card-footer">
                <a class="btn btn-primary" href="suppliers_pdf.php?sup_no=<?php echo urlencode($supplier["sup_no"]); ?>"><i class="fas fa-file-pdf mr-1"></i>PDF</a>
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
