<?php
require_once __DIR__ . '/doc_ui.php';
require_once __DIR__ . '/../mpdf/vendor/autoload.php';

function erp_document_pdf(string $type, array $doc, array $details, array $columns, array $items, array $totals = []): void
{
    $titles = [
        'QT' => 'Quotation',
        'SO' => 'Sales Order',
        'DO' => 'Delivery Order',
        'PO' => 'Purchase Order',
    ];
    $title = $titles[$type] ?? 'Document';
    $status = erp_status_labels()[$type][$doc['status'] ?? ''] ?? [($doc['status'] ?? ''), ''];
    $documentNo = (string)($doc['document_no'] ?? '');

    $html = '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><style>
        body { font-family: sarabun; font-size: 11pt; color: #222; }
        h1 { text-align: center; font-size: 20pt; margin: 0 0 4pt; }
        .doc-no { text-align: center; font-size: 13pt; margin: 0 0 16pt; }
        .details, .items, .totals { width: 100%; border-collapse: collapse; }
        .details { margin-bottom: 14pt; }
        .details td { padding: 4pt 6pt; vertical-align: top; }
        .details td:first-child { width: 26%; font-weight: bold; }
        .items th, .items td { border: 1px solid #999; padding: 5pt; }
        .items th { background: #eee; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 55%; margin: 12pt 0 0 auto; }
        .totals td { padding: 4pt 6pt; }
        .grand td { font-weight: bold; font-size: 12pt; }
        .signatures { width: 100%; margin-top: 48pt; page-break-inside: avoid; }
        .signatures td { width: 50%; text-align: center; padding: 0 24pt; }
        .signatures .signature-line { width: 200pt; height: 30pt; margin: 0 auto; border-bottom: 1px solid #555; }
        .signatures .signature-label { padding-top: 4pt; }
    </style></head><body>';
    $html .= '<h1>' . h($title) . '</h1><div class="doc-no">' . h($documentNo) . '</div>';
    $html .= '<table class="details"><tbody>';
    foreach ($details as $label => $value) {
        $value = trim((string)$value);
        $html .= '<tr><td>' . h($label) . '</td><td>' . ($value === '' ? '-' : nl2br(h($value))) . '</td></tr>';
    }
    $html .= '<tr><td>สถานะ</td><td>' . h($status[0]) . '</td></tr>';
    $html .= '</tbody></table><table class="items"><thead><tr>';
    foreach ($columns as $column) {
        $class = ($column['format'] ?? '') === 'text' ? '' : ' class="num"';
        $html .= '<th' . $class . '>' . h($column['label']) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($items as $item) {
        $html .= '<tr>';
        foreach ($columns as $column) {
            $value = $item[$column['key']] ?? '';
            switch ($column['format'] ?? 'text') {
                case 'qty':
                    $value = qty_fmt($value);
                    break;
                case 'money':
                    $value = money($value);
                    break;
                default:
                    $value = h($value);
            }
            $class = ($column['format'] ?? '') === 'text' ? '' : ' class="num"';
            $html .= '<td' . $class . '>' . $value . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    if ($totals) {
        $html .= '<table class="totals"><tbody>';
        foreach ($totals as $index => $total) {
            $class = $index === count($totals) - 1 ? ' class="grand"' : '';
            $html .= '<tr' . $class . '><td>' . h($total[0]) . '</td><td class="num">' . money($total[1]) . '</td></tr>';
        }
        $html .= '</tbody></table>';
    }
    $html .= '<table class="signatures"><tbody><tr>';
    $signatures = [
        ['ผู้จัดทำ', $doc['prepared_by'] ?? ''],
        ['ผู้อนุมัติ / ผู้รับ', $doc['approved_by'] ?? ''],
    ];
    $html .= '<tr>';
    foreach ($signatures as $_) {
        $html .= '<td><div class="signature-line"></div></td>';
    }
    $html .= '</tr><tr>';
    foreach ($signatures as $signature) {
        $name = trim((string)$signature[1]);
        $html .= '<td class="signature-label">'
            . h($signature[0]) . ($name !== '' ? '<br>' . h($name) : '') . '</td>';
    }
    $html .= '</tr></tbody></table>';
    $html .= '</body></html>';

    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'default_font' => 'sarabun',
        'default_font_size' => 11,
    ]);
    $mpdf->SetDocTemplate(__DIR__ . '/../pdf_template/test template.pdf', true);
    $mpdf->SetTitle($title . ' ' . $documentNo);
    $mpdf->WriteHTML($html);

    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $documentNo);
    $mpdf->Output(($filename ?: 'document') . '.pdf', \Mpdf\Output\Destination::INLINE);
}
