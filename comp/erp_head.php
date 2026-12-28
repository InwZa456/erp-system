<?php
// ส่วนหัวของทุกหน้า ERP — กำหนดตัวแปรก่อน include:
//   $pageTitle (string), $pageH1 (string), $crumbs (array: ชื่อ => ลิงก์|null)
$pageTitle = $pageTitle ?? 'ERP';
$pageH1    = $pageH1 ?? $pageTitle;
$crumbs    = $crumbs ?? [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | <?php echo h($pageTitle); ?></title>
  <?php include __DIR__ . '/css.php'; ?>
  <link rel="stylesheet" href="../dist/css/erp.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include __DIR__ . '/preloader.php'; ?>
  <?php include __DIR__ . '/navbar.php'; ?>
  <?php include __DIR__ . '/aside.php'; ?>

  <div class="content-wrapper">

    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1><?php echo h($pageH1); ?></h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="../main/home.php">Home</a></li>
              <?php foreach ($crumbs as $label => $url) : ?>
                <?php if ($url) : ?>
                  <li class="breadcrumb-item"><a href="<?php echo h($url); ?>"><?php echo h($label); ?></a></li>
                <?php else : ?>
                  <li class="breadcrumb-item active"><?php echo h($label); ?></li>
                <?php endif; ?>
              <?php endforeach; ?>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <?php echo flash_render(); ?>
