<?php
/**
 * comp/erp_lib.php — ฟังก์ชันกลางของระบบ ERP
 *  - ฐานข้อมูล (prepared statement + transaction)
 *  - flash message / CSRF / nonce กันกดซ้ำ
 *  - เลขที่เอกสาร, คำนวณยอด, สต็อก (คงคลัง/จอง/จัดสรร)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/roles.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (isset($conn) && $conn instanceof mysqli) {
    $conn->set_charset('utf8mb4');
}
date_default_timezone_set('Asia/Bangkok');

/** ข้อผิดพลาดที่แสดงให้ผู้ใช้อ่านได้ (ไม่ใช่บั๊กของระบบ) */
class ErpException extends Exception
{
}

/* ----------------------------- ทั่วไป ----------------------------- */
function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
function money($v): string
{
    return number_format((float)$v, 2);
}
function qty_fmt($v): string
{
    $f = (float)$v;
    return $f == floor($f) ? number_format($f, 0) : number_format($f, 2);
}
function num2($v): string
{
    return number_format((float)$v, 2, '.', '');
}
function redirect(string $url)
{
    header('Location: ' . $url);
    exit;
}
function valid_date($s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', (string)$s);
    return $d && $d->format('Y-m-d') === $s;
}

/* ----------------------------- ฐานข้อมูล ----------------------------- */
function db(): mysqli
{
    return $GLOBALS['conn'];
}
function db_query(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $st = db()->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}
function db_all(string $sql, string $types = '', array $params = []): array
{
    $st = db_query($sql, $types, $params);
    $res = $st->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}
function db_row(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_all($sql, $types, $params);
    return $rows[0] ?? null;
}
function db_val(string $sql, string $types = '', array $params = [])
{
    $row = db_row($sql, $types, $params);
    return $row ? array_values($row)[0] : null;
}
function db_exec(string $sql, string $types = '', array $params = []): int
{
    $st = db_query($sql, $types, $params);
    $n = $st->affected_rows;
    $st->close();
    return (int)$n;
}
function db_insert(string $sql, string $types = '', array $params = []): int
{
    $st = db_query($sql, $types, $params);
    $id = $st->insert_id;
    $st->close();
    return (int)$id;
}
/** รันงานทั้งก้อนใน transaction เดียว (error = rollback ทั้งหมด) */
function db_tx(callable $fn)
{
    $c = db();
    // READ COMMITTED: ทุกคำสั่งในธุรกรรมเห็นข้อมูลล่าสุดที่ commit แล้ว
    // (ถ้าใช้ REPEATABLE READ ค่าเริ่มต้น คำขอที่รอล็อกอยู่อาจอ่านยอดจองจาก snapshot เก่า แล้วจองสินค้าซ้ำ)
    $c->query("SET TRANSACTION ISOLATION LEVEL READ COMMITTED");
    $c->begin_transaction();
    try {
        $r = $fn();
        $c->commit();
        return $r;
    } catch (Throwable $e) {
        $c->rollback();
        throw $e;
    }
}

