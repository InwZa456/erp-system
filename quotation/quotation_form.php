<?php
require_once __DIR__ . '/../user/auth_check.php';
require_once __DIR__ . '/../comp/doc_ui.php';

$isEdit = false;
$q = [
    'quotation_id' => 0, 'quotation_no' => '(เลขที่จะถูกสร้างอัตโนมัติ)', 'cust_no' => '',
    'quotation_date' => date('Y-m-d'), 'valid_until' => date('Y-m-d', strtotime('+30 days')),
    'credit_days' => 30, 'payment_terms' => 'ชำระภายใน 30 วัน', 'discount_amount' => 0,
    'vat_percent' => (float)erp_setting('vat_percent', 7), 'remark' => '', 'status' => 'draft',
];
$lines = [['item_no' => '', 'quantity' => 1, 'unit_price' => '', 'discount_amount' => 0]];
include __DIR__ . '/_quotation_form.php';
