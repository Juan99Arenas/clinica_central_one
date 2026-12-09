<?php
session_start();
require __DIR__ . '/includes/conexion.php';

if (!empty($_SESSION['usuario_id']) && !empty($_SESSION['rol'])) {
    header('Location: ' . ($_SESSION['rol'] === 'admin' ? 'dashboard.php' : 'portal_paciente.php'));
    exit;
}

$error = '';
$mensaje = isset($_GET['registrado']) ? 'Cuenta creada correctamente. Ahora inicia sesión.' : '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($correo === '' || $password === '') {
        $error = 'Ingresa tu correo y contraseña.';
    } else {
        // 1. Buscar en administradores (tabla Usuarios)
        $stmtAdmin = $pdo->prepare('SELECT id, nombre, correo, password_hash FROM Usuarios WHERE correo = :correo LIMIT 1');
        $stmtAdmin->execute([':correo' => $correo]);
        $admin = $stmtAdmin->fetch();

        if ($admin && !empty($admin['password_hash']) && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $admin['id'];
            $_SESSION['nombre']     = $admin['nombre'];
            $_SESSION['rol']        = 'admin';
            header('Location: dashboard.php');
            exit;
        }

        // 2. Buscar en pacientes (tabla Pacientes)
        $stmtPac = $pdo->prepare('SELECT id, nombre, apellido, correo, password_hash FROM Pacientes WHERE correo = :correo LIMIT 1');
        $stmtPac->execute([':correo' => $correo]);
        $pac = $stmtPac->fetch();

        if ($pac && !empty($pac['password_hash']) && password_verify($password, $pac['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $pac['id'];
            $_SESSION['nombre']     = $pac['nombre'] . ' ' . $pac['apellido'];
            $_SESSION['rol']        = 'paciente';
            header('Location: portal_paciente.php');
            exit;
        }

        $error = 'Correo o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — Clínica Central</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="contenedor">
    <form class="formulario" method="post" action="login.php" style="margin: 40px auto;">
        <h2>Iniciar sesión</h2>
        <p class="subtitulo" style="margin-bottom: 16px;">Clínica Central — Acceso al sistema</p>

        <?php if ($mensaje !== ''): ?>
            <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="errores"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" value="<?= htmlspecialchars($correo) ?>" required>
        </div>
        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="botones">
            <button type="submit" class="btn">Entrar</button>
            <a class="btn btn-claro" href="registro.php">Registrarse</a>
        </div>
    </form>
</div>
</body>
</html>