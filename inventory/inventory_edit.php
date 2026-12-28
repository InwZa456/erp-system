<?php
session_start();
include "../config.php";
include "../user/auth_check.php";

/* =========================================================
   รับ old_item_no จาก URL
   ตัวอย่าง:
   inventory_edit.php?old_item_no=IT001
   ========================================================= */

if (!isset($_GET['old_item_no']) || $_GET['old_item_no'] === '') {
    echo "<script>
            alert('ไม่พบ Item No');
            window.location.href = 'inventory_list.php';
          </script>";
    exit;
}

$old_item_no = $_GET['old_item_no'];

/* =========================================================
   ดึงข้อมูล Inventory เดิม
   ========================================================= */

$old_item_no_safe = mysqli_real_escape_string($conn, $old_item_no);

$sql = "SELECT * 
        FROM inventory 
        WHERE item_no = '$old_item_no_safe'";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("SQL Error: " . mysqli_error($conn));
}

if (mysqli_num_rows($result) == 0) {
    echo "<script>
            alert('ไม่พบข้อมูล Inventory');
            window.location.href = 'inventory_list.php';
          </script>";
    exit;
}

$row = mysqli_fetch_assoc($result);

/* =========================================================
   เตรียมข้อมูลสำหรับแสดงผล
   ========================================================= */

$item_no = htmlspecialchars($row['item_no'] ?? '', ENT_QUOTES, 'UTF-8');
$item_name = htmlspecialchars($row['item_name'] ?? '', ENT_QUOTES, 'UTF-8');
$price = htmlspecialchars($row['price'] ?? '', ENT_QUOTES, 'UTF-8');
$location = htmlspecialchars($row['location'] ?? '', ENT_QUOTES, 'UTF-8');
$qty_on_hand = htmlspecialchars($row['qty_on_hand'] ?? '', ENT_QUOTES, 'UTF-8');
$reorder_pt = htmlspecialchars($row['reorder_pt'] ?? '', ENT_QUOTES, 'UTF-8');
$sup_no = $row['sup_no'] ?? '';

/* =========================================================
   เตรียมรูปเดิม
   ========================================================= */

$has_image = !empty($row['image_data']);

$image_src = '';

