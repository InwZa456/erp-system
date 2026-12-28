<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Add Inventory</title>

  <?php
  include "../comp/css.php";
  include "../user/auth_check.php";
  ?>
</head>

<body class="hold-transition sidebar-mini layout-fixed">

  <div class="wrapper">

    <!-- Preloader -->
    <?php
    include "../comp/preloader.php";
    ?>

    <!-- Navbar -->
    <?php
    include "../comp/navbar.php";
    ?>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <?php
    include "../comp/aside.php";
    ?>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">

      <!-- Content Header -->
      <section class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">

            <div class="col-sm-6">
              <h1>Add Inventory</h1>
            </div>

            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item">
                  <a href="#">Home</a>
                </li>
                <li class="breadcrumb-item active">
                  Add Inventory
                </li>
              </ol>
            </div>

          </div>
        </div>
      </section>
      <!-- /.content-header -->


      <!-- Main content -->
      <section class="content">

        <div class="container-fluid">

          <div class="row">

            <!-- Left column -->
            <div class="col-md-8">

              <!-- Card -->
              <div class="card card-primary">

                <div class="card-header">
                  <h3 class="card-title">
                    Inventory Information
                  </h3>
                </div>

                <!-- Form -->
                <form action="inventory_insert.php"
                      method="post"
                      enctype="multipart/form-data">

                  <div class="card-body">

                    <!-- Item No -->
                    <div class="form-group">
                      <label for="item_no">
                        Item No
                      </label>

                      <input
                        type="text"
                        name="item_no"
                        id="item_no"
                        class="form-control"
                        placeholder="Enter item number"
                        required>
                    </div>


                    <!-- Item Name -->
                    <div class="form-group">
                      <label for="item_name">
                        Item Name
                      </label>

                      <input
                        type="text"
                        name="item_name"
                        id="item_name"
                        class="form-control"
                        placeholder="Enter item name"
                        required>
                    </div>


                    <!-- Price -->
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


                    <!-- Location -->
                    <div class="form-group">
                      <label for="location">
                        Location
                      </label>

                      <input
                        type="text"
                        name="location"
                        id="location"
                        class="form-control"
                        placeholder="Enter location"
                        required>
                    </div>


                    <!-- Quantity -->
                    <div class="form-group">
                      <label for="qty_on_hand">
                        Quantity on Hand
                      </label>

                      <input
                        type="number"
                        name="qty_on_hand"
                        id="qty_on_hand"
                        class="form-control"
                        placeholder="Enter quantity"
                        min="0"
                        required>
                    </div>


                    <!-- Reorder Point -->
                    <div class="form-group">
                      <label for="reorder_pt">
                        Reorder Point
                      </label>

                      <input
                        type="number"
                        name="reorder_pt"
                        id="reorder_pt"
                        class="form-control"
                        placeholder="Enter reorder point"
                        min="0"
                        required>
                    </div>


                    <!-- Supplier -->
                    <div class="form-group">

                      <label for="sup_no">
                        Supplier
                      </label>

                      <?php
                      include("../config.php");

                      $sql = "SELECT * FROM suppliers";
                      $result = mysqli_query($conn, $sql);
                      ?>

                      <select
                        name="sup_no"
                        id="sup_no"
                        class="form-control"
                        required
                        onclick = "ShowSupplier(this.value)"
                        >

                        <option value="">
                          -- Select Supplier --
                        </option>

                        <?php

                        while ($row = mysqli_fetch_assoc($result)) {

                          echo "<option value='" .
                               htmlspecialchars($row['sup_no']) .
                               "'>" .
                               htmlspecialchars($row['sup_company']) .
                               "</option>";
                        }

                        ?>

                      </select>

                      <div id="txtHint">
                        Supplier info will be listed here...

                      </div>

                    </div>


                    <!-- Image -->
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
                          accept="image/*"
                          onchange="previewimage();">

                        <label
                          class="custom-file-label"
                          for="uploadimage">
                          Choose image
                        </label>

                      </div>

                    </div>


                    <!-- Image Preview -->
                    <div class="form-group">

                      <label>
                        Image Preview
                      </label>

                      <div>
                        <img
                          id="uploadpreview"
                          src=""
                          alt="Image Preview"
                          style="
                            max-width: 200px;
                            max-height: 200px;
                            display: none;
                            border: 1px solid #ddd;
                            padding: 5px;
                          ">
                      </div>

                    </div>

                  </div>
                  <!-- /.card-body -->


                  <!-- Card Footer -->
                  <div class="card-footer">

                    <button
                      type="submit"
                      class="btn btn-primary">

                      <i class="fas fa-save"></i>
                      Submit

                    </button>

                    <button
                      type="reset"
                      class="btn btn-secondary"
                      onclick="clearPreview();">

                      <i class="fas fa-redo"></i>
                      Reset

                    </button>

                  </div>
                  <!-- /.card-footer -->

                </form>
                <!-- /.form -->

              </div>
              <!-- /.card -->

            </div>
            <!-- /.col-md-8 -->


            <!-- Right column -->
            <div class="col-md-4">

              <div class="card card-info">

                <div class="card-header">
                  <h3 class="card-title">
                    Image Preview
                  </h3>
                </div>

                <div class="card-body text-center">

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

                  <div id="noImageText"
                       class="text-muted">

                    <i class="fas fa-image fa-3x mb-3"></i>

                    <p>
                      No image selected
                    </p>

                  </div>

                </div>

              </div>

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


    <!-- Footer -->
    <?php
    include "../comp/footer.php";
    ?>


    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
    </aside>
    <!-- /.control-sidebar -->

  </div>
  <!-- ./wrapper -->


  <!-- JavaScript -->
  <?php
  include "../comp/javascript.php";
  ?>


  <!-- Preview Image Script -->
  <script>

    function previewimage()
    {
      var file =
        document.getElementById("uploadimage").files[0];

      if (file)
      {
        var reader = new FileReader();

        reader.onload = function(event)
        {
          // Preview ในฟอร์ม
          var preview =
            document.getElementById("uploadpreview");

          preview.src = event.target.result;
          preview.style.display = "block";


          // Preview ด้านขวา
          var preview2 =
            document.getElementById("uploadpreview2");

          preview2.src = event.target.result;
          preview2.style.display = "block";


          // ซ่อนข้อความ No image
          document.getElementById("noImageText")
            .style.display = "none";
        };

        reader.readAsDataURL(file);
      }
    }


    function clearPreview()
    {
      // Clear image preview
      document.getElementById("uploadpreview").src = "";
      document.getElementById("uploadpreview").style.display = "none";

      document.getElementById("uploadpreview2").src = "";
      document.getElementById("uploadpreview2").style.display = "none";

      document.getElementById("noImageText")
        .style.display = "block";
    }


    // แสดงชื่อไฟล์ใน custom file input
    document
      .getElementById("uploadimage")
      .addEventListener("change", function(e)
      {
        var fileName = e.target.files[0]
          ? e.target.files[0].name
          : "Choose image";

        var nextSibling = e.target.nextElementSibling;

        nextSibling.innerText = fileName;
      });

  </script>

</body>

</html>