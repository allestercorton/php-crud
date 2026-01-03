<?php
session_start();
header("Content-Type: application/json");
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $search = $_GET['search'] ?? '';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = max(1, (int)($_GET['limit'] ?? 5));
        $offset = ($page - 1) * $limit;

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE name LIKE ? OR email LIKE ?");
        $countStmt->execute(["%$search%", "%$search%"]);
        $total = $countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM clients 
                               WHERE name LIKE ? OR email LIKE ? 
                               ORDER BY id DESC 
                               LIMIT ? OFFSET ?");
        $stmt->bindValue(1, "%$search%");
        $stmt->bindValue(2, "%$search%");
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode([
            "data" => $stmt->fetchAll(PDO::FETCH_ASSOC),
            "total" => $total,
            "page" => $page,
            "limit" => $limit
        ]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['name']) || empty($data['email'])) {
            http_response_code(400);
            echo json_encode(["error" => "Name and email are required"]);
            exit;
        }

        $check = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE email=?");
        $check->execute([$data['email']]);
        if ($check->fetchColumn() > 0) {
            http_response_code(400);
            echo json_encode(["error" => "Email already exists"]);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO clients (name, email) VALUES (?, ?)");
        $stmt->execute([$data['name'], $data['email']]);
        echo json_encode(["message" => "User created"]);
        break;

    case 'PUT':
        parse_str($_SERVER["QUERY_STRING"], $params);
        $id = $params['id'] ?? null;

        $data = json_decode(file_get_contents("php://input"), true);
        if (!$id || empty($data['name']) || empty($data['email'])) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid input"]);
            exit;
        }

        $check = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE email=? AND id<>?");
        $check->execute([$data['email'], $id]);
        if ($check->fetchColumn() > 0) {
            http_response_code(400);
            echo json_encode(["error" => "Email already exists"]);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE clients SET name=?, email=? WHERE id=?");
        $stmt->execute([$data['name'], $data['email'], $id]);
        echo json_encode(["message" => "User updated"]);
        break;

    case 'DELETE':
        parse_str($_SERVER["QUERY_STRING"], $params);
        $id = $params['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo json_encode(["error" => "Missing ID"]);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM clients WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(["message" => "User deleted"]);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
}
