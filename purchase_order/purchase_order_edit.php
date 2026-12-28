<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$id = (int)($_GET['id'] ?? 0);
$po = db_row("SELECT po.*, s.sup_company AS sup_name FROM purchase_orders po LEFT JOIN suppliers s ON s.sup_no = po.sup_no WHERE po.po_id=?", 'i', [$id]);
if (!$po) {
    flash_set('danger', 'ไม่พบใบสั่งซื้อ');
    redirect('purchase_order_list.php');
}
if ($po['status'] !== 'draft') {
    flash_set('warning', 'ใบสั่งซื้อที่ยืนยันแล้วแก้ไขไม่ได้');
    redirect('purchase_order_view.php?id=' . $id);
}
$items = db_all("SELECT * FROM purchase_order_items WHERE po_id=? ORDER BY po_item_id", 'i', [$id]);

$buttons = [
    ['type' => 'submit', 'form' => 'poForm', 'label' => 'Save', 'class' => 'btn-primary', 'icon' => 'fas fa-save'],
    ['type' => 'link', 'href' => 'purchase_order_view.php?id=' . $id, 'label' => 'Cancel', 'class' => 'btn-secondary', 'icon' => 'fas fa-times'],
];

$pageTitle = 'Edit Purchase Order ' . $po['po_no'];
$pageH1    = 'Edit Purchase Order ' . $po['po_no'];
$crumbs    = ['Purchase Orders' => 'purchase_order_list.php', $po['po_no'] => 'purchase_order_view.php?id=' . $id, 'Edit' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<form id="poForm" method="post" action="purchase_order_save.php">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="po_id" value="<?php echo $id; ?>">
  <div class="card card-primary card-outline">
    <?php echo doc_toolbar('PO', $po['status'], $buttons); ?>
    <div class="card-body">
      <h3 class="doc-title"><?php echo h($po['po_no']); ?></h3>
      <p class="text-muted">ผู้จำหน่าย: <?php echo h($po['sup_no'] . ' - ' . $po['sup_name']); ?> — จำนวนสั่งคงที่ตามที่ขาด แก้ได้เฉพาะราคาทุน กำหนดรับ และหมายเหตุ</p>
      <div class="row">
        <div class="col-md-3 form-group">
          <label>กำหนดรับของ</label>
          <input type="date" name="expected_date" class="form-control" value="<?php echo h($po['expected_date']); ?>">
        </div>
        <div class="col-md-9 form-group">
          <label>หมายเหตุ</label>
          <input type="text" name="remark" class="form-control" value="<?php echo h($po['remark']); ?>">
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered erp-table">
          <thead><tr><th>สินค้า</th><th class="num" style="width:120px">จำนวนสั่ง</th><th style="width:180px">ราคาทุน/หน่วย</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it) : ?>
            <tr>
              <td><?php echo h($it['item_no'] . ' - ' . $it['item_name']); ?></td>
              <td class="num"><?php echo qty_fmt($it['quantity']); ?></td>
              <td><input type="number" min="0" step="0.01" required class="form-control text-right"
                         name="unit_cost[<?php echo (int)$it['po_item_id']; ?>]" value="<?php echo h(num2($it['unit_cost'])); ?>"></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</form>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
