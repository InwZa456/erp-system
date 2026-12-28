<?php
/**
 * comp/doc_ui.php — ชิ้นส่วน UI ของ "หน้าเอกสาร" ให้หน้าตาเหมือนกันทุกใบ
 *   [ปุ่มคำสั่ง ชิดซ้าย]                         [แถบสถานะ ชิดขวา]
 * ใช้ doc_toolbar() ทุกหน้าเอกสาร (QT / SO / DO / PO) ทั้งหน้า view, form และ edit
 */
require_once __DIR__ . '/erp_lib.php';

function erp_status_labels(): array
{
    return [
        'QT' => [
            'draft'    => ['Draft Quotation', 'secondary'],
            'sent'     => ['Quotation Sent', 'info'],
            'accepted' => ['Sales Order', 'success'],
            'done'     => ['Done', 'success'],
            'rejected' => ['Rejected', 'danger'],
            'expired'  => ['Expired', 'warning'],
        ],
        'SO' => [
            'draft'      => ['Draft', 'secondary'],
            'confirmed'  => ['Sales Order', 'info'],
            'processing' => ['Delivery', 'primary'],
            'completed'  => ['Completed', 'success'],
            'cancelled'  => ['Cancelled', 'danger'],
        ],
        'DO' => [
            'waiting'   => ['Waiting Stock', 'warning'],
            'ready'     => ['Ready', 'info'],
            'done'      => ['Done', 'success'],
            'cancelled' => ['Cancelled', 'danger'],
        ],
        'PO' => [
            'draft'            => ['Draft', 'secondary'],
            'pending_approval' => ['Pending Approval', 'warning'],
            'approved'         => ['Approved', 'info'],
            'partial'          => ['Partially Received', 'primary'],
            'received'         => ['Received', 'success'],
            'cancelled'        => ['Cancelled', 'danger'],
        ],
        'RT' => [
            'draft'     => ['Return Requested', 'warning'],
            'received'  => ['Goods Received', 'success'],
            'cancelled' => ['Cancelled', 'danger'],
        ],
    ];
}

function erp_pipeline(string $doc): array
{
    return [
        'QT' => ['draft', 'sent', 'accepted', 'done'],
        'SO' => ['confirmed', 'processing', 'completed'],
        'DO' => ['waiting', 'ready', 'done'],
        'PO' => ['draft', 'pending_approval', 'approved', 'partial', 'received'],
        'RT' => ['draft', 'received'],
    ][$doc] ?? [];
}

function status_badge(string $doc, string $status): string
{
    $l = erp_status_labels()[$doc][$status] ?? [$status, 'secondary'];
    return '<span class="badge badge-' . $l[1] . '">' . h($l[0]) . '</span>';
}

/** แถบสถานะแบบลูกศร (ตำแหน่งเดียวกันทุกหน้า: มุมขวาของ toolbar) */
function doc_statusbar(string $doc, string $current): string
{
    $labels = erp_status_labels()[$doc] ?? [];
    $steps  = erp_pipeline($doc);
    $idx    = array_search($current, $steps, true);
    $html   = '<ol class="erp-steps">';
    if ($idx === false) {
        foreach ($steps as $s) {
            $html .= '<li>' . h($labels[$s][0] ?? $s) . '</li>';
        }
        $html .= '<li class="active danger">' . h($labels[$current][0] ?? $current) . '</li>';
    } else {
        foreach ($steps as $i => $s) {
            $cls = $i < $idx ? 'done' : ($i === $idx ? 'active' : '');
            $html .= '<li class="' . $cls . '">' . h($labels[$s][0] ?? $s) . '</li>';
        }
    }
    return $html . '</ol>';
}

function doc_button(array $b): string
{
    $cls   = 'btn ' . ($b['class'] ?? 'btn-secondary');
    $icon  = !empty($b['icon']) ? '<i class="' . h($b['icon']) . ' mr-1"></i>' : '';
    $label = $icon . h($b['label']);
    switch ($b['type'] ?? 'link') {
        case 'link':
            $tg = !empty($b['target']) ? ' target="' . h($b['target']) . '" rel="noopener"' : '';
            return '<a class="' . $cls . '" href="' . h($b['href']) . '"' . $tg . '>' . $label . '</a>';
        case 'submit':
            return '<button type="submit" form="' . h($b['form']) . '" class="' . $cls . '">' . $label . '</button>';
        case 'disabled':
            return '<span class="d-inline-block" tabindex="0" data-toggle="tooltip" title="' . h($b['title'] ?? '') . '">'
                 . '<button type="button" class="' . $cls . '" disabled style="pointer-events:none">' . $label . '</button></span>';
        case 'post':
            $confirm = !empty($b['confirm'])
                ? ' onsubmit="return confirm(\'' . h(addslashes($b['confirm'])) . '\');"' : '';
            $f = '<form method="post" action="' . h($b['action']) . '"' . $confirm . '>' . csrf_field();
            foreach (($b['fields'] ?? []) as $k => $v) {
                $f .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
            }
            return $f . '<button type="submit" class="' . $cls . '">' . $label . '</button></form>';
    }
    return '';
}

/** แถบบนของการ์ดเอกสาร: ปุ่มซ้าย / สถานะขวา */
function doc_toolbar(string $doc, string $status, array $buttons): string
{
    $html = '<div class="card-header doc-toolbar"><div class="doc-actions">';
    foreach ($buttons as $b) {
        $html .= doc_button($b);
    }
    return $html . '</div><div class="doc-status">' . doc_statusbar($doc, $status) . '</div></div>';
}

/** ตารางสรุปยอด: รวม / ส่วนลด / ก่อน VAT / VAT / รวมสุทธิ */
function doc_totals_table(array $d, bool $showDiscount = true): string
{
    $sub = (float)$d['subtotal'];
    $dis = (float)($d['discount_amount'] ?? 0);
    $html = '<table class="table table-sm doc-totals"><tbody>'
          . '<tr><td>รวมเป็นเงิน</td><td class="text-right">' . money($sub) . '</td></tr>';
    if ($showDiscount) {
        $html .= '<tr><td>ส่วนลด</td><td class="text-right">- ' . money($dis) . '</td></tr>'
               . '<tr><td>ยอดหลังหักส่วนลด</td><td class="text-right">' . money($sub - $dis) . '</td></tr>';
    }
    $html .= '<tr><td>VAT ' . h(rtrim(rtrim(number_format((float)$d['vat_percent'], 2), '0'), '.')) . '%</td><td class="text-right">' . money($d['vat_amount']) . '</td></tr>'
           . '<tr class="grand"><th>ยอดรวมสุทธิ</th><th class="text-right">' . money($d['grand_total']) . '</th></tr>'
           . '</tbody></table>';
    return $html;
}
