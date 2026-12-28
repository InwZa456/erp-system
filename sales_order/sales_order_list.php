<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$rows = db_all(
    "SELECT so.sales_order_id, so.sales_order_no, so.order_date, so.grand_total, so.status,
            c.cust_name, q.quotation_no,
            (SELECT d.status FROM delivery_orders d WHERE d.sales_order_id = so.sales_order_id AND d.status <> 'cancelled'
              ORDER BY d.do_id DESC LIMIT 1) AS do_status
       FROM sales_orders so
       JOIN customer c ON c.cust_no = so.cust_no
       LEFT JOIN quotations q ON q.quotation_id = so.quotation_id
      ORDER BY so.sales_order_id DESC"
);

$pageTitle = 'Sale Order List';
$pageH1    = 'Sale Order List';
$crumbs    = ['Sale Orders' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <a class="btn btn-outline-primary" href="../quotation/quotation_list.php"><i class="fas fa-file-invoice mr-1"></i>ไปที่ใบเสนอราคา</a>
    </div>
    <div class="doc-status"><h3 class="card-title mb-0">ใบสั่งขายทั้งหมด</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr><th>เลขที่</th><th>ใบเสนอราคา</th><th>ลูกค้า</th><th>วันที่</th><th class="num">ยอดรวมสุทธิ</th><th>สถานะ</th><th>ใบส่งของ</th><th style="width:70px"></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) : ?>
        <tr>
          <td><a href="sales_order_view.php?id=<?php echo (int)$r['sales_order_id']; ?>"><?php echo h($r['sales_order_no']); ?></a></td>
          <td><?php echo h($r['quotation_no']); ?></td>
          <td><?php echo h($r['cust_name']); ?></td>
          <td><?php echo h($r['order_date']); ?></td>
          <td class="num"><?php echo money($r['grand_total']); ?></td>
          <td><?php echo status_badge('SO', $r['status']); ?></td>
          <td><?php echo $r['do_status'] ? status_badge('DO', $r['do_status']) : '<span class="text-muted">-</span>'; ?></td>
          <td><a class="btn btn-sm btn-info" href="sales_order_view.php?id=<?php echo (int)$r['sales_order_id']; ?>"><i class="fas fa-eye"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
