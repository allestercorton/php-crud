<?php
session_start();
require 'db.php';

header("Content-Type: application/json");

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST': // login
        $data = json_decode(file_get_contents("php://input"), true);
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            echo json_encode(["message" => "Login successful", "username" => $user['username']]);
        } else {
            http_response_code(401);
            echo json_encode(["error" => "Invalid credentials"]);
        }
        break;

    case 'DELETE': // logout
        session_destroy();
        echo json_encode(["message" => "Logged out"]);
        break;

    case 'GET': // check session
        if (isset($_SESSION['user_id'])) {
            echo json_encode(["logged_in" => true, "username" => $_SESSION['username']]);
        } else {
            echo json_encode(["logged_in" => false]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
}
