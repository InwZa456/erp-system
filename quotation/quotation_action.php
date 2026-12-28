<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$uid    = (int)$_SESSION['user_id'];
$back   = 'quotation_view.php?id=' . $id;

try {
    expire_quotations();

    if ($action === 'send' || $action === 'reject') {
        db_tx(function () use ($id, $action) {
            $q = db_row("SELECT status, converted_so_id FROM quotations WHERE quotation_id=? FOR UPDATE", 'i', [$id]);
            if (!$q) {
                throw new ErpException('ไม่พบใบเสนอราคา');
            }
            if ($action === 'send') {
                if ($q['status'] !== 'draft') {
                    throw new ErpException('ส่งได้เฉพาะใบเสนอราคาสถานะ Draft');
                }
                db_exec("UPDATE quotations SET status='sent' WHERE quotation_id=?", 'i', [$id]);
            } else {
                if (!in_array($q['status'], ['draft', 'sent'], true) || $q['converted_so_id']) {
                    throw new ErpException('ปฏิเสธได้เฉพาะใบเสนอราคาที่ยังไม่ยืนยัน');
                }
                db_exec("UPDATE quotations SET status='rejected' WHERE quotation_id=?", 'i', [$id]);
            }
        });
        flash_set('success', $action === 'send' ? 'ทำเครื่องหมายว่าส่งให้ลูกค้าแล้ว' : 'บันทึกว่าลูกค้าปฏิเสธใบเสนอราคาแล้ว');
        redirect($back);
    }

    if ($action === 'confirm_sales') {
        // ยืนยันใบเสนอราคา -> สร้างใบสั่งขาย 1 ใบ (กดซ้ำ/กดพร้อมกัน ได้ใบเดิม ไม่เกิดใบซ้ำ)
        [$soId, $soNo, $created] = db_tx(function () use ($id, $uid) {
            $q = db_row("SELECT * FROM quotations WHERE quotation_id=? FOR UPDATE", 'i', [$id]);
            if (!$q) {
                throw new ErpException('ไม่พบใบเสนอราคา');
            }
            if ($q['converted_so_id']) {
                $so = db_row("SELECT sales_order_id, sales_order_no FROM sales_orders WHERE sales_order_id=?", 'i', [(int)$q['converted_so_id']]);
                return [(int)$so['sales_order_id'], $so['sales_order_no'], false];
            }
            if (!in_array($q['status'], ['draft', 'sent'], true)) {
                throw new ErpException('ยืนยันได้เฉพาะใบเสนอราคาสถานะ Draft/Sent ที่ยังไม่หมดอายุ');
            }
            $items = db_all("SELECT * FROM quotation_items WHERE quotation_id=? ORDER BY sort_order, item_id", 'i', [$id]);
            if (!$items) {
                throw new ErpException('ใบเสนอราคานี้ไม่มีรายการสินค้า');
            }
            $soNo = next_doc_no('SO');
            $soId = db_insert(
                "INSERT INTO sales_orders (sales_order_no, quotation_id, cust_no, sales_user_id, order_date, credit_days, payment_terms,
                        status, subtotal, discount_amount, vat_percent, vat_amount, grand_total, remark, created_by)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, ?, 'confirmed', ?, ?, ?, ?, ?, ?, ?)",
                'sisiisssssssi',
                [$soNo, $id, $q['cust_no'], (int)$q['sales_user_id'], (int)$q['credit_days'], $q['payment_terms'],
                 $q['subtotal'], $q['discount_amount'], $q['vat_percent'], $q['vat_amount'], $q['grand_total'], $q['remark'], $uid]
            );
            foreach ($items as $it) {
                db_exec(
                    "INSERT INTO sales_order_items (sales_order_id, item_no, item_name, quantity, unit_price, discount_amount, line_total, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    'issssssi',
                    [$soId, $it['item_no'], $it['item_name'], $it['quantity'], $it['unit_price'], $it['discount_amount'], $it['line_total'], (int)$it['sort_order']]
                );
            }
            db_exec("UPDATE quotations SET status='accepted', converted_so_id=? WHERE quotation_id=?", 'ii', [$soId, $id]);
            return [$soId, $soNo, true];
        });
        flash_set($created ? 'success' : 'info',
            $created ? "สร้างใบสั่งขาย $soNo จากใบเสนอราคาแล้ว" : "ใบเสนอราคานี้ถูกยืนยันแล้ว (ใบสั่งขาย $soNo) ไม่สร้างซ้ำ");
        redirect('../sales_order/sales_order_view.php?id=' . $soId);
    }

    throw new ErpException('คำสั่งไม่ถูกต้อง');
} catch (Throwable $e) {
    action_fail($e, $back);
}
