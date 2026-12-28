<?php
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้
require_once __DIR__ . '/../comp/pdf_doc.php';

$id = (int)($_GET['id'] ?? 0);
$po = db_row(
    "SELECT po.*, s.sup_company, s.sup_contact, s.sup_telephone, s.sup_email,
            d.do_no, cu.username AS created_name, au.username AS approved_name
       FROM purchase_orders po
       LEFT JOIN suppliers s ON s.sup_no = po.sup_no
       LEFT JOIN delivery_orders d ON d.do_id = po.do_id
       LEFT JOIN users cu ON cu.user_id = po.created_by
       LEFT JOIN users au ON au.user_id = po.approved_by
      WHERE po.po_id = ?",
    'i',
    [$id]
);
if (!$po) {
    pdf_not_found('ไม่พบใบสั่งซื้อ');
}
$items = db_all("SELECT * FROM purchase_order_items WHERE po_id=? ORDER BY po_item_id", 'i', [$id]);

$rows = [];
foreach ($items as $i => $it) {
    $rows[] = [$i + 1, h($it['item_no'] . ' - ' . $it['item_name']), qty_fmt($it['quantity']),
               money($it['unit_cost']), money($it['line_total']), qty_fmt($it['qty_received'])];
}
$supInfo = h($po['sup_no'] . ' - ' . $po['sup_company'])
         . ($po['sup_contact'] ? '<br>ติดต่อ: ' . h($po['sup_contact']) : '')
         . ($po['sup_telephone'] ? '<br>โทร: ' . h($po['sup_telephone']) : '')
         . ($po['sup_email'] ? '<br>' . h($po['sup_email']) : '');

$html = '<h1>ใบสั่งซื้อ</h1><div class="sub">Purchase Order</div>'
      . pdf_info([
          ['เลขที่', h($po['po_no']), 'วันที่สั่ง', h($po['order_date'])],
          ['ผู้จำหน่าย', $supInfo, 'กำหนดรับของ', h($po['expected_date']) ?: '-'],
          ['ใบส่งของอ้างอิง', h($po['do_no']) ?: '-', 'สถานะ', pdf_status_text('PO', $po['status'])],
          ['ผู้สร้าง', h($po['created_name']) ?: '-', 'ผู้อนุมัติ', h($po['approved_name']) ?: '-'],
      ])
      . pdf_items_table(
          [['#', 'c'], ['สินค้า', ''], ['จำนวนสั่ง', 'r'], ['ราคาทุน/หน่วย', 'r'], ['รวม', 'r'], ['รับแล้ว', 'r']],
          $rows
      )
      . pdf_totals($po, false)
      . ($po['remark'] ? '<div class="note"><b>หมายเหตุ:</b> ' . nl2br(h($po['remark'])) . '</div>' : '')
      . pdf_signatures(['ผู้สั่งซื้อ', 'ผู้อนุมัติ']);

erp_pdf_output($html, $po['po_no'] . '.pdf');
