<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function exigirRol(string $rolRequerido): void
{
    if (empty($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== $rolRequerido) {
        header('Location: login.php');
        exit;
    }
}