<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

expire_quotations();
$id = (int)($_GET['id'] ?? 0);
$q = db_row(
    "SELECT q.*, c.cust_name, u.username AS sales_name
       FROM quotations q
       JOIN customer c ON c.cust_no = q.cust_no
       LEFT JOIN users u ON u.user_id = q.sales_user_id
      WHERE q.quotation_id = ?",
    'i',
    [$id]
);
if (!$q) {
    flash_set('danger', 'ไม่พบใบเสนอราคา');
    redirect('quotation_list.php');
}
$items = db_all("SELECT * FROM quotation_items WHERE quotation_id=? ORDER BY sort_order, item_id", 'i', [$id]);
$so = $q['converted_so_id']
    ? db_row("SELECT sales_order_id, sales_order_no, status FROM sales_orders WHERE sales_order_id=?", 'i', [(int)$q['converted_so_id']])
    : null;

$display = ($q['status'] === 'accepted' && $so && $so['status'] === 'completed') ? 'done' : $q['status'];

$buttons = [];
$editable = in_array($q['status'], ['draft', 'sent'], true) && !$q['converted_so_id'];
if ($editable) {
    $buttons[] = ['type' => 'link', 'href' => 'quotation_edit.php?id=' . $id, 'label' => 'Edit', 'class' => 'btn-outline-primary', 'icon' => 'fas fa-edit'];
    if ($q['status'] === 'draft') {
        $buttons[] = ['type' => 'post', 'action' => 'quotation_action.php', 'fields' => ['id' => $id, 'action' => 'send'],
                      'label' => 'Mark as Sent', 'class' => 'btn-info', 'icon' => 'fas fa-paper-plane'];
    }
    $buttons[] = ['type' => 'post', 'action' => 'quotation_action.php', 'fields' => ['id' => $id, 'action' => 'confirm_sales'],
                  'label' => 'Confirm Sales', 'class' => 'btn-success', 'icon' => 'fas fa-check',
                  'confirm' => 'ยืนยันใบเสนอราคานี้และสร้างใบสั่งขาย?'];
    $buttons[] = ['type' => 'post', 'action' => 'quotation_action.php', 'fields' => ['id' => $id, 'action' => 'reject'],
                  'label' => 'Reject', 'class' => 'btn-outline-danger', 'icon' => 'fas fa-ban',
                  'confirm' => 'ลูกค้าปฏิเสธใบเสนอราคานี้?'];
}
if ($so) {
    $buttons[] = ['type' => 'link', 'href' => '../sales_order/sales_order_view.php?id=' . (int)$so['sales_order_id'],
                  'label' => 'Go Sale Order (' . $so['sales_order_no'] . ')', 'class' => 'btn-success', 'icon' => 'fas fa-arrow-right'];
}

$buttons[] = ['type' => 'link', 'href' => 'quotation_pdf.php?id=' . $id, 'label' => 'PDF', 'class' => 'btn-outline-secondary', 'icon' => 'fas fa-file-pdf', 'target' => '_blank'];

$pageTitle = 'Quotation ' . $q['quotation_no'];
$pageH1    = 'Quotation';
$crumbs    = ['Quotation' => 'quotation_list.php', $q['quotation_no'] => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <?php echo doc_toolbar('QT', $display, $buttons); ?>
  <div class="card-body">
    <h3 class="doc-title"><?php echo h($q['quotation_no']); ?></h3>
    <div class="row mt-3">
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">ลูกค้า</dt><dd class="col-sm-8"><?php echo h($q['cust_no'] . ' - ' . $q['cust_name']); ?></dd>
          <dt class="col-sm-4">พนักงานขาย</dt><dd class="col-sm-8"><?php echo h($q['sales_name']); ?></dd>
          <dt class="col-sm-4">หมายเหตุ</dt><dd class="col-sm-8"><?php echo nl2br(h($q['remark'])) ?: '-'; ?></dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">วันที่</dt><dd class="col-sm-8"><?php echo h($q['quotation_date']); ?></dd>
          <dt class="col-sm-4">ใช้ได้ถึง</dt><dd class="col-sm-8"><?php echo h($q['valid_until']); ?></dd>
          <dt class="col-sm-4">เครดิต</dt><dd class="col-sm-8"><?php echo (int)$q['credit_days']; ?> วัน</dd>
          <dt class="col-sm-4">เงื่อนไขชำระเงิน</dt><dd class="col-sm-8"><?php echo h($q['payment_terms']) ?: '-'; ?></dd>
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
    <?php echo doc_totals_table($q); ?>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