/* ----------------------------- flash / action ----------------------------- */
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $msg];
}
function flash_render(): string
{
    $html = '';
    foreach (($_SESSION['flash'] ?? []) as $f) {
        $icons = ['success' => 'check', 'danger' => 'ban', 'warning' => 'exclamation-triangle', 'info' => 'info'];
        $t = isset($icons[$f['t']]) ? $f['t'] : 'info';
        $html .= '<div class="alert alert-' . $t . ' alert-dismissible fade show" role="alert">'
              . '<i class="fas fa-' . $icons[$t] . ' mr-2"></i>' . h($f['m'])
              . '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}
function action_fail(Throwable $e, string $back)
{
    if (!($e instanceof ErpException)) {
        error_log('[ERP] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }
    flash_set('danger', $e instanceof ErpException ? $e->getMessage() : 'เกิดข้อผิดพลาดของระบบ: ' . $e->getMessage());
    redirect($back);
}

/* ----------------------------- CSRF / nonce ----------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Invalid request (CSRF)');
    }
}
/** nonce ใช้ได้ครั้งเดียว — กันกดส่งฟอร์มซ้ำ (เช่น รับของซ้ำ, สร้างใบซ้ำ) */
function nonce_field(string $scope): string
{
    $t = bin2hex(random_bytes(16));
    $_SESSION['nonce'][$scope][$t] = time();
    if (count($_SESSION['nonce'][$scope]) > 20) {
        array_shift($_SESSION['nonce'][$scope]);
    }
    return '<input type="hidden" name="nonce" value="' . $t . '">';
}
function nonce_consume(string $scope): bool
{
    $t = $_POST['nonce'] ?? '';
    if (is_string($t) && isset($_SESSION['nonce'][$scope][$t])) {
        unset($_SESSION['nonce'][$scope][$t]);
        return true;
    }
    return false;
}

/* ----------------------------- ตั้งค่า / เลขเอกสาร / ยอดเงิน ----------------------------- */
function erp_setting(string $key, $default = null)
{
    $v = db_val("SELECT setting_value FROM erp_settings WHERE setting_key=?", 's', [$key]);
    return $v === null ? $default : $v;
}

/** เลขที่เอกสารถัดไป เช่น QT-2026-00001 (ต้องเรียกภายใน db_tx เพื่อล็อกแถวเลขรัน) */
function next_doc_no(string $type): string
{
    $y = (int)date('Y');
    db_exec("INSERT IGNORE INTO doc_running_no (doc_type, `year`, last_no) VALUES (?, ?, 0)", 'si', [$type, $y]);
    $last = (int)db_val("SELECT last_no FROM doc_running_no WHERE doc_type=? AND `year`=? FOR UPDATE", 'si', [$type, $y]);
    $n = $last + 1;
    db_exec("UPDATE doc_running_no SET last_no=? WHERE doc_type=? AND `year`=?", 'isi', [$n, $type, $y]);
    return sprintf('%s-%d-%05d', $type, $y, $n);
}

/** ยอดรวมหลังส่วนลด + VAT */
function calc_totals(float $subtotal, float $discount, float $vatPercent): array
{
    $subtotal = round($subtotal, 2);
    $discount = round(min(max($discount, 0), $subtotal), 2);
    $net = round($subtotal - $discount, 2);
    $vat = round($net * $vatPercent / 100, 2);
    return [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'net'      => $net,
        'vat'      => $vat,
        'grand'    => round($net + $vat, 2),
    ];
}

/** จำนวนสินค้าต้องเป็นจำนวนเต็มมากกว่า 0 (สต็อกเก็บเป็นจำนวนเต็ม) */
function parse_qty($v, string $label = 'จำนวน'): float
{
    if (!is_numeric($v)) {
        throw new ErpException("$label ต้องเป็นตัวเลข");
    }
    $q = (float)$v;
    if ($q <= 0) {
        throw new ErpException("$label ต้องมากกว่า 0");
    }
    if (floor($q) != $q) {
        throw new ErpException("$label ต้องเป็นจำนวนเต็ม");
    }
    return $q;
}

/* ----------------------------- สต็อก ----------------------------- */
/** ล็อกแถวสินค้า (เรียงตามรหัสเพื่อกัน deadlock) คืน [item_no => row] */
function lock_inventory(array $itemNos): array
{
    $itemNos = array_values(array_unique($itemNos));
    sort($itemNos, SORT_STRING);
    $out = [];
    foreach ($itemNos as $no) {
        $row = db_row("SELECT item_no, item_name, qty_on_hand, sup_no, price FROM inventory WHERE item_no=? FOR UPDATE", 's', [$no]);
        if (!$row) {
            throw new ErpException("ไม่พบสินค้า $no");
        }
        $out[$no] = $row;
    }
    return $out;
}

/** จำนวนที่ถูกจองโดยใบส่งของที่ยังไม่ส่ง (waiting/ready) */
function stock_reserved(string $itemNo): float
{
    return (float)db_val(
        "SELECT COALESCE(SUM(i.qty_reserved),0)
           FROM delivery_order_items i
           JOIN delivery_orders d ON d.do_id = i.do_id
          WHERE i.item_no = ? AND d.status IN ('waiting','ready')",
        's',
        [$itemNo]
    );
}

function stock_move_add(string $itemNo, string $type, float $qty, float $balanceAfter, string $refType, ?int $refId, ?string $refNo, ?string $remark, ?int $userId): void
{
    db_exec(
        "INSERT INTO stock_moves (move_date, item_no, move_type, quantity, balance_after, ref_type, ref_id, ref_no, remark, created_by)
         VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        'ssddsissi',
        [$itemNo, $type, $qty, $balanceAfter, $refType, $refId, $refNo, $remark, $userId]
    );
}

/** ถ้าจองครบทุกรายการ ให้ใบส่งของเปลี่ยนจาก waiting เป็น ready อัตโนมัติ */
function refresh_do_ready(int $doId): bool
{
    $short = (int)db_val("SELECT COUNT(*) FROM delivery_order_items WHERE do_id=? AND qty_reserved < qty_ordered", 'i', [$doId]);
    if ($short === 0) {
        return db_exec("UPDATE delivery_orders SET status='ready' WHERE do_id=? AND status='waiting'", 'i', [$doId]) > 0;
    }
    return false;
}

/**
 * จัดสรรสต็อกว่างให้ใบส่งของที่รอของอยู่ (ใบที่สร้างก่อนได้ก่อน)
 * เรียกหลังรับของ / ยกเลิกใบสั่งขาย / ปรับยอดเพิ่ม — ต้องอยู่ใน db_tx
 * คืนรายการ do_id ที่กลายเป็น ready
 */
function allocate_waiting(array $itemNos): array
{
    $touched = [];
    $inv = lock_inventory($itemNos);
    foreach ($inv as $no => $row) {
        $free = (float)$row['qty_on_hand'] - stock_reserved($no);
        if ($free <= 0) {
            continue;
        }
        $rows = db_all(
            "SELECT i.do_item_id, i.do_id, i.qty_ordered, i.qty_reserved
               FROM delivery_order_items i
               JOIN delivery_orders d ON d.do_id = i.do_id
              WHERE d.status = 'waiting' AND i.item_no = ? AND i.qty_reserved < i.qty_ordered
              ORDER BY d.created_at ASC, d.do_id ASC
                FOR UPDATE",
            's',
            [$no]
        );
        foreach ($rows as $r) {
            if ($free <= 0) {
                break;
            }
            $give = min($free, (float)$r['qty_ordered'] - (float)$r['qty_reserved']);
            if ($give <= 0) {
                continue;
            }
            db_exec("UPDATE delivery_order_items SET qty_reserved = qty_reserved + ? WHERE do_item_id=?", 'di', [$give, (int)$r['do_item_id']]);
            $free -= $give;
            $touched[(int)$r['do_id']] = true;
        }
    }
    $ready = [];
    foreach (array_keys($touched) as $doId) {
        if (refresh_do_ready($doId)) {
            $ready[] = $doId;
        }
    }
    return $ready;
}

/** รายการที่ใบส่งของยังขาด และยังไม่มีใบสั่งซื้อที่ค้างรับครอบคลุม */
function do_po_needs(int $doId): array
{
    $items = db_all(
        "SELECT i.item_no, i.item_name, i.qty_ordered, i.qty_reserved, inv.sup_no, inv.price
           FROM delivery_order_items i
           JOIN inventory inv ON inv.item_no = i.item_no
          WHERE i.do_id = ? ORDER BY i.item_no",
        'i',
        [$doId]
    );
    $needs = [];
    foreach ($items as $it) {
        $short = (float)$it['qty_ordered'] - (float)$it['qty_reserved'];
        if ($short <= 0) {
            continue;
        }
        $incoming = (float)db_val(
            "SELECT COALESCE(SUM(poi.quantity - poi.qty_received),0)
               FROM purchase_order_items poi
               JOIN purchase_orders po ON po.po_id = poi.po_id
              WHERE po.do_id = ? AND poi.item_no = ? AND po.status <> 'cancelled'",
            'is',
            [$doId, $it['item_no']]
        );
        $need = round($short - $incoming, 2);
        if ($need > 0) {
            $it['need'] = $need;
            $needs[] = $it;
        }
    }
    return $needs;
}

/** ใบเสนอราคาที่หมดอายุ (ยังไม่ได้ยืนยัน) -> expired */
function expire_quotations(): void
{
    db_exec("UPDATE quotations SET status='expired'
              WHERE status IN ('draft','sent') AND converted_so_id IS NULL AND valid_until < CURDATE()");
}

/* ----------------------------- รับคืนสินค้า (Sales Return) ----------------------------- */
/** รายการของใบส่งของ พร้อมจำนวนที่ส่งแล้ว / คืนไปแล้ว (ไม่นับใบรับคืนที่ยกเลิก) */
function return_lines(int $doId): array
{
    return db_all(
        "SELECT i.item_no, i.item_name, i.qty_delivered,
                COALESCE((SELECT SUM(ri.qty_returned)
                            FROM sales_return_items ri
                            JOIN sales_returns r ON r.return_id = ri.return_id
                           WHERE r.do_id = i.do_id AND ri.item_no = i.item_no AND r.status <> 'cancelled'), 0) AS already_returned
           FROM delivery_order_items i
          WHERE i.do_id = ? ORDER BY i.item_no",
        'i',
        [$doId]
    );
}

/** ราคาสุทธิต่อหน่วยของสินค้าในใบสั่งขาย (หลังส่วนลดรายบรรทัดและส่วนลดท้ายบิล ก่อน VAT) */
function so_net_unit_prices(int $soId): array
{
    $so = db_row("SELECT subtotal, discount_amount FROM sales_orders WHERE sales_order_id=?", 'i', [$soId]);
    if (!$so) {
        return [];
    }
    $factor = (float)$so['subtotal'] > 0 ? ((float)$so['subtotal'] - (float)$so['discount_amount']) / (float)$so['subtotal'] : 1.0;
    $map = [];
    $rows = db_all("SELECT item_no, SUM(line_total) AS tot, SUM(quantity) AS q FROM sales_order_items WHERE sales_order_id=? GROUP BY item_no", 'i', [$soId]);
    foreach ($rows as $r) {
        $map[$r['item_no']] = (float)$r['q'] > 0 ? round((float)$r['tot'] / (float)$r['q'] * $factor, 2) : 0.0;
    }
    return $map;
}
