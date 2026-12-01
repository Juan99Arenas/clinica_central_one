<?php
require __DIR__ . '/includes/auth.php';
exigirRol('admin');
require __DIR__ . '/includes/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare('DELETE FROM Pacientes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}

header('Location: index.php?msg=eliminado');
exit;