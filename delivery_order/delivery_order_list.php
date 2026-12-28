<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$rows = db_all(
    "SELECT d.do_id, d.do_no, d.status, d.delivery_date, d.created_at, so.sales_order_no, c.cust_name,
            (SELECT COUNT(*) FROM delivery_order_items i WHERE i.do_id = d.do_id AND i.qty_reserved < i.qty_ordered) AS short_items,
            (SELECT COUNT(*) FROM delivery_order_items i WHERE i.do_id = d.do_id) AS total_items
       FROM delivery_orders d
       JOIN sales_orders so ON so.sales_order_id = d.sales_order_id
       JOIN customer c ON c.cust_no = so.cust_no
      ORDER BY d.do_id DESC"
);

$pageTitle = 'Delivery Order List';
$pageH1    = 'Delivery Order List';
$crumbs    = ['Delivery Orders' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions"></div>
    <div class="doc-status"><h3 class="card-title mb-0">ใบส่งของทั้งหมด</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr><th>เลขที่</th><th>ใบสั่งขาย</th><th>ลูกค้า</th><th>สร้างเมื่อ</th><th>รายการที่ยังขาด</th><th>วันที่ส่ง</th><th>สถานะ</th><th style="width:70px"></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) : ?>
        <tr>
          <td><a href="delivery_order_view.php?id=<?php echo (int)$r['do_id']; ?>"><?php echo h($r['do_no']); ?></a></td>
          <td><?php echo h($r['sales_order_no']); ?></td>
          <td><?php echo h($r['cust_name']); ?></td>
          <td><?php echo h($r['created_at']); ?></td>
          <td><?php echo in_array($r['status'], ['waiting', 'ready'], true) ? (int)$r['short_items'] . ' / ' . (int)$r['total_items'] : '-'; ?></td>
          <td><?php echo h($r['delivery_date']) ?: '-'; ?></td>
          <td><?php echo status_badge('DO', $r['status']); ?></td>
          <td><a class="btn btn-sm btn-info" href="delivery_order_view.php?id=<?php echo (int)$r['do_id']; ?>"><i class="fas fa-eye"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
