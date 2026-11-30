<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require 'conexion.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión primero']);
    exit;
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';

if ($accion === 'listar') {
    $stmt = $pdo->query('SELECT id, documento, nombre, correo, programa, estado FROM aprendices ORDER BY id DESC');
    $datos = $stmt->fetchAll();
    echo json_encode(['ok' => true, 'data' => $datos, 'vacio' => count($datos) === 0]);
    exit;
}

if ($accion === 'crear') {
    $documento = trim($_POST['documento'] ?? '');
    $nombre    = trim($_POST['nombre'] ?? '');
    $correo    = trim($_POST['correo'] ?? '');
    $programa  = trim($_POST['programa'] ?? '');
    $estado    = ($_POST['estado'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo';

    if ($documento === '' || $nombre === '' || $correo === '' || $programa === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Todos los campos son obligatorios']);
        exit;
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un correo electrónico válido']);
        exit;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO aprendices (documento, nombre, correo, programa, estado) VALUES (:doc, :nom, :cor, :prog, :est)'
        );
        $stmt->execute([
            'doc'  => $documento,
            'nom'  => $nombre,
            'cor'  => $correo,
            'prog' => $programa,
            'est'  => $estado
        ]);
        echo json_encode(['ok' => true, 'mensaje' => 'Aprendiz registrado correctamente']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'Ese documento ya está registrado']);
        } else {
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'Error al guardar en la base de datos']);
        }
    }
    exit;
}

if ($accion === 'actualizar') {
    $id        = (int)($_POST['id'] ?? 0);
    $documento = trim($_POST['documento'] ?? '');
    $nombre    = trim($_POST['nombre'] ?? '');
    $correo    = trim($_POST['correo'] ?? '');
    $programa  = trim($_POST['programa'] ?? '');
    $estado    = ($_POST['estado'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo';

    if ($id <= 0 || $documento === '' || $nombre === '' || $correo === '' || $programa === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Completa todos los campos antes de actualizar']);
        exit;
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'El correo no tiene un formato válido']);
        exit;
    }

    try {
        $stmt = $pdo->prepare(
            'UPDATE aprendices SET documento = :doc, nombre = :nom, correo = :cor, programa = :prog, estado = :est WHERE id = :id'
        );
        $stmt->execute([
            'id'   => $id,
            'doc'  => $documento,
            'nom'  => $nombre,
            'cor'  => $correo,
            'prog' => $programa,
            'est'  => $estado
        ]);
        echo json_encode(['ok' => true, 'mensaje' => 'Aprendiz actualizado correctamente']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'Otro aprendiz ya usa ese documento']);
        } else {
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'Error al actualizar el registro']);
        }
    }
    exit;
}

if ($accion === 'eliminar') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'ID no válido']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM aprendices WHERE id = :id');
    $stmt->execute(['id' => $id]);
    echo json_encode(['ok' => true, 'mensaje' => 'Aprendiz eliminado correctamente']);
    exit;
}