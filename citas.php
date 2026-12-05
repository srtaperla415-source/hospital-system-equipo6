
<?php
require_once 'conexion.php';

/* ==========================================
   CONEXION A LA BASE DE DATOS
========================================== */
$db = null;

foreach (['conexion', 'conn', 'mysqli', 'db', 'con'] as $variable) {
    if (isset($GLOBALS[$variable]) && $GLOBALS[$variable] instanceof mysqli) {
        $db = $GLOBALS[$variable];
        break;
    }
}

if (!$db) {
    die("No se pudo encontrar la conexión. Revisa el archivo conexion.php.");
}

$db->set_charset("utf8mb4");

/* ==========================================
   FUNCIONES
========================================== */
function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function redirigir($mensaje) {
    header("Location: citas.php?mensaje=" . urlencode($mensaje));
    exit;
}

$estados = [
    'PROGRAMADA',
    'CANCELADA',
    'ATENDIDA',
    'NO_ASISTIO'
];

/* ==========================================
   REGISTRAR NUEVA CITA
========================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'registrar') {

    $fecha = $_POST['fecha'] ?? '';
    $horario = $_POST['horario'] ?? '';
    $motivo = trim($_POST['motivo'] ?? '');
    $id_paciente = (int)($_POST['id_paciente'] ?? 0);
    $id_medico = (int)($_POST['id_medico'] ?? 0);

    if (!$fecha || !$horario || !$id_paciente || !$id_medico) {
        redirigir("Completa todos los campos obligatorios.");
    }

    if ($motivo === '') {
        $motivo = null;
    }

    // Comprobar que el paciente exista.
    $stmt = $db->prepare(
        "SELECT id_paciente FROM paciente WHERE id_paciente = ?"
    );
    $stmt->bind_param("i", $id_paciente);
    $stmt->execute();
    $pacienteExiste = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$pacienteExiste) {
        redirigir("El paciente seleccionado no existe.");
    }

    // Comprobar que el médico exista y esté activo.
    $stmt = $db->prepare(
        "SELECT id_medico FROM medico
         WHERE id_medico = ? AND estado = 'ACTIVO'"
    );
    $stmt->bind_param("i", $id_medico);
    $stmt->execute();
    $medicoExiste = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$medicoExiste) {
        redirigir("Selecciona un médico activo.");
    }

    // Evitar que el médico tenga otra cita a esa hora.
    $stmt = $db->prepare(
        "SELECT id_cita FROM cita
         WHERE id_medico = ?
         AND fecha = ?
         AND horario = ?
         AND estado <> 'CANCELADA'"
    );
    $stmt->bind_param("iss", $id_medico, $fecha, $horario);
    $stmt->execute();
    $horarioOcupado = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if ($horarioOcupado) {
        redirigir("El médico ya tiene una cita en esa fecha y horario.");
    }

    // Evitar que el paciente tenga dos citas al mismo tiempo.
    $stmt = $db->prepare(
        "SELECT id_cita FROM cita
         WHERE id_paciente = ?
         AND fecha = ?
         AND horario = ?
         AND estado <> 'CANCELADA'"
    );
    $stmt->bind_param("iss", $id_paciente, $fecha, $horario);
    $stmt->execute();
    $pacienteOcupado = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if ($pacienteOcupado) {
        redirigir("El paciente ya tiene una cita en esa fecha y horario.");
    }

    // Registrar cita.
    $stmt = $db->prepare(
        "INSERT INTO cita
        (fecha, horario, motivo, estado, id_paciente, id_medico)
        VALUES (?, ?, ?, 'PROGRAMADA', ?, ?)"
    );

    $stmt->bind_param(
        "sssii",
        $fecha,
        $horario,
        $motivo,
        $id_paciente,
        $id_medico
    );

    if ($stmt->execute()) {
        $stmt->close();
        redirigir("Cita registrada correctamente.");
    } else {
        $error = $stmt->error;
        $stmt->close();
        redirigir("No se pudo registrar la cita: " . $error);
    }
}

/* ==========================================
   CAMBIAR ESTADO DE UNA CITA
========================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'estado') {

    $id_cita = (int)($_POST['id_cita'] ?? 0);
    $nuevoEstado = $_POST['estado'] ?? '';

    if ($id_cita <= 0 || !in_array($nuevoEstado, $estados, true)) {
        redirigir("Los datos enviados no son válidos.");
    }

    $stmt = $db->prepare(
        "UPDATE cita SET estado = ? WHERE id_cita = ?"
    );

    $stmt->bind_param("si", $nuevoEstado, $id_cita);

    if ($stmt->execute() && $stmt->affected_rows >= 0) {
        $stmt->close();
        redirigir("Estado de la cita actualizado.");
    }

    $error = $stmt->error;
    $stmt->close();
    redirigir("No se pudo actualizar la cita: " . $error);
}

/* ==========================================
   OBTENER PACIENTES
========================================== */
$pacientes = [];

