<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$rows = db_all(
    "SELECT i.item_no, i.item_name, i.location, i.qty_on_hand, i.reorder_pt, COALESCE(r.reserved,0) AS reserved
       FROM inventory i
       LEFT JOIN (SELECT it.item_no, SUM(it.qty_reserved) AS reserved
                    FROM delivery_order_items it
                    JOIN delivery_orders d ON d.do_id = it.do_id
                   WHERE d.status IN ('waiting','ready')
                   GROUP BY it.item_no) r ON r.item_no = i.item_no
      ORDER BY i.item_no"
);

$pageTitle = 'Stock';
$pageH1    = 'Stock';
$crumbs    = ['Stock' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <a class="btn btn-outline-primary" href="stock_moves.php"><i class="fas fa-history mr-1"></i>Stock History</a>
      <?php if (has_role('warehouse', 'admin')) : ?>
        <a class="btn btn-outline-warning" href="adjust_form.php"><i class="fas fa-sliders-h mr-1"></i>Stock Adjustment</a>
      <?php endif; ?>
    </div>
    <div class="doc-status"><h3 class="card-title mb-0">สต็อกสินค้า (พร้อมใช้ = คงคลัง − จองแล้ว)</h3></div>
  </div>
  <div class="card-body">
    <table id="example2" class="table table-bordered table-hover erp-table">
      <thead>
        <tr><th>รหัส</th><th>สินค้า</th><th>ที่เก็บ</th><th class="num">คงคลัง</th><th class="num">จองแล้ว</th><th class="num">พร้อมใช้</th><th class="num">จุดสั่งซื้อ</th><th>สถานะ</th><th style="width:90px"></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r) :
          $avail = (float)$r['qty_on_hand'] - (float)$r['reserved'];
      ?>
        <tr>
          <td><?php echo h($r['item_no']); ?></td>
          <td><?php echo h($r['item_name']); ?></td>
          <td><?php echo h($r['location']); ?></td>
          <td class="num"><?php echo qty_fmt($r['qty_on_hand']); ?></td>
          <td class="num"><?php echo qty_fmt($r['reserved']); ?></td>
          <td class="num <?php echo $avail <= 0 ? 'stock-short' : ''; ?>"><?php echo qty_fmt($avail); ?></td>
          <td class="num"><?php echo qty_fmt($r['reorder_pt']); ?></td>
          <td><?php
            if ((float)$r['qty_on_hand'] <= 0) { echo '<span class="badge badge-danger">หมด</span>'; }
            elseif ((float)$r['qty_on_hand'] <= (float)$r['reorder_pt']) { echo '<span class="badge badge-warning">ใกล้หมด</span>'; }
            else { echo '<span class="badge badge-success">ปกติ</span>'; }
          ?></td>
          <td><a class="btn btn-sm btn-info" href="stock_moves.php?item_no=<?php echo urlencode($r['item_no']); ?>"><i class="fas fa-history"></i> ประวัติ</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
