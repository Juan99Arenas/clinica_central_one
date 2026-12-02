<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$rolActual = $_SESSION['rol'] ?? '';
$paginaActual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clínica Central — Gestión de Pacientes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-contenido">
            <a href="<?= $rolActual === 'paciente' ? 'portal_paciente.php' : 'dashboard.php' ?>" class="marca">
                <span class="marca-icono">+</span>
                <div>
                    <span class="marca-titulo">Clínica Central</span>
                    <span class="marca-sub">Gestión Médica</span>
                </div>
            </a>
            <div class="nav-links">
                <?php if ($rolActual === 'admin'): ?>
                    <a href="dashboard.php" class="<?= $paginaActual === 'dashboard.php' ? 'activo' : '' ?>">Dashboard</a>
                    <a href="index.php" class="<?= $paginaActual === 'index.php' ? 'activo' : '' ?>">Pacientes</a>
                    <a href="crear.php" class="<?= $paginaActual === 'crear.php' ? 'activo' : '' ?>">Nuevo Paciente</a>
                    <a href="logout.php">Cerrar sesión</a>
                <?php elseif ($rolActual === 'paciente'): ?>
                    <a href="portal_paciente.php" class="<?= $paginaActual === 'portal_paciente.php' ? 'activo' : '' ?>">Mi Portal</a>
                    <a href="logout.php">Cerrar sesión</a>
                <?php else: ?>
                    <a href="login.php">Iniciar sesión</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="contenedor">