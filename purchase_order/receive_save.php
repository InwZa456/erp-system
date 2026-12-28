<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id   = (int)($_POST['po_id'] ?? 0);
$uid  = (int)$_SESSION['user_id'];
$back = 'receive_goods.php?id=' . $id;

try {
    if (!has_role('warehouse', 'admin')) {
        throw new ErpException('เฉพาะฝ่ายคลังรับของได้');
    }
    // nonce ใช้ครั้งเดียว: กดส่งซ้ำ/refresh แล้วจะไม่รับของรอบสอง
    if (!nonce_consume('grn_' . $id)) {
        flash_set('warning', 'ฟอร์มรับของนี้ถูกบันทึกไปแล้ว ไม่รับซ้ำ — ตรวจสอบประวัติการรับของด้านล่าง');
        redirect('purchase_order_view.php?id=' . $id);
    }
    $recvDate = (string)($_POST['receive_date'] ?? date('Y-m-d'));
    if (!valid_date($recvDate)) {
        throw new ErpException('รูปแบบวันที่ไม่ถูกต้อง');
    }
    $remark = mb_substr(trim((string)($_POST['remark'] ?? '')), 0, 255);
    $recv = (array)($_POST['recv'] ?? []);
    $rej  = (array)($_POST['rej'] ?? []);

    [$grnNo, $poStatus] = db_tx(function () use ($id, $uid, $recvDate, $remark, $recv, $rej) {
        $po = db_row("SELECT * FROM purchase_orders WHERE po_id=? FOR UPDATE", 'i', [$id]);
        if (!$po) {
            throw new ErpException('ไม่พบใบสั่งซื้อ');
        }
        // ยังไม่ยืนยัน/ยังไม่อนุมัติ = รับของไม่ได้
        if (!in_array($po['status'], ['approved', 'partial'], true)) {
            throw new ErpException('รับของไม่ได้: ใบสั่งซื้อต้องยืนยัน/อนุมัติก่อน (สถานะปัจจุบัน ' . $po['status'] . ')');
        }
        $items = db_all("SELECT * FROM purchase_order_items WHERE po_id=? ORDER BY po_item_id FOR UPDATE", 'i', [$id]);

        $lines = [];
        $sumRecv = 0.0;
        foreach ($items as $it) {
            $r = $recv[$it['po_item_id']] ?? 0;
            $j = $rej[$it['po_item_id']] ?? 0;
            if (!is_numeric($r) || !is_numeric($j) || (float)$r < 0 || (float)$j < 0 || floor((float)$r) != (float)$r || floor((float)$j) != (float)$j) {
                throw new ErpException('จำนวนรับ/ปฏิเสธของ ' . $it['item_no'] . ' ต้องเป็นจำนวนเต็มไม่ติดลบ');
            }
            $r = (float)$r;
            $j = (float)$j;
            $remain = round((float)$it['quantity'] - (float)$it['qty_received'], 2);
            if ($r > $remain) {
                throw new ErpException('รับเกินจำนวนที่สั่ง: ' . $it['item_no'] . ' ค้างรับ ' . qty_fmt($remain) . ' แต่ระบุ ' . qty_fmt($r));
            }
            if ($r > 0 || $j > 0) {
                $lines[] = ['item' => $it, 'recv' => $r, 'rej' => $j];
                $sumRecv += $r;
            }
        }
        if (!$lines) {
            throw new ErpException('กรุณาระบุจำนวนที่รับอย่างน้อย 1 รายการ');
        }

        $inv = lock_inventory(array_column(array_column($lines, 'item'), 'item_no'));
        $grnNo = next_doc_no('GRN');
        $grnId = db_insert(
            "INSERT INTO goods_receipts (grn_no, po_id, receive_date, remark, received_by) VALUES (?, ?, ?, ?, ?)",
            'sissi',
            [$grnNo, $id, $recvDate, $remark, $uid]
        );
        $touched = [];
        foreach ($lines as $l) {
            $it = $l['item'];
            db_exec(
                "INSERT INTO goods_receipt_items (grn_id, po_item_id, item_no, item_name, qty_received, qty_rejected) VALUES (?, ?, ?, ?, ?, ?)",
                'iissss',
                [$grnId, (int)$it['po_item_id'], $it['item_no'], $it['item_name'], num2($l['recv']), num2($l['rej'])]
            );
            if ($l['recv'] > 0) {
                $new = (float)$inv[$it['item_no']]['qty_on_hand'] + $l['recv'];
                db_exec("UPDATE inventory SET qty_on_hand=? WHERE item_no=?", 'ds', [$new, $it['item_no']]);
                $inv[$it['item_no']]['qty_on_hand'] = $new;
                stock_move_add($it['item_no'], 'in', $l['recv'], $new, 'GRN', $grnId, $grnNo, 'รับของตาม ' . $po['po_no'], $uid);
                db_exec("UPDATE purchase_order_items SET qty_received = qty_received + ? WHERE po_item_id=?", 'si', [num2($l['recv']), (int)$it['po_item_id']]);
                $touched[] = $it['item_no'];
            }
        }
        $open = (int)db_val("SELECT COUNT(*) FROM purchase_order_items WHERE po_id=? AND qty_received < quantity", 'i', [$id]);
        $status = $open === 0 ? 'received' : 'partial';
        db_exec("UPDATE purchase_orders SET status=? WHERE po_id=?", 'si', [$status, $id]);

        // ของเข้า -> จองให้ใบส่งของที่รออยู่ (ครบแล้วใบส่งของเป็น Ready เอง)
        if ($touched) {
            allocate_waiting($touched);
        }
        return [$grnNo, $status];
    });

    flash_set('success', "บันทึกรับของ $grnNo แล้ว สต็อกเพิ่มตามที่รับ — " . ($poStatus === 'received' ? 'ใบสั่งซื้อรับครบแล้ว' : 'รับบางส่วน ยังค้างรับอีก'));
    redirect('purchase_order_view.php?id=' . $id);
} catch (Throwable $e) {
    action_fail($e, $back);
}
