<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id   = (int)($_POST['po_id'] ?? 0);
$back = 'purchase_order_edit.php?id=' . $id;

try {
    $expected = trim((string)($_POST['expected_date'] ?? ''));
    if ($expected !== '' && !valid_date($expected)) {
        throw new ErpException('รูปแบบวันที่ไม่ถูกต้อง');
    }
    $remark = mb_substr(trim((string)($_POST['remark'] ?? '')), 0, 500);
    $costs  = (array)($_POST['unit_cost'] ?? []);

    db_tx(function () use ($id, $expected, $remark, $costs) {
        $po = db_row("SELECT * FROM purchase_orders WHERE po_id=? FOR UPDATE", 'i', [$id]);
        if (!$po) {
            throw new ErpException('ไม่พบใบสั่งซื้อ');
        }
        // ยืนยันแล้ว = แก้ไขไม่ได้ (เช็คฝั่งเซิร์ฟเวอร์ ไม่พึ่งแค่การซ่อนปุ่ม)
        if ($po['status'] !== 'draft') {
            throw new ErpException('ใบสั่งซื้อที่ยืนยันแล้วแก้ไขไม่ได้');
        }
        $items = db_all("SELECT * FROM purchase_order_items WHERE po_id=? FOR UPDATE", 'i', [$id]);
        $sub = 0.0;
        foreach ($items as $it) {
            $c = $costs[$it['po_item_id']] ?? null;
            if ($c === null || !is_numeric($c) || (float)$c < 0) {
                throw new ErpException('ราคาทุนของ ' . $it['item_no'] . ' ไม่ถูกต้อง');
            }
            $line = round((float)$it['quantity'] * (float)$c, 2);
            $sub += $line;
            db_exec("UPDATE purchase_order_items SET unit_cost=?, line_total=? WHERE po_item_id=?", 'ssi', [num2($c), num2($line), (int)$it['po_item_id']]);
        }
        $vatPercent = (float)$po['vat_percent'];
        $t = calc_totals($sub, 0, $vatPercent);
        db_exec(
            "UPDATE purchase_orders SET expected_date=?, remark=?, subtotal=?, vat_amount=?, grand_total=? WHERE po_id=?",
            'sssssi',
            [$expected === '' ? null : $expected, $remark, num2($t['subtotal']), num2($t['vat']), num2($t['grand']), $id]
        );
    });
    flash_set('success', 'บันทึกการแก้ไขใบสั่งซื้อแล้ว');
    redirect('purchase_order_view.php?id=' . $id);
} catch (Throwable $e) {
    action_fail($e, $back);
}
