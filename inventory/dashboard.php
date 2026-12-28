<?php
session_start();
include "../config.php";
include "../user/auth_check.php";

$summarySql = "SELECT
    COUNT(*) AS total_items,
    COALESCE(SUM(price * qty_on_hand), 0) AS stock_value,
    COALESCE(SUM(CASE WHEN qty_on_hand > 0 AND qty_on_hand <= COALESCE(reorder_pt, 0) THEN 1 ELSE 0 END), 0) AS low_stock,
    COALESCE(SUM(CASE WHEN qty_on_hand <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock
  FROM inventory";
$summaryResult = mysqli_query($conn, $summarySql);
$summary = $summaryResult ? mysqli_fetch_assoc($summaryResult) : array(
  "total_items" => 0,
  "stock_value" => 0,
  "low_stock" => 0,
  "out_of_stock" => 0
);
$totalItems = (int)$summary["total_items"];
$lowStock = (int)$summary["low_stock"];
$outOfStock = (int)$summary["out_of_stock"];
$normalStock = max(0, $totalItems - $lowStock - $outOfStock);

$supplierSql = "SELECT COALESCE(NULLIF(s.sup_company, ''), 'Unknown supplier') AS supplier_name,
    COUNT(i.item_no) AS item_count
  FROM inventory AS i
  LEFT JOIN suppliers AS s ON i.sup_no = s.sup_no
  GROUP BY supplier_name
  ORDER BY item_count DESC, supplier_name";
$supplierResult = mysqli_query($conn, $supplierSql);
$supplierNames = array();
$supplierCounts = array();
if ($supplierResult) {
  while ($supplier = mysqli_fetch_assoc($supplierResult)) {
    $supplierNames[] = $supplier["supplier_name"];
    $supplierCounts[] = (int)$supplier["item_count"];
  }
}
$supplierColors = array("#007bff", "#28a745", "#ffc107", "#dc3545", "#17a2b8", "#6610f2", "#fd7e14", "#20c997");
$barColors = array();
foreach ($supplierNames as $index => $supplierName) {
  $barColors[] = $supplierColors[$index % count($supplierColors)];
}

$attentionSql = "SELECT item_no, item_name, qty_on_hand
  FROM inventory
  WHERE qty_on_hand <= 0 OR (qty_on_hand > 0 AND qty_on_hand <= COALESCE(reorder_pt, 0))
  ORDER BY CASE WHEN qty_on_hand <= 0 THEN 0 ELSE 1 END, qty_on_hand ASC, item_no ASC";
$attentionResult = mysqli_query($conn, $attentionSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inventory Dashboard</title>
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
            <div class="col-sm-6"><h1>Inventory Dashboard</h1></div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="dashboard.php">Inventory</a></li>
                <li class="breadcrumb-item active">Dashboard</li>
              </ol>
            </div>
          </div>
        </div>
      </section>

      <section class="content">
        <div class="container-fluid">
          <div class="row">
            <div class="col-md-3 col-sm-6 col-12">
              <div class="info-box">
                <span class="info-box-icon bg-info"><i class="fas fa-boxes"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Total item</span>
                  <span class="info-box-number"><?php echo number_format($totalItems); ?></span>
                </div>
              </div>
            </div>
            <div class="col-md-3 col-sm-6 col-12">
              <div class="info-box">
                <span class="info-box-icon bg-success"><i class="fas fa-coins"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Stock value</span>
                  <span class="info-box-number"><?php echo number_format((float)$summary["stock_value"], 2); ?></span>
                </div>
              </div>
            </div>
            <div class="col-md-3 col-sm-6 col-12">
              <div class="info-box">
                <span class="info-box-icon bg-warning"><i class="fas fa-exclamation-triangle"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Low stock</span>
                  <span class="info-box-number"><?php echo number_format($lowStock); ?></span>
                </div>
              </div>
            </div>
            <div class="col-md-3 col-sm-6 col-12">
              <div class="info-box">
                <span class="info-box-icon bg-danger"><i class="fas fa-times-circle"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Out of Stock</span>
                  <span class="info-box-number"><?php echo number_format($outOfStock); ?></span>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-5">
              <div class="card">
                <div class="card-header"><h3 class="card-title">Inventory stock status</h3></div>
                <div class="card-body">
                  <div class="chart"><canvas id="stockPieChart" style="min-height: 260px; height: 260px; max-height: 260px; max-width: 100%;"></canvas></div>
                </div>
              </div>
            </div>
            <div class="col-md-7">
              <div class="card">
                <div class="card-header"><h3 class="card-title">Items by supplier</h3></div>
                <div class="card-body">
                  <div class="chart"><canvas id="supplierBarChart" style="min-height: 260px; height: 260px; max-height: 260px; max-width: 100%;"></canvas></div>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header"><h3 class="card-title">Low stock and out of stock items</h3></div>
                <div class="card-body">
                  <table id="example2" class="table table-bordered table-hover">
                    <thead><tr><th>item_no</th><th>item_name</th><th>qty_on_hand</th></tr></thead>
                    <tbody>
                      <?php if ($attentionResult) { while ($item = mysqli_fetch_assoc($attentionResult)) { ?>
                        <tr>
                          <td><?php echo htmlspecialchars($item["item_no"], ENT_QUOTES, "UTF-8"); ?></td>
                          <td><?php echo htmlspecialchars($item["item_name"], ENT_QUOTES, "UTF-8"); ?></td>
                          <td><?php echo htmlspecialchars($item["qty_on_hand"], ENT_QUOTES, "UTF-8"); ?></td>
                        </tr>
                      <?php } } ?>
                    </tbody>
                  </table>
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
    $(function () {
      new Chart($('#stockPieChart').get(0).getContext('2d'), {
        type: 'pie',
        data: {
          labels: ['Total item (normal stock)', 'Low stock', 'Out of Stock'],
          datasets: [{
            data: <?php echo json_encode(array($normalStock, $lowStock, $outOfStock)); ?>,
            backgroundColor: ['#17a2b8', '#ffc107', '#dc3545']
          }]
        },
        options: { responsive: true, maintainAspectRatio: false }
      });

      new Chart($('#supplierBarChart').get(0).getContext('2d'), {
        type: 'bar',
        data: {
          labels: <?php echo json_encode($supplierNames, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          datasets: [{
            label: 'Number of items',
            data: <?php echo json_encode($supplierCounts); ?>,
            backgroundColor: <?php echo json_encode($barColors); ?>
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          legend: { display: false },
          scales: { yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }] }
        }
      });
    });
  </script>
</body>
</html>
