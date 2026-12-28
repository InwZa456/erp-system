<?php
/**
 * comp/pdf_doc.php — ตัวช่วยสร้าง PDF เอกสาร ERP ด้วย mPDF
 * ใช้รูปแบบเดียวกับ customer_pdf.php: ฟอนต์ sarabun + pdf_template/test template.pdf
 */
require_once __DIR__ . '/../mpdf/vendor/autoload.php';
require_once __DIR__ . '/doc_ui.php';

function pdf_css(): string
{
    return '<style>
      h1 { text-align:center; font-size:24pt; margin:0 0 2pt 0; }
      .sub { text-align:center; color:#555555; margin-bottom:10pt; }
      table.info { width:100%; margin-bottom:8pt; }
      table.info td { padding:2pt 4pt; vertical-align:top; }
      table.items { width:100%; border-collapse:collapse; }
      table.items th { background-color:#e9ecef; border:1px solid #333333; padding:4pt; }
      table.items td { border:1px solid #333333; padding:4pt; vertical-align:top; }
      .r { text-align:right; }
      .c { text-align:center; }
      table.totals { width:45%; margin-left:55%; margin-top:6pt; border-collapse:collapse; }
      table.totals td { padding:2pt 4pt; }
      table.totals tr.grand td { border-top:1px solid #333333; font-weight:bold; }
      table.sign { width:100%; margin-top:30pt; }
      table.sign td { text-align:center; padding-top:30pt; }
      .note { margin-top:8pt; }
    </style>';
}

/** ตารางข้อมูลหัวเอกสาร 4 คอลัมน์: [ป้าย, ค่า(escape แล้ว), ป้าย, ค่า] */
function pdf_info(array $rows): string
{
    $html = '<table class="info">';
    foreach ($rows as $r) {
        $html .= '<tr><td style="width:17%"><b>' . h($r[0]) . '</b></td><td style="width:33%">' . $r[1] . '</td>'
              . '<td style="width:17%"><b>' . h($r[2] ?? '') . '</b></td><td style="width:33%">' . ($r[3] ?? '') . '</td></tr>';
    }
    return $html . '</table>';
}

/** $headers: [[ป้าย, class], ...]  $rows: แถวของเซลล์ (escape แล้ว) */
function pdf_items_table(array $headers, array $rows): string
{
    $html = '<table class="items"><thead><tr>';
    foreach ($headers as $hd) {
        $html .= '<th class="' . h($hd[1] ?? '') . '">' . h($hd[0]) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $html .= '<tr>';
        foreach ($r as $i => $cell) {
            $html .= '<td class="' . h($headers[$i][1] ?? '') . '">' . $cell . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table>';
}

function pdf_totals(array $d, bool $showDiscount = true): string
{
    $sub = (float)$d['subtotal'];
    $dis = (float)($d['discount_amount'] ?? 0);
    $html = '<table class="totals"><tbody>'
          . '<tr><td>รวมเป็นเงิน</td><td class="r">' . money($sub) . '</td></tr>';
    if ($showDiscount) {
        $html .= '<tr><td>ส่วนลด</td><td class="r">- ' . money($dis) . '</td></tr>'
               . '<tr><td>ยอดหลังหักส่วนลด</td><td class="r">' . money($sub - $dis) . '</td></tr>';
    }
    $html .= '<tr><td>VAT ' . h(rtrim(rtrim(number_format((float)$d['vat_percent'], 2), '0'), '.')) . '%</td><td class="r">' . money($d['vat_amount']) . '</td></tr>'
           . '<tr class="grand"><td>ยอดรวมสุทธิ</td><td class="r">' . money($d['grand_total']) . '</td></tr>'
           . '</tbody></table>';
    return $html;
}

function pdf_signatures(array $labels): string
{
    $w = (int)floor(100 / max(1, count($labels)));
    $html = '<table class="sign"><tr>';
    foreach ($labels as $l) {
        $html .= '<td style="width:' . $w . '%">______________________<br>' . h($l) . '<br>วันที่ ____/____/______</td>';
    }
    return $html . '</tr></table>';
}

function pdf_address(array $c, string $prefix = 'cust_'): string
{
    $line2 = trim(($c[$prefix . 'city'] ?? '') . ' ' . ($c[$prefix . 'state'] ?? '') . ' ' . ($c[$prefix . 'zip'] ?? ''));
    return h($c[$prefix . 'street'] ?? '') . ($line2 !== '' ? '<br>' . h($line2) : '');
}

function pdf_status_text(string $doc, string $status): string
{
    $l = erp_status_labels()[$doc][$status] ?? [$status];
    return h($l[0]);
}

/** ส่งออก PDF แสดงในเบราว์เซอร์ (เหมือน customer_pdf.php) แล้วจบการทำงาน */
function erp_pdf_output(string $bodyHtml, string $filename): void
{
    $filename = preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename);
    $mpdf = new \Mpdf\Mpdf([
        'default_font' => 'sarabun',
        'default_font_size' => 14,
    ]);
    $tpl = __DIR__ . '/../pdf_template/test template.pdf';
    if (is_file($tpl)) {
        $mpdf->SetDocTemplate($tpl, true);
    }
    $mpdf->SetTitle($filename);
    $mpdf->WriteHTML(pdf_css() . $bodyHtml);
    $mpdf->Output($filename, 'I');
    exit;
}

function pdf_not_found(string $msg): void
{
    http_response_code(404);
    exit($msg);
}
