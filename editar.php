<?php
require __DIR__ . '/includes/auth.php';
exigirRol('admin');
require __DIR__ . '/includes/conexion.php';

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM Pacientes WHERE id = :id');
$stmt->execute([':id' => $id]);
$Paciente = $stmt->fetch();

if (!$Paciente) {
    header('Location: index.php');
    exit;
}

$errores = [];
$datos = [
    'nombre'   => $Paciente['nombre'],
    'apellido' => $Paciente['apellido'],
    'correo'   => $Paciente['correo'],
    'telefono' => $Paciente['telefono'] ?? '',
    'password' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($datos as $campo => $_) {
        $datos[$campo] = $campo === 'password'
            ? ($_POST[$campo] ?? '')
            : trim($_POST[$campo] ?? '');
    }

    if ($datos['nombre'] === '')   $errores[] = 'El nombre es obligatorio.';
    if ($datos['apellido'] === '') $errores[] = 'El apellido es obligatorio.';
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) $errores[] = 'El correo no es válido.';
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9+\s-]{7,20}$/', $datos['telefono'])) {
        $errores[] = 'El teléfono no es válido.';
    }
    if ($datos['password'] !== '' && strlen($datos['password']) < 6) {
        $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
    }

    if (empty($errores)) {
        try {
            if ($datos['password'] !== '') {
                $sql = 'UPDATE Pacientes
                        SET nombre = :nombre, apellido = :apellido, correo = :correo, telefono = :telefono, password_hash = :password_hash
                        WHERE id = :id';
                $params = [
                    ':nombre'        => $datos['nombre'],
                    ':apellido'      => $datos['apellido'],
                    ':correo'        => $datos['correo'],
                    ':telefono'      => $datos['telefono'] !== '' ? $datos['telefono'] : null,
                    ':password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                    ':id'            => $id,
                ];
            } else {
                $sql = 'UPDATE Pacientes
                        SET nombre = :nombre, apellido = :apellido, correo = :correo, telefono = :telefono
                        WHERE id = :id';
                $params = [
                    ':nombre'   => $datos['nombre'],
                    ':apellido' => $datos['apellido'],
                    ':correo'   => $datos['correo'],
                    ':telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
                    ':id'       => $id,
                ];
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            header('Location: index.php?msg=actualizado');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otro paciente con ese correo.';
            } else {
                $errores[] = 'Error al actualizar: ' . $e->getMessage();
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h2>Editar paciente #<?= $id ?></h2>

<?php if ($errores): ?>
    <div class="errores"><ul>
        <?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form class="formulario" method="post" action="editar.php?id=<?= $id ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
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
        <label for="password">Nueva contraseña (dejar en blanco para no cambiarla)</label>
        <input type="password" id="password" name="password" minlength="6">
    </div>
    <div class="campo">
        <label for="telefono">Teléfono (opcional)</label>
        <input type="text" id="telefono" name="telefono" maxlength="20" value="<?= htmlspecialchars($datos['telefono']) ?>">
    </div>
    <div class="botones">
        <button type="submit" class="btn">Actualizar</button>
        <a class="btn btn-claro" href="index.php">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>