<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';
requireRole('sales', 'admin');

$doId = (int)($_GET['do_id'] ?? 0);
$do = null;
$lines = [];
if ($doId > 0) {
    $do = db_row(
        "SELECT d.do_id, d.do_no, d.delivery_date, so.sales_order_no, so.cust_no, c.cust_name
           FROM delivery_orders d
           JOIN sales_orders so ON so.sales_order_id = d.sales_order_id
           JOIN customer c ON c.cust_no = so.cust_no
          WHERE d.do_id = ? AND d.status = 'done'",
        'i',
        [$doId]
    );
    if (!$do) {
        flash_set('warning', 'คืนสินค้าได้เฉพาะใบส่งของที่ส่งสินค้าแล้ว (Done)');
        redirect('sales_return_form.php');
    }
    $lines = return_lines($doId);
}
$doneDos = $do ? [] : db_all(
    "SELECT d.do_id, d.do_no, d.delivery_date, so.sales_order_no, c.cust_name
       FROM delivery_orders d
       JOIN sales_orders so ON so.sales_order_id = d.sales_order_id
       JOIN customer c ON c.cust_no = so.cust_no
      WHERE d.status = 'done' ORDER BY d.do_id DESC"
);
$reasons = ['สินค้าชำรุด/เสียหาย', 'ส่งสินค้าผิดรุ่น/ผิดรายการ', 'ส่งเกินจำนวนที่สั่ง', 'ลูกค้าเปลี่ยนใจ', 'อื่น ๆ'];

$pageTitle = 'New Sales Return';
$pageH1    = 'New Sales Return';
$crumbs    = ['Sales Returns' => 'sales_return_list.php', 'New' => null];
include __DIR__ . '/../comp/erp_head.php';

if (!$do) : ?>
<div class="card card-warning card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions"><a class="btn btn-secondary" href="sales_return_list.php"><i class="fas fa-times mr-1"></i>Cancel</a></div>
    <div class="doc-status"><span class="badge badge-warning p-2">ขั้นที่ 1: เลือกใบส่งของที่ส่งแล้ว</span></div>
  </div>
  <div class="card-body">
    <form method="get" class="form-inline">
      <label class="mr-2">ใบส่งของ</label>
      <select name="do_id" class="form-control mr-2" required style="min-width:420px">
        <option value="">-- เลือกใบส่งของ (เฉพาะที่ส่งแล้ว) --</option>
        <?php foreach ($doneDos as $d) : ?>
          <option value="<?php echo (int)$d['do_id']; ?>"><?php echo h($d['do_no'] . ' | ' . $d['sales_order_no'] . ' | ' . $d['cust_name'] . ' | ส่งเมื่อ ' . $d['delivery_date']); ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-warning" type="submit">ถัดไป <i class="fas fa-arrow-right ml-1"></i></button>
    </form>
    <?php if (!$doneDos) : ?><p class="text-muted mt-3 mb-0">ยังไม่มีใบส่งของที่ส่งสินค้าแล้ว</p><?php endif; ?>
  </div>
</div>
<?php else :
    $buttons = [
        ['type' => 'submit', 'form' => 'rtForm', 'label' => 'Save', 'class' => 'btn-warning', 'icon' => 'fas fa-save'],
        ['type' => 'link', 'href' => 'sales_return_form.php', 'label' => 'Cancel', 'class' => 'btn-secondary', 'icon' => 'fas fa-times'],
    ];
?>
<form id="rtForm" method="post" action="sales_return_save.php">
  <?php echo csrf_field(); ?>
  <?php echo nonce_field('rt_new'); ?>
  <input type="hidden" name="do_id" value="<?php echo (int)$do['do_id']; ?>">
  <div class="card card-warning card-outline">
    <?php echo doc_toolbar('RT', 'draft', $buttons); ?>
    <div class="card-body">
      <h3 class="doc-title">คืนสินค้าจากใบส่งของ <?php echo h($do['do_no']); ?></h3>
      <p class="text-muted">ใบสั่งขาย <?php echo h($do['sales_order_no']); ?> — ลูกค้า <?php echo h($do['cust_no'] . ' - ' . $do['cust_name']); ?>
        — คืนได้ไม่เกินจำนวนที่ส่งแล้วหักที่เคยคืนไป ฝ่ายคลังจะยืนยันรับของคืน: ของดีเข้าสต็อก ของเสียไม่เข้าสต็อก</p>
      <div class="row">
        <div class="col-md-3 form-group">
          <label>วันที่คืน</label>
          <input type="date" name="return_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
        </div>
        <div class="col-md-4 form-group">
          <label>สาเหตุการคืน <span class="text-danger">*</span></label>
          <select name="reason" class="form-control" required>
            <option value="">-- เลือกสาเหตุ --</option>
            <?php foreach ($reasons as $r) : ?><option value="<?php echo h($r); ?>"><?php echo h($r); ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5 form-group">
          <label>หมายเหตุ</label>
          <input type="text" name="remark" maxlength="255" class="form-control">
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered erp-table">
          <thead>
            <tr><th>สินค้า</th><th class="num">ส่งแล้ว</th><th class="num">คืนไปแล้ว</th><th class="num">คืนได้อีก</th>
                <th style="width:140px">จำนวนที่คืน</th><th style="width:200px">สภาพสินค้า</th></tr>
          </thead>
          <tbody>
          <?php foreach ($lines as $l) :
              $max = max(0, (float)$l['qty_delivered'] - (float)$l['already_returned']);
          ?>
            <tr>
              <td><?php echo h($l['item_no'] . ' - ' . $l['item_name']); ?></td>
              <td class="num"><?php echo qty_fmt($l['qty_delivered']); ?></td>
              <td class="num"><?php echo qty_fmt($l['already_returned']); ?></td>
              <td class="num"><strong><?php echo qty_fmt($max); ?></strong></td>
              <td><input type="number" min="0" max="<?php echo (int)$max; ?>" step="1" value="0" class="form-control text-right"
                         name="qty[<?php echo h($l['item_no']); ?>]" <?php echo $max <= 0 ? 'readonly' : ''; ?>></td>
              <td>
                <select name="cond[<?php echo h($l['item_no']); ?>]" class="form-control" <?php echo $max <= 0 ? 'disabled' : ''; ?>>
                  <option value="good">ของดี (เข้าสต็อก)</option>
                  <option value="damaged">ของเสีย/ชำรุด (ไม่เข้าสต็อก)</option>
                </select>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
