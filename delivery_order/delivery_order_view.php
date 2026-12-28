<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$id = (int)($_GET['id'] ?? 0);
$do = db_row(
    "SELECT d.*, so.sales_order_no, so.cust_no, c.cust_name, vu.username AS validated_name
       FROM delivery_orders d
       JOIN sales_orders so ON so.sales_order_id = d.sales_order_id
       JOIN customer c ON c.cust_no = so.cust_no
       LEFT JOIN users vu ON vu.user_id = d.validated_by
      WHERE d.do_id = ?",
    'i',
    [$id]
);
if (!$do) {
    flash_set('danger', 'ไม่พบใบส่งของ');
    redirect('delivery_order_list.php');
}
$items = db_all(
    "SELECT i.*, inv.qty_on_hand FROM delivery_order_items i JOIN inventory inv ON inv.item_no = i.item_no
      WHERE i.do_id = ? ORDER BY i.item_no",
    'i',
    [$id]
);
$active = in_array($do['status'], ['waiting', 'ready'], true);
foreach ($items as $k => $it) {
    $items[$k]['reserved_all'] = stock_reserved($it['item_no']);
}
$needs = $active ? do_po_needs($id) : [];
$pos = db_all(
    "SELECT po.po_id, po.po_no, po.status, po.grand_total, s.sup_company AS sup_name
       FROM purchase_orders po LEFT JOIN suppliers s ON s.sup_no = po.sup_no
      WHERE po.do_id = ? ORDER BY po.po_id",
    'i',
    [$id]
);

/* ---------- ปุ่ม ---------- */
$buttons = [];
if ($do['status'] === 'ready') {
    $buttons[] = ['type' => 'post', 'action' => 'delivery_order_action.php', 'fields' => ['id' => $id, 'action' => 'confirm_delivery'],
                  'label' => 'Confirm Delivery', 'class' => 'btn-success', 'icon' => 'fas fa-truck-loading',
                  'confirm' => 'ยืนยันการส่งสินค้า? สต็อกจะถูกตัดทันที'];
} elseif ($do['status'] === 'waiting') {
    $buttons[] = ['type' => 'disabled', 'label' => 'Confirm Delivery', 'class' => 'btn-success', 'icon' => 'fas fa-truck-loading',
                  'title' => 'สินค้าไม่พอ ส่งสินค้าไม่ได้ — ต้องรับของเข้าให้ครบก่อน'];
    $buttons[] = ['type' => 'post', 'action' => 'delivery_order_action.php', 'fields' => ['id' => $id, 'action' => 'recheck'],
                  'label' => 'Recheck Stock', 'class' => 'btn-outline-primary', 'icon' => 'fas fa-sync'];
    if ($needs && has_role('warehouse', 'admin')) {
        $buttons[] = ['type' => 'post', 'action' => '../purchase_order/purchase_order_create.php', 'fields' => ['do_id' => $id],
                      'label' => 'Create Purchase Order', 'class' => 'btn-warning', 'icon' => 'fas fa-file-signature',
                      'confirm' => 'เปิดใบสั่งซื้อสำหรับของที่ขาด (แยกใบตามผู้จำหน่าย)?'];
    } else {
        $buttons[] = ['type' => 'disabled', 'label' => 'Create Purchase Order', 'class' => 'btn-warning', 'icon' => 'fas fa-file-signature',
                      'title' => $needs ? 'เฉพาะฝ่ายคลังเปิดใบสั่งซื้อได้' : 'มีใบสั่งซื้อครอบคลุมของที่ขาดแล้ว'];
    }
}

$buttons[] = ['type' => 'link', 'href' => 'delivery_order_pdf.php?id=' . $id, 'label' => 'PDF', 'class' => 'btn-outline-secondary', 'icon' => 'fas fa-file-pdf', 'target' => '_blank'];

