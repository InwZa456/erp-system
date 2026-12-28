<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

expire_quotations();
$id = (int)($_GET['id'] ?? 0);
$q = db_row("SELECT * FROM quotations WHERE quotation_id=?", 'i', [$id]);
if (!$q) {
    flash_set('danger', 'ไม่พบใบเสนอราคา');
    redirect('quotation_list.php');
}
if (!in_array($q['status'], ['draft', 'sent'], true) || $q['converted_so_id']) {
    flash_set('warning', 'ใบเสนอราคาที่ยืนยันแล้ว/หมดอายุ/ถูกปฏิเสธ แก้ไขไม่ได้');
    redirect('quotation_view.php?id=' . $id);
}
$lines = db_all(
    "SELECT item_no, quantity, unit_price, discount_amount FROM quotation_items WHERE quotation_id=? ORDER BY sort_order, item_id",
    'i',
    [$id]
);
$isEdit = true;
include __DIR__ . '/_quotation_form.php';
