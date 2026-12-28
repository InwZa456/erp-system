<?php
// เปิดใบสั่งซื้อจาก "ของที่ขาด" ของใบส่งของ — แยกใบตามผู้จำหน่าย จำนวนตรงกับที่ขาด
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$doId = (int)($_POST['do_id'] ?? 0);
$uid  = (int)$_SESSION['user_id'];
$back = '../delivery_order/delivery_order_view.php?id=' . $doId;

try {
    if (!has_role('warehouse', 'admin')) {
        throw new ErpException('เฉพาะฝ่ายคลังเท่านั้นที่เปิดใบสั่งซื้อจากของที่ขาดได้');
    }
    $created = db_tx(function () use ($doId, $uid) {
        // ล็อกใบส่งของ -> กดซ้ำพร้อมกันจะไม่เปิดใบสั่งซื้อซ้ำ (ครั้งที่สองเห็นว่ามี PO ครอบคลุมแล้ว)
        $do = db_row("SELECT status FROM delivery_orders WHERE do_id=? FOR UPDATE", 'i', [$doId]);
        if (!$do) {
            throw new ErpException('ไม่พบใบส่งของ');
        }
        if ($do['status'] !== 'waiting') {
            throw new ErpException('เปิดใบสั่งซื้อได้เฉพาะใบส่งของที่รอของ (Waiting Stock)');
        }
        $needs = do_po_needs($doId);
        if (!$needs) {
            throw new ErpException('มีใบสั่งซื้อครอบคลุมของที่ขาดทั้งหมดแล้ว ไม่เปิดซ้ำ');
        }
        $vat = (float)erp_setting('vat_percent', 7);
        $bySup = [];
        foreach ($needs as $n) {
            $bySup[$n['sup_no']][] = $n;
        }
        ksort($bySup, SORT_STRING);
        $out = [];
        foreach ($bySup as $supNo => $lines) {
            $sub = 0.0;
            foreach ($lines as $k => $l) {
                $lines[$k]['total'] = round($l['need'] * (float)$l['price'], 2);
                $sub += $lines[$k]['total'];
            }
            $vatAmt = round($sub * $vat / 100, 2);
            $poNo = next_doc_no('PO');
            $poId = db_insert(
                "INSERT INTO purchase_orders (po_no, do_id, sup_no, order_date, status, subtotal, vat_percent, vat_amount, grand_total, remark, created_by)
                 VALUES (?, ?, ?, CURDATE(), 'draft', ?, ?, ?, ?, ?, ?)",
                'sissssssi',
                [$poNo, $doId, $supNo, num2($sub), num2($vat), num2($vatAmt), num2($sub + $vatAmt), 'เปิดจากใบส่งของที่ขาดสินค้า', $uid]
            );
            foreach ($lines as $l) {
                db_exec(
                    "INSERT INTO purchase_order_items (po_id, item_no, item_name, quantity, unit_cost, line_total, qty_received)
                     VALUES (?, ?, ?, ?, ?, ?, 0)",
                    'isssss',
                    [$poId, $l['item_no'], $l['item_name'], num2($l['need']), num2($l['price']), num2($l['total'])]
                );
            }
            $out[] = ['id' => $poId, 'no' => $poNo];
        }
        return $out;
    });
    $nos = implode(', ', array_column($created, 'no'));
    flash_set('success', 'เปิดใบสั่งซื้อแล้ว ' . count($created) . ' ใบ (แยกตามผู้จำหน่าย): ' . $nos);
    redirect(count($created) === 1 ? 'purchase_order_view.php?id=' . $created[0]['id'] : '../delivery_order/delivery_order_view.php?id=' . $doId);
} catch (Throwable $e) {
    action_fail($e, $back);
}
