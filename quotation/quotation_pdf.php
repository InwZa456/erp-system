<?php
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้
require_once __DIR__ . '/../comp/pdf_doc.php';

$id = (int)($_GET['id'] ?? 0);
$q = db_row(
    "SELECT q.*, c.cust_name, c.cust_street, c.cust_city, c.cust_state, c.cust_zip, u.username AS sales_name
       FROM quotations q
       JOIN customer c ON c.cust_no = q.cust_no
       LEFT JOIN users u ON u.user_id = q.sales_user_id
      WHERE q.quotation_id = ?",
    'i',
    [$id]
);
if (!$q) {
    pdf_not_found('ไม่พบใบเสนอราคา');
}
$items = db_all("SELECT * FROM quotation_items WHERE quotation_id=? ORDER BY sort_order, item_id", 'i', [$id]);

$rows = [];
foreach ($items as $i => $it) {
    $rows[] = [$i + 1, h($it['item_no'] . ' - ' . $it['item_name']), qty_fmt($it['quantity']),
               money($it['unit_price']), money($it['discount_amount']), money($it['line_total'])];
}

$html = '<h1>ใบเสนอราคา</h1><div class="sub">Quotation</div>'
      . pdf_info([
          ['เลขที่', h($q['quotation_no']), 'วันที่', h($q['quotation_date'])],
          ['ลูกค้า', h($q['cust_no'] . ' - ' . $q['cust_name']) . '<br>' . pdf_address($q), 'ใช้ได้ถึง', h($q['valid_until'])],
          ['พนักงานขาย', h($q['sales_name']), 'เครดิต', (int)$q['credit_days'] . ' วัน'],
          ['เงื่อนไขชำระเงิน', h($q['payment_terms']), 'สถานะ', pdf_status_text('QT', $q['status'])],
      ])
      . pdf_items_table(
          [['#', 'c'], ['สินค้า', ''], ['จำนวน', 'r'], ['ราคา/หน่วย', 'r'], ['ส่วนลด', 'r'], ['รวม', 'r']],
          $rows
      )
      . pdf_totals($q)
      . ($q['remark'] ? '<div class="note"><b>หมายเหตุ:</b> ' . nl2br(h($q['remark'])) . '</div>' : '')
      . pdf_signatures(['ผู้เสนอราคา', 'ลูกค้า (ผู้อนุมัติ)']);

erp_pdf_output($html, $q['quotation_no'] . '.pdf');
