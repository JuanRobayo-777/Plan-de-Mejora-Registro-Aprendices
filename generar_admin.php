<?php
require 'conexion.php';
$usuario = 'admin@sena.edu.co';
$hash = password_hash('123456', PASSWORD_DEFAULT);

$stmt = $pdo->prepare('DELETE FROM usuarios WHERE usuario = :u');
$stmt->execute(['u' => $usuario]);

$ins = $pdo->prepare('INSERT INTO usuarios (usuario, password_hash) VALUES (:u, :h)');
$ins->execute(['u' => $usuario, 'h' => $hash]);

echo "Listo. Usuario: $usuario | Clave: 123456";