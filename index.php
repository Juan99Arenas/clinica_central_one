<?php
require __DIR__ . '/includes/conexion.php';

$errores = [];
$registrado = false;
$datos = [
    'nombre'   => '',
    'apellido' => '',
    'correo'   => '',
    'telefono' => '',
];

// 1. Procesar registro de nuevo usuario/paciente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($datos as $campo => $_) {
        $datos[$campo] = trim($_POST[$campo] ?? '');
    }

    if ($datos['nombre'] === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if ($datos['apellido'] === '') {
        $errores[] = 'El apellido es obligatorio.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9+\s-]{7,20}$/', $datos['telefono'])) {
        $errores[] = 'El teléfono debe tener entre 7 y 20 caracteres numéricos.';
    }

    if (empty($errores)) {
        try {
            $sqlInsert = 'INSERT INTO Pacientes (nombre, apellido, correo, telefono)
                          VALUES (:nombre, :apellido, :correo, :telefono)';
            $stmt = $pdo->prepare($sqlInsert);
            $stmt->execute([
                ':nombre'   => $datos['nombre'],
                ':apellido' => $datos['apellido'],
                ':correo'   => $datos['correo'],
                ':telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            ]);

            $registrado = true;
            $datos = ['nombre' => '', 'apellido' => '', 'correo' => '', 'telefono' => ''];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ese correo electrónico ya está registrado.';
            } else {
                $errores[] = 'Error al guardar el registro: ' . $e->getMessage();
            }
        }
    }
}

// 2. Consultar datos conectados de la base de datos
$totalPacientes      = (int) $pdo->query('SELECT COUNT(*) FROM Pacientes')->fetchColumn();
$totalMedicos        = (int) $pdo->query('SELECT COUNT(*) FROM Medicos')->fetchColumn();
$totalEspecialidades = (int) $pdo->query('SELECT COUNT(*) FROM Especialidades')->fetchColumn();
$totalCitas          = (int) $pdo->query('SELECT COUNT(*) FROM Citas')->fetchColumn();

$pacientes = $pdo->query(
    'SELECT id, nombre, apellido, correo, telefono, creado_en FROM Pacientes ORDER BY id DESC'
)->fetchAll();

$sqlCitas = "
    SELECT
        c.id,
        c.fecha_hora,
        c.estado,
        p.nombre AS paciente_nombre,
        p.apellido AS paciente_apellido,
        m.nombre AS medico_nombre,
        m.apellido AS medico_apellido,
        e.nombre_esp
    FROM Citas c
    INNER JOIN Pacientes p ON c.id_paciente = p.id
    INNER JOIN Medicos m ON c.id_medico = m.id
    INNER JOIN Especialidades e ON m.id_especialidad = e.id
    ORDER BY c.fecha_hora ASC
";
$citas = $pdo->query($sqlCitas)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="barra">
    <div>
        <h2>Registro y Panel Conectado</h2>
        <p class="subtitulo">Registra nuevos pacientes y consulta en tiempo real los datos de Clínica Central.</p>
    </div>
    <div class="acciones">
        <a class="btn btn-claro" href="dashboard.php">Dashboard completo</a>
    </div>
</div>

<?php if ($registrado): ?>
    <div class="mensaje">
        Registro guardado correctamente en la base de datos. Ya se refleja en los indicadores y en la tabla de pacientes.
    </div>
<?php endif; ?>

<?php if ($errores): ?>
    <div class="errores">
        <ul>
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Métricas conectadas -->
<div class="grid-stats">
    <div class="stat-card">
        <span class="stat-label">Pacientes Registrados</span>
        <span class="stat-valor"><?= $totalPacientes ?></span>
        <span class="stat-badge positivo">Tabla Pacientes</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Citas Programadas</span>
        <span class="stat-valor"><?= $totalCitas ?></span>
        <span class="stat-badge info">Tabla Citas</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Médicos y Especialidades</span>
        <span class="stat-valor"><?= $totalMedicos ?> / <?= $totalEspecialidades ?></span>
        <span class="stat-badge neutro">Staff y Áreas</span>
    </div>
</div>

