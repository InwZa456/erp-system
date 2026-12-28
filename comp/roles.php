<?php
// comp/roles.php — แหล่งเดียวของสิทธิ์ตามโมดูล (ชื่อโฟลเดอร์) ใช้ร่วมกันระหว่าง auth_check.php และ aside.php
if (!function_exists('erp_module_roles')) {

    function erp_module_roles(): array
    {
        return [
            'user'           => ['admin'],
            'customer'       => ['admin', 'sales'],
            'quotation'      => ['admin', 'sales'],
            'sales_order'    => ['admin', 'sales'],
            'sales_return'   => ['admin', 'sales', 'warehouse'],
            'inventory'      => ['admin', 'warehouse'],
            'delivery_order' => ['admin', 'warehouse'],
            'purchase_order' => ['admin', 'warehouse', 'purchasing'],
            'suppliers'      => ['admin', 'purchasing'],
            'stock'          => ['admin', 'sales', 'warehouse', 'purchasing'],
        ];
    }

    function erp_normalize_role($role): string
    {
        $role = strtolower(trim((string)$role));
        return $role === 'administrator' ? 'admin' : $role;
    }

    function erp_current_role(): string
    {
        return erp_normalize_role($_SESSION['role_name'] ?? '');
    }

    // ฝ่ายปัจจุบันเข้าโมดูลนี้ได้หรือไม่
    function can_access(string $module): bool
    {
        $map = erp_module_roles();
        return isset($map[$module]) && in_array(erp_current_role(), $map[$module], true);
    }

    // ฝ่ายปัจจุบันเป็นหนึ่งใน role ที่ระบุหรือไม่
    function has_role(string ...$roles): bool
    {
        return in_array(erp_current_role(), array_map('erp_normalize_role', $roles), true);
    }
}
