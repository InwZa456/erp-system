<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$uid  = (int)$_SESSION['user_id'];
$back = 'adjust_form.php';

try {
    if (!has_role('warehouse', 'admin')) {
        throw new ErpException('เฉพาะฝ่ายคลังปรับยอดสต็อกได้');
    }
    if (!nonce_consume('adj')) {
        flash_set('warning', 'ฟอร์มนี้ถูกบันทึกไปแล้ว ไม่ปรับซ้ำ');
        redirect('adjust_list.php');
    }
    $itemNo = trim((string)($_POST['item_no'] ?? ''));
    $newRaw = $_POST['new_qty'] ?? '';
    $reason = trim((string)($_POST['reason'] ?? ''));
    $remark = mb_substr(trim((string)($_POST['remark'] ?? '')), 0, 255);
    if ($itemNo === '') {
        throw new ErpException('กรุณาเลือกสินค้า');
    }
    if (!is_numeric($newRaw) || (float)$newRaw < 0 || floor((float)$newRaw) != (float)$newRaw) {
        throw new ErpException('จำนวนที่นับได้ต้องเป็นจำนวนเต็มไม่ติดลบ');
    }
    if ($reason === '') {
        throw new ErpException('กรุณาระบุสาเหตุการปรับยอด');
    }
    $newQty = (float)$newRaw;

    $adjNo = db_tx(function () use ($itemNo, $newQty, $reason, $remark, $uid) {
        $inv = lock_inventory([$itemNo]);
        $old = (float)$inv[$itemNo]['qty_on_hand'];
        $reserved = stock_reserved($itemNo);
        if ($newQty < $reserved) {
            throw new ErpException('ปรับต่ำกว่าจำนวนที่ถูกจองไว้ไม่ได้ (ถูกจอง ' . qty_fmt($reserved) . ' ชิ้น) — ยกเลิกใบสั่งขายที่จองก่อน');
        }
        $diff = $newQty - $old;
        if ($diff == 0.0) {
            throw new ErpException('จำนวนที่นับได้เท่ากับสต็อกในระบบ ไม่มีอะไรต้องปรับ');
        }
        $adjNo = next_doc_no('ADJ');
        $adjId = db_insert(
            "INSERT INTO stock_adjustments (adj_no, item_no, qty_before, qty_after, qty_diff, reason, remark, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            'ssdddssi',
            [$adjNo, $itemNo, $old, $newQty, $diff, $reason, $remark, $uid]
        );
        db_exec("UPDATE inventory SET qty_on_hand=? WHERE item_no=?", 'ds', [$newQty, $itemNo]);
        stock_move_add($itemNo, 'adjust', $diff, $newQty, 'ADJ', $adjId, $adjNo, $reason . ($remark !== '' ? ' - ' . $remark : ''), $uid);
        if ($diff > 0) {
            allocate_waiting([$itemNo]);   // ของเพิ่ม -> จองให้ใบส่งของที่รออยู่
        }
        return $adjNo;
    });
    flash_set('success', "บันทึกการปรับยอดสต็อก $adjNo แล้ว");
    redirect('adjust_list.php');
} catch (Throwable $e) {
    action_fail($e, $back);
}
