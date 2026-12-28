<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$uid    = (int)$_SESSION['user_id'];
$back   = 'delivery_order_view.php?id=' . $id;

try {
    if ($action === 'confirm_delivery') {
        /*
         * ส่งสินค้า: ตัดสต็อกจริง + บันทึกประวัติจ่ายออก
         * กดซ้ำ/กดพร้อมกัน: คำขอที่สองรอล็อกแถวใบส่งของ แล้วเห็นสถานะ done -> ไม่ตัดสต็อกรอบสอง
         */
        $doNo = db_tx(function () use ($id, $uid) {
            $do = db_row("SELECT * FROM delivery_orders WHERE do_id=? FOR UPDATE", 'i', [$id]);
            if (!$do) {
                throw new ErpException('ไม่พบใบส่งของ');
            }
            if ($do['status'] === 'done') {
                throw new ErpException('ใบส่งของ ' . $do['do_no'] . ' ส่งสินค้าไปแล้ว ไม่ตัดสต็อกซ้ำ');
            }
            if ($do['status'] !== 'ready') {
                throw new ErpException($do['status'] === 'waiting'
                    ? 'สินค้าไม่พอ ไม่สามารถส่งสินค้าได้ (ต้องจองครบทุกรายการก่อน)'
                    : 'ใบส่งของนี้ถูกยกเลิกแล้ว');
            }
            $items = db_all("SELECT * FROM delivery_order_items WHERE do_id=? ORDER BY item_no FOR UPDATE", 'i', [$id]);
            $inv = lock_inventory(array_column($items, 'item_no'));
            foreach ($items as $it) {
                $qty = (float)$it['qty_reserved'];
                if ($qty < (float)$it['qty_ordered']) {
                    throw new ErpException('สินค้า ' . $it['item_no'] . ' จองไม่ครบ ส่งสินค้าไม่ได้');
                }
                $onHand = (float)$inv[$it['item_no']]['qty_on_hand'];
                if ($onHand < $qty) {
                    throw new ErpException('สต็อกจริงของ ' . $it['item_no'] . ' ไม่พอ (มี ' . qty_fmt($onHand) . ' ต้องส่ง ' . qty_fmt($qty) . ')');
                }
            }
            foreach ($items as $it) {
                $qty = (float)$it['qty_reserved'];
                $new = (float)$inv[$it['item_no']]['qty_on_hand'] - $qty;
                db_exec("UPDATE inventory SET qty_on_hand=? WHERE item_no=?", 'ds', [$new, $it['item_no']]);
                stock_move_add($it['item_no'], 'out', $qty, $new, 'DO', $id, $do['do_no'], 'ส่งสินค้า', $uid);
                db_exec("UPDATE delivery_order_items SET qty_delivered=qty_reserved WHERE do_item_id=?", 'i', [(int)$it['do_item_id']]);
            }
            db_exec("UPDATE delivery_orders SET status='done', delivery_date=CURDATE(), validated_by=? WHERE do_id=?", 'ii', [$uid, $id]);
            db_exec("UPDATE sales_orders SET status='completed', delivery_date=CURDATE() WHERE sales_order_id=?", 'i', [(int)$do['sales_order_id']]);
            return $do['do_no'];
        });
        flash_set('success', "ส่งสินค้าตามใบส่งของ $doNo แล้ว สต็อกถูกตัดและบันทึกประวัติจ่ายออกแล้ว");
        redirect($back);
    }

    if ($action === 'recheck') {
        $ready = db_tx(function () use ($id) {
            $do = db_row("SELECT status FROM delivery_orders WHERE do_id=? FOR UPDATE", 'i', [$id]);
            if (!$do) {
                throw new ErpException('ไม่พบใบส่งของ');
            }
            if ($do['status'] !== 'waiting') {
                throw new ErpException('ตรวจสต็อกซ้ำได้เฉพาะใบส่งของที่รอของ');
            }
            $itemNos = array_column(db_all("SELECT item_no FROM delivery_order_items WHERE do_id=?", 'i', [$id]), 'item_no');
            return allocate_waiting($itemNos);
        });
        if (in_array($id, $ready, true)) {
            flash_set('success', 'จองสต็อกครบแล้ว ใบส่งของพร้อมส่ง (Ready)');
        } else {
            flash_set('info', 'ตรวจสต็อกใหม่แล้ว ยังมีสินค้าไม่พอบางรายการ');
        }
        redirect($back);
    }

    throw new ErpException('คำสั่งไม่ถูกต้อง');
} catch (Throwable $e) {
    action_fail($e, $back);
}
