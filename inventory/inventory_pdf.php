<?php
 
require_once __DIR__ . '/../mpdf/vendor/autoload.php';
 
$mpdf = new \Mpdf\Mpdf([
    'default_font' => 'sarabun',
    'default_font_size' => 20
]);

$mpdf->SetDocTemplate('../pdf_template/test template.pdf', true);

ob_start();


include "../config.php";
include "../user/auth_check.php";
$item_no = $_GET['item_no'];
$sql = "SELECT * FROM inventory LEFT JOIN suppliers ON inventory.sup_no = suppliers.sup_no WHERE item_no = '$item_no'";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
?>
 
<HTML>
    <h1 style = "text-align: center;">Inventory</h1>
    <table width = "100%">
        <tr>
            <td style="width:20%">
                <b>Item no</b>
            </td>
            <td style="width:30%">
                <?php echo $row['item_no']; ?>
            </td>
            <td rowspan="6" style="width:50%">
                <?php echo '<img src = "data:image/jpeg;base64,'.base64_encode($row["image_data"]).'" width ="300px">'; ?>
            </td>
        </tr>
        <tr>
            <td style="width:20%">
                <b>Item Name</b>
            </td>
            <td style="width:30%">
                <?php echo $row['item_name']; ?>
            </td>
        </tr>
        <tr>
            <td style="width:20%">
                <b>Price</b>
            </td>
            <td style="width:30%">
                <?php echo $row['price']; ?>
            </td>
        </tr>
        <tr>
            <td style="width:20%">
                <b>Location</b>
            </td>
            <td style="width:30%">
                <?php echo $row['location']; ?>
            </td>
        </tr>
        <tr>
            <td style="width:20%">
                <b>QTY</b>
            </td>
            <td style="width:30%">
                <?php echo $row['qty_on_hand']; ?>
            </td>
        </tr>
        <tr>
            <td style="width:20%">
                <b>Reorder Point</b>
            </td>
            <td style="width:30%">
                <?php echo $row['reorder_pt']; ?>
            </td>
        </tr>
    </table>
</HTML>
 
<?php
$html = ob_get_contents();
ob_end_clean();
 
$mpdf->WriteHTML($html);
$mpdf->Output();
?>