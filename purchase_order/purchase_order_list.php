<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$rows = db_all(
    "SELECT po.po_id, po.po_no, po.order_date, po.expected_date, po.grand_total, po.status,
            s.sup_company AS sup_name, d.do_no
       FROM purchase_orders po
       LEFT JOIN suppliers s ON s.sup_no = po.sup_no
       LEFT JOIN delivery_orders d ON d.do_id = po.do_id
      ORDER BY po.po_id DESC"
);

$pageTitle = 'Purchase Order List';
$pageH1    = 'Purchase Order List';
$crumbs    = ['Purchase Orders' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <?php if (can_access('delivery_order')) : ?>
        <a class="btn btn-outline-primary" href="../delivery_order/delivery_order_list.php"><i class="fas fa-dolly mr-1"></i>ไปที่ใบส่งของ</a>
      <?php endif; ?>
    </div>
    <div class="doc-status"><h3 class="card-title mb-0">ใบสั่งซื้อทั้งหมด</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr><th>เลขที่</th><th>ใบส่งของอ้างอิง</th><th>ผู้จำหน่าย</th><th>วันที่สั่ง</th><th>กำหนดรับ</th><th class="num">ยอดรวมสุทธิ</th><th>สถานะ</th><th style="width:70px"></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) : ?>
        <tr>
          <td><a href="purchase_order_view.php?id=<?php echo (int)$r['po_id']; ?>"><?php echo h($r['po_no']); ?></a></td>
          <td><?php echo h($r['do_no']) ?: '-'; ?></td>
          <td><?php echo h($r['sup_name']); ?></td>
          <td><?php echo h($r['order_date']); ?></td>
          <td><?php echo h($r['expected_date']) ?: '-'; ?></td>
          <td class="num"><?php echo money($r['grand_total']); ?></td>
          <td><?php echo status_badge('PO', $r['status']); ?></td>
          <td><a class="btn btn-sm btn-info" href="purchase_order_view.php?id=<?php echo (int)$r['po_id']; ?>"><i class="fas fa-eye"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
