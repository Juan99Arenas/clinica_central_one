<?php
require __DIR__ . '/includes/auth.php';
exigirRol('paciente');
require __DIR__ . '/includes/conexion.php';

$idPaciente = (int) $_SESSION['usuario_id'];
$errores = [];
$exito = '';

$stmtPac = $pdo->prepare('SELECT id, nombre, apellido, correo, telefono, creado_en FROM Pacientes WHERE id = :id');
$stmtPac->execute([':id' => $idPaciente]);
$paciente = $stmtPac->fetch();

if (!$paciente) {
    header('Location: logout.php');
    exit;
}

$medicos = $pdo->query("
    SELECT m.id, m.nombre, m.apellido, e.nombre_esp
    FROM Medicos m
    INNER JOIN Especialidades e ON m.id_especialidad = e.id
    ORDER BY e.nombre_esp ASC, m.nombre ASC
")->fetchAll();

$idMedicoSeleccionado = (int) ($_POST['id_medico'] ?? 0);
$fechaHoraInput = trim($_POST['fecha_hora'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'agendar';

    if ($accion === 'cancelar') {
        $idCita = filter_var($_POST['id_cita'] ?? null, FILTER_VALIDATE_INT);
        if (!$idCita) {
            $errores[] = 'Cita no válida para cancelar.';
        } else {
            $stmtCancel = $pdo->prepare("
                UPDATE Citas
                SET estado = 'Cancelada'
                WHERE id = :id_cita
                  AND id_paciente = :id_paciente
                  AND estado = 'Pendiente'
            ");
            $stmtCancel->execute([
                ':id_cita'     => $idCita,
                ':id_paciente' => $idPaciente,
            ]);

            if ($stmtCancel->rowCount() > 0) {
                $exito = 'La cita fue cancelada correctamente.';
            } else {
                $errores[] = 'Solo puedes cancelar citas tuyas que estén en estado Pendiente.';
            }
        }
    } else {
        if ($idMedicoSeleccionado <= 0) {
            $errores[] = 'Selecciona un médico.';
        } else {
            $stmtMed = $pdo->prepare('SELECT id FROM Medicos WHERE id = :id');
            $stmtMed->execute([':id' => $idMedicoSeleccionado]);
            if (!$stmtMed->fetch()) {
                $errores[] = 'El médico seleccionado no existe.';
            }
        }

        if ($fechaHoraInput === '') {
            $errores[] = 'Selecciona la fecha y hora de la cita.';
        } else {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $fechaHoraInput)
                ?: DateTime::createFromFormat('Y-m-d H:i:s', $fechaHoraInput);
            if (!$dt) {
                $errores[] = 'La fecha y hora no tienen un formato válido.';
            } else {
                $fechaHoraSql = $dt->format('Y-m-d H:i:00');
            }
        }

        if (empty($errores)) {
            $stmtInsert = $pdo->prepare("
                INSERT INTO Citas (id_paciente, id_medico, fecha_hora, estado)
                VALUES (:id_paciente, :id_medico, :fecha_hora, 'Pendiente')
            ");
            $stmtInsert->execute([
                ':id_paciente' => $idPaciente,
                ':id_medico'   => $idMedicoSeleccionado,
                ':fecha_hora'  => $fechaHoraSql,
            ]);
            $exito = 'Tu cita fue agendada correctamente en estado Pendiente.';
            $idMedicoSeleccionado = 0;
            $fechaHoraInput = '';
        }
    }
}

$stmtCitas = $pdo->prepare("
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
    ORDER BY c.fecha_hora ASC
");
$stmtCitas->execute([':id_paciente' => $idPaciente]);
$misCitas = $stmtCitas->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="barra">
    <div>
        <h2>Mi Portal de Paciente</h2>
        <p class="subtitulo">Agenda nuevas citas médicas, consulta tus citas y cancela las que estén pendientes.</p>
    </div>
    <a class="btn btn-claro" href="logout.php">Cerrar sesión</a>
</div>

<?php if ($exito !== ''): ?>
    <div class="mensaje"><?= htmlspecialchars($exito) ?></div>
<?php endif; ?>

<?php if ($errores): ?>
    <div class="errores"><ul>
        <?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="card-tabla" style="margin-bottom: 24px;">
    <div class="tabla-header">
        <div>
            <h3 style="font-size: 17px; font-weight: 700;">Agendar Nueva Cita</h3>
            <p class="subtitulo">Elige especialidad/médico y la fecha y hora deseada.</p>
        </div>
    </div>
    <div style="padding: 20px;">
        <form class="formulario" method="post" action="portal_paciente.php" style="box-shadow: none; border: none; padding: 0; max-width: 100%;">
            <input type="hidden" name="accion" value="agendar">
            <div class="campo">
                <label for="id_medico">Médico y especialidad</label>
                <select id="id_medico" name="id_medico" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--borde); border-radius: 8px; font-size: 14px; background: #fff;">
                    <option value="">-- Selecciona un médico --</option>
                    <?php foreach ($medicos as $med): ?>
                        <option value="<?= (int) $med['id'] ?>" <?= $idMedicoSeleccionado === (int) $med['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($med['nombre_esp'] . ' — Dr(a). ' . $med['nombre'] . ' ' . $med['apellido']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="fecha_hora">Fecha y hora</label>
                <input type="datetime-local" id="fecha_hora" name="fecha_hora" value="<?= htmlspecialchars($fechaHoraInput) ?>" required>
            </div>
            <div class="botones">
                <button type="submit" class="btn">Agendar cita</button>
            </div>
        </form>
    </div>
</div>

<div class="card-tabla" style="margin-bottom: 24px;">
    <div class="tabla-header">
        <h3 style="font-size: 17px; font-weight: 700;">Mis Datos</h3>
    </div>
    <div class="tabla-responsive">
        <table>
            <tbody>
                <tr><th>Nombre</th><td><?= htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellido']) ?></td></tr>
                <tr><th>Correo</th><td><?= htmlspecialchars($paciente['correo']) ?></td></tr>
                <tr><th>Teléfono</th><td><?= htmlspecialchars($paciente['telefono'] ?? 'No registrado') ?></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card-tabla">
    <div class="tabla-header">
        <h3 style="font-size: 17px; font-weight: 700;">Mis Citas Médicas</h3>
        <span class="contador-registros"><strong><?= count($misCitas) ?></strong> citas</span>
    </div>
    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Médico</th>
                    <th>Especialidad</th>
                    <th>Fecha y hora</th>
                    <th>Estado</th>
                    <th class="texto-derecha">Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($misCitas)): ?>
                <tr><td colspan="5" style="text-align:center;">No tienes citas registradas.</td></tr>
            <?php else: ?>
                <?php foreach ($misCitas as $cita): ?>
                    <tr>
                        <td>Dr(a). <?= htmlspecialchars($cita['medico_nombre'] . ' ' . $cita['medico_apellido']) ?></td>
                        <td><?= htmlspecialchars($cita['nombre_esp']) ?></td>
                        <td><?= htmlspecialchars($cita['fecha_hora']) ?></td>
                        <td><?= htmlspecialchars($cita['estado']) ?></td>
                        <td class="acciones">
                            <?php if ($cita['estado'] === 'Pendiente'): ?>
                                <form method="post" action="portal_paciente.php" onsubmit="return confirm('¿Cancelar esta cita?');">
                                    <input type="hidden" name="accion" value="cancelar">
                                    <input type="hidden" name="id_cita" value="<?= (int) $cita['id'] ?>">
                                    <button type="submit" class="btn btn-peligro btn-sm">Cancelar</button>
                                </form>
                            <?php else: ?>
                                <span class="sin-dato">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>