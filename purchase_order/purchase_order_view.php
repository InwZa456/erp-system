<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$id = (int)($_GET['id'] ?? 0);
$po = db_row(
    "SELECT po.*, s.sup_company AS sup_name, d.do_no, cu.username AS created_name, au.username AS approved_name
       FROM purchase_orders po
       LEFT JOIN suppliers s ON s.sup_no = po.sup_no
       LEFT JOIN delivery_orders d ON d.do_id = po.do_id
       LEFT JOIN users cu ON cu.user_id = po.created_by
       LEFT JOIN users au ON au.user_id = po.approved_by
      WHERE po.po_id = ?",
    'i',
    [$id]
);
if (!$po) {
    flash_set('danger', 'ไม่พบใบสั่งซื้อ');
    redirect('purchase_order_list.php');
}
$items = db_all("SELECT * FROM purchase_order_items WHERE po_id=? ORDER BY po_item_id", 'i', [$id]);
$grns  = db_all(
    "SELECT g.*, u.username FROM goods_receipts g LEFT JOIN users u ON u.user_id = g.received_by WHERE g.po_id=? ORDER BY g.grn_id",
    'i',
    [$id]
);
foreach ($grns as $k => $g) {
    $grns[$k]['items'] = db_all("SELECT * FROM goods_receipt_items WHERE grn_id=? ORDER BY grn_item_id", 'i', [(int)$g['grn_id']]);
}
$limit = (float)erp_setting('po_approval_limit', 50000);
$totalReceived = 0.0;
foreach ($items as $it) {
    $totalReceived += (float)$it['qty_received'];
}

/* ---------- ปุ่ม (ตำแหน่งเดียวกันทุกหน้า: ซ้าย) ---------- */
$st = $po['status'];
$buttons = [];
$act = 'purchase_order_action.php';
if ($st === 'draft') {
    $buttons[] = ['type' => 'link', 'href' => 'purchase_order_edit.php?id=' . $id, 'label' => 'Edit', 'class' => 'btn-outline-primary', 'icon' => 'fas fa-edit'];
    if (has_role('purchasing', 'admin')) {
        $buttons[] = ['type' => 'post', 'action' => $act, 'fields' => ['id' => $id, 'action' => 'confirm'],
                      'label' => 'Confirm Order', 'class' => 'btn-success', 'icon' => 'fas fa-check',
                      'confirm' => $po['grand_total'] > $limit
                          ? 'ยอด ' . money($po['grand_total']) . ' เกิน ' . money($limit) . ' บาท ต้องให้ Admin อนุมัติ ยืนยันส่งขออนุมัติ?'
                          : 'ยืนยันใบสั่งซื้อนี้? หลังยืนยันจะแก้ไขไม่ได้'];
    } else {
        $buttons[] = ['type' => 'disabled', 'label' => 'Confirm Order', 'class' => 'btn-success', 'icon' => 'fas fa-check', 'title' => 'เฉพาะฝ่ายจัดซื้อยืนยันใบสั่งซื้อได้'];
    }
}
if ($st === 'pending_approval') {
    if (has_role('admin')) {
        $buttons[] = ['type' => 'post', 'action' => $act, 'fields' => ['id' => $id, 'action' => 'approve'],
                      'label' => 'Approve', 'class' => 'btn-success', 'icon' => 'fas fa-stamp',
                      'confirm' => 'อนุมัติใบสั่งซื้อนี้?'];
    } else {
        $buttons[] = ['type' => 'disabled', 'label' => 'Approve', 'class' => 'btn-success', 'icon' => 'fas fa-stamp', 'title' => 'ยอดเกินวงเงิน — เฉพาะ Admin อนุมัติได้'];
    }
}
if (in_array($st, ['draft', 'pending_approval', 'approved', 'partial'], true)) {
    if (in_array($st, ['approved', 'partial'], true) && has_role('warehouse', 'admin')) {
        $buttons[] = ['type' => 'link', 'href' => 'receive_goods.php?id=' . $id, 'label' => 'Receive Goods', 'class' => 'btn-primary', 'icon' => 'fas fa-box-open'];
    } else {
        $buttons[] = ['type' => 'disabled', 'label' => 'Receive Goods', 'class' => 'btn-primary', 'icon' => 'fas fa-box-open',
                      'title' => in_array($st, ['approved', 'partial'], true) ? 'เฉพาะฝ่ายคลังรับของได้' : 'ต้องยืนยัน/อนุมัติใบสั่งซื้อก่อนจึงจะรับของได้'];
    }
}
if (in_array($st, ['draft', 'pending_approval', 'approved'], true) && $totalReceived <= 0) {
    $buttons[] = ['type' => 'post', 'action' => $act, 'fields' => ['id' => $id, 'action' => 'cancel'],
                  'label' => 'Cancel PO', 'class' => 'btn-outline-danger', 'icon' => 'fas fa-ban',
                  'confirm' => 'ยกเลิกใบสั่งซื้อนี้?'];
}

