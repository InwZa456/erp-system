<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$itemNo = trim((string)($_GET['item_no'] ?? ''));
$items  = db_all("SELECT item_no, item_name, qty_on_hand FROM inventory ORDER BY item_no");

$where = '';
$types = '';
$params = [];
$sel = null;
if ($itemNo !== '') {
    $sel = db_row("SELECT item_no, item_name, qty_on_hand FROM inventory WHERE item_no=?", 's', [$itemNo]);
    $where = 'WHERE m.item_no = ?';
    $types = 's';
    $params = [$itemNo];
}
$moves = db_all(
    "SELECT m.*, u.username, g.po_id, inv.item_name
       FROM stock_moves m
       JOIN inventory inv ON inv.item_no = m.item_no
       LEFT JOIN users u ON u.user_id = m.created_by
       LEFT JOIN goods_receipts g ON (m.ref_type = 'GRN' AND g.grn_id = m.ref_id)
       $where
      ORDER BY m.move_id DESC LIMIT 500",
    $types,
    $params
);

// ตรวจว่ายอดคงเหลือล่าสุดในประวัติ ตรงกับสต็อกจริงหรือไม่
$balanceOk = null;
if ($sel) {
    $last = db_row("SELECT balance_after FROM stock_moves WHERE item_no=? ORDER BY move_id DESC LIMIT 1", 's', [$itemNo]);
    $balanceOk = $last ? ((float)$last['balance_after'] == (float)$sel['qty_on_hand']) : ((float)$sel['qty_on_hand'] == 0.0);
}

function ref_link(array $m): string
{
    $no = h($m['ref_no']);
    if ($m['ref_type'] === 'DO' && can_access('delivery_order')) {
        return '<a href="../delivery_order/delivery_order_view.php?id=' . (int)$m['ref_id'] . '">' . $no . '</a>';
    }
    if ($m['ref_type'] === 'GRN' && $m['po_id'] && can_access('purchase_order')) {
        return '<a href="../purchase_order/purchase_order_view.php?id=' . (int)$m['po_id'] . '">' . $no . '</a>';
    }
    if ($m['ref_type'] === 'RET' && can_access('sales_return')) {
        return '<a href="../sales_return/sales_return_view.php?id=' . (int)$m['ref_id'] . '">' . $no . '</a>';
    }
    if ($m['ref_type'] === 'ADJ' && has_role('warehouse', 'admin')) {
        return '<a href="adjust_list.php">' . $no . '</a>';
    }
    return $no ?: '-';
}

$pageTitle = 'Stock History';
$pageH1    = 'Stock History';
$crumbs    = ['Stock' => 'stock_list.php', 'History' => null];
include __DIR__ . '/../comp/erp_head.php';
?>
<div class="card card-primary card-outline">
  <div class="card-header doc-toolbar">
    <div class="doc-actions">
      <a class="btn btn-outline-primary" href="stock_list.php"><i class="fas fa-boxes mr-1"></i>Stock</a>
    </div>
    <div class="doc-status">
      <form method="get" class="form-inline">
        <label class="mr-2">สินค้า</label>
        <select name="item_no" class="form-control mr-2" onchange="this.form.submit()">
          <option value="">-- ทุกสินค้า (ล่าสุด 500 รายการ) --</option>
          <?php foreach ($items as $i) : ?>
            <option value="<?php echo h($i['item_no']); ?>" <?php echo $i['item_no'] === $itemNo ? 'selected' : ''; ?>><?php echo h($i['item_no'] . ' - ' . $i['item_name']); ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>
  <div class="card-body">
    <?php if ($sel) : ?>
      <div class="alert <?php echo $balanceOk ? 'alert-success' : 'alert-danger'; ?>">
        <strong><?php echo h($sel['item_no'] . ' - ' . $sel['item_name']); ?></strong> — สต็อกจริงตอนนี้
        <strong><?php echo qty_fmt($sel['qty_on_hand']); ?></strong>
        <?php echo $balanceOk
            ? '<i class="fas fa-check-circle ml-2"></i> ยอดคงเหลือล่าสุดในประวัติ ตรงกับสต็อกจริง'
            : '<i class="fas fa-exclamation-triangle ml-2"></i> ยอดคงเหลือในประวัติไม่ตรงกับสต็อกจริง (มีการแก้ไขสต็อกนอกระบบ?)'; ?>
      </div>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-sm erp-table">
        <thead>
          <tr><th>วันเวลา</th><?php if (!$sel) : ?><th>สินค้า</th><?php endif; ?><th>ประเภท</th><th class="num">จำนวน</th><th class="num">คงเหลือ</th><th>เอกสารอ้างอิง</th><th>หมายเหตุ</th><th>ผู้ทำรายการ</th></tr>
        </thead>
        <tbody>
        <?php foreach ($moves as $m) :
            $q = (float)$m['quantity'];
            if ($m['move_type'] === 'in') { $badge = '<span class="badge badge-success">รับเข้า</span>'; $txt = '+' . qty_fmt($q); $cls = 'text-success'; }
            elseif ($m['move_type'] === 'out') { $badge = '<span class="badge badge-danger">จ่ายออก</span>'; $txt = '-' . qty_fmt($q); $cls = 'text-danger'; }
            else { $badge = '<span class="badge badge-warning">ปรับยอด</span>'; $txt = ($q >= 0 ? '+' : '-') . qty_fmt(abs($q)); $cls = $q >= 0 ? 'text-success' : 'text-danger'; }
        ?>
          <tr>
            <td><?php echo h($m['move_date']); ?></td>
            <?php if (!$sel) : ?><td><?php echo h($m['item_no'] . ' ' . $m['item_name']); ?></td><?php endif; ?>
            <td><?php echo $badge; ?></td>
            <td class="num <?php echo $cls; ?>"><strong><?php echo $txt; ?></strong></td>
            <td class="num"><?php echo qty_fmt($m['balance_after']); ?></td>
            <td><?php echo ref_link($m); ?></td>
            <td><?php echo h($m['remark']); ?></td>
            <td><?php echo h($m['username']) ?: '-'; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$moves) : ?><tr><td colspan="8" class="text-center text-muted">ยังไม่มีประวัติ</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../comp/erp_foot.php'; ?>
