<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require 'conexion.php';

$usuario  = trim($_POST['usuario'] ?? '');
$password = $_POST['password'] ?? '';

if ($usuario === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Completa usuario y contraseña']);
    exit;
}

$stmt = $pdo->prepare('SELECT id, usuario, password_hash FROM usuarios WHERE usuario = :u LIMIT 1');
$stmt->execute(['u' => $usuario]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['usuario'] = $user['usuario'];
    echo json_encode(['ok' => true, 'mensaje' => 'Bienvenido']);
} else {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Datos incorrectos']);
}