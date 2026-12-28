<?php
require_once __DIR__ . '/../mpdf/vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../user/auth_check.php';   // ต้องล็อกอินและมีสิทธิ์โมดูลนี้

$custNo = trim($_GET['cust_no'] ?? '');
if ($custNo === '') {
  http_response_code(400);
  exit('ไม่พบ Customer No');
}

$stmt = mysqli_prepare($conn, 'SELECT * FROM customer WHERE cust_no = ? LIMIT 1');
if (!$stmt) {
  http_response_code(500);
  exit('ไม่สามารถสร้างเอกสารได้');
}
mysqli_stmt_bind_param($stmt, 's', $custNo);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$row) {
  http_response_code(404);
  exit('ไม่พบข้อมูล Customer');
}

$imageHtml = '';
if (!empty($row['image_data'])) {
  $imageType = !empty($row['image_type']) ? $row['image_type'] : 'image/jpeg';
  $imageHtml = '<img src="data:' . htmlspecialchars($imageType, ENT_QUOTES, 'UTF-8') . ';base64,' . base64_encode($row['image_data']) . '" width="300">';
}

$mpdf = new \Mpdf\Mpdf([
  'default_font' => 'sarabun',
  'default_font_size' => 20
]);
$mpdf->SetDocTemplate(__DIR__ . '/../pdf_template/test template.pdf', true);

ob_start();
?>
<HTML>
  <h1 style="text-align: center;">Customer</h1>
  <table width="100%">
    <tr><td style="width: 30%;"><b>Customer No</b></td><td><?php echo htmlspecialchars($row['cust_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Customer Name</b></td><td><?php echo htmlspecialchars($row['cust_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Street</b></td><td><?php echo htmlspecialchars($row['cust_street'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>City</b></td><td><?php echo htmlspecialchars($row['cust_city'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>State</b></td><td><?php echo htmlspecialchars($row['cust_state'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>ZIP</b></td><td><?php echo htmlspecialchars($row['cust_zip'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Ship To Name</b></td><td><?php echo htmlspecialchars($row['ship_to_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Ship To Street</b></td><td><?php echo htmlspecialchars($row['ship_to_street'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Ship To City</b></td><td><?php echo htmlspecialchars($row['ship_to_city'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Ship To State</b></td><td><?php echo htmlspecialchars($row['ship_to_state'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Ship To ZIP</b></td><td><?php echo htmlspecialchars($row['ship_to_zip'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Credit Limit</b></td><td><?php echo htmlspecialchars($row['credit_limit'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Last Revised</b></td><td><?php echo htmlspecialchars($row['last_revised'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Credit Terms</b></td><td><?php echo htmlspecialchars($row['credit_terms'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr>
    <tr><td><b>Image</b></td><td><?php echo $imageHtml; ?></td></tr>
  </table>
</HTML>
<?php
$html = ob_get_contents();
ob_end_clean();
$mpdf->WriteHTML($html);
$mpdf->Output();
