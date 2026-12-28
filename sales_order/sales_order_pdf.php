<?php
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้
require_once __DIR__ . '/../comp/pdf_doc.php';

$id = (int)($_GET['id'] ?? 0);
$so = db_row(
    "SELECT so.*, c.cust_name, c.cust_street, c.cust_city, c.cust_state, c.cust_zip,
            c.ship_to_name, c.ship_to_street, c.ship_to_city, c.ship_to_state, c.ship_to_zip,
            q.quotation_no, u.username AS sales_name
       FROM sales_orders so
       JOIN customer c ON c.cust_no = so.cust_no
       LEFT JOIN quotations q ON q.quotation_id = so.quotation_id
       LEFT JOIN users u ON u.user_id = so.sales_user_id
      WHERE so.sales_order_id = ?",
    'i',
    [$id]
);
if (!$so) {
    pdf_not_found('ไม่พบใบสั่งขาย');
}
$items = db_all("SELECT * FROM sales_order_items WHERE sales_order_id=? ORDER BY sort_order, sales_order_item_id", 'i', [$id]);

$rows = [];
foreach ($items as $i => $it) {
    $rows[] = [$i + 1, h($it['item_no'] . ' - ' . $it['item_name']), qty_fmt($it['quantity']),
               money($it['unit_price']), money($it['discount_amount']), money($it['line_total'])];
}
$shipTo = trim((string)$so['ship_to_name']) !== ''
    ? h($so['ship_to_name']) . '<br>' . pdf_address($so, 'ship_to_')
    : '-';

$html = '<h1>ใบสั่งขาย</h1><div class="sub">Sales Order</div>'
      . pdf_info([
          ['เลขที่', h($so['sales_order_no']), 'วันที่สั่งซื้อ', h($so['order_date'])],
          ['ลูกค้า', h($so['cust_no'] . ' - ' . $so['cust_name']) . '<br>' . pdf_address($so), 'ส่งสินค้าที่', $shipTo],
          ['ใบเสนอราคา', h($so['quotation_no']) ?: '-', 'วันที่ส่งของ', h($so['delivery_date']) ?: '-'],
          ['พนักงานขาย', h($so['sales_name']), 'เครดิต / ชำระเงิน', (int)$so['credit_days'] . ' วัน / ' . h($so['payment_terms'])],
          ['สถานะ', pdf_status_text('SO', $so['status']), '', ''],
      ])
      . pdf_items_table(
          [['#', 'c'], ['สินค้า', ''], ['จำนวน', 'r'], ['ราคา/หน่วย', 'r'], ['ส่วนลด', 'r'], ['รวม', 'r']],
          $rows
      )
      . pdf_totals($so)
      . ($so['remark'] ? '<div class="note"><b>หมายเหตุ:</b> ' . nl2br(h($so['remark'])) . '</div>' : '')
      . pdf_signatures(['ผู้อนุมัติขาย', 'ลูกค้า']);

erp_pdf_output($html, $so['sales_order_no'] . '.pdf');