$buttons[] = ['type' => 'link', 'href' => 'purchase_order_pdf.php?id=' . $id, 'label' => 'PDF', 'class' => 'btn-outline-secondary', 'icon' => 'fas fa-file-pdf', 'target' => '_blank'];

$pageTitle = 'Purchase Order ' . $po['po_no'];
$pageH1    = 'Purchase Order';
$crumbs    = ['Purchase Orders' => 'purchase_order_list.php', $po['po_no'] => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <?php echo doc_toolbar('PO', $st, $buttons); ?>
  <div class="card-body">
    <h3 class="doc-title"><?php echo h($po['po_no']); ?></h3>
    <div class="row mt-3">
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">ผู้จำหน่าย</dt><dd class="col-sm-8"><?php echo h($po['sup_no'] . ' - ' . $po['sup_name']); ?></dd>
          <dt class="col-sm-4">ใบส่งของอ้างอิง</dt>
          <dd class="col-sm-8">
            <?php if ($po['do_id'] && can_access('delivery_order')) : ?>
              <a href="../delivery_order/delivery_order_view.php?id=<?php echo (int)$po['do_id']; ?>"><?php echo h($po['do_no']); ?></a>
            <?php else : echo h($po['do_no']) ?: '-'; endif; ?>
          </dd>
          <dt class="col-sm-4">หมายเหตุ</dt><dd class="col-sm-8"><?php echo nl2br(h($po['remark'])) ?: '-'; ?></dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">วันที่สั่ง</dt><dd class="col-sm-8"><?php echo h($po['order_date']); ?></dd>
          <dt class="col-sm-4">กำหนดรับของ</dt><dd class="col-sm-8"><?php echo h($po['expected_date']) ?: '-'; ?></dd>
          <dt class="col-sm-4">ผู้สร้าง / ผู้อนุมัติ</dt><dd class="col-sm-8"><?php echo h($po['created_name']) ?: '-'; ?> / <?php echo h($po['approved_name']) ?: '-'; ?></dd>
        </dl>
      </div>
    </div>

    <?php if ($st === 'pending_approval') : ?>
      <div class="alert alert-warning"><i class="fas fa-hourglass-half mr-1"></i>ยอดรวม <?php echo money($po['grand_total']); ?> บาท เกินวงเงิน <?php echo money($limit); ?> บาท — รอ Admin อนุมัติ (ยังรับของไม่ได้)</div>
    <?php elseif ($st === 'draft') : ?>
      <div class="alert alert-secondary"><i class="fas fa-info-circle mr-1"></i>ใบสั่งซื้อฉบับร่าง: แก้ไขได้ แต่ยังรับของไม่ได้จนกว่าจะยืนยัน<?php echo $po['grand_total'] > $limit ? ' (ยอดเกิน ' . money($limit) . ' บาท ต้องให้ Admin อนุมัติหลังยืนยัน)' : ''; ?></div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-bordered erp-table">
        <thead>
          <tr><th style="width:50px">#</th><th>สินค้า</th><th class="num">สั่ง</th><th class="num">ราคาทุน/หน่วย</th><th class="num">รวม</th><th class="num">รับแล้ว</th><th class="num">ค้างรับ</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $i => $it) : ?>
          <tr>
            <td><?php echo $i + 1; ?></td>
            <td><?php echo h($it['item_no'] . ' - ' . $it['item_name']); ?></td>
            <td class="num"><?php echo qty_fmt($it['quantity']); ?></td>
            <td class="num"><?php echo money($it['unit_cost']); ?></td>
            <td class="num"><?php echo money($it['line_total']); ?></td>
            <td class="num"><?php echo qty_fmt($it['qty_received']); ?></td>
            <td class="num"><?php echo qty_fmt(max(0, (float)$it['quantity'] - (float)$it['qty_received'])); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php echo doc_totals_table($po, false); ?>
  </div>
</div>

<?php if ($grns) : ?>
<div class="card card-outline card-info">
  <div class="card-header"><h3 class="card-title"><i class="fas fa-box-open mr-1"></i>ประวัติการรับของ (GRN)</h3></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0 erp-table">
      <thead><tr><th>เลขที่ GRN</th><th>วันที่รับ</th><th>ผู้รับ</th><th>รายการ</th><th>หมายเหตุ</th></tr></thead>
      <tbody>
      <?php foreach ($grns as $g) : ?>
        <tr>
          <td><?php echo h($g['grn_no']); ?></td>
          <td><?php echo h($g['receive_date']); ?></td>
          <td><?php echo h($g['username']); ?></td>
          <td>
            <?php foreach ($g['items'] as $gi) : ?>
              <div><?php echo h($gi['item_no'] . ' ' . $gi['item_name']); ?> :
                รับ <strong><?php echo qty_fmt($gi['qty_received']); ?></strong>
                <?php echo (float)$gi['qty_rejected'] > 0 ? ' / ปฏิเสธ ' . qty_fmt($gi['qty_rejected']) : ''; ?></div>
            <?php endforeach; ?>
          </td>
          <td><?php echo h($g['remark']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
