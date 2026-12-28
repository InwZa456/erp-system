<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$id     = (int)($_POST['quotation_id'] ?? 0);
$isEdit = $id > 0;
$back   = $isEdit ? 'quotation_edit.php?id=' . $id : 'quotation_form.php';
$uid    = (int)$_SESSION['user_id'];

try {
    if (!$isEdit && !nonce_consume('qt_new')) {
        flash_set('warning', 'แบบฟอร์มนี้ถูกบันทึกไปแล้ว (กันสร้างใบซ้ำ) กรุณาตรวจสอบในรายการ');
        redirect('quotation_list.php');
    }

    $cust   = trim((string)($_POST['cust_no'] ?? ''));
    $qdate  = (string)($_POST['quotation_date'] ?? '');
    $valid  = (string)($_POST['valid_until'] ?? '');
    $credit = max(0, (int)($_POST['credit_days'] ?? 0));
    $terms  = mb_substr(trim((string)($_POST['payment_terms'] ?? '')), 0, 100);
    $remark = trim((string)($_POST['remark'] ?? ''));
    $headDiscount = (float)($_POST['discount_amount'] ?? 0);

    if ($cust === '') {
        throw new ErpException('กรุณาเลือกลูกค้า');
    }
    if (!valid_date($qdate) || !valid_date($valid)) {
        throw new ErpException('รูปแบบวันที่ไม่ถูกต้อง');
    }
    if ($valid < $qdate) {
        throw new ErpException('วันที่ใช้ได้ถึง ต้องไม่ก่อนวันที่ใบเสนอราคา');
    }
    if ($headDiscount < 0) {
        throw new ErpException('ส่วนลดต้องไม่ติดลบ');
    }

    $itemNos = (array)($_POST['item_no'] ?? []);
    $qtys    = (array)($_POST['quantity'] ?? []);
    $prices  = (array)($_POST['unit_price'] ?? []);
    $discs   = (array)($_POST['line_discount'] ?? []);
    $lines = [];
    foreach ($itemNos as $i => $no) {
        $no = trim((string)$no);
        if ($no === '') {
            continue;
        }
        $qty   = parse_qty($qtys[$i] ?? 0, "จำนวนของสินค้า $no");
        $price = (float)($prices[$i] ?? 0);
        $disc  = (float)($discs[$i] ?? 0);
        if ($price < 0) {
            throw new ErpException("ราคาของสินค้า $no ต้องไม่ติดลบ");
        }
        if ($disc < 0 || $disc > $qty * $price) {
            throw new ErpException("ส่วนลดของสินค้า $no ไม่ถูกต้อง");
        }
        $lines[] = ['item_no' => $no, 'qty' => $qty, 'price' => $price, 'disc' => $disc];
    }
    if (!$lines) {
        throw new ErpException('ต้องมีรายการสินค้าอย่างน้อย 1 รายการ');
    }

    $savedId = db_tx(function () use ($isEdit, $id, $cust, $qdate, $valid, $credit, $terms, $remark, $headDiscount, $lines, $uid) {
        if (!db_row("SELECT cust_no FROM customer WHERE cust_no=?", 's', [$cust])) {
            throw new ErpException('ไม่พบลูกค้าที่เลือก');
        }
        $vatPercent = (float)erp_setting('vat_percent', 7);
        if ($isEdit) {
            $old = db_row("SELECT * FROM quotations WHERE quotation_id=? FOR UPDATE", 'i', [$id]);
            if (!$old) {
                throw new ErpException('ไม่พบใบเสนอราคา');
            }
            if (!in_array($old['status'], ['draft', 'sent'], true) || $old['converted_so_id']) {
                throw new ErpException('ใบเสนอราคานี้ยืนยันแล้ว แก้ไขไม่ได้');
            }
            $vatPercent = (float)$old['vat_percent'];
        }

        // คำนวณฝั่งเซิร์ฟเวอร์เสมอ (ไม่เชื่อยอดจากเบราว์เซอร์)
        $sub = 0.0;
        foreach ($lines as $k => $l) {
            $row = db_row("SELECT item_name FROM inventory WHERE item_no=?", 's', [$l['item_no']]);
            if (!$row) {
                throw new ErpException('ไม่พบสินค้า ' . $l['item_no']);
            }
            $lines[$k]['name'] = $row['item_name'];
            $lines[$k]['total'] = round($l['qty'] * $l['price'] - $l['disc'], 2);
            $sub += $lines[$k]['total'];
        }
        $t = calc_totals($sub, $headDiscount, $vatPercent);

        if ($isEdit) {
            db_exec(
                "UPDATE quotations SET cust_no=?, quotation_date=?, valid_until=?, credit_days=?, payment_terms=?,
                        subtotal=?, discount_amount=?, vat_percent=?, vat_amount=?, grand_total=?, remark=?
                  WHERE quotation_id=?",
                'sssisssssssi',
                [$cust, $qdate, $valid, $credit, $terms, num2($t['subtotal']), num2($t['discount']), num2($vatPercent), num2($t['vat']), num2($t['grand']), $remark, $id]
            );
            db_exec("DELETE FROM quotation_items WHERE quotation_id=?", 'i', [$id]);
            $qid = $id;
        } else {
            $no = next_doc_no('QT');
            $qid = db_insert(
                "INSERT INTO quotations (quotation_no, cust_no, sales_user_id, quotation_date, valid_until, credit_days, payment_terms,
                        status, subtotal, discount_amount, vat_percent, vat_amount, grand_total, remark, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?, ?)",
                'ssississsssssi',
                [$no, $cust, $uid, $qdate, $valid, $credit, $terms, num2($t['subtotal']), num2($t['discount']), num2($vatPercent), num2($t['vat']), num2($t['grand']), $remark, $uid]
            );
        }
        foreach ($lines as $i => $l) {
            db_exec(
                "INSERT INTO quotation_items (quotation_id, item_no, item_name, quantity, unit_price, discount_amount, line_total, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                'issssssi',
                [$qid, $l['item_no'], $l['name'], num2($l['qty']), num2($l['price']), num2($l['disc']), num2($l['total']), $i]
            );
        }
        return $qid;
    });

    flash_set('success', $isEdit ? 'บันทึกการแก้ไขใบเสนอราคาแล้ว' : 'สร้างใบเสนอราคาแล้ว');
    redirect('quotation_view.php?id=' . $savedId);
} catch (Throwable $e) {
    action_fail($e, $back);
}
