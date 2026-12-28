<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$rows = db_all(
    "SELECT r.return_id, r.return_no, r.return_date, r.reason, r.grand_total, r.status,
            d.do_no, so.sales_order_no, c.cust_name
       FROM sales_returns r
       JOIN delivery_orders d ON d.do_id = r.do_id
       JOIN sales_orders so ON so.sales_order_id = r.sales_order_id
       JOIN customer c ON c.cust_no = r.cust_no
      ORDER BY r.return_id DESC"
);

$pageTitle = 'Sales Return List';
$pageH1    = 'Sales Return List';
$crumbs    = ['Sales Returns' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-warning card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <?php if (has_role('sales', 'admin')) : ?>
        <a class="btn btn-warning" href="sales_return_form.php"><i class="fas fa-plus mr-1"></i>New Return</a>
      <?php endif; ?>
    </div>
    <div class="doc-status"><h3 class="card-title mb-0">ใบรับคืนสินค้าทั้งหมด</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr><th>เลขที่</th><th>ใบส่งของ</th><th>ใบสั่งขาย</th><th>ลูกค้า</th><th>วันที่คืน</th><th>สาเหตุ</th><th class="num">ยอดเครดิตคืน</th><th>สถานะ</th><th style="width:70px"></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) : ?>
        <tr>
          <td><a href="sales_return_view.php?id=<?php echo (int)$r['return_id']; ?>"><?php echo h($r['return_no']); ?></a></td>
          <td><?php echo h($r['do_no']); ?></td>
          <td><?php echo h($r['sales_order_no']); ?></td>
          <td><?php echo h($r['cust_name']); ?></td>
          <td><?php echo h($r['return_date']); ?></td>
          <td><?php echo h($r['reason']); ?></td>
          <td class="num"><?php echo money($r['grand_total']); ?></td>
          <td><?php echo status_badge('RT', $r['status']); ?></td>
          <td><a class="btn btn-sm btn-info" href="sales_return_view.php?id=<?php echo (int)$r['return_id']; ?>"><i class="fas fa-eye"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
