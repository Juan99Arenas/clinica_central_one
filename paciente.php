<?php
require __DIR__ . '/includes/conexion.php';

$errores = [];
$mensajeExito = '';

$datos = [
    'nombre'     => '',
    'apellido'   => '',
    'correo'     => '',
    'telefono'   => '',
    'id_medico'  => '',
    'fecha_hora' => '',
];

// Cargar lista de médicos con su especialidad para el selector
$medicos = $pdo->query("
    SELECT m.id, m.nombre, m.apellido, e.nombre_esp
    FROM Medicos m
    INNER JOIN Especialidades e ON m.id_especialidad = e.id
    ORDER BY e.nombre_esp ASC, m.nombre ASC
")->fetchAll();

// Procesar el agendamiento del paciente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agendar') {
    foreach ($datos as $campo => $_) {
        $datos[$campo] = trim($_POST[$campo] ?? '');
    }

    $idMedico = filter_var($datos['id_medico'], FILTER_VALIDATE_INT);

    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if (!$idMedico) {
        $errores[] = 'Selecciona un médico y especialidad.';
    }
    if ($datos['fecha_hora'] === '') {
        $errores[] = 'Selecciona la fecha y hora de tu cita.';
    }
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9+\s-]{7,20}$/', $datos['telefono'])) {
        $errores[] = 'El teléfono debe tener entre 7 y 20 caracteres numéricos.';
    }

    // Verificar si el paciente ya existe por correo
    $pacienteExistente = null;
    if (empty($errores)) {
        $stmtBuscar = $pdo->prepare('SELECT id, nombre, apellido, correo FROM Pacientes WHERE correo = :correo LIMIT 1');
        $stmtBuscar->execute([':correo' => $datos['correo']]);
        $pacienteExistente = $stmtBuscar->fetch();

        if (!$pacienteExistente) {
            if ($datos['nombre'] === '') {
                $errores[] = 'Como es tu primera vez, el nombre es obligatorio.';
            }
            if ($datos['apellido'] === '') {
                $errores[] = 'Como es tu primera vez, el apellido es obligatorio.';
            }
        }
    }

    if (empty($errores)) {
        try {
            $pdo->beginTransaction();

            if ($pacienteExistente) {
                $idPaciente = (int) $pacienteExistente['id'];
            } else {
                $stmtPaciente = $pdo->prepare(
                    'INSERT INTO Pacientes (nombre, apellido, correo, telefono)
                     VALUES (:nombre, :apellido, :correo, :telefono)'
                );
                $stmtPaciente->execute([
                    ':nombre'   => $datos['nombre'],
                    ':apellido' => $datos['apellido'],
                    ':correo'   => $datos['correo'],
                    ':telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
                ]);
                $idPaciente = (int) $pdo->lastInsertId();
            }

            // Convertir formato datetime-local (YYYY-MM-DDTHH:MM) a DATETIME MySQL
            $fechaMySQL = str_replace('T', ' ', $datos['fecha_hora']) . ':00';

            $stmtCita = $pdo->prepare(
                "INSERT INTO Citas (id_paciente, id_medico, fecha_hora, estado)
                 VALUES (:id_paciente, :id_medico, :fecha_hora, 'Pendiente')"
            );
            $stmtCita->execute([
                ':id_paciente' => $idPaciente,
                ':id_medico'   => $idMedico,
                ':fecha_hora'  => $fechaMySQL,
            ]);

            $pdo->commit();

            $correoConsulta = $datos['correo'];
            $mensajeExito = '¡Tu cita fue agendada con éxito! Estado inicial: Pendiente.';
            $datos = [
                'nombre'     => '',
                'apellido'   => '',
                'correo'     => $correoConsulta,
                'telefono'   => '',
                'id_medico'  => '',
                'fecha_hora' => '',
            ];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = 'No se pudo agendar la cita: ' . $e->getMessage();
        }
    }
}

// Consultar SOLO las citas del paciente que ingresó su correo (en formulario o buscador personal)
$correoBusqueda = trim($_GET['mi_correo'] ?? $datos['correo'] ?? '');
$misCitas = [];
$miPerfil = null;

if ($correoBusqueda !== '' && filter_var($correoBusqueda, FILTER_VALIDATE_EMAIL)) {
    $stmtPerfil = $pdo->prepare('SELECT id, nombre, apellido, correo, telefono FROM Pacientes WHERE correo = :correo LIMIT 1');
    $stmtPerfil->execute([':correo' => $correoBusqueda]);
    $miPerfil = $stmtPerfil->fetch();

    if ($miPerfil) {
        $stmtMisCitas = $pdo->prepare("
            SELECT
                c.id,
                c.fecha_hora,
                c.estado,
                m.nombre AS medico_nombre,
                m.apellido AS medico_apellido,
                e.nombre_esp
            FROM Citas c
            INNER JOIN Medicos m ON c.id_medico = m.id
            INNER JOIN Especialidades e ON m.id_especialidad = e.id
            WHERE c.id_paciente = :id_paciente
            ORDER BY c.fecha_hora DESC
        ");
        $stmtMisCitas->execute([':id_paciente' => $miPerfil['id']]);
        $misCitas = $stmtMisCitas->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clínica Central — Agendar mi Cita</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-contenido">
            <a href="index.php" class="marca">
                <span class="marca-icono">+</span>
                <div>
                    <span class="marca-titulo">Clínica Central</span>
                    <span class="marca-sub">Portal de Pacientes</span>
                </div>
            </a>
            <div class="nav-links">
                <a href="index.php" class="activo">Agendar Cita</a>
                <a href="dashboard.php">Administración</a>
            </div>
        </div>
    </nav>

    <div class="contenedor">
        <div class="barra">
            <div>
                <h2>Agenda tu Cita Médica</h2>
                <p class="subtitulo">Regístrate y programa tu consulta de forma rápida y personal.</p>
            </div>
        </div>

        <?php if ($mensajeExito): ?>
            <div class="mensaje"><?= htmlspecialchars($mensajeExito) ?></div>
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

        <!-- Formulario para que el paciente se registre y agende su cita -->
        <div class="card-tabla" style="margin-bottom: 24px;">
            <div class="tabla-header">
                <div>
                    <h3 style="font-size: 17px; font-weight: 700;">Nueva Solicitud de Cita</h3>
                    <p class="subtitulo">Si ya estás registrado, solo ingresa tu correo, médico y fecha.</p>
                </div>
            </div>

            <form class="formulario" method="post" action="index.php" style="max-width: 100%; border: none; box-shadow: none;">
                <input type="hidden" name="accion" value="agendar">

                <div class="campo">
                    <label for="correo">Correo electrónico *</label>
                    <input type="email" id="correo" name="correo" maxlength="120"
                           placeholder="tu.correo@ejemplo.com"
                           value="<?= htmlspecialchars($datos['correo']) ?>" required>
                </div>

                <div class="campo">
                    <label for="nombre">Nombre (obligatorio si eres paciente nuevo)</label>
                    <input type="text" id="nombre" name="nombre" maxlength="80"
                           value="<?= htmlspecialchars($datos['nombre']) ?>">
                </div>

                <div class="campo">
                    <label for="apellido">Apellido (obligatorio si eres paciente nuevo)</label>
                    <input type="text" id="apellido" name="apellido" maxlength="80"
                           value="<?= htmlspecialchars($datos['apellido']) ?>">
                </div>

                <div class="campo">
                    <label for="telefono">Teléfono (opcional)</label>
                    <input type="text" id="telefono" name="telefono" maxlength="20"
                           placeholder="Ej. 3101234567"
                           value="<?= htmlspecialchars($datos['telefono']) ?>">
                </div>

                <div class="campo">
                    <label for="id_medico">Especialidad y Médico *</label>
                    <select id="id_medico" name="id_medico" required
                            style="width: 100%; padding: 10px 12px; border: 1px solid var(--borde); border-radius: 8px; font-size: 14px; background: #fff;">
                        <option value="">Selecciona una especialidad y médico...</option>
                        <?php foreach ($medicos as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= ((string) $m['id'] === (string) $datos['id_medico']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nombre_esp'] . ' — Dr(a). ' . $m['nombre'] . ' ' . $m['apellido']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="fecha_hora">Fecha y hora deseada *</label>
                    <input type="datetime-local" id="fecha_hora" name="fecha_hora"
                           min="<?= date('Y-m-d\TH:i') ?>"
                           value="<?= htmlspecialchars($datos['fecha_hora']) ?>" required>
                </div>

                <div class="botones">
                    <button type="submit" class="btn">Confirmar mi cita</button>
                </div>
            </form>
        </div>

        <!-- Consulta privada: solo muestra las citas del correo del propio paciente -->
        <div class="card-tabla">
            <div class="tabla-header">
                <div>
                    <h3 style="font-size: 17px; font-weight: 700;">Mis Citas Agendadas</h3>
                    <p class="subtitulo">Consulta únicamente tus citas ingresando tu correo electrónico.</p>
                </div>
                <form method="get" action="index.php" style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <input type="email" name="mi_correo" placeholder="Ingresa tu correo..."
                           value="<?= htmlspecialchars($correoBusqueda) ?>"
                           style="padding: 9px 14px; border: 1px solid var(--borde); border-radius: 8px; font-size: 14px;" required>
                    <button type="submit" class="btn btn-claro btn-sm">Ver mis citas</button>
                </form>
            </div>

            <?php if ($correoBusqueda !== ''): ?>
                <div class="tabla-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Cita</th>
                                <th>Especialidad</th>
                                <th>Médico</th>
                                <th>Fecha y hora</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$miPerfil): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #64748b;">
                                    No encontramos ningún paciente registrado con el correo <strong><?= htmlspecialchars($correoBusqueda) ?></strong>.
                                </td>
                            </tr>
                        <?php elseif (empty($misCitas)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #64748b;">
                                    Hola <strong><?= htmlspecialchars($miPerfil['nombre']) ?></strong>, aún no tienes citas registradas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($misCitas as $cita): ?>
                                <?php
                                    $estado = $cita['estado'];
                                    $claseBadge = 'neutro';
                                    if ($estado === 'Confirmada') $claseBadge = 'positivo';
                                    elseif ($estado === 'Pendiente') $claseBadge = 'info';
                                    elseif ($estado === 'Cancelada') $claseBadge = 'peligro-badge';
                                ?>
                                <tr>
                                    <td><span class="badge-id">#<?= str_pad((string) $cita['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
                                    <td><span class="badge-tel"><?= htmlspecialchars($cita['nombre_esp']) ?></span></td>
                                    <td>Dr(a). <?= htmlspecialchars($cita['medico_nombre'] . ' ' . $cita['medico_apellido']) ?></td>
                                    <td class="texto-suave"><?= htmlspecialchars($cita['fecha_hora']) ?></td>
                                    <td><span class="stat-badge <?= $claseBadge ?>"><?= htmlspecialchars($estado) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <footer class="pie-pagina">
            <p>&copy; <?= date('Y') ?> <strong>Clínica Central</strong> · Portal de Autogestión de Pacientes</p>
        </footer>
    </div>
</body>
</html>