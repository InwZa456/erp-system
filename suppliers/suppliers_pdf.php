<?php
require_once __DIR__ . '/../mpdf/vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้

$supNo = trim($_GET['sup_no'] ?? '');
if ($supNo === '') {
  http_response_code(400);
  exit('ไม่พบ Supplier No');
}

$stmt = mysqli_prepare($conn, 'SELECT * FROM suppliers WHERE sup_no = ? LIMIT 1');
if (!$stmt) {
  http_response_code(500);
  exit('ไม่สามารถสร้างเอกสารได้');
}
mysqli_stmt_bind_param($stmt, 's', $supNo);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$row) {
  http_response_code(404);
  exit('ไม่พบข้อมูล Supplier');
}

$mpdf = new \Mpdf\Mpdf([
  'default_font' => 'sarabun',
  'default_font_size' => 20
]);
$mpdf->SetDocTemplate(__DIR__ . '/../pdf_template/test template.pdf', true);

ob_start();
?>
<HTML>
  <h1 style="text-align: center;">Supplier</h1>
  <table width="100%">
    <tr><td style="width: 30%;"><b>Supplier No</b></td><td><?php echo htmlspecialchars($row['sup_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Company</b></td><td><?php echo htmlspecialchars($row['sup_company'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Contact</b></td><td><?php echo htmlspecialchars($row['sup_contact'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Telephone</b></td><td><?php echo htmlspecialchars($row['sup_telephone'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Email</b></td><td><?php echo htmlspecialchars($row['sup_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
  </table>
</HTML>
<?php
$html = ob_get_contents();
ob_end_clean();
$mpdf->WriteHTML($html);
$mpdf->Output();
