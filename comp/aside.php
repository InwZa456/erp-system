<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/roles.php';

$sidebarName  = $_SESSION["username"] ?? "";
$sidebarImage = "../dist/img/user2-160x160.jpg";
$sidebarRole  = erp_normalize_role($_SESSION["role_name"] ?? "");

if (isset($_SESSION["user_id"])) {

    require_once __DIR__ . "/../config.php";

    $sidebarStmt = mysqli_prepare(
        $conn,
        "SELECT u.username, e.firstname, e.lastname, e.image_type, e.image_data, r.role_name
           FROM users AS u
           LEFT JOIN employees AS e ON e.user_id = u.user_id
           LEFT JOIN roles AS r ON r.role_id = u.role_id
          WHERE u.user_id = ?
          LIMIT 1"
    );

    if ($sidebarStmt) {
        $sidebarUserId = (int)$_SESSION["user_id"];
        mysqli_stmt_bind_param($sidebarStmt, "i", $sidebarUserId);
        mysqli_stmt_execute($sidebarStmt);
        $sidebarResult  = mysqli_stmt_get_result($sidebarStmt);
        $sidebarProfile = $sidebarResult ? mysqli_fetch_assoc($sidebarResult) : null;
        mysqli_stmt_close($sidebarStmt);

        if ($sidebarProfile) {
            $sidebarRole = erp_normalize_role($sidebarProfile["role_name"] ?? "");

            // ชื่อที่แสดง: firstname + lastname ก่อน ถ้าไม่มีใช้ username
            $sidebarName = trim(($sidebarProfile["firstname"] ?? "") . " " . ($sidebarProfile["lastname"] ?? ""));
            if ($sidebarName === "") {
                $sidebarName = $sidebarProfile["username"];
            }

            if (!empty($sidebarProfile["image_data"])) {
                $imageType = !empty($sidebarProfile["image_type"]) ? $sidebarProfile["image_type"] : "image/jpeg";
                $sidebarImage = "data:" . htmlspecialchars($imageType, ENT_QUOTES, "UTF-8")
                              . ";base64," . base64_encode($sidebarProfile["image_data"]);
            }
        }
    }
}

/*
 * เมนู: [โมดูล(ชื่อโฟลเดอร์), ไอคอน, ชื่อเมนู, [[ชื่อ, ลิงก์, (ถ้าจำกัดเฉพาะบาง role)], ...]]
 * เมนูจะแสดงเฉพาะโมดูลที่ role ปัจจุบันเข้าได้ตาม comp/roles.php
 */
$sidebarMenu = [
    ['customer',       'fas fa-users',        'Customer',        [['Customer List', '../customer/customer_list.php']]],
    ['quotation',      'fas fa-file-invoice', 'Quotation',       [['Quotation List', '../quotation/quotation_list.php'], ['New Quotation', '../quotation/quotation_form.php']]],
    ['sales_order',    'fas fa-shopping-cart', 'Sale Orders',    [['Sale Order List', '../sales_order/sales_order_list.php']]],
    ['sales_return',   'fas fa-undo-alt',     'Sales Returns',   [['Return List', '../sales_return/sales_return_list.php'], ['New Return', '../sales_return/sales_return_form.php', ['sales', 'admin']]]],
    ['inventory',      'fas fa-edit',         'Inventory',       [['Inventory List', '../inventory/inventory_list.php'], ['Dashboard', '../inventory/dashboard.php']]],
    ['delivery_order', 'fas fa-dolly',        'Delivery Orders', [['Delivery Order List', '../delivery_order/delivery_order_list.php']]],
    ['purchase_order', 'fas fa-file-signature', 'Purchase Orders', [['Purchase Order List', '../purchase_order/purchase_order_list.php']]],
    ['suppliers',      'fas fa-truck',        'Supplier',        [['Supplier List', '../suppliers/suppliers_list.php']]],
    ['stock',          'fas fa-boxes',        'Stock',           [['Stock', '../stock/stock_list.php'], ['Stock History', '../stock/stock_moves.php'], ['Stock Adjustment', '../stock/adjust_list.php', ['warehouse', 'admin']]]],
    ['user',           'fas fa-user',         'User',            [['User List', '../user/user_list.php']]],
];
$sidebarModuleMap = erp_module_roles();
$sidebarCurrentModule = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
?>

<!-- Main Sidebar -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">

    <!-- Brand Logo -->
    <a href="../main/home.php" class="brand-link">
        <img src="../dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">AdminLTE 3</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">

        <!-- User Panel -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="<?php echo $sidebarImage; ?>" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="../main/edit_profile.php" class="d-block">
                    <?php echo htmlspecialchars($sidebarName, ENT_QUOTES, "UTF-8"); ?>
                </a>
            </div>
        </div>

        <!-- Logout -->
        <div class="px-3 mb-3">
            <a href="../user/logout.php" class="btn btn-danger btn-block">
                <i class="fas fa-sign-out-alt mr-2"></i>
                Logout
            </a>
        </div>

        <!-- Sidebar Search -->
        <div class="form-inline">
            <div class="input-group" data-widget="sidebar-search">
                <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
                <div class="input-group-append">
                    <button class="btn btn-sidebar">
                        <i class="fas fa-search fa-fw"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <?php foreach ($sidebarMenu as $m) :
                    [$mModule, $mIcon, $mLabel, $mItems] = $m;
                    if (!isset($sidebarModuleMap[$mModule]) || !in_array($sidebarRole, $sidebarModuleMap[$mModule], true)) {
                        continue;
                    }
                    $isOpen = ($sidebarCurrentModule === $mModule);
                ?>
                <li class="nav-item <?php echo $isOpen ? 'menu-open' : ''; ?>">
                    <a href="#" class="nav-link <?php echo $isOpen ? 'active' : ''; ?>">
                        <i class="nav-icon <?php echo $mIcon; ?>"></i>
                        <p>
                            <?php echo $mLabel; ?>
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php foreach ($mItems as $it) :
                            if (isset($it[2]) && !in_array($sidebarRole, $it[2], true)) {
                                continue;
                            }
                            $itemActive = (basename($it[1]) === basename($_SERVER['SCRIPT_NAME'] ?? ''));
                        ?>
                        <li class="nav-item">
                            <a href="<?php echo $it[1]; ?>" class="nav-link <?php echo $itemActive ? 'active' : ''; ?>">
                                <i class="far fa-circle nav-icon"></i>
                                <p><?php echo $it[0]; ?></p>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>

    </div>
</aside>
