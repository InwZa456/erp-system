<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

expire_quotations();

$rows = db_all(
    "SELECT q.quotation_id, q.quotation_no, q.quotation_date, q.valid_until, q.grand_total, q.status,
            c.cust_name, u.username AS sales_name, so.status AS so_status
       FROM quotations q
       JOIN customer c ON c.cust_no = q.cust_no
       LEFT JOIN users u ON u.user_id = q.sales_user_id
       LEFT JOIN sales_orders so ON so.sales_order_id = q.converted_so_id
      ORDER BY q.quotation_id DESC"
);

$pageTitle = 'Quotation List';
$pageH1    = 'Quotation List';
$crumbs    = ['Quotation' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <a class="btn btn-primary" href="quotation_form.php"><i class="fas fa-plus mr-1"></i>New Quotation</a>
    </div>
    <div class="doc-status"><h3 class="card-title mb-0">ใบเสนอราคาทั้งหมด</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr>
          <th>เลขที่</th><th>ลูกค้า</th><th>วันที่</th><th>ใช้ได้ถึง</th>
          <th class="num">ยอดรวมสุทธิ</th><th>พนักงานขาย</th><th>สถานะ</th><th style="width:70px"></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) :
          $st = ($r['status'] === 'accepted' && $r['so_status'] === 'completed') ? 'done' : $r['status'];
      ?>
        <tr>
          <td><a href="quotation_view.php?id=<?php echo (int)$r['quotation_id']; ?>"><?php echo h($r['quotation_no']); ?></a></td>
          <td><?php echo h($r['cust_name']); ?></td>
          <td><?php echo h($r['quotation_date']); ?></td>
          <td><?php echo h($r['valid_until']); ?></td>
          <td class="num"><?php echo money($r['grand_total']); ?></td>
          <td><?php echo h($r['sales_name']); ?></td>
          <td><?php echo status_badge('QT', $st); ?></td>
          <td><a class="btn btn-sm btn-info" href="quotation_view.php?id=<?php echo (int)$r['quotation_id']; ?>"><i class="fas fa-eye"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
