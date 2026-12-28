<?php
// ส่วนแสดงฟอร์มใบเสนอราคา ใช้ร่วมกันระหว่าง quotation_form.php (ใหม่) และ quotation_edit.php (แก้ไข)
// ต้องกำหนด $isEdit, $q (array), $lines (array) ก่อน include
$customers = db_all("SELECT cust_no, cust_name FROM customer ORDER BY cust_no");
$invItems  = db_all("SELECT item_no, item_name, price, qty_on_hand FROM inventory ORDER BY item_no");
$vatPercent = $isEdit ? (float)$q['vat_percent'] : (float)erp_setting('vat_percent', 7);

$pageTitle = $isEdit ? 'Edit Quotation' : 'New Quotation';
$pageH1    = $isEdit ? 'Edit Quotation ' . $q['quotation_no'] : 'New Quotation';
$crumbs    = ['Quotation' => 'quotation_list.php', $pageTitle => null];

$buttons = [
    ['type' => 'submit', 'form' => 'qtForm', 'label' => 'Save', 'class' => 'btn-primary', 'icon' => 'fas fa-save'],
    ['type' => 'link', 'href' => $isEdit ? 'quotation_view.php?id=' . (int)$q['quotation_id'] : 'quotation_list.php', 'label' => 'Cancel', 'class' => 'btn-secondary', 'icon' => 'fas fa-times'],
];

