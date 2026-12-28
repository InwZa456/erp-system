<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$id = (int)($_GET['id'] ?? 0);
$so = db_row(
    "SELECT so.*, c.cust_name, q.quotation_no, u.username AS sales_name
       FROM sales_orders so
       JOIN customer c ON c.cust_no = so.cust_no
       LEFT JOIN quotations q ON q.quotation_id = so.quotation_id
       LEFT JOIN users u ON u.user_id = so.sales_user_id
      WHERE so.sales_order_id = ?",
    'i',
    [$id]
);
if (!$so) {
    flash_set('danger', 'ไม่พบใบสั่งขาย');
    redirect('sales_order_list.php');
}
$items = db_all("SELECT * FROM sales_order_items WHERE sales_order_id=? ORDER BY sort_order, sales_order_item_id", 'i', [$id]);
$do = db_row("SELECT * FROM delivery_orders WHERE sales_order_id=? AND status<>'cancelled' ORDER BY do_id DESC LIMIT 1", 'i', [$id]);

/* ---------- ตรวจสต็อกรายสินค้า (รวมจำนวนของสินค้าเดียวกันหลายบรรทัดก่อนเช็ค) ---------- */
$stockRows = [];
$stockMode = null; // 'preview' = ยังไม่จอง, 'reserved' = มีใบส่งของแล้ว
if ($do) {
    $stockMode = 'reserved';
    $stockRows = db_all(
        "SELECT item_no, item_name, qty_ordered AS need, qty_reserved AS reserved
           FROM delivery_order_items WHERE do_id=? ORDER BY item_no",
        'i',
        [(int)$do['do_id']]
    );
} elseif ($so['status'] === 'confirmed') {
    $stockMode = 'preview';
    $agg = db_all(
        "SELECT item_no, MAX(item_name) AS item_name, SUM(quantity) AS need
           FROM sales_order_items WHERE sales_order_id=? GROUP BY item_no ORDER BY item_no",
        'i',
        [$id]
    );
    foreach ($agg as $a) {
        $onHand = (float)db_val("SELECT qty_on_hand FROM inventory WHERE item_no=?", 's', [$a['item_no']]);
        $res = stock_reserved($a['item_no']);
        $a['on_hand']   = $onHand;
        $a['reserved_other'] = $res;
        $a['available'] = max(0, $onHand - $res);
        $stockRows[] = $a;
    }
}
$allEnough = true;
foreach ($stockRows as $r) {
    $short = $stockMode === 'reserved'
        ? (float)$r['need'] - (float)$r['reserved']
        : (float)$r['need'] - (float)$r['available'];
    if ($short > 0) {
        $allEnough = false;
    }
}

$pos = $do ? db_all("SELECT po_id, po_no, status FROM purchase_orders WHERE do_id=? ORDER BY po_id", 'i', [(int)$do['do_id']]) : [];

/* ---------- ปุ่ม ---------- */
$buttons = [];
if ($so['status'] === 'confirmed' && !$do) {
    $buttons[] = ['type' => 'post', 'action' => 'sales_order_action.php', 'fields' => ['id' => $id, 'action' => 'check_stock'],
                  'label' => 'Check Stock', 'class' => 'btn-primary', 'icon' => 'fas fa-clipboard-check',
                  'confirm' => 'ตรวจสต็อกและจองสินค้า แล้วสร้างใบส่งของ?'];
}
if ($do && can_access('delivery_order')) {
    $buttons[] = ['type' => 'link', 'href' => '../delivery_order/delivery_order_view.php?id=' . (int)$do['do_id'],
                  'label' => 'Go Delivery Order (' . $do['do_no'] . ')', 'class' => 'btn-info', 'icon' => 'fas fa-arrow-right'];
}
if (in_array($so['status'], ['confirmed', 'processing'], true)) {
    $buttons[] = ['type' => 'post', 'action' => 'sales_order_action.php', 'fields' => ['id' => $id, 'action' => 'cancel'],
                  'label' => 'Cancel Sales Order', 'class' => 'btn-outline-danger', 'icon' => 'fas fa-ban',
                  'confirm' => 'ยกเลิกใบสั่งขายนี้? ของที่จองไว้จะถูกปล่อยคืน'];
}