$resultado = $db->query(
    "SELECT id_paciente, nombre, apellidos
     FROM paciente
     ORDER BY apellidos, nombre"
);

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $pacientes[] = $fila;
    }
}

/* ==========================================
   OBTENER MEDICOS ACTIVOS
========================================== */
$medicos = [];

$resultado = $db->query(
    "SELECT m.id_medico, m.nombre, m.apellidos,
            e.nombre AS especialidad
     FROM medico m
     INNER JOIN especialidad e
       ON m.id_especialidad = e.id_especialidad
     WHERE m.estado = 'ACTIVO'
     ORDER BY m.apellidos, m.nombre"
);

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $medicos[] = $fila;
    }
}

/* ==========================================
   BUSQUEDA Y FILTROS
========================================== */
$buscar = trim($_GET['buscar'] ?? '');
$filtroEstado = $_GET['estado'] ?? '';

$sql = "
    SELECT
        c.id_cita,
        c.fecha,
        c.horario,
        c.motivo,
        c.estado,
        c.id_paciente,
        c.id_medico,
        CONCAT(p.nombre, ' ', p.apellidos) AS paciente,
        CONCAT(m.nombre, ' ', m.apellidos) AS medico,
        e.nombre AS especialidad
    FROM cita c
    INNER JOIN paciente p ON c.id_paciente = p.id_paciente
    INNER JOIN medico m ON c.id_medico = m.id_medico
    INNER JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    WHERE 1=1
";

$parametros = [];
$tipos = "";

if ($buscar !== '') {
    $sql .= "
        AND (
            CONCAT(p.nombre, ' ', p.apellidos) LIKE ?
            OR CONCAT(m.nombre, ' ', m.apellidos) LIKE ?
            OR c.motivo LIKE ?
        )
    ";

    $termino = "%{$buscar}%";
    $parametros[] = $termino;
    $parametros[] = $termino;
    $parametros[] = $termino;
    $tipos .= "sss";
}

if (in_array($filtroEstado, $estados, true)) {
    $sql .= " AND c.estado = ?";
    $parametros[] = $filtroEstado;
    $tipos .= "s";
}

$sql .= " ORDER BY c.fecha DESC, c.horario DESC";

$stmt = $db->prepare($sql);

if ($parametros) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$resultadoCitas = $stmt->get_result();

$citas = [];

while ($fila = $resultadoCitas->fetch_assoc()) {
    $citas[] = $fila;
}

$stmt->close();

/* ==========================================
   ESTADISTICAS
========================================== */
$estadisticas = [
    'total' => 0,
    'PROGRAMADA' => 0,
    'ATENDIDA' => 0,
    'CANCELADA' => 0,
    'NO_ASISTIO' => 0
];

$resultado = $db->query(
    "SELECT estado, COUNT(*) AS total
     FROM cita
     GROUP BY estado"
);

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $estadisticas[$fila['estado']] = (int)$fila['total'];
        $estadisticas['total'] += (int)$fila['total'];
    }
}

