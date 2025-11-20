<?php
// api/orders.php
require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $mode = $_GET['mode'] ?? 'list_all';

    // Customer: cek pesanan terakhir berdasarkan token meja
    if ($mode === 'by_token') {
        $token = $mysqli->real_escape_string($_GET['token'] ?? '');
        if (!$token) json_response(['error' => 'Token wajib'], 400);

        $sql = "SELECT * FROM orders WHERE table_token='$token' ORDER BY created_at DESC LIMIT 1";
        $res = $mysqli->query($sql);
        $order = $res->fetch_assoc();
        if (!$order) json_response(null); // belum pernah pesan

        $oid = (int)$order['id'];
        $itemsRes = $mysqli->query("SELECT * FROM order_items WHERE order_id=$oid");
        $items = [];
        while ($it = $itemsRes->fetch_assoc()) {
            $it['price'] = (int)$it['price'];
            $it['qty'] = (int)$it['qty'];
            $items[] = $it;
        }

        $order['subtotal'] = (int)$order['subtotal'];
        $order['tax'] = (int)$order['tax'];
        $order['total'] = (int)$order['total'];
        $order['paid'] = (int)$order['paid'];
        $order['items'] = $items;
        json_response($order);
    }

    // Kasir: list semua pesanan
    $sql = "SELECT o.*, t.number AS table_number
            FROM orders o
            LEFT JOIN tables t ON t.id = o.table_id
            ORDER BY o.created_at DESC";
    $res = $mysqli->query($sql);
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $oid = (int)$row['id'];
        $itemsRes = $mysqli->query("SELECT * FROM order_items WHERE order_id=$oid");
        $items = [];
        while ($it = $itemsRes->fetch_assoc()) {
            $it['price'] = (int)$it['price'];
            $it['qty'] = (int)$it['qty'];
            $items[] = $it;
        }
        $row['subtotal'] = (int)$row['subtotal'];
        $row['tax'] = (int)$row['tax'];
        $row['total'] = (int)$row['total'];
        $row['paid'] = (int)$row['paid'];
        $row['items'] = $items;
        $rows[] = $row;
    }
    json_response($rows);
}

if ($method === 'POST') {

    $data = get_json_input();
    $action = $data['action'] ?? '';

    // Customer buat pesanan
    if ($action === 'create') {
        $token = $mysqli->real_escape_string($data['token'] ?? '');
        $items = $data['items'] ?? [];
        if (!$token || !is_array($items) || count($items) === 0) {
            json_response(['error' => 'Token dan item wajib'], 400);
        }

        // Cari table_id dari token (kalau ada di tabel tables)
        $res = $mysqli->query("SELECT id, number FROM tables WHERE token='$token'");
        $table = $res->fetch_assoc();
        $tableId = $table ? (int)$table['id'] : null;

        $subtotal = 0;
        foreach ($items as $it) {
            $subtotal += (int)$it['price'] * (int)$it['qty'];
        }
        $tax   = (int)round($subtotal * 0.1);
        $total = $subtotal + $tax;
        $orderCode = 'ORD' . time();

        $tableIdSql = $tableId ? $tableId : 'NULL';
        $sql = "INSERT INTO orders (order_code, table_id, table_token, status, paid, subtotal, tax, total)
                VALUES ('$orderCode', $tableIdSql, '$token', 'pending_bayar', 0, $subtotal, $tax, $total)";
        if (!$mysqli->query($sql)) json_response(['error' => $mysqli->error], 500);

        $oid = $mysqli->insert_id;
        foreach ($items as $it) {
            $mid   = (int)($it['menu_id'] ?? 0);
            $name  = $mysqli->real_escape_string($it['name'] ?? '');
            $price = (int)($it['price'] ?? 0);
            $qty   = (int)($it['qty'] ?? 0);
            if (!$name || $price <= 0 || $qty <= 0) continue;
            $sqlItem = "INSERT INTO order_items (order_id, menu_id, name, price, qty)
                        VALUES ($oid, $mid, '$name', $price, $qty)";
            $mysqli->query($sqlItem);
        }

        json_response([
            'success'    => true,
            'order_id'   => $oid,
            'order_code' => $orderCode,
            'subtotal'   => $subtotal,
            'tax'        => $tax,
            'total'      => $total
        ]);
    }

    // Payment: tandai sudah bayar → status jadi "diproses"
    if ($action === 'mark_paid') {
        $orderId = (int)($data['order_id'] ?? 0);
        if (!$orderId) json_response(['error' => 'order_id wajib'], 400);
        $sql = "UPDATE orders SET paid=1, status='diproses' WHERE id=$orderId";
        if (!$mysqli->query($sql)) json_response(['error' => $mysqli->error], 500);
        json_response(['success' => true]);
    }

    // Kasir ubah status (diproses, matang, disajikan)
    if ($action === 'set_status') {
        $orderId = (int)($data['order_id'] ?? 0);
        $status  = $mysqli->real_escape_string($data['status'] ?? '');
        if (!$orderId || !$status) json_response(['error' => 'order_id & status wajib'], 400);

        $res = $mysqli->query("SELECT paid FROM orders WHERE id=$orderId");
        $row = $res->fetch_assoc();
        if (!$row) json_response(['error' => 'Order tidak ditemukan'], 404);
        if ((int)$row['paid'] !== 1) {
            json_response(['error' => 'Pesanan belum dibayar'], 400);
        }

        $sql = "UPDATE orders SET status='$status' WHERE id=$orderId";
        if (!$mysqli->query($sql)) json_response(['error' => $mysqli->error], 500);
        json_response(['success' => true]);
    }

    // di dalam if ($method === 'POST') { ... } sebelum "json_response(['error' => 'Action tidak dikenal'], 400);"
if ($action === 'reset_all') {
    $mysqli->query("DELETE FROM order_items");
    $mysqli->query("DELETE FROM orders");
    json_response(['success' => true]);
}

        if ($action === 'reset_all') {
        $mysqli->query("DELETE FROM order_items");
        $mysqli->query("DELETE FROM orders");
        json_response(['success' => true]);
    }

    json_response(['error' => 'Action tidak dikenal'], 400);
}

json_response(['error' => 'Method tidak diizinkan'], 405);
