<?php
require 'conexion.php';

$programa = trim($_GET['programa'] ?? '');
$estado   = trim($_GET['estado'] ?? '');
$formato  = trim($_GET['formato'] ?? 'json');

$sql = 'SELECT id, documento, nombre, correo, programa, estado FROM aprendices WHERE 1=1';
$params = [];

if ($programa !== '') {
    $sql .= ' AND programa LIKE :programa';
    $params['programa'] = '%' . $programa . '%';
}

if ($estado !== '' && in_array($estado, ['Activo', 'Inactivo'], true)) {
    $sql .= ' AND estado = :estado';
    $params['estado'] = $estado;
}

$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$datos = $stmt->fetchAll();

if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_aprendices.csv"');

    $salida = fopen('php://output', 'w');
    fprintf($salida, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($salida, ['ID', 'Documento', 'Nombre', 'Correo', 'Programa', 'Estado']);

    foreach ($datos as $fila) {
        fputcsv($salida, [
            $fila['id'],
            $fila['documento'],
            $fila['nombre'],
            $fila['correo'],
            $fila['programa'],
            $fila['estado']
        ]);
    }

    fclose($salida);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'total' => count($datos),
    'data' => $datos
]);