$mensaje = $_GET['mensaje'] ?? '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Citas médicas | Hospital System</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --violet: #2A123F;
    --amethyst: #4B1F6F;
    --lavender: #9C8CB9;
    --orchid: #C6B6DD;
    --pearl: #F1EDF7;
    --white: #FFFFFF;
    --text: #30243B;
    --muted: #82778D;
    --border: #E8E1EF;
    --green: #23865B;
    --red: #B84D5B;
    --orange: #B77A32;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--pearl);
    color: var(--text);
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 250px;
    background: var(--violet);
    color: white;
    padding: 30px 18px;
    flex-shrink: 0;
}

.brand {
    padding: 0 12px 35px;
}

.brand-icon {
    width: 42px;
    height: 42px;
    background: var(--amethyst);
    border-radius: 13px;
    display: grid;
    place-items: center;
    font-size: 21px;
    margin-bottom: 13px;
}

.brand h2 {
    font-size: 19px;
    font-weight: 800;
}

.brand p {
    color: var(--orchid);
    font-size: 11px;
    margin-top: 5px;
}

.menu-title {
    color: #A99AB9;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin: 25px 12px 12px;
}

.menu a {
    display: flex;
    gap: 12px;
    align-items: center;
    text-decoration: none;
    color: #D8CDE4;
    padding: 13px 14px;
    border-radius: 10px;
    font-size: 13px;
    margin-bottom: 5px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: var(--amethyst);
    color: white;
}

.main {
    flex: 1;
    padding: 34px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 25px;
    font-weight: 800;
    color: var(--violet);
}

.topbar p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 7px;
}

.tag {
    background: #E3F3E9;
    color: var(--green);
    padding: 9px 15px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 17px;
    margin-bottom: 25px;
}

.stat {
    background: white;
    padding: 21px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(42,18,63,.04);
    border: 1px solid var(--border);
}

.stat small {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
}

.stat h2 {
    color: var(--violet);
    font-size: 27px;
    margin-top: 12px;
}

.stat .symbol {
    float: right;
    width: 35px;
    height: 35px;
    border-radius: 10px;
    background: var(--pearl);
    display: grid;
    place-items: center;
    color: var(--amethyst);
    font-size: 17px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 24px;
    box-shadow: 0 4px 15px rgba(42,18,63,.035);
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}

.panel-header h2 {
    color: var(--violet);
    font-size: 17px;
}

.panel-header p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 6px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 17px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.field.full {
    grid-column: 1 / -1;
}

.field label {
    font-size: 12px;
    font-weight: 700;
    color: var(--text);
}

.field input,
.field select {
    width: 100%;
    border: 1px solid var(--border);
    background: #FCFBFD;
    padding: 12px 13px;
    border-radius: 9px;
    font-family: inherit;
    font-size: 12px;
    color: var(--text);
    outline: none;
}

.field input:focus,
.field select:focus {
    border-color: var(--lavender);
    box-shadow: 0 0 0 3px rgba(156,140,185,.13);
}

.btn {
    border: none;
    padding: 12px 17px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    transition: .2s;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: var(--amethyst);
    color: white;
}

.btn-primary:hover {
    background: var(--violet);
}

.btn-light {
    background: var(--pearl);
    color: var(--amethyst);
}

.btn-small {
    padding: 8px 10px;
    font-size: 10px;
}

.actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
}

.alert {
    padding: 14px 17px;
    background: #EAF5EE;
    border: 1px solid #CBE6D4;
    color: #23734C;
    border-radius: 10px;
    font-size: 12px;
    margin-bottom: 20px;
}

.filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filters input,
.filters select {
    border: 1px solid var(--border);
    padding: 11px 13px;
    border-radius: 9px;
    font-family: inherit;
    font-size: 12px;
    background: #FCFBFD;
    color: var(--text);
}

.filters input {
    min-width: 220px;
    flex: 1;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #F8F5FB;
    color: var(--muted);
    text-align: left;
    padding: 14px 12px;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #F0ECF4;
    font-size: 11px;
    vertical-align: middle;
}

td strong {
    color: var(--violet);
}

