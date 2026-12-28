<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';
requireRole('warehouse', 'admin');

$rows = db_all(
    "SELECT a.*, i.item_name, u.username
       FROM stock_adjustments a
       JOIN inventory i ON i.item_no = a.item_no
       LEFT JOIN users u ON u.user_id = a.created_by
      ORDER BY a.adj_id DESC"
);

$pageTitle = 'Stock Adjustment';
$pageH1    = 'Stock Adjustment';
$crumbs    = ['Stock' => 'stock_list.php', 'Adjustment' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-warning card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <a class="btn btn-warning" href="adjust_form.php"><i class="fas fa-plus mr-1"></i>New Adjustment</a>
    </div>
    <div class="doc-status"><h3 class="card-title mb-0">ประวัติการปรับยอดสต็อก (ตรวจนับ / ของเสีย / สูญหาย)</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr><th>เลขที่</th><th>วันที่</th><th>สินค้า</th><th class="num">ก่อนปรับ</th><th class="num">หลังปรับ</th><th class="num">ผลต่าง</th><th>สาเหตุ</th><th>หมายเหตุ</th><th>ผู้ทำรายการ</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) : $d = (float)$r['qty_diff']; ?>
        <tr>
          <td><?php echo h($r['adj_no']); ?></td>
          <td><?php echo h($r['created_at']); ?></td>
          <td><a href="stock_moves.php?item_no=<?php echo urlencode($r['item_no']); ?>"><?php echo h($r['item_no'] . ' - ' . $r['item_name']); ?></a></td>
          <td class="num"><?php echo qty_fmt($r['qty_before']); ?></td>
          <td class="num"><?php echo qty_fmt($r['qty_after']); ?></td>
          <td class="num <?php echo $d >= 0 ? 'text-success' : 'text-danger'; ?>"><strong><?php echo ($d >= 0 ? '+' : '-') . qty_fmt(abs($d)); ?></strong></td>
          <td><?php echo h($r['reason']); ?></td>
          <td><?php echo h($r['remark']); ?></td>
          <td><?php echo h($r['username']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
