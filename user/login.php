<?php
session_start();

if (isset($_SESSION["user_id"])) {
  header("Location: ../main/home.php");
  exit;
}

require_once "../config.php";
$errorMessage = "";
$usernameValue = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $usernameValue = trim($_POST["username"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($usernameValue === "" || $password === "") {
    $errorMessage = "กรุณากรอกชื่อผู้ใช้และรหัสผ่าน";
  } else {
    $stmt = mysqli_prepare($conn, "SELECT user_id, username, pass, role_id, is_activate FROM users WHERE username = ? LIMIT 1");
    if ($stmt) {
      mysqli_stmt_bind_param($stmt, "s", $usernameValue);
      mysqli_stmt_execute($stmt);
      $result = mysqli_stmt_get_result($stmt);
      $user = $result ? mysqli_fetch_assoc($result) : null;

      if ($user && password_verify($password, $user["pass"]) && (int)$user["is_activate"] !== 1) {
        $errorMessage = "บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบ";
      } elseif ($user && password_verify($password, $user["pass"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int)$user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role_id"] = (int)$user["role_id"];
        mysqli_stmt_close($stmt);
        header("Location: ../main/home.php");
        exit;
      }
      mysqli_stmt_close($stmt);
    }

    if ($errorMessage === "") {
      $errorMessage = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>เข้าสู่ระบบ</title>
  <?php include "../comp/css.php"; ?>
  <style>
    body.login-page { min-height: 100vh; }
    .login-card { width: 100%; }
  </style>
</head>
<body class="hold-transition login-page">
  <div class="container-fluid d-flex align-items-center justify-content-center min-vh-100">
    <div class="row w-100 justify-content-center">
      <div class="col-12 col-md-8">
        <div class="card card-info login-card">
          <div class="card-header">
            <h3 class="card-title">Login</h3>
          </div>
          <form class="form-horizontal" method="post" action="login.php">
            <div class="card-body">
              <?php if ($errorMessage !== "") { ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8"); ?></div>
              <?php } ?>
              <div class="form-group row">
                <label for="username" class="col-sm-3 col-form-label">Username</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($usernameValue, ENT_QUOTES, "UTF-8"); ?>" autocomplete="username" required autofocus>
                </div>
              </div>
              <div class="form-group row mb-0">
                <label for="password" class="col-sm-3 col-form-label">Password</label>
                <div class="col-sm-9">
                  <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                </div>
              </div>
            </div>
            <div class="card-footer">
                  <button type="submit" class="btn btn-info">Sign in</button>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
  <?php include "../comp/javascript.php"; ?>
</body>
</html>