.subtext {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-top: 4px;
}

.status {
    display: inline-block;
    border-radius: 20px;
    padding: 6px 9px;
    font-size: 9px;
    font-weight: 800;
    white-space: nowrap;
}

.status-PROGRAMADA {
    background: #EEE8F7;
    color: #633C91;
}

.status-ATENDIDA {
    background: #E4F4EB;
    color: #23734C;
}

.status-CANCELADA {
    background: #FBE9EA;
    color: #AD4350;
}

.status-NO_ASISTIO {
    background: #FFF1DF;
    color: #A66B22;
}

.status-form {
    display: flex;
    gap: 5px;
    align-items: center;
}

.status-form select {
    border: 1px solid var(--border);
    border-radius: 7px;
    padding: 7px;
    font-size: 10px;
    max-width: 130px;
}

.empty {
    text-align: center;
    padding: 35px;
    color: var(--muted);
}

.footer {
    color: var(--muted);
    font-size: 10px;
    text-align: center;
    padding: 15px;
}

@media(max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        padding: 15px;
    }

    .brand {
        padding-bottom: 10px;
    }

    .menu {
        display: flex;
        overflow-x: auto;
        gap: 5px;
    }

    .menu-title {
        display: none;
    }

    .menu a {
        white-space: nowrap;
        margin: 0;
    }

    .main {
        padding: 20px 14px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }

    .topbar {
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<div class="layout">

    <!-- MENU LATERAL -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">✚</div>
            <h2>Hospital System</h2>
            <p>Administración hospitalaria</p>
        </div>

        <div class="menu-title">Principal</div>

        <nav class="menu">
            <a href="index.php">▦ Inicio</a>
            <a href="pacientes.php">♙ Pacientes</a>
            <a href="ver_pacientes.php">▤ Expedientes</a>
            <a href="medicos.php">⚕ Médicos</a>
            <a href="citas.php" class="active">▣ Citas médicas</a>
        </nav>

        <div class="menu-title">Servicios</div>

        <nav class="menu">
            <a href="urgencias.php">✚ Urgencias</a>
            <a href="camas.php">▤ Camas</a>
            <a href="asignaciones.php">⇄ Asignaciones</a>
        </nav>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="main">

        <header class="topbar">
            <div>
                <h1>Gestión de citas</h1>
                <p>Programa y administra las consultas médicas del hospital.</p>
            </div>

            <span class="tag">● Sistema activo</span>
        </header>

        <?php if ($mensaje !== ''): ?>
            <div class="alert">
                <?= limpiar($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- ESTADISTICAS -->
        <section class="stats">

            <div class="stat">
                <span class="symbol">▣</span>
                <small>Total de citas</small>
                <h2><?= $estadisticas['total'] ?></h2>
            </div>

            <div class="stat">
                <span class="symbol">◷</span>
                <small>Programadas</small>
                <h2><?= $estadisticas['PROGRAMADA'] ?></h2>
            </div>

            <div class="stat">
                <span class="symbol">✓</span>
                <small>Atendidas</small>
                <h2><?= $estadisticas['ATENDIDA'] ?></h2>
            </div>

            <div class="stat">
                <span class="symbol">×</span>
                <small>Canceladas</small>
                <h2><?= $estadisticas['CANCELADA'] ?></h2>
            </div>

        </section>

        <!-- FORMULARIO DE REGISTRO -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2>Registrar nueva cita</h2>
                    <p>Completa los datos para programar una consulta.</p>
                </div>
            </div>

            <?php if (count($pacientes) === 0 || count($medicos) === 0): ?>

                <div class="alert">
                    No hay pacientes o médicos activos disponibles para registrar una cita.
                </div>

            <?php else: ?>

                <form method="POST" action="citas.php">

                    <input type="hidden" name="accion" value="registrar">

                    <div class="form-grid">

                        <div class="field">
                            <label>Paciente *</label>

                            <select name="id_paciente" required>
                                <option value="">Seleccionar paciente</option>

                                <?php foreach ($pacientes as $paciente): ?>
                                    <option value="<?= (int)$paciente['id_paciente'] ?>">
                                        <?= limpiar($paciente['nombre'] . ' ' . $paciente['apellidos']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="field">
                            <label>Médico *</label>

                            <select name="id_medico" required>
                                <option value="">Seleccionar médico</option>

                                <?php foreach ($medicos as $medico): ?>
                                    <option value="<?= (int)$medico['id_medico'] ?>">
                                        <?= limpiar($medico['nombre'] . ' ' . $medico['apellidos']) ?>
                                        — <?= limpiar($medico['especialidad']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="field">
                            <label>Fecha de la cita *</label>
                            <input type="date" name="fecha" required
                                   min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="field">
                            <label>Horario *</label>
                            <input type="time" name="horario" required>
                        </div>

                        <div class="field full">
                            <label>Motivo de consulta</label>
                            <input type="text" name="motivo"
                                   maxlength="255"
                                   placeholder="Ej. Revisión general, dolor de cabeza...">
                        </div>

                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            + Registrar cita
                        </button>
                    </div>

                </form>

            <?php endif; ?>

        </section>

        <!-- LISTADO DE CITAS -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2>Agenda médica</h2>
                    <p>Consulta las citas registradas y administra su estado.</p>
                </div>

                <span class="tag">
                    <?= count($citas) ?> resultados
                </span>
            </div>

            <form method="GET" class="filters">

                <input
                    type="text"
                    name="buscar"
                    placeholder="Buscar paciente, médico o motivo..."
                    value="<?= limpiar($buscar) ?>"
                >

                <select name="estado">
                    <option value="">Todos los estados</option>

                    <?php foreach ($estados as $estado): ?>
                        <option value="<?= $estado ?>"
                            <?= $filtroEstado === $estado ? 'selected' : '' ?>>
                            <?= str_replace('_', ' ', $estado) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <button class="btn btn-primary" type="submit">
                    Buscar
                </button>

                <a href="citas.php" class="btn btn-light">
                    Limpiar
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Paciente</th>
                            <th>Médico</th>
                            <th>Fecha</th>
                            <th>Horario</th>
                            <th>Motivo</th>
                            <th>Estado</th>
                            <th>Actualizar</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($citas) > 0): ?>

                        <?php foreach ($citas as $cita): ?>

                            <tr>

                                <td>
                                    <strong>#<?= (int)$cita['id_cita'] ?></strong>
                                </td>

                                <td>
                                    <strong><?= limpiar($cita['paciente']) ?></strong>
                                </td>

                                <td>
                                    <?= limpiar($cita['medico']) ?>
                                    <span class="subtext">
                                        <?= limpiar($cita['especialidad']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date('d/m/Y', strtotime($cita['fecha'])) ?>
                                </td>

                                <td>
                                    <?= date('H:i', strtotime($cita['horario'])) ?>
                                </td>

                                <td>
                                    <?= limpiar($cita['motivo'] ?: 'Sin especificar') ?>
                                </td>

                                <td>
                                    <span class="status status-<?= limpiar($cita['estado']) ?>">
                                        <?= limpiar(str_replace('_', ' ', $cita['estado'])) ?>
                                    </span>
                                </td>

                                <td>

                                    <form method="POST" class="status-form">

                                        <input type="hidden" name="accion" value="estado">

                                        <input type="hidden" name="id_cita"
                                               value="<?= (int)$cita['id_cita'] ?>">

                                        <select name="estado">

                                            <?php foreach ($estados as $estado): ?>
                                                <option value="<?= $estado ?>"
                                                    <?= $cita['estado'] === $estado ? 'selected' : '' ?>>
                                                    <?= str_replace('_', ' ', $estado) ?>
                                                </option>
                                            <?php endforeach; ?>

                                        </select>

                                        <button type="submit"
                                                class="btn btn-primary btn-small">
                                            Guardar
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                No se encontraron citas con esos criterios.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="footer">
            Hospital System · Administración de citas médicas
        </footer>

    </main>

</div>

</body>
</html>
