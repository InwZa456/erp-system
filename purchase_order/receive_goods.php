<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

requireRole('warehouse', 'admin');

$id = (int)($_GET['id'] ?? 0);
$po = db_row("SELECT po.*, s.sup_company AS sup_name FROM purchase_orders po LEFT JOIN suppliers s ON s.sup_no = po.sup_no WHERE po.po_id=?", 'i', [$id]);
if (!$po) {
    flash_set('danger', 'ไม่พบใบสั่งซื้อ');
    redirect('purchase_order_list.php');
}
if (!in_array($po['status'], ['approved', 'partial'], true)) {
    flash_set('warning', 'รับของไม่ได้ — ใบสั่งซื้อต้องอยู่ในสถานะ Approved หรือ Partially Received (สถานะตอนนี้: ' . $po['status'] . ')');
    redirect('purchase_order_view.php?id=' . $id);
}
$items = db_all("SELECT * FROM purchase_order_items WHERE po_id=? ORDER BY po_item_id", 'i', [$id]);

$buttons = [
    ['type' => 'submit', 'form' => 'grnForm', 'label' => 'Confirm Receipt', 'class' => 'btn-primary', 'icon' => 'fas fa-check'],
    ['type' => 'link', 'href' => 'purchase_order_view.php?id=' . $id, 'label' => 'Cancel', 'class' => 'btn-secondary', 'icon' => 'fas fa-times'],
];

$pageTitle = 'Receive Goods ' . $po['po_no'];
$pageH1    = 'Receive Goods';
$crumbs    = ['Purchase Orders' => 'purchase_order_list.php', $po['po_no'] => 'purchase_order_view.php?id=' . $id, 'Receive Goods' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<form id="grnForm" method="post" action="receive_save.php">
  <?php echo csrf_field(); ?>
  <?php echo nonce_field('grn_' . $id); ?>
  <input type="hidden" name="po_id" value="<?php echo $id; ?>">
  <div class="card card-primary card-outline">
    <?php echo doc_toolbar('PO', $po['status'], $buttons); ?>
    <div class="card-body">
      <h3 class="doc-title">รับสินค้าตามใบสั่งซื้อ <?php echo h($po['po_no']); ?></h3>
      <p class="text-muted">ผู้จำหน่าย: <?php echo h($po['sup_no'] . ' - ' . $po['sup_name']); ?> — รับบางส่วนได้ แต่รับเกินจำนวนที่ค้างรับไม่ได้</p>
      <div class="row">
        <div class="col-md-3 form-group">
          <label>วันที่รับของ</label>
          <input type="date" name="receive_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div class="col-md-9 form-group">
          <label>หมายเหตุ</label>
          <input type="text" name="remark" class="form-control" maxlength="255" placeholder="เช่น เลขที่ใบส่งของจากผู้จำหน่าย">
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered erp-table">
          <thead>
            <tr><th>สินค้า</th><th class="num">สั่ง</th><th class="num">รับแล้ว</th><th class="num">ค้างรับ</th>
                <th style="width:150px">รับครั้งนี้</th><th style="width:150px">ปฏิเสธ (ไม่เข้าสต็อก)</th></tr>
          </thead>
          <tbody>
          <?php foreach ($items as $it) :
              $remain = max(0, (float)$it['quantity'] - (float)$it['qty_received']);
          ?>
            <tr>
              <td><?php echo h($it['item_no'] . ' - ' . $it['item_name']); ?></td>
              <td class="num"><?php echo qty_fmt($it['quantity']); ?></td>
              <td class="num"><?php echo qty_fmt($it['qty_received']); ?></td>
              <td class="num"><strong><?php echo qty_fmt($remain); ?></strong></td>
              <td><input type="number" min="0" max="<?php echo (int)$remain; ?>" step="1" class="form-control text-right"
                         name="recv[<?php echo (int)$it['po_item_id']; ?>]" value="<?php echo (int)$remain; ?>" <?php echo $remain <= 0 ? 'readonly' : ''; ?>></td>
              <td><input type="number" min="0" step="1" class="form-control text-right"
                         name="rej[<?php echo (int)$it['po_item_id']; ?>]" value="0" <?php echo $remain <= 0 ? 'readonly' : ''; ?>></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</form>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
