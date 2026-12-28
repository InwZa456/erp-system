<?php
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้
require_once __DIR__ . '/../comp/pdf_doc.php';

$id = (int)($_GET['id'] ?? 0);
$r = db_row(
    "SELECT r.*, d.do_no, so.sales_order_no, c.cust_name, c.cust_street, c.cust_city, c.cust_state, c.cust_zip,
            cu.username AS created_name, ru.username AS received_name
       FROM sales_returns r
       JOIN delivery_orders d ON d.do_id = r.do_id
       JOIN sales_orders so ON so.sales_order_id = r.sales_order_id
       JOIN customer c ON c.cust_no = r.cust_no
       LEFT JOIN users cu ON cu.user_id = r.created_by
       LEFT JOIN users ru ON ru.user_id = r.received_by
      WHERE r.return_id = ?",
    'i',
    [$id]
);
if (!$r) {
    pdf_not_found('ไม่พบใบรับคืนสินค้า');
}
$items = db_all("SELECT * FROM sales_return_items WHERE return_id=? ORDER BY ret_item_id", 'i', [$id]);

$rows = [];
foreach ($items as $i => $it) {
    $rows[] = [$i + 1, h($it['item_no'] . ' - ' . $it['item_name']), qty_fmt($it['qty_returned']),
               $it['item_cond'] === 'good' ? 'ของดี (เข้าสต็อก)' : 'ของเสีย (ไม่เข้าสต็อก)',
               money($it['unit_price']), money($it['line_total'])];
}

$html = '<h1>ใบรับคืนสินค้า</h1><div class="sub">Sales Return / Credit Note</div>'
      . pdf_info([
          ['เลขที่', h($r['return_no']), 'วันที่คืน', h($r['return_date'])],
          ['ลูกค้า', h($r['cust_no'] . ' - ' . $r['cust_name']) . '<br>' . pdf_address($r), 'ใบส่งของ / ใบสั่งขาย', h($r['do_no'] . ' / ' . $r['sales_order_no'])],
          ['สาเหตุ', h($r['reason']) . ($r['remark'] ? '<br>' . h($r['remark']) : ''), 'สถานะ', pdf_status_text('RT', $r['status'])],
          ['ผู้ขอคืน', h($r['created_name']) ?: '-', 'ผู้รับของคืน', h($r['received_name']) ?: '-'],
      ])
      . pdf_items_table(
          [['#', 'c'], ['สินค้า', ''], ['จำนวนคืน', 'r'], ['สภาพ', ''], ['ราคาสุทธิ/หน่วย', 'r'], ['มูลค่า', 'r']],
          $rows
      )
      . pdf_totals($r, false)
      . '<div class="note">ยอดรวมสุทธิ = ยอดเครดิตคืนลูกค้า</div>'
      . pdf_signatures(['ผู้รับของคืน (ฝ่ายคลัง)', 'ลูกค้า / ผู้ส่งคืน']);

erp_pdf_output($html, $r['return_no'] . '.pdf');
