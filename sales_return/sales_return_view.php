<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$id = (int)($_GET['id'] ?? 0);
$r = db_row(
    "SELECT r.*, d.do_no, so.sales_order_no, c.cust_name, cu.username AS created_name, ru.username AS received_name
       FROM sales_returns r
       JOIN delivery_orders d ON d.do_id = r.do_id
       JOIN sales_orders so ON so.sales_order_id = r.sales_order_id
       JOIN customer c ON c.cust_no = r.cust_no
       LEFT JOIN users cu ON cu.user_id = r.created_by
       LEFT JOIN users ru ON ru.user_id = r.received_by
      WHERE r.return_id = ?",
    'i',
    [$id]
);
if (!$r) {
    flash_set('danger', 'ไม่พบใบรับคืนสินค้า');
    redirect('sales_return_list.php');
}
$items = db_all("SELECT * FROM sales_return_items WHERE return_id=? ORDER BY ret_item_id", 'i', [$id]);

$act = 'sales_return_action.php';
$buttons = [];
if ($r['status'] === 'draft') {
    if (has_role('warehouse', 'admin')) {
        $buttons[] = ['type' => 'post', 'action' => $act, 'fields' => ['id' => $id, 'action' => 'receive'],
                      'label' => 'Confirm Receive Goods', 'class' => 'btn-success', 'icon' => 'fas fa-box-open',
                      'confirm' => 'ยืนยันว่าได้รับสินค้าคืนแล้ว? ของดีจะถูกเพิ่มเข้าสต็อก'];
    } else {
        $buttons[] = ['type' => 'disabled', 'label' => 'Confirm Receive Goods', 'class' => 'btn-success', 'icon' => 'fas fa-box-open',
                      'title' => 'เฉพาะฝ่ายคลังยืนยันรับของคืนได้'];
    }
    $buttons[] = ['type' => 'post', 'action' => $act, 'fields' => ['id' => $id, 'action' => 'cancel'],
                  'label' => 'Cancel Return', 'class' => 'btn-outline-danger', 'icon' => 'fas fa-ban',
                  'confirm' => 'ยกเลิกใบรับคืนสินค้านี้?'];
}
$buttons[] = ['type' => 'link', 'href' => 'sales_return_pdf.php?id=' . $id, 'label' => 'PDF', 'class' => 'btn-outline-secondary', 'icon' => 'fas fa-file-pdf', 'target' => '_blank'];

$pageTitle = 'Sales Return ' . $r['return_no'];
$pageH1    = 'Sales Return';
$crumbs    = ['Sales Returns' => 'sales_return_list.php', $r['return_no'] => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-warning card-outline">
  <?php echo doc_toolbar('RT', $r['status'], $buttons); ?>
  <div class="card-body">
    <h3 class="doc-title"><?php echo h($r['return_no']); ?></h3>
    <div class="row mt-3">
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">ลูกค้า</dt><dd class="col-sm-8"><?php echo h($r['cust_no'] . ' - ' . $r['cust_name']); ?></dd>
          <dt class="col-sm-4">ใบส่งของ</dt>
          <dd class="col-sm-8">
            <?php if (can_access('delivery_order')) : ?>
              <a href="../delivery_order/delivery_order_view.php?id=<?php echo (int)$r['do_id']; ?>"><?php echo h($r['do_no']); ?></a>
            <?php else : echo h($r['do_no']); endif; ?>
          </dd>
          <dt class="col-sm-4">ใบสั่งขาย</dt>
          <dd class="col-sm-8">
            <?php if (can_access('sales_order')) : ?>
              <a href="../sales_order/sales_order_view.php?id=<?php echo (int)$r['sales_order_id']; ?>"><?php echo h($r['sales_order_no']); ?></a>
            <?php else : echo h($r['sales_order_no']); endif; ?>
          </dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl class="row doc-info">
          <dt class="col-sm-4">วันที่คืน</dt><dd class="col-sm-8"><?php echo h($r['return_date']); ?></dd>
          <dt class="col-sm-4">สาเหตุ</dt><dd class="col-sm-8"><?php echo h($r['reason']); ?><?php echo $r['remark'] ? ' — ' . h($r['remark']) : ''; ?></dd>
          <dt class="col-sm-4">ผู้ขอคืน / ผู้รับของ</dt>
          <dd class="col-sm-8"><?php echo h($r['created_name']) ?: '-'; ?> / <?php echo h($r['received_name']) ?: '-'; ?><?php echo $r['received_at'] ? ' (' . h($r['received_at']) . ')' : ''; ?></dd>
        </dl>
      </div>
    </div>

    <?php if ($r['status'] === 'draft') : ?>
      <div class="alert alert-warning"><i class="fas fa-hourglass-half mr-1"></i>รอฝ่ายคลังยืนยันรับของคืน — ยังไม่มีการเพิ่มสต็อก</div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-bordered erp-table">
        <thead>
          <tr><th style="width:50px">#</th><th>สินค้า</th><th class="num">จำนวนคืน</th><th>สภาพ</th><th class="num">ราคาสุทธิ/หน่วย</th><th class="num">มูลค่า</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $i => $it) : ?>
          <tr>
            <td><?php echo $i + 1; ?></td>
            <td><?php echo h($it['item_no'] . ' - ' . $it['item_name']); ?></td>
            <td class="num"><?php echo qty_fmt($it['qty_returned']); ?></td>
            <td><?php echo $it['item_cond'] === 'good'
                ? '<span class="badge badge-success">ของดี → เข้าสต็อก</span>'
                : '<span class="badge badge-danger">ของเสีย → ไม่เข้าสต็อก</span>'; ?></td>
            <td class="num"><?php echo money($it['unit_price']); ?></td>
            <td class="num"><?php echo money($it['line_total']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php echo doc_totals_table($r, false); ?>
    <p class="text-muted text-right mb-0">ยอดรวมสุทธิ = ยอดเครดิตคืนลูกค้า (คิดจากราคาสุทธิหลังส่วนลดในใบสั่งขาย + VAT)</p>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
