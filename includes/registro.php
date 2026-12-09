<?php
session_start();
require __DIR__ . '/includes/conexion.php';

if (!empty($_SESSION['usuario_id']) && !empty($_SESSION['rol'])) {
    header('Location: ' . ($_SESSION['rol'] === 'admin' ? 'dashboard.php' : 'portal_paciente.php'));
    exit;
}

$maxAdmins = 2;
$totalAdmins = (int) $pdo->query('SELECT COUNT(*) FROM Usuarios')->fetchColumn();
$cupoAdminDisponible = $totalAdmins < $maxAdmins;

$errores = [];
$datos = [
    'tipo'     => 'paciente',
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

    $tipo = $datos['tipo'] === 'admin' ? 'admin' : 'paciente';
    $datos['tipo'] = $tipo;

    if ($datos['nombre'] === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if ($tipo === 'paciente' && $datos['apellido'] === '') {
        $errores[] = 'El apellido es obligatorio para pacientes.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no es válido.';
    }
    if ($tipo === 'paciente' && $datos['telefono'] !== '' && !preg_match('/^[0-9+\s-]{7,20}$/', $datos['telefono'])) {
        $errores[] = 'El teléfono no es válido.';
    }
    if (strlen($datos['password']) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }

    if ($tipo === 'admin') {
        $totalAdmins = (int) $pdo->query('SELECT COUNT(*) FROM Usuarios')->fetchColumn();
        if ($totalAdmins >= $maxAdmins) {
            $errores[] = 'Ya se alcanzó el límite máximo de 2 administradores registrados.';
        }
    }

    if (empty($errores)) {
        try {
            if ($tipo === 'admin') {
                $sql = 'INSERT INTO Usuarios (nombre, correo, password_hash, rol)
                        VALUES (:nombre, :correo, :password_hash, :rol)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre'        => $datos['nombre'],
                    ':correo'        => $datos['correo'],
                    ':password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                    ':rol'           => 'admin',
                ]);
            } else {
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
            }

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

    $totalAdmins = (int) $pdo->query('SELECT COUNT(*) FROM Usuarios')->fetchColumn();
    $cupoAdminDisponible = $totalAdmins < $maxAdmins;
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
            <label for="tipo">Tipo de cuenta</label>
            <select id="tipo" name="tipo" onchange="toggleCamposTipo()" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: #fff;">
                <option value="paciente" <?= $datos['tipo'] === 'paciente' ? 'selected' : '' ?>>Paciente</option>
                <option value="admin" <?= $datos['tipo'] === 'admin' ? 'selected' : '' ?> <?= !$cupoAdminDisponible ? 'disabled' : '' ?>>
                    Administrador <?= !$cupoAdminDisponible ? '(Límite de 2 alcanzado)' : '(' . $totalAdmins . '/2)' ?>
                </option>
            </select>
        </div>

        <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= htmlspecialchars($datos['nombre']) ?>" required>
        </div>

        <div class="campo" id="campo-apellido">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" maxlength="80" value="<?= htmlspecialchars($datos['apellido']) ?>">
        </div>

        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" maxlength="120" value="<?= htmlspecialchars($datos['correo']) ?>" required>
        </div>

        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>

        <div class="campo" id="campo-telefono">
            <label for="telefono">Teléfono (opcional)</label>
            <input type="text" id="telefono" name="telefono" maxlength="20" value="<?= htmlspecialchars($datos['telefono']) ?>">
        </div>

        <div class="botones">
            <button type="submit" class="btn">Registrarse</button>
            <a class="btn btn-claro" href="login.php">Ya tengo cuenta</a>
        </div>
    </form>
</div>

<script>
function toggleCamposTipo() {
    const tipo = document.getElementById('tipo').value;
    const campoApellido = document.getElementById('campo-apellido');
    const inputApellido = document.getElementById('apellido');
    const campoTelefono = document.getElementById('campo-telefono');

    if (tipo === 'admin') {
        campoApellido.style.display = 'none';
        inputApellido.required = false;
        campoTelefono.style.display = 'none';
    } else {
        campoApellido.style.display = '';
        inputApellido.required = true;
        campoTelefono.style.display = '';
    }
}
toggleCamposTipo();
</script>
</body>
</html>