if ($has_image) {

    $image_type = !empty($row['image_type'])
        ? $row['image_type']
        : 'image/jpeg';

    $image_src = "data:" .
                 htmlspecialchars($image_type, ENT_QUOTES, 'UTF-8') .
                 ";base64," .
                 base64_encode($row['image_data']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>AdminLTE 3 | Edit Inventory</title>

    <?php
    include "../comp/css.php";
    ?>

</head>


<body class="hold-transition sidebar-mini layout-fixed">

<div class="wrapper">


    <!-- =====================================================
         Preloader
         ===================================================== -->
    <?php
    include "../comp/preloader.php";
    ?>


    <!-- =====================================================
         Navbar
         ===================================================== -->
    <?php
    include "../comp/navbar.php";
    ?>


    <!-- =====================================================
         Sidebar
         ===================================================== -->
    <?php
    include "../comp/aside.php";
    ?>


    <!-- =====================================================
         Content Wrapper
         ===================================================== -->
    <div class="content-wrapper">


        <!-- =================================================
             Content Header
             ================================================= -->
        <section class="content-header">

            <div class="container-fluid">

                <div class="row mb-2">

                    <div class="col-sm-6">

                        <h1>
                            Edit Inventory
                        </h1>

                    </div>


                    <div class="col-sm-6">

                        <ol class="breadcrumb float-sm-right">

                            <li class="breadcrumb-item">
                                <a href="#">
                                    Home
                                </a>
                            </li>

                            <li class="breadcrumb-item active">
                                Edit Inventory
                            </li>

                        </ol>

                    </div>

                </div>

            </div>

        </section>
        <!-- /.content-header -->



        <!-- =================================================
             Main Content
             ================================================= -->
        <section class="content">

            <div class="container-fluid">

                <div class="row">


                    <!-- =====================================
                         Left Column
                         ===================================== -->
                    <div class="col-md-8">


                        <!-- =================================
                             Card
                             ================================= -->
                        <div class="card card-primary">


                            <!-- Card Header -->
                            <div class="card-header">

                                <h3 class="card-title">

                                    <i class="fas fa-edit"></i>

                                    Edit Inventory Information

                                </h3>

                            </div>
                            <!-- /.card-header -->



                            <!-- =================================
                                 Form
                                 ================================= -->

                            <form
                                action="inventory_save.php?old_item_no=<?php echo urlencode($row['item_no']); ?>"
                                method="post"
                                enctype="multipart/form-data">


                                <div class="card-body">


                                    <!-- =================================
                                         Item No
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="item_no">
                                            Item No
                                        </label>

                                        <input
                                            type="text"
                                            name="item_no"
                                            id="item_no"
                                            class="form-control"
                                            value="<?php echo $item_no; ?>"
                                            placeholder="Enter item number"
                                            required>

                                    </div>



                                    <!-- =================================
                                         Item Name
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="item_name">
                                            Item Name
                                        </label>

                                        <input
                                            type="text"
                                            name="item_name"
                                            id="item_name"
                                            class="form-control"
                                            value="<?php echo $item_name; ?>"
                                            placeholder="Enter item name"
                                            required>

                                    </div>



                                    <!-- =================================
                                         Price
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="price">
                                            Price
                                        </label>


                                        <div class="input-group">

                                            <input
                                                type="number"
                                                name="price"
                                                id="price"
                                                class="form-control"
                                                value="<?php echo $price; ?>"
                                                placeholder="Enter price"
                                                step="0.01"
                                                min="0"
                                                required>


                                            <div class="input-group-append">

                                                <span class="input-group-text">
                                                    บาท
                                                </span>

                                            </div>

                                        </div>

                                    </div>



                                    <!-- =================================
                                         Location
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="location">
                                            Location
                                        </label>

                                        <input
                                            type="text"
                                            name="location"
                                            id="location"
                                            class="form-control"
                                            value="<?php echo $location; ?>"
                                            placeholder="Enter location"
                                            required>

                                    </div>



                                    <!-- =================================
                                         Quantity
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="qty_on_hand">
                                            Quantity on Hand
                                        </label>

                                        <input
                                            type="number"
                                            name="qty_on_hand"
                                            id="qty_on_hand" readonly title="แก้ยอดคงคลังผ่านเมนู Stock &rarr; Stock Adjustment"
                                            class="form-control"
                                            value="<?php echo $qty_on_hand; ?>"
                                            placeholder="Enter quantity"
                                            min="0"
                                            step="1"
                                            required>

                                    </div>



                                    <!-- =================================
                                         Reorder Point
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="reorder_pt">
                                            Reorder Point
                                        </label>

                                        <input
                                            type="number"
                                            name="reorder_pt"
                                            id="reorder_pt"
                                            class="form-control"
                                            value="<?php echo $reorder_pt; ?>"
                                            placeholder="Enter reorder point"
                                            min="0"
                                            step="1"
                                            required>

                                    </div>



                                    <!-- =================================
                                         Supplier
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="sup_no">
                                            Supplier
                                        </label>


                                        <?php

                                        $sql_supplier =
                                            "SELECT *
                                             FROM suppliers
                                             ORDER BY sup_company ASC";

                                        $result_supplier =
                                            mysqli_query(
                                                $conn,
                                                $sql_supplier
                                            );

                                        ?>


                                        <select
                                            name="sup_no"
                                            id="sup_no"
                                            class="form-control"
                                            required>


                                            <option value="">
                                                -- Select Supplier --
                                            </option>


                                            <?php

                                            while (
                                                $supplier =
                                                mysqli_fetch_assoc(
                                                    $result_supplier
                                                )
                                            ) {

                                                $supplier_no =
                                                    htmlspecialchars(
                                                        $supplier['sup_no'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    );

                                                $supplier_company =
                                                    htmlspecialchars(
                                                        $supplier['sup_company'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    );


                                                $selected =
                                                    ($supplier['sup_no'] == $sup_no)
                                                    ? 'selected'
                                                    : '';

                                                ?>

                                                <option
                                                    value="<?php echo $supplier_no; ?>"
                                                    <?php echo $selected; ?>>

                                                    <?php echo $supplier_company; ?>

                                                </option>

                                                <?php
                                            }

                                            ?>

                                        </select>

                                    </div>



                                    <!-- =================================
                                         Image
                                         ================================= -->

                                    <div class="form-group">

                                        <label for="uploadimage">
                                            Image
                                        </label>


                                        <div class="custom-file">

                                            <input
                                                type="file"
                                                name="myfile"
                                                class="custom-file-input"
                                                id="uploadimage"
                                                accept="image/*">


                                            <label
                                                class="custom-file-label"
                                                for="uploadimage">

                                                Choose new image

                                            </label>

                                        </div>


                                        <small class="form-text text-muted">

                                            ถ้าไม่เลือกรูปใหม่
                                            ระบบจะใช้รูปเดิม

                                        </small>

                                    </div>



                                    <!-- =================================
                                         Current Image
                                         ================================= -->

                                    <div class="form-group">

                                        <label>
                                            Image Preview
                                        </label>


                                        <div
                                            class="border rounded p-3 text-center"
                                            style="min-height: 220px;">


                                            <?php

                                            if ($has_image) {

                                                ?>

                                                <img
                                                    id="uploadpreview"
                                                    src="<?php echo $image_src; ?>"
                                                    alt="Image Preview"
                                                    style="
                                                        max-width: 300px;
                                                        max-height: 250px;
                                                        object-fit: contain;
                                                        border: 1px solid #ddd;
                                                        padding: 5px;
                                                    ">

                                                <?php

                                            } else {

                                                ?>

                                                <img
                                                    id="uploadpreview"
                                                    src=""
                                                    alt="Image Preview"
                                                    style="
                                                        max-width: 300px;
                                                        max-height: 250px;
                                                        object-fit: contain;
                                                        border: 1px solid #ddd;
                                                        padding: 5px;
                                                        display: none;
                                                    ">


                                                <div
                                                    id="noImageText"
                                                    class="text-muted">

                                                    <i class="fas fa-image fa-3x mb-3"></i>

                                                    <p>
                                                        No image available
                                                    </p>

                                                </div>

                                                <?php

                                            }

                                            ?>


                                            <?php

                                            if ($has_image) {

                                                ?>

                                                <div
                                                    id="noImageText"
                                                    class="text-muted"
                                                    style="display: none;">

                                                    <i class="fas fa-image fa-3x mb-3"></i>

                                                    <p>
                                                        No image selected
                                                    </p>

                                                </div>

                                                <?php

                                            }

                                            ?>

                                        </div>

                                    </div>


                                </div>
                                <!-- /.card-body -->



                                <!-- =================================
                                     Card Footer
                                     ================================= -->

                                <div class="card-footer">


                                    <button
                                        type="submit"
                                        class="btn btn-primary">

                                        <i class="fas fa-save"></i>

                                        Update

                                    </button>


                                    <a
                                        href="inventory_list.php"
                                        class="btn btn-secondary">

                                        <i class="fas fa-arrow-left"></i>

                                        Cancel

                                    </a>


                                </div>
                                <!-- /.card-footer -->


                            </form>
                            <!-- /.form -->


                        </div>
                        <!-- /.card -->


                    </div>
                    <!-- /.col-md-8 -->



                    <!-- =====================================
                         Right Column
                         ===================================== -->

                    <div class="col-md-4">


                        <div class="card card-info">


                            <!-- Card Header -->

                            <div class="card-header">

                                <h3 class="card-title">

                                    <i class="fas fa-image"></i>

                                    Image Preview

                                </h3>

                            </div>



                            <!-- Card Body -->

                            <div class="card-body text-center">


                                <?php

                                if ($has_image) {

                                    ?>

                                    <img
                                        id="uploadpreview2"
                                        src="<?php echo $image_src; ?>"
                                        alt="Preview"
                                        style="
                                            width: 100%;
                                            max-height: 300px;
                                            object-fit: contain;
                                        ">


                                    <div
                                        id="noImageText2"
                                        class="text-muted"
                                        style="display: none;">

                                        <i class="fas fa-image fa-3x mb-3"></i>

                                        <p>
                                            No image selected
                                        </p>

                                    </div>

                                    <?php

                                } else {

                                    ?>

                                    <img
                                        id="uploadpreview2"
                                        src=""
                                        alt="Preview"
                                        style="
                                            width: 100%;
                                            max-height: 300px;
                                            object-fit: contain;
                                            display: none;
                                        ">


                                    <div
                                        id="noImageText2"
                                        class="text-muted">

                                        <i class="fas fa-image fa-3x mb-3"></i>

                                        <p>
                                            No image available
                                        </p>

                                    </div>

                                    <?php

                                }

                                ?>

                            </div>
                            <!-- /.card-body -->


                        </div>
                        <!-- /.card -->


                    </div>
                    <!-- /.col-md-4 -->


                </div>
                <!-- /.row -->


            </div>
            <!-- /.container-fluid -->


        </section>
        <!-- /.content -->


    </div>
    <!-- /.content-wrapper -->



    <!-- =====================================================
         Footer
         ===================================================== -->

    <?php
    include "../comp/footer.php";
    ?>



    <!-- =====================================================
         Control Sidebar
         ===================================================== -->

    <aside class="control-sidebar control-sidebar-dark">
    </aside>



</div>
<!-- ./wrapper -->



<!-- =====================================================
     JavaScript
     ===================================================== -->

<?php
include "../comp/javascript.php";
?>



<script>

    /* =====================================================
       Preview New Image
       ===================================================== */

    function previewimage()
    {
        var fileInput =
            document.getElementById("uploadimage");

        var file =
            fileInput.files[0];


        if (file)
        {
            var reader =
                new FileReader();


            reader.onload =
                function(event)
                {
                    /* -------------------------------------
                       Preview ด้านซ้าย
                       ------------------------------------- */

                    var preview =
                        document.getElementById("uploadpreview");

                    preview.src =
                        event.target.result;

                    preview.style.display =
                        "block";


                    /* -------------------------------------
                       Preview ด้านขวา
                       ------------------------------------- */

                    var preview2 =
                        document.getElementById("uploadpreview2");

                    preview2.src =
                        event.target.result;

                    preview2.style.display =
                        "block";


                    /* -------------------------------------
                       ซ่อนข้อความ No Image
                       ------------------------------------- */

                    var noImageText =
                        document.getElementById("noImageText");

                    if (noImageText)
                    {
                        noImageText.style.display =
                            "none";
                    }


                    var noImageText2 =
                        document.getElementById("noImageText2");

                    if (noImageText2)
                    {
                        noImageText2.style.display =
                            "none";
                    }
                };


            reader.readAsDataURL(file);
        }
    }



    /* =====================================================
       File Input Change
       ===================================================== */

    document
        .getElementById("uploadimage")
        .addEventListener(
            "change",
            function(e)
            {
                var file =
                    e.target.files[0];


                var fileName =
                    file
                        ? file.name
                        : "Choose new image";


                var nextSibling =
                    e.target.nextElementSibling;


                if (nextSibling)
                {
                    nextSibling.innerText =
                        fileName;
                }


                if (file)
                {
                    previewimage();
                }
            }
        );

</script>


</body>

</html>