<!-- Formulario de registro de usuarios -->
<div class="card-tabla" style="margin-bottom: 24px;">
    <div class="tabla-header">
        <div>
            <h3 style="font-size: 17px; font-weight: 700;">Registrar Nuevo Paciente</h3>
            <p class="subtitulo">Completa el formulario para agregar un registro a la tabla Pacientes.</p>
        </div>
    </div>

    <form class="formulario" method="post" action="index.php" style="max-width: 100%; border: none; box-shadow: none;">
        <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="80"
                   value="<?= htmlspecialchars($datos['nombre']) ?>" required>
        </div>

        <div class="campo">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" maxlength="80"
                   value="<?= htmlspecialchars($datos['apellido']) ?>" required>
        </div>

        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" maxlength="120"
                   value="<?= htmlspecialchars($datos['correo']) ?>" required>
        </div>

        <div class="campo">
            <label for="telefono">Teléfono (opcional)</label>
            <input type="text" id="telefono" name="telefono" maxlength="20"
                   value="<?= htmlspecialchars($datos['telefono']) ?>">
        </div>

        <div class="botones">
            <button type="submit" class="btn">Registrar y guardar</button>
        </div>
    </form>
</div>

<!-- Tabla conectada de Pacientes con editar y eliminar -->
<div class="card-tabla" style="margin-bottom: 24px;">
    <div class="tabla-header">
        <div class="buscador">
            <input type="text" id="buscarPaciente" placeholder="Buscar paciente por nombre, correo o teléfono..." onkeyup="filtrarTabla()">
        </div>
        <span class="contador-registros"><strong><?= count($pacientes) ?></strong> pacientes</span>
    </div>

    <div class="tabla-responsive">
        <table id="tablaPacientes">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Paciente</th>
                    <th>Correo</th>
                    <th>Teléfono</th>
                    <th>Registrado</th>
                    <th class="texto-derecha">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($pacientes)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b;">No hay pacientes registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($pacientes as $p): ?>
                    <tr>
                        <td><span class="badge-id">#<?= str_pad((string) $p['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
                        <td><strong><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></strong></td>
                        <td class="texto-suave"><?= htmlspecialchars($p['correo']) ?></td>
                        <td>
                            <?php if (!empty($p['telefono'])): ?>
                                <span class="badge-tel"><?= htmlspecialchars($p['telefono']) ?></span>
                            <?php else: ?>
                                <span class="sin-dato">No registrado</span>
                            <?php endif; ?>
                        </td>
                        <td class="texto-suave"><?= htmlspecialchars($p['creado_en']) ?></td>
                        <td class="acciones">
                            <a class="btn btn-claro btn-sm" href="editar.php?id=<?= $p['id'] ?>">Editar</a>
                            <form method="post" action="eliminar.php" onsubmit="return confirm('¿Eliminar este paciente?');">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-peligro btn-sm">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tabla conectada de Citas, Médicos y Especialidades -->
<div class="card-tabla">
    <div class="tabla-header">
        <div>
            <h3 style="font-size: 17px; font-weight: 700;">Citas Asignadas (Pacientes + Médicos + Especialidades)</h3>
            <p class="subtitulo">Relación activa entre las tablas de la base de datos.</p>
        </div>
        <span class="contador-registros"><strong><?= count($citas) ?></strong> citas</span>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                    <th>Especialidad</th>
                    <th>Fecha y hora</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($citas)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b;">No hay citas registradas.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($citas as $c): ?>
                    <tr>
                        <td><span class="badge-id">#<?= str_pad((string) $c['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
                        <td><strong><?= htmlspecialchars($c['paciente_nombre'] . ' ' . $c['paciente_apellido']) ?></strong></td>
                        <td>Dr(a). <?= htmlspecialchars($c['medico_nombre'] . ' ' . $c['medico_apellido']) ?></td>
                        <td><span class="badge-tel"><?= htmlspecialchars($c['nombre_esp']) ?></span></td>
                        <td class="texto-suave"><?= htmlspecialchars($c['fecha_hora']) ?></td>
                        <td><span class="stat-badge info"><?= htmlspecialchars($c['estado']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>