$pageTitle = 'Delivery Order ' . $do['do_no'];
$pageH1    = 'Delivery Order';
$crumbs    = ['Delivery Orders' => 'delivery_order_list.php', $do['do_no'] => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <?php echo doc_toolbar('DO', $do['status'], $buttons); ?>
  <div class="card-body">
    <h3 class="doc-title"><?php echo h($do['do_no']); ?></h3>
    <div class="row mt-3">
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">ใบสั่งขาย</dt><dd class="col-sm-8"><?php echo h($do['sales_order_no']); ?></dd>
          <dt class="col-sm-4">ลูกค้า</dt><dd class="col-sm-8"><?php echo h($do['cust_no'] . ' - ' . $do['cust_name']); ?></dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">สร้างเมื่อ</dt><dd class="col-sm-8"><?php echo h($do['created_at']); ?></dd>
          <dt class="col-sm-4">วันที่ส่ง</dt><dd class="col-sm-8"><?php echo h($do['delivery_date']) ?: '-'; ?><?php echo $do['validated_name'] ? ' (โดย ' . h($do['validated_name']) . ')' : ''; ?></dd>
        </dl>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered erp-table">
        <thead>
          <tr><th>สินค้า</th><th class="num">สั่ง</th><th class="num">จองแล้ว</th><th class="num">ขาด</th><th class="num">ส่งแล้ว</th>
              <?php if ($active) : ?><th class="num">คงคลัง</th><th class="num">จองรวมทุกใบ</th><?php endif; ?><th>สถานะ</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it) :
            $short = max(0, (float)$it['qty_ordered'] - (float)$it['qty_reserved']);
        ?>
          <tr>
            <td><?php echo h($it['item_no'] . ' - ' . $it['item_name']); ?></td>
            <td class="num"><?php echo qty_fmt($it['qty_ordered']); ?></td>
            <td class="num"><?php echo qty_fmt($it['qty_reserved']); ?></td>
            <td class="num"><?php echo $do['status'] === 'done' ? '0' : qty_fmt($short); ?></td>
            <td class="num"><?php echo qty_fmt($it['qty_delivered']); ?></td>
            <?php if ($active) : ?>
              <td class="num"><?php echo qty_fmt($it['qty_on_hand']); ?></td>
              <td class="num"><?php echo qty_fmt($it['reserved_all']); ?></td>
            <?php endif; ?>
            <td><?php
              if ($do['status'] === 'done') { echo '<span class="stock-ok"><i class="fas fa-check-circle"></i> ส่งแล้ว</span>'; }
              elseif ($do['status'] === 'cancelled') { echo '<span class="text-muted">ยกเลิก</span>'; }
              elseif ($short > 0) { echo '<span class="stock-short"><i class="fas fa-times-circle"></i> ขาด ' . qty_fmt($short) . ' ชิ้น</span>'; }
              else { echo '<span class="stock-ok"><i class="fas fa-check-circle"></i> จองครบ</span>'; }
            ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($do['status'] === 'waiting') : ?>
      <div class="alert alert-warning mb-0"><i class="fas fa-exclamation-triangle mr-1"></i>
        สินค้าไม่พอ ระบบไม่ยอมให้ส่งสินค้า — เปิดใบสั่งซื้อเพื่อรับของเข้า เมื่อรับของครบ ใบส่งของจะเปลี่ยนเป็น <strong>Ready</strong> เอง</div>
    <?php endif; ?>
  </div>
</div>

<?php if ($pos) : ?>
<div class="card card-outline card-info">
  <div class="card-header"><h3 class="card-title"><i class="fas fa-file-signature mr-1"></i>ใบสั่งซื้อที่เกี่ยวข้อง</h3></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0 erp-table">
      <thead><tr><th>เลขที่</th><th>ผู้จำหน่าย</th><th class="num">ยอดรวมสุทธิ</th><th>สถานะ</th></tr></thead>
      <tbody>
      <?php foreach ($pos as $p) : ?>
        <tr>
          <td><a href="../purchase_order/purchase_order_view.php?id=<?php echo (int)$p['po_id']; ?>"><?php echo h($p['po_no']); ?></a></td>
          <td><?php echo h($p['sup_name']); ?></td>
          <td class="num"><?php echo money($p['grand_total']); ?></td>
          <td><?php echo status_badge('PO', $p['status']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
