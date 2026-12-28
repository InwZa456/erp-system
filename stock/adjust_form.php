<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';
requireRole('warehouse', 'admin');

$items = db_all(
    "SELECT i.item_no, i.item_name, i.qty_on_hand,
            COALESCE((SELECT SUM(it.qty_reserved) FROM delivery_order_items it JOIN delivery_orders d ON d.do_id = it.do_id
                       WHERE it.item_no = i.item_no AND d.status IN ('waiting','ready')),0) AS reserved
       FROM inventory i ORDER BY i.item_no"
);
$reasons = ['ตรวจนับสต็อกประจำงวด', 'สินค้าชำรุด/เสียหาย', 'สินค้าสูญหาย', 'สินค้าหมดอายุ', 'บันทึกผิดพลาดก่อนหน้า', 'อื่น ๆ'];

$buttons = [
    ['type' => 'submit', 'form' => 'adjForm', 'label' => 'Confirm Adjustment', 'class' => 'btn-warning', 'icon' => 'fas fa-check'],
    ['type' => 'link', 'href' => 'adjust_list.php', 'label' => 'Cancel', 'class' => 'btn-secondary', 'icon' => 'fas fa-times'],
];

$extraJs = '<script>const ADJ_ITEMS=' . json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . ';</script>' . <<<'JS'
<script>
(function () {
  function refresh() {
    var no = $('#adjItem').val();
    var it = ADJ_ITEMS.find(function (x) { return x.item_no === no; });
    if (!it) { $('#curQty,#resQty,#diffQty').text('-'); return; }
    $('#curQty').text(it.qty_on_hand);
    $('#resQty').text(parseFloat(it.reserved));
    $('#newQty').attr('min', parseFloat(it.reserved));
    var n = parseInt($('#newQty').val(), 10);
    if (isNaN(n)) { $('#diffQty').text('-'); return; }
    var d = n - parseInt(it.qty_on_hand, 10);
    $('#diffQty').text((d > 0 ? '+' : '') + d).css('color', d > 0 ? '#28a745' : (d < 0 ? '#dc3545' : ''));
  }
  $('#adjItem').on('change', function () {
    var it = ADJ_ITEMS.find(function (x) { return x.item_no === $('#adjItem').val(); });
    if (it) { $('#newQty').val(it.qty_on_hand); }
    refresh();
  });
  $('#newQty').on('input', refresh);
  refresh();
})();
</script>
JS;

$pageTitle = 'New Stock Adjustment';
$pageH1    = 'New Stock Adjustment';
$crumbs    = ['Stock' => 'stock_list.php', 'Adjustment' => 'adjust_list.php', 'New' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<form id="adjForm" method="post" action="adjust_save.php">
  <?php echo csrf_field(); ?>
  <?php echo nonce_field('adj'); ?>
  <div class="card card-warning card-outline">
    <div class="card-header doc-toolbar">
      <div class="doc-actions">
        <?php foreach ($buttons as $b) { echo doc_button($b); } ?>
      </div>
      <div class="doc-status"><span class="badge badge-warning p-2">Stock Adjustment</span></div>
    </div>
    <div class="card-body">
      <p class="text-muted">ใช้ปรับยอดสต็อกให้ตรงกับของจริงที่นับได้ ระบบจะบันทึกเอกสารปรับยอด และลงประวัติสต็อกพร้อมเลขอ้างอิง ห้ามปรับต่ำกว่าจำนวนที่ถูกจองไว้</p>
      <div class="row">
        <div class="col-md-5 form-group">
          <label>สินค้า <span class="text-danger">*</span></label>
          <select name="item_no" id="adjItem" class="form-control" required>
            <option value="">-- เลือกสินค้า --</option>
            <?php foreach ($items as $i) : ?>
              <option value="<?php echo h($i['item_no']); ?>"><?php echo h($i['item_no'] . ' - ' . $i['item_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 form-group">
          <label>คงคลังในระบบ</label>
          <div class="form-control bg-light" id="curQty">-</div>
        </div>
        <div class="col-md-2 form-group">
          <label>ถูกจองไว้</label>
          <div class="form-control bg-light" id="resQty">-</div>
        </div>
        <div class="col-md-3 form-group">
          <label>จำนวนที่นับได้จริง <span class="text-danger">*</span></label>
          <input type="number" name="new_qty" id="newQty" min="0" step="1" class="form-control" required>
        </div>
      </div>
      <div class="row">
        <div class="col-md-3 form-group">
          <label>ผลต่าง</label>
          <div class="form-control bg-light font-weight-bold" id="diffQty">-</div>
        </div>
        <div class="col-md-4 form-group">
          <label>สาเหตุ <span class="text-danger">*</span></label>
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
    </div>
  </div>
</form>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
