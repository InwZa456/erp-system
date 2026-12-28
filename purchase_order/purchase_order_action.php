<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$uid    = (int)$_SESSION['user_id'];
$back   = 'purchase_order_view.php?id=' . $id;

try {
    $msg = db_tx(function () use ($id, $action, $uid) {
        $po = db_row("SELECT * FROM purchase_orders WHERE po_id=? FOR UPDATE", 'i', [$id]);
        if (!$po) {
            throw new ErpException('ไม่พบใบสั่งซื้อ');
        }

        if ($action === 'confirm') {
            if (!has_role('purchasing', 'admin')) {
                throw new ErpException('เฉพาะฝ่ายจัดซื้อยืนยันใบสั่งซื้อได้');
            }
            if ($po['status'] !== 'draft') {
                throw new ErpException('ยืนยันได้เฉพาะใบสั่งซื้อสถานะ Draft');
            }
            $limit = (float)erp_setting('po_approval_limit', 50000);
            if ((float)$po['grand_total'] > $limit) {
                db_exec("UPDATE purchase_orders SET status='pending_approval' WHERE po_id=?", 'i', [$id]);
                return 'ยอดรวม ' . money($po['grand_total']) . ' บาท เกินวงเงิน ' . money($limit) . ' บาท — ส่งให้ Admin อนุมัติแล้ว';
            }
            db_exec("UPDATE purchase_orders SET status='approved', approved_by=? WHERE po_id=?", 'ii', [$uid, $id]);
            return 'ยืนยันใบสั่งซื้อแล้ว (Approved) — ฝ่ายคลังรับของได้';
        }

        if ($action === 'approve') {
            if (!has_role('admin')) {
                throw new ErpException('เฉพาะ Admin อนุมัติใบสั่งซื้อได้');
            }
            if ($po['status'] !== 'pending_approval') {
                throw new ErpException('อนุมัติได้เฉพาะใบสั่งซื้อที่รออนุมัติ');
            }
            db_exec("UPDATE purchase_orders SET status='approved', approved_by=? WHERE po_id=?", 'ii', [$uid, $id]);
            return 'อนุมัติใบสั่งซื้อแล้ว — ฝ่ายคลังรับของได้';
        }

        if ($action === 'cancel') {
            if (!has_role('purchasing', 'warehouse', 'admin')) {
                throw new ErpException('ไม่มีสิทธิ์ยกเลิกใบสั่งซื้อ');
            }
            if (!in_array($po['status'], ['draft', 'pending_approval', 'approved'], true)) {
                throw new ErpException('ยกเลิกไม่ได้ ใบสั่งซื้อนี้รับของแล้วหรือปิดไปแล้ว');
            }
            $recv = (float)db_val("SELECT COALESCE(SUM(qty_received),0) FROM purchase_order_items WHERE po_id=?", 'i', [$id]);
            if ($recv > 0) {
                throw new ErpException('ยกเลิกไม่ได้ เพราะมีการรับของแล้ว');
            }
            db_exec("UPDATE purchase_orders SET status='cancelled' WHERE po_id=?", 'i', [$id]);
            return 'ยกเลิกใบสั่งซื้อแล้ว';
        }

        throw new ErpException('คำสั่งไม่ถูกต้อง');
    });
    flash_set('success', $msg);
    redirect($back);
} catch (Throwable $e) {
    action_fail($e, $back);
}
