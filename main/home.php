<?php
require_once "../user/auth_check.php";

$userId = (int)$_SESSION["user_id"];
$stmt = mysqli_prepare($conn, "SELECT u.username, r.role_label AS role_name, e.firstname, e.lastname, e.phone, e.position, e.image_type, e.image_data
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

$profileImage = "";
if (!empty($profile["image_data"])) {
  $imageType = !empty($profile["image_type"]) ? $profile["image_type"] : "image/jpeg";
  $profileImage = "data:" . htmlspecialchars($imageType, ENT_QUOTES, "UTF-8") . ";base64," . base64_encode($profile["image_data"]);
}
$fullName = trim(($profile["firstname"] ?? "") . " " . ($profile["lastname"] ?? ""));
if ($fullName === "") $fullName = $profile["username"];
$displayPosition = $profile["position"] ?: "ยังไม่ได้ระบุตำแหน่ง";
$displayRole = $profile["role_name"] ?: "ไม่ระบุบทบาท";
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Home | Profile</title>
  <?php include "../comp/css.php"; ?>
  <style>
    .profile-photo { width: 132px; height: 132px; object-fit: cover; }
    .profile-placeholder { width: 132px; height: 132px; line-height: 132px; font-size: 5rem; }
  </style>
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
            <div class="col-sm-6"><h1>Home</h1></div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right"><li class="breadcrumb-item active">Home</li></ol>
            </div>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="container-fluid">
          <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
              <?php if (isset($_SESSION["profile_success"])) { ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                  <?php echo htmlspecialchars($_SESSION["profile_success"], ENT_QUOTES, "UTF-8"); unset($_SESSION["profile_success"]); ?>
                  <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
              <?php } ?>
              <div class="card card-primary card-outline">
                <div class="card-body box-profile">
                  <div class="text-center mb-3">
                    <?php if ($profileImage !== "") { ?>
                      <img class="profile-photo img-circle elevation-2" src="<?php echo $profileImage; ?>" alt="Profile photo">
                    <?php } else { ?>
                      <div class="profile-placeholder img-circle bg-light text-secondary d-inline-block"><i class="fas fa-user"></i></div>
                    <?php } ?>
                  </div>
                  <h3 class="profile-username text-center"><?php echo htmlspecialchars($fullName, ENT_QUOTES, "UTF-8"); ?></h3>
                  <p class="text-muted text-center mb-4"><?php echo htmlspecialchars($displayPosition, ENT_QUOTES, "UTF-8"); ?></p>
                  <ul class="list-group list-group-unbordered mb-3">
                    <li class="list-group-item"><b>Username</b><span class="float-right"><?php echo htmlspecialchars($profile["username"], ENT_QUOTES, "UTF-8"); ?></span></li>
                    <li class="list-group-item"><b>Role</b><span class="float-right"><?php echo htmlspecialchars($displayRole, ENT_QUOTES, "UTF-8"); ?></span></li>
                    <li class="list-group-item"><b>Phone</b><span class="float-right"><?php echo htmlspecialchars($profile["phone"] ?: "-", ENT_QUOTES, "UTF-8"); ?></span></li>
                  </ul>
                  <a href="edit_profile.php" class="btn btn-primary btn-block"><i class="fas fa-user-edit mr-1"></i><b>Edit Profile</b></a>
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