$extraJs = '<script>const ITEMS=' . json_encode($invItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
         . ';const LINES=' . json_encode($lines, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
         . ';const VAT=' . $vatPercent . ';</script>' . <<<'JS'
<script>
(function () {
  var $body = $('#lineBody');
  function fmt(n) { return (Math.round(n * 100) / 100).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
  function optionsHtml(sel) {
    var h = '<option value="">-- เลือกสินค้า --</option>';
    ITEMS.forEach(function (it) {
      h += '<option value="' + it.item_no + '" data-price="' + it.price + '"' + (it.item_no === sel ? ' selected' : '') + '>'
         + it.item_no + ' - ' + $('<div>').text(it.item_name).html() + '</option>';
    });
    return h;
  }
  function addRow(l) {
    l = l || {item_no: '', quantity: 1, unit_price: '', discount_amount: 0};
    var tr = $('<tr class="line">'
      + '<td><select name="item_no[]" class="form-control item-sel" required>' + optionsHtml(l.item_no) + '</select></td>'
      + '<td><input type="number" name="quantity[]" min="1" step="1" class="form-control qty" required value="' + l.quantity + '"></td>'
      + '<td><input type="number" name="unit_price[]" min="0" step="0.01" class="form-control price" required value="' + l.unit_price + '"></td>'
      + '<td><input type="number" name="line_discount[]" min="0" step="0.01" class="form-control disc" value="' + l.discount_amount + '"></td>'
      + '<td class="num line-total">0.00</td>'
      + '<td><button type="button" class="btn btn-sm btn-danger rm"><i class="fas fa-trash"></i></button></td></tr>');
    $body.append(tr);
    recalc();
  }
  function recalc() {
    var sub = 0;
    $body.find('tr.line').each(function () {
      var q = parseFloat($(this).find('.qty').val()) || 0;
      var p = parseFloat($(this).find('.price').val()) || 0;
      var d = parseFloat($(this).find('.disc').val()) || 0;
      var t = Math.max(0, q * p - d);
      $(this).find('.line-total').text(fmt(t));
      sub += t;
    });
    var disc = Math.min(Math.max(parseFloat($('#headDiscount').val()) || 0, 0), sub);
    var net = sub - disc, vat = Math.round(net * VAT) / 100;
    $('#tSub').text(fmt(sub)); $('#tNet').text(fmt(net)); $('#tVat').text(fmt(vat)); $('#tGrand').text(fmt(net + vat));
  }
  $body.on('change', '.item-sel', function () {
    var p = $(this).find(':selected').data('price');
    if (p !== undefined) { $(this).closest('tr').find('.price').val(p); }
    recalc();
  });
  $body.on('input', 'input', recalc);
  $body.on('click', '.rm', function () {
    if ($body.find('tr.line').length > 1) { $(this).closest('tr').remove(); recalc(); }
  });
  $('#addLine').on('click', function () { addRow(); });
  $('#headDiscount').on('input', recalc);
  LINES.forEach(addRow);
})();
</script>
JS;

include __DIR__ . '/../comp/erp_head.php';
?>
<form id="qtForm" method="post" action="quotation_save.php">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="quotation_id" value="<?php echo (int)$q['quotation_id']; ?>">
  <?php if (!$isEdit) { echo nonce_field('qt_new'); } ?>

  <div class="card card-primary card-outline">
    <?php echo doc_toolbar('QT', $q['status'], $buttons); ?>
    <div class="card-body">
      <h3 class="doc-title"><?php echo h($q['quotation_no']); ?></h3>
      <div class="row mt-3">
        <div class="col-md-4 form-group">
          <label>ลูกค้า <span class="text-danger">*</span></label>
          <select name="cust_no" class="form-control" required>
            <option value="">-- เลือกลูกค้า --</option>
            <?php foreach ($customers as $c) : ?>
              <option value="<?php echo h($c['cust_no']); ?>" <?php echo $c['cust_no'] === $q['cust_no'] ? 'selected' : ''; ?>>
                <?php echo h($c['cust_no'] . ' - ' . $c['cust_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 form-group">
          <label>วันที่</label>
          <input type="date" name="quotation_date" class="form-control" required value="<?php echo h($q['quotation_date']); ?>">
        </div>
        <div class="col-md-2 form-group">
          <label>ใช้ได้ถึง</label>
          <input type="date" name="valid_until" class="form-control" required value="<?php echo h($q['valid_until']); ?>">
        </div>
        <div class="col-md-1 form-group">
          <label>เครดิต(วัน)</label>
          <input type="number" name="credit_days" min="0" class="form-control" value="<?php echo (int)$q['credit_days']; ?>">
        </div>
        <div class="col-md-3 form-group">
          <label>เงื่อนไขการชำระเงิน</label>
          <input type="text" name="payment_terms" maxlength="100" class="form-control" value="<?php echo h($q['payment_terms']); ?>">
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered erp-table">
          <thead>
            <tr><th style="min-width:260px">สินค้า</th><th style="width:110px">จำนวน</th><th style="width:140px">ราคา/หน่วย</th>
                <th style="width:140px">ส่วนลด (บาท)</th><th class="num" style="width:130px">รวม</th><th style="width:50px"></th></tr>
          </thead>
          <tbody id="lineBody"></tbody>
        </table>
      </div>
      <button type="button" id="addLine" class="btn btn-outline-primary btn-sm mb-3"><i class="fas fa-plus mr-1"></i>เพิ่มรายการ</button>

      <div class="row">
        <div class="col-md-6 form-group">
          <label>หมายเหตุ</label>
          <textarea name="remark" rows="4" class="form-control"><?php echo h($q['remark']); ?></textarea>
        </div>
        <div class="col-md-6">
          <table class="table table-sm doc-totals">
            <tbody>
              <tr><td>รวมเป็นเงิน</td><td class="num" id="tSub">0.00</td></tr>
              <tr><td>ส่วนลดท้ายบิล (บาท)</td>
                  <td><input type="number" id="headDiscount" name="discount_amount" min="0" step="0.01" class="form-control form-control-sm text-right" value="<?php echo h(num2($q['discount_amount'])); ?>"></td></tr>
              <tr><td>ยอดหลังหักส่วนลด</td><td class="num" id="tNet">0.00</td></tr>
              <tr><td>VAT <?php echo h(rtrim(rtrim(number_format($vatPercent, 2), '0'), '.')); ?>%</td><td class="num" id="tVat">0.00</td></tr>
              <tr class="grand"><th>ยอดรวมสุทธิ</th><th class="num" id="tGrand">0.00</th></tr>
            </tbody>
          </table>
          <small class="text-muted d-block text-right">ยอดจริงคำนวณซ้ำที่เซิร์ฟเวอร์ตอนบันทึก</small>
        </div>
      </div>
    </div>
  </div>
</form>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
