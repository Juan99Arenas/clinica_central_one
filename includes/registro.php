<?php
session_start();
require __DIR__ . '/includes/conexion.php';

if (!empty($_SESSION['usuario_id']) && !empty($_SESSION['rol'])) {
    header('Location: ' . ($_SESSION['rol'] === 'admin' ? 'dashboard.php' : 'portal_paciente.php'));
    exit;
}

$errores = [];
$datos = [
    'nombre'   => '',
    'apellido' => '',
    'correo'   => '',
    'telefono' => '',
    'password' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($datos as $campo => $_) {
        $datos[$campo] = $campo === 'password'
            ? ($_POST[$campo] ?? '')
            : trim($_POST[$campo] ?? '');
    }

    if ($datos['nombre'] === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if ($datos['apellido'] === '') {
        $errores[] = 'El apellido es obligatorio.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no es válido.';
    }
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9+\s-]{7,20}$/', $datos['telefono'])) {
        $errores[] = 'El teléfono no es válido.';
    }
    if (strlen($datos['password']) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }

    if (empty($errores)) {
        try {
            $sql = 'INSERT INTO Pacientes (nombre, apellido, correo, password_hash, telefono)
                    VALUES (:nombre, :apellido, :correo, :password_hash, :telefono)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre'        => $datos['nombre'],
                ':apellido'      => $datos['apellido'],
                ':correo'        => $datos['correo'],
                ':password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                ':telefono'      => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            ]);
            header('Location: login.php?registrado=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe una cuenta registrada con ese correo.';
            } else {
                $errores[] = 'Error al registrar: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro — Clínica Central</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="contenedor">
    <form class="formulario" method="post" action="registro.php" style="margin: 40px auto;">
        <h2>Crear cuenta</h2>
        <p class="subtitulo" style="margin-bottom: 16px;">Clínica Central — Regístrate antes de iniciar sesión</p>

        <?php if ($errores): ?>
            <div class="errores">
                <ul>
                    <?php foreach ($errores as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= htmlspecialchars($datos['nombre']) ?>" required>
        </div>
        <div class="campo">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" maxlength="80" value="<?= htmlspecialchars($datos['apellido']) ?>" required>
        </div>
        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" maxlength="120" value="<?= htmlspecialchars($datos['correo']) ?>" required>
        </div>
        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>
        <div class="campo">
            <label for="telefono">Teléfono (opcional)</label>
            <input type="text" id="telefono" name="telefono" maxlength="20" value="<?= htmlspecialchars($datos['telefono']) ?>">
        </div>
        <div class="botones">
            <button type="submit" class="btn">Registrarse</button>
            <a class="btn btn-claro" href="login.php">Ya tengo cuenta</a>
        </div>
    </form>
</div>
</body>
</html>