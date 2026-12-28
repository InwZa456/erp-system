<?php
require_once "../user/auth_check.php";

$userId = (int)$_SESSION["user_id"];
$stmt = mysqli_prepare($conn, "SELECT u.username, r.role_label AS role_name, e.firstname, e.lastname, e.phone, e.position, e.image_name, e.image_type, e.image_data
  FROM users AS u
  LEFT JOIN roles AS r ON r.role_id = u.role_id
  LEFT JOIN employees AS e ON e.user_id = u.user_id
  WHERE u.user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$profile = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$profile) {
  http_response_code(404);
  exit("ไม่พบข้อมูลผู้ใช้");
}
$imageType = !empty($profile["image_type"]) ? $profile["image_type"] : "image/jpeg";
$imageSource = !empty($profile["image_data"])
  ? "data:" . htmlspecialchars($imageType, ENT_QUOTES, "UTF-8") . ";base64," . base64_encode($profile["image_data"])
  : "";
$csrfToken = bin2hex(random_bytes(32));
$_SESSION["profile_csrf"] = $csrfToken;
$formError = $_SESSION["profile_error"] ?? "";
unset($_SESSION["profile_error"]);
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Profile</title>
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
          <div class="col-sm-6"><h1>Edit Profile</h1></div>
          <div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="home.php">Home</a></li><li class="breadcrumb-item active">Edit Profile</li></ol></div>
        </div>
      </div>
    </section>
    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-8">
            <div class="card card-primary">
              <div class="card-header"><h3 class="card-title"><i class="fas fa-user-edit mr-1"></i>Edit Profile Information</h3></div>
              <form action="profile_save.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                <div class="card-body">
                  <?php if ($formError !== "") { ?><div class="alert alert-danger"><?php echo htmlspecialchars($formError, ENT_QUOTES, "UTF-8"); ?></div><?php } ?>
                  <div class="form-group"><label for="username">Username</label><input type="text" class="form-control" id="username" name="username" maxlength="100" value="<?php echo htmlspecialchars($profile["username"], ENT_QUOTES, "UTF-8"); ?>" required></div>
                  <div class="form-row">
                    <div class="form-group col-md-6"><label for="firstname">First name</label><input type="text" class="form-control" id="firstname" name="firstname" maxlength="100" value="<?php echo htmlspecialchars($profile["firstname"] ?? "", ENT_QUOTES, "UTF-8"); ?>" required></div>
                    <div class="form-group col-md-6"><label for="lastname">Last name</label><input type="text" class="form-control" id="lastname" name="lastname" maxlength="100" value="<?php echo htmlspecialchars($profile["lastname"] ?? "", ENT_QUOTES, "UTF-8"); ?>" required></div>
                  </div>
                  <div class="form-group"><label for="phone">Phone</label><input type="tel" class="form-control" id="phone" name="phone" maxlength="30" value="<?php echo htmlspecialchars($profile["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?>"></div>
                  <div class="form-group"><label for="position">Position</label><input type="text" class="form-control" id="position" name="position" maxlength="100" value="<?php echo htmlspecialchars($profile["position"] ?? "", ENT_QUOTES, "UTF-8"); ?>"></div>
                  <div class="form-group"><label for="profile_image">Profile photo</label><div class="custom-file"><input type="file" class="custom-file-input" id="profile_image" name="profile_image" accept="image/jpeg,image/png,image/gif,image/webp"><label class="custom-file-label" for="profile_image">Choose image (max 5 MB)</label></div><small class="form-text text-muted">รองรับ JPG, PNG, GIF และ WebP ขนาดไม่เกิน 5 MB</small></div>
                </div>
                <div class="card-footer">
                  <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Save Changes</button>
                  <a href="home.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Cancel</a>
                </div>
              </form>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card card-info">
              <div class="card-header"><h3 class="card-title"><i class="fas fa-image mr-1"></i>Profile Photo Preview</h3></div>
              <div class="card-body text-center">
                <img id="imagePreview" src="<?php echo $imageSource; ?>" alt="Profile photo preview" class="img-circle elevation-2" style="width: 180px; height: 180px; object-fit: cover;<?php echo $imageSource === "" ? " display:none;" : ""; ?>">
                <div id="noImage" class="text-muted" style="<?php echo $imageSource !== "" ? "display:none;" : ""; ?>"><i class="fas fa-user-circle fa-8x mb-3"></i><p>No profile photo</p></div>
                <hr>
                <p class="mb-1"><strong>Role</strong></p>
                <p class="text-muted"><?php echo htmlspecialchars($profile["role_name"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>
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
  document.getElementById('profile_image').addEventListener('change', function (event) {
    var file = event.target.files[0];
    if (!file) return;
    document.querySelector('label[for="profile_image"]').textContent = file.name;
    var reader = new FileReader();
    reader.onload = function (e) {
      document.getElementById('imagePreview').src = e.target.result;
      document.getElementById('imagePreview').style.display = 'inline-block';
      document.getElementById('noImage').style.display = 'none';
    };
    reader.readAsDataURL(file);
  });
</script>
</body>
</html>
