<?php
require __DIR__ . '/includes/auth.php';
exigirRol('paciente');
require __DIR__ . '/includes/conexion.php';

$idPaciente = (int) $_SESSION['usuario_id'];

$stmtPac = $pdo->prepare('SELECT id, nombre, apellido, correo, telefono, creado_en FROM Pacientes WHERE id = :id');
$stmtPac->execute([':id' => $idPaciente]);
$paciente = $stmtPac->fetch();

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
        <p class="subtitulo">Consulta tu información personal y tus citas programadas.</p>
    </div>
    <a class="btn btn-claro" href="logout.php">Cerrar sesión</a>
</div>

<?php if ($paciente): ?>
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
<?php endif; ?>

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
                </tr>
            </thead>
            <tbody>
            <?php if (empty($misCitas)): ?>
                <tr><td colspan="4" style="text-align:center;">No tienes citas registradas.</td></tr>
            <?php else: ?>
                <?php foreach ($misCitas as $cita): ?>
                    <tr>
                        <td>Dr(a). <?= htmlspecialchars($cita['medico_nombre'] . ' ' . $cita['medico_apellido']) ?></td>
                        <td><?= htmlspecialchars($cita['nombre_esp']) ?></td>
                        <td><?= htmlspecialchars($cita['fecha_hora']) ?></td>
                        <td><?= htmlspecialchars($cita['estado']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>