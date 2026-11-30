<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require dirname(__DIR__) . '/conexion.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

function leerEntrada(): array {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json) && !empty($json)) {
        return $json;
    }
    return $_POST;
}

if ($method === 'GET') {
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT id, documento, nombre, correo, programa, estado FROM aprendices WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $aprendiz = $stmt->fetch();

        if (!$aprendiz) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'mensaje' => 'Aprendiz no encontrado']);
            exit;
        }

        http_response_code(200);
        echo json_encode(['ok' => true, 'data' => $aprendiz]);
        exit;
    }

    $stmt = $pdo->query('SELECT id, documento, nombre, correo, programa, estado FROM aprendices ORDER BY id DESC');
    $datos = $stmt->fetchAll();
    http_response_code(200);
    echo json_encode(['ok' => true, 'data' => $datos]);
    exit;
}

if ($method === 'POST') {
    $input = leerEntrada();
    $documento = trim($input['documento'] ?? '');
    $nombre    = trim($input['nombre'] ?? '');
    $correo    = trim($input['correo'] ?? '');
    $programa  = trim($input['programa'] ?? '');
    $estado    = ($input['estado'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo';

    if ($documento === '' || $nombre === '' || $correo === '' || $programa === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Todos los campos son obligatorios']);
        exit;
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Correo electrónico inválido']);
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

        $nuevoId = (int)$pdo->lastInsertId();
        http_response_code(201);
        echo json_encode([
            'ok' => true,
            'mensaje' => 'Aprendiz creado vía API',
            'id' => $nuevoId
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'El documento ya existe']);
        } else {
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'Error interno del servidor']);
        }
    }
    exit;
}

if ($method === 'PUT') {
    $input = leerEntrada();
    $targetId = $id > 0 ? $id : (int)($input['id'] ?? 0);
    $documento = trim($input['documento'] ?? '');
    $nombre    = trim($input['nombre'] ?? '');
    $correo    = trim($input['correo'] ?? '');
    $programa  = trim($input['programa'] ?? '');
    $estado    = ($input['estado'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo';

    if ($targetId <= 0 || $documento === '' || $nombre === '' || $correo === '' || $programa === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'ID y todos los campos son obligatorios para actualizar']);
        exit;
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Correo electrónico inválido']);
        exit;
    }

    $check = $pdo->prepare('SELECT id FROM aprendices WHERE id = :id');
    $check->execute(['id' => $targetId]);
    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'mensaje' => 'Aprendiz no encontrado para actualizar']);
        exit;
    }

    try {
        $stmt = $pdo->prepare(
            'UPDATE aprendices SET documento = :doc, nombre = :nom, correo = :cor, programa = :prog, estado = :est WHERE id = :id'
        );
        $stmt->execute([
            'id'   => $targetId,
            'doc'  => $documento,
            'nom'  => $nombre,
            'cor'  => $correo,
            'prog' => $programa,
            'est'  => $estado
        ]);

        http_response_code(200);
        echo json_encode(['ok' => true, 'mensaje' => 'Aprendiz actualizado vía API']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['ok' => false, 'mensaje' => 'Ese documento ya pertenece a otro aprendiz']);
        } else {
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'Error al actualizar']);
        }
    }
    exit;
}

if ($method === 'DELETE') {
    $input = leerEntrada();
    $targetId = $id > 0 ? $id : (int)($input['id'] ?? 0);

    if ($targetId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Debes indicar un id válido']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM aprendices WHERE id = :id');
    $stmt->execute(['id' => $targetId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'mensaje' => 'Aprendiz no encontrado']);
        exit;
    }

    http_response_code(200);
    echo json_encode(['ok' => true, 'mensaje' => 'Aprendiz eliminado vía API']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'mensaje' => 'Método HTTP no permitido']);