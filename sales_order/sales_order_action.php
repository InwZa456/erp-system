<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$uid    = (int)$_SESSION['user_id'];
$back   = 'sales_order_view.php?id=' . $id;

try {
    if ($action === 'check_stock') {
        /*
         * ตรวจสต็อก + จอง + สร้างใบส่งของ (1 ใบสั่งขาย = 1 ใบส่งของที่ยัง active)
         * - รวมจำนวนของสินค้าเดียวกันหลายบรรทัดก่อนเช็ค
         * - ล็อกแถวสินค้าก่อนอ่านยอดจอง -> ใบสั่งขาย 2 ใบสั่งของชิ้นเดียวกัน ใบหลังจะเห็นยอดที่ถูกจองแล้ว
         * - กดซ้ำ/พร้อมกัน ได้ใบส่งของเดิม ไม่สร้างซ้ำ
         */
        [$doId, $doNo, $created, $doStatus] = db_tx(function () use ($id, $uid) {
            $so = db_row("SELECT * FROM sales_orders WHERE sales_order_id=? FOR UPDATE", 'i', [$id]);
            if (!$so) {
                throw new ErpException('ไม่พบใบสั่งขาย');
            }
            $exist = db_row("SELECT do_id, do_no, status FROM delivery_orders WHERE sales_order_id=? AND status<>'cancelled' ORDER BY do_id DESC LIMIT 1", 'i', [$id]);
            if ($exist) {
                return [(int)$exist['do_id'], $exist['do_no'], false, $exist['status']];
            }
            if ($so['status'] !== 'confirmed') {
                throw new ErpException('ตรวจสต็อกได้เฉพาะใบสั่งขายสถานะ Sales Order (ยืนยันแล้ว)');
            }
            $agg = db_all(
                "SELECT item_no, MAX(item_name) AS item_name, SUM(quantity) AS qty
                   FROM sales_order_items WHERE sales_order_id=? GROUP BY item_no ORDER BY item_no",
                'i',
                [$id]
            );
            if (!$agg) {
                throw new ErpException('ใบสั่งขายนี้ไม่มีรายการสินค้า');
            }
            $inv = lock_inventory(array_column($agg, 'item_no'));

            $doNo = next_doc_no('DO');
            $doId = db_insert(
                "INSERT INTO delivery_orders (do_no, sales_order_id, status, remark, created_by) VALUES (?, ?, 'waiting', ?, ?)",
                'sisi',
                [$doNo, $id, 'สร้างจากใบสั่งขาย ' . $so['sales_order_no'], $uid]
            );
            foreach ($agg as $a) {
                $available = max(0.0, (float)$inv[$a['item_no']]['qty_on_hand'] - stock_reserved($a['item_no']));
                $reserve = min((float)$a['qty'], $available);
                db_exec(
                    "INSERT INTO delivery_order_items (do_id, item_no, item_name, qty_ordered, qty_reserved, qty_delivered) VALUES (?, ?, ?, ?, ?, 0)",
                    'issss',
                    [$doId, $a['item_no'], $a['item_name'], num2($a['qty']), num2($reserve)]
                );
            }
            refresh_do_ready($doId);
            db_exec("UPDATE sales_orders SET status='processing' WHERE sales_order_id=?", 'i', [$id]);
            $st = db_val("SELECT status FROM delivery_orders WHERE do_id=?", 'i', [$doId]);
            return [$doId, $doNo, true, $st];
        });
        if (!$created) {
            flash_set('info', "ใบสั่งขายนี้มีใบส่งของ $doNo อยู่แล้ว ไม่สร้างซ้ำ");
        } elseif ($doStatus === 'ready') {
            flash_set('success', "ตรวจสต็อกแล้ว: สินค้าพอทุกรายการ จองครบ — สร้างใบส่งของ $doNo (พร้อมส่ง)");
        } else {
            flash_set('warning', "ตรวจสต็อกแล้ว: สินค้าบางรายการไม่พอ — สร้างใบส่งของ $doNo (รอของ) ฝ่ายคลังสามารถเปิดใบสั่งซื้อได้");
        }
        redirect($back);
    }

    if ($action === 'cancel') {
        db_tx(function () use ($id) {
            $so = db_row("SELECT status FROM sales_orders WHERE sales_order_id=? FOR UPDATE", 'i', [$id]);
            if (!$so) {
                throw new ErpException('ไม่พบใบสั่งขาย');
            }
            if (!in_array($so['status'], ['confirmed', 'processing'], true)) {
                throw new ErpException('ยกเลิกไม่ได้ ใบสั่งขายนี้ ' . ($so['status'] === 'completed' ? 'ส่งสินค้าเสร็จแล้ว' : 'ถูกยกเลิกไปแล้ว'));
            }
            $do = db_row("SELECT do_id FROM delivery_orders WHERE sales_order_id=? AND status IN ('waiting','ready') FOR UPDATE", 'i', [$id]);
            $itemNos = [];
            if ($do) {
                $itemNos = array_column(db_all("SELECT item_no FROM delivery_order_items WHERE do_id=?", 'i', [(int)$do['do_id']]), 'item_no');
                lock_inventory($itemNos);
                // ใบส่งของ cancelled -> ยอดจองของใบนี้หายไปจากการนับทันที
                db_exec("UPDATE delivery_orders SET status='cancelled' WHERE do_id=?", 'i', [(int)$do['do_id']]);
            }
            db_exec("UPDATE sales_orders SET status='cancelled' WHERE sales_order_id=?", 'i', [$id]);
            // ของที่ปล่อยคืน -> จัดสรรให้ใบส่งของอื่นที่รอของอยู่ (ใบที่สร้างก่อนได้ก่อน)
            if ($itemNos) {
                allocate_waiting($itemNos);
            }
        });
        flash_set('success', 'ยกเลิกใบสั่งขายแล้ว ของที่จองไว้ถูกปล่อยคืนให้ใบอื่นใช้ได้');
        redirect($back);
    }

    throw new ErpException('คำสั่งไม่ถูกต้อง');
} catch (Throwable $e) {
    action_fail($e, $back);
}
