<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/erp_lib.php';

require_post();
$doId = (int)($_POST['do_id'] ?? 0);
$uid  = (int)$_SESSION['user_id'];
$back = 'sales_return_form.php?do_id=' . $doId;

try {
    if (!has_role('sales', 'admin')) {
        throw new ErpException('เฉพาะฝ่ายขายสร้างใบรับคืนสินค้าได้');
    }
    if (!nonce_consume('rt_new')) {
        flash_set('warning', 'แบบฟอร์มนี้ถูกบันทึกไปแล้ว (กันสร้างใบซ้ำ) กรุณาตรวจสอบในรายการ');
        redirect('sales_return_list.php');
    }
    $date   = (string)($_POST['return_date'] ?? '');
    $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 100);
    $remark = mb_substr(trim((string)($_POST['remark'] ?? '')), 0, 255);
    $qty    = (array)($_POST['qty'] ?? []);
    $cond   = (array)($_POST['cond'] ?? []);
    if (!valid_date($date)) {
        throw new ErpException('รูปแบบวันที่ไม่ถูกต้อง');
    }
    if ($reason === '') {
        throw new ErpException('กรุณาระบุสาเหตุการคืน');
    }

    $rid = db_tx(function () use ($doId, $uid, $date, $reason, $remark, $qty, $cond) {
        // ล็อกใบส่งของ: กันสร้างใบรับคืนพร้อมกันจนคืนเกินจำนวนที่ส่ง
        $do = db_row("SELECT * FROM delivery_orders WHERE do_id=? FOR UPDATE", 'i', [$doId]);
        if (!$do || $do['status'] !== 'done') {
            throw new ErpException('คืนสินค้าได้เฉพาะใบส่งของที่ส่งสินค้าแล้ว (Done)');
        }
        $so = db_row("SELECT sales_order_id, cust_no, vat_percent FROM sales_orders WHERE sales_order_id=?", 'i', [(int)$do['sales_order_id']]);
        $unit = so_net_unit_prices((int)$so['sales_order_id']);

        $items = [];
        $sub = 0.0;
        foreach (return_lines($doId) as $l) {
            $raw = $qty[$l['item_no']] ?? 0;
            if ($raw === '' || $raw === null || (is_numeric($raw) && (float)$raw == 0.0)) {
                continue;
            }
            $q = parse_qty($raw, 'จำนวนที่คืนของ ' . $l['item_no']);
            $max = (float)$l['qty_delivered'] - (float)$l['already_returned'];
            if ($q > $max) {
                throw new ErpException('คืนเกินจำนวนที่ส่ง: ' . $l['item_no'] . ' คืนได้อีกสูงสุด ' . qty_fmt($max) . ' แต่ระบุ ' . qty_fmt($q));
            }
            $c = ($cond[$l['item_no']] ?? 'good') === 'damaged' ? 'damaged' : 'good';
            $price = (float)($unit[$l['item_no']] ?? 0);
            $line = round($q * $price, 2);
            $sub += $line;
            $items[] = ['no' => $l['item_no'], 'name' => $l['item_name'], 'qty' => $q, 'cond' => $c, 'price' => $price, 'line' => $line];
        }
        if (!$items) {
            throw new ErpException('กรุณาระบุจำนวนที่คืนอย่างน้อย 1 รายการ');
        }
        $t = calc_totals($sub, 0, (float)$so['vat_percent']);

        $no = next_doc_no('RT');
        $rid = db_insert(
            "INSERT INTO sales_returns (return_no, do_id, sales_order_id, cust_no, return_date, status, reason, remark,
                    subtotal, vat_percent, vat_amount, grand_total, created_by)
             VALUES (?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?, ?)",
            'siissssssssi',
            [$no, $doId, (int)$so['sales_order_id'], $so['cust_no'], $date, $reason, $remark,
             num2($t['subtotal']), num2($so['vat_percent']), num2($t['vat']), num2($t['grand']), $uid]
        );
        foreach ($items as $it) {
            db_exec(
                "INSERT INTO sales_return_items (return_id, item_no, item_name, qty_returned, item_cond, unit_price, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                'issssss',
                [$rid, $it['no'], $it['name'], num2($it['qty']), $it['cond'], num2($it['price']), num2($it['line'])]
            );
        }
        return $rid;
    });
    flash_set('success', 'สร้างใบรับคืนสินค้าแล้ว — รอฝ่ายคลังยืนยันรับของคืน');
    redirect('sales_return_view.php?id=' . $rid);
} catch (Throwable $e) {
    action_fail($e, $back);
}
