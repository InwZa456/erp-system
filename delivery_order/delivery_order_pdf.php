<?php
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้
require_once __DIR__ . '/../comp/pdf_doc.php';

$id = (int)($_GET['id'] ?? 0);
$do = db_row(
    "SELECT d.*, so.sales_order_no, so.cust_no, c.cust_name, c.cust_street, c.cust_city, c.cust_state, c.cust_zip,
            c.ship_to_name, c.ship_to_street, c.ship_to_city, c.ship_to_state, c.ship_to_zip,
            vu.username AS validated_name
       FROM delivery_orders d
       JOIN sales_orders so ON so.sales_order_id = d.sales_order_id
       JOIN customer c ON c.cust_no = so.cust_no
       LEFT JOIN users vu ON vu.user_id = d.validated_by
      WHERE d.do_id = ?",
    'i',
    [$id]
);
if (!$do) {
    pdf_not_found('ไม่พบใบส่งของ');
}
$items = db_all("SELECT * FROM delivery_order_items WHERE do_id=? ORDER BY item_no", 'i', [$id]);

$rows = [];
foreach ($items as $i => $it) {
    $rows[] = [$i + 1, h($it['item_no'] . ' - ' . $it['item_name']), qty_fmt($it['qty_ordered']),
               qty_fmt($it['qty_reserved']), qty_fmt($it['qty_delivered'])];
}
$shipTo = trim((string)$do['ship_to_name']) !== ''
    ? h($do['ship_to_name']) . '<br>' . pdf_address($do, 'ship_to_')
    : pdf_address($do);

$html = '<h1>ใบส่งของ</h1><div class="sub">Delivery Order</div>'
      . pdf_info([
          ['เลขที่', h($do['do_no']), 'ใบสั่งขาย', h($do['sales_order_no'])],
          ['ลูกค้า', h($do['cust_no'] . ' - ' . $do['cust_name']), 'ส่งสินค้าที่', $shipTo],
          ['วันที่ส่ง', h($do['delivery_date']) ?: '-', 'ผู้ยืนยันส่ง', h($do['validated_name']) ?: '-'],
          ['สถานะ', pdf_status_text('DO', $do['status']), '', ''],
      ])
      . pdf_items_table(
          [['#', 'c'], ['สินค้า', ''], ['จำนวนสั่ง', 'r'], ['จองแล้ว', 'r'], ['ส่งแล้ว', 'r']],
          $rows
      )
      . ($do['remark'] ? '<div class="note"><b>หมายเหตุ:</b> ' . nl2br(h($do['remark'])) . '</div>' : '')
      . pdf_signatures(['ผู้ส่งของ (ฝ่ายคลัง)', 'ผู้รับของ']);

erp_pdf_output($html, $do['do_no'] . '.pdf');
