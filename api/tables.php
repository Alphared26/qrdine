<?php
// api/tables.php
require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];

function random_token($length = 10) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $t = '';
    for ($i = 0; $i < $length; $i++) {
        $t .= $chars[random_int(0, strlen($chars)-1)];
    }
    return $t;
}

if ($method === 'GET') {
    $res = $mysqli->query("SELECT * FROM tables ORDER BY number ASC");
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $row['number'] = (int)$row['number'];
        $rows[] = $row;
    }
    json_response($rows);
}

if ($method === 'POST') {
    $data = get_json_input();
    $action = $data['action'] ?? '';

    if ($action === 'add_single') {
        $number = (int)($data['number'] ?? 0);
        if ($number <= 0) json_response(['error' => 'Nomor meja tidak valid'], 400);

        $res = $mysqli->query("SELECT COUNT(*) c FROM tables WHERE number=$number");
        $c = $res->fetch_assoc()['c'] ?? 0;
        if ($c > 0) json_response(['error' => 'Nomor meja sudah ada'], 400);

        $token = random_token(8);
        $sql = "INSERT INTO tables (number, token) VALUES ($number, '$token')";
        if (!$mysqli->query($sql)) json_response(['error' => $mysqli->error], 500);
        json_response(['success' => true, 'id' => $mysqli->insert_id, 'token' => $token]);
    }

    if ($action === 'add_bulk') {
        $count = (int)($data['count'] ?? 0);
        if ($count <= 0) json_response(['error' => 'Jumlah meja tidak valid'], 400);

        $res = $mysqli->query("SELECT COALESCE(MAX(number),0) AS maxnum FROM tables");
        $maxnum = (int)($res->fetch_assoc()['maxnum'] ?? 0);

        $number = $maxnum + 1;
        for ($i = 0; $i < $count; $i++) {
            $token = random_token(8);
            $sql = "INSERT INTO tables (number, token) VALUES ($number, '$token')";
            if (!$mysqli->query($sql)) json_response(['error' => $mysqli->error], 500);
            $number++;
        }
        json_response(['success' => true]);
    }

    if ($action === 'delete') {
        $id = (int)($data['id'] ?? 0);
        if (!$id) json_response(['error' => 'ID wajib'], 400);
        $mysqli->query("DELETE FROM tables WHERE id=$id");
        json_response(['success' => true]);
    }

    json_response(['error' => 'Action tidak dikenal'], 400);
}

json_response(['error' => 'Method tidak diizinkan'], 405);