if ($so['status'] === 'completed' && $do && has_role('sales', 'admin')) {
    $buttons[] = ['type' => 'link', 'href' => '../sales_return/sales_return_form.php?do_id=' . (int)$do['do_id'],
                  'label' => 'Return Goods', 'class' => 'btn-outline-warning', 'icon' => 'fas fa-undo-alt'];
}
$buttons[] = ['type' => 'link', 'href' => 'sales_order_pdf.php?id=' . $id, 'label' => 'PDF', 'class' => 'btn-outline-secondary', 'icon' => 'fas fa-file-pdf', 'target' => '_blank'];

$pageTitle = 'Sale Order ' . $so['sales_order_no'];
$pageH1    = 'Sale Order';
$crumbs    = ['Sale Orders' => 'sales_order_list.php', $so['sales_order_no'] => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <?php echo doc_toolbar('SO', $so['status'], $buttons); ?>
  <div class="card-body">
    <h3 class="doc-title"><?php echo h($so['sales_order_no']); ?></h3>
    <div class="row mt-3">
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">ลูกค้า</dt><dd class="col-sm-8"><?php echo h($so['cust_no'] . ' - ' . $so['cust_name']); ?></dd>
          <dt class="col-sm-4">ใบเสนอราคา</dt>
          <dd class="col-sm-8">
            <?php if ($so['quotation_id'] && can_access('quotation')) : ?>
              <a href="../quotation/quotation_view.php?id=<?php echo (int)$so['quotation_id']; ?>"><?php echo h($so['quotation_no']); ?></a>
            <?php else : echo h($so['quotation_no']) ?: '-'; endif; ?>
          </dd>
          <dt class="col-sm-4">พนักงานขาย</dt><dd class="col-sm-8"><?php echo h($so['sales_name']); ?></dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">วันที่สั่งซื้อ</dt><dd class="col-sm-8"><?php echo h($so['order_date']); ?></dd>
          <dt class="col-sm-4">วันที่ส่งของ</dt><dd class="col-sm-8"><?php echo h($so['delivery_date']) ?: '-'; ?></dd>
          <dt class="col-sm-4">เครดิต / ชำระเงิน</dt><dd class="col-sm-8"><?php echo (int)$so['credit_days']; ?> วัน / <?php echo h($so['payment_terms']) ?: '-'; ?></dd>
        </dl>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered erp-table">
        <thead>
          <tr><th style="width:50px">#</th><th>สินค้า</th><th class="num">จำนวน</th><th class="num">ราคา/หน่วย</th><th class="num">ส่วนลด</th><th class="num">รวม</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $i => $it) : ?>
          <tr>
            <td><?php echo $i + 1; ?></td>
            <td><?php echo h($it['item_no'] . ' - ' . $it['item_name']); ?></td>
            <td class="num"><?php echo qty_fmt($it['quantity']); ?></td>
            <td class="num"><?php echo money($it['unit_price']); ?></td>
            <td class="num"><?php echo money($it['discount_amount']); ?></td>
            <td class="num"><?php echo money($it['line_total']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php echo doc_totals_table($so); ?>
  </div>
</div>

<?php if ($stockMode) : ?>
<div class="card card-outline <?php echo $allEnough ? 'card-success' : 'card-warning'; ?>">
  <div class="card-header">
    <h3 class="card-title">
      <i class="fas fa-boxes mr-1"></i>
      <?php echo $stockMode === 'reserved' ? 'ผลการจองสต็อก (ใบส่งของ ' . h($do['do_no']) . ')' : 'ตรวจสต็อก (ยังไม่ได้จอง — กด Check Stock เพื่อจอง)'; ?>
    </h3>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-sm erp-table">
        <thead>
          <?php if ($stockMode === 'reserved') : ?>
            <tr><th>สินค้า</th><th class="num">ต้องการ (รวม)</th><th class="num">จองให้ใบนี้แล้ว</th><th class="num">ขาด</th><th>สถานะ</th></tr>
          <?php else : ?>
            <tr><th>สินค้า</th><th class="num">ต้องการ (รวม)</th><th class="num">คงคลัง</th><th class="num">ถูกจองโดยใบอื่น</th><th class="num">พร้อมใช้</th><th>สถานะ</th></tr>
          <?php endif; ?>
        </thead>
        <tbody>
        <?php foreach ($stockRows as $r) :
            $short = $stockMode === 'reserved' ? (float)$r['need'] - (float)$r['reserved'] : (float)$r['need'] - (float)$r['available'];
            $short = max(0, $short);
        ?>
          <tr>
            <td><?php echo h($r['item_no'] . ' - ' . $r['item_name']); ?></td>
            <td class="num"><?php echo qty_fmt($r['need']); ?></td>
            <?php if ($stockMode === 'reserved') : ?>
              <td class="num"><?php echo qty_fmt($r['reserved']); ?></td>
              <td class="num"><?php echo qty_fmt($short); ?></td>
            <?php else : ?>
              <td class="num"><?php echo qty_fmt($r['on_hand']); ?></td>
              <td class="num"><?php echo qty_fmt($r['reserved_other']); ?></td>
              <td class="num"><?php echo qty_fmt($r['available']); ?></td>
            <?php endif; ?>
            <td><?php echo $short > 0
                ? '<span class="stock-short"><i class="fas fa-times-circle"></i> ขาด ' . qty_fmt($short) . ' ชิ้น</span>'
                : '<span class="stock-ok"><i class="fas fa-check-circle"></i> พอ</span>'; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($do) : ?>
      <p class="mb-0">ใบส่งของ: <strong><?php echo h($do['do_no']); ?></strong> <?php echo status_badge('DO', $do['status']); ?>
        <?php if ($do['status'] === 'waiting') : ?><span class="text-muted ml-2">— ของไม่พอ ระบบจะไม่ให้ส่งสินค้าจนกว่าจะจองครบ</span><?php endif; ?></p>
      <?php if ($pos) : ?>
        <p class="mt-2 mb-0">ใบสั่งซื้อที่เกี่ยวข้อง:
          <?php foreach ($pos as $p) : ?>
            <?php if (can_access('purchase_order')) : ?>
              <a href="../purchase_order/purchase_order_view.php?id=<?php echo (int)$p['po_id']; ?>"><?php echo h($p['po_no']); ?></a>
            <?php else : echo h($p['po_no']); endif; ?>
            <?php echo status_badge('PO', $p['status']); ?>&nbsp;
          <?php endforeach; ?>
        </p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php $returns = db_all("SELECT return_id, return_no, status, grand_total, return_date FROM sales_returns WHERE sales_order_id=? ORDER BY return_id", 'i', [$id]); ?>
<?php if ($returns) : ?>
<div class="card card-outline card-warning">
  <div class="card-header"><h3 class="card-title"><i class="fas fa-undo-alt mr-1"></i>ใบรับคืนสินค้าของใบสั่งขายนี้</h3></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0 erp-table">
      <thead><tr><th>เลขที่</th><th>วันที่</th><th class="num">ยอดเครดิตคืน</th><th>สถานะ</th></tr></thead>
      <tbody>
      <?php foreach ($returns as $rt) : ?>
        <tr>
          <td><a href="../sales_return/sales_return_view.php?id=<?php echo (int)$rt['return_id']; ?>"><?php echo h($rt['return_no']); ?></a></td>
          <td><?php echo h($rt['return_date']); ?></td>
          <td class="num"><?php echo money($rt['grand_total']); ?></td>
          <td><?php echo status_badge('RT', $rt['status']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
