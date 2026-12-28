<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$uid    = (int)$_SESSION['user_id'];
$back   = 'sales_return_view.php?id=' . $id;

try {
    $msg = db_tx(function () use ($id, $action, $uid) {
        $r = db_row("SELECT * FROM sales_returns WHERE return_id=? FOR UPDATE", 'i', [$id]);
        if (!$r) {
            throw new ErpException('ไม่พบใบรับคืนสินค้า');
        }

        if ($action === 'receive') {
            if (!has_role('warehouse', 'admin')) {
                throw new ErpException('เฉพาะฝ่ายคลังยืนยันรับของคืนได้');
            }
            // กดซ้ำ/กดพร้อมกัน: คำขอที่สองเห็นสถานะ received แล้ว -> ไม่เพิ่มสต็อกซ้ำ
            if ($r['status'] === 'received') {
                throw new ErpException('ใบรับคืน ' . $r['return_no'] . ' รับของคืนไปแล้ว ไม่เพิ่มสต็อกซ้ำ');
            }
            if ($r['status'] !== 'draft') {
                throw new ErpException('ใบรับคืนนี้ถูกยกเลิกแล้ว');
            }
            $items = db_all("SELECT * FROM sales_return_items WHERE return_id=? ORDER BY item_no", 'i', [$id]);
            $good = array_values(array_filter($items, fn($i) => $i['item_cond'] === 'good'));
            $inv = $good ? lock_inventory(array_column($good, 'item_no')) : [];
            $touched = [];
            foreach ($good as $it) {
                $q = (float)$it['qty_returned'];
                $new = (float)$inv[$it['item_no']]['qty_on_hand'] + $q;
                db_exec("UPDATE inventory SET qty_on_hand=? WHERE item_no=?", 'ds', [$new, $it['item_no']]);
                $inv[$it['item_no']]['qty_on_hand'] = $new;
                stock_move_add($it['item_no'], 'in', $q, $new, 'RET', $id, $r['return_no'], 'รับคืนสินค้า: ' . $r['reason'], $uid);
                $touched[] = $it['item_no'];
            }
            db_exec("UPDATE sales_returns SET status='received', received_by=?, received_at=NOW() WHERE return_id=?", 'ii', [$uid, $id]);
            // ของดีที่คืนเข้ามา -> จัดสรรให้ใบส่งของที่ยังรอของอยู่
            if ($touched) {
                allocate_waiting($touched);
            }
            $bad = count($items) - count($good);
            return 'ยืนยันรับของคืนแล้ว สต็อกเพิ่มเฉพาะของดี' . ($bad > 0 ? " ($bad รายการเป็นของเสีย ไม่เข้าสต็อก)" : '');
        }

        if ($action === 'cancel') {
            if (!has_role('sales', 'warehouse', 'admin')) {
                throw new ErpException('ไม่มีสิทธิ์ยกเลิกใบรับคืน');
            }
            if ($r['status'] !== 'draft') {
                throw new ErpException($r['status'] === 'received' ? 'ยกเลิกไม่ได้ ใบรับคืนนี้รับของคืนเข้าสต็อกแล้ว' : 'ใบรับคืนนี้ถูกยกเลิกไปแล้ว');
            }
            db_exec("UPDATE sales_returns SET status='cancelled' WHERE return_id=?", 'i', [$id]);
            return 'ยกเลิกใบรับคืนสินค้าแล้ว (จำนวนที่คืนได้กลับมาเหมือนเดิม)';
        }

        throw new ErpException('คำสั่งไม่ถูกต้อง');
    });
    flash_set('success', $msg);
    redirect($back);
} catch (Throwable $e) {
    action_fail($e, $back);
}
