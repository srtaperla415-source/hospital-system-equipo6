
<?php
require_once 'conexion.php';

/* CONEXION */
$db = null;

foreach (['conexion', 'conn', 'mysqli', 'db', 'con'] as $variable) {
    if (isset($GLOBALS[$variable]) && $GLOBALS[$variable] instanceof mysqli) {
        $db = $GLOBALS[$variable];
        break;
    }
}

if (!$db) {
    die("No se encontró la conexión. Revisa conexion.php.");
}

$db->set_charset("utf8mb4");

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function volver($mensaje) {
    header("Location: urgencias.php?mensaje=" . urlencode($mensaje));
    exit;
}

/* PRIORIDADES Y ESTADOS */
$prioridades = ['ROJO', 'NARANJA', 'AMARILLO', 'VERDE', 'AZUL'];

$estados = [
    'RECIBIDA',
    'EN_VALORACION',
    'EN_ATENCION',
    'HOSPITALIZADA',
    'ALTA',
    'REFERIDA'
];

$ordenPrioridad = [
    'ROJO' => 1,
    'NARANJA' => 2,
    'AMARILLO' => 3,
    'VERDE' => 4,
    'AZUL' => 5
];

/* =====================================
   REGISTRAR URGENCIA Y TRIAJE
===================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'registrar') {

    $idPaciente = (int)($_POST['id_paciente'] ?? 0);
    $sintomas = trim($_POST['sintomas'] ?? '');
    $valoracion = trim($_POST['valoracion_inicial'] ?? '');
    $prioridad = $_POST['nivel_prioridad'] ?? '';

    if (
        $idPaciente <= 0 ||
        $sintomas === '' ||
        $valoracion === '' ||
        !in_array($prioridad, $prioridades, true)
    ) {
        volver("Completa todos los datos del ingreso y del triaje.");
    }

    $stmt = $db->prepare(
        "SELECT id_paciente FROM paciente WHERE id_paciente = ?"
    );
    $stmt->bind_param("i", $idPaciente);
    $stmt->execute();
    $existe = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$existe) {
        volver("El paciente seleccionado no existe.");
    }

    try {
        $db->begin_transaction();

        // Registrar ingreso de urgencia.
        $stmt = $db->prepare(
            "INSERT INTO urgencia
            (fecha_ingreso, hora_llegada, sintomas, estado_atencion, id_paciente)
            VALUES (CURDATE(), CURTIME(), ?, 'RECIBIDA', ?)"
        );

        $stmt->bind_param("si", $sintomas, $idPaciente);
        $stmt->execute();

        $idUrgencia = $db->insert_id;
        $stmt->close();

        // Registrar valoración de triaje.
        $stmt = $db->prepare(
            "INSERT INTO triaje
            (valoracion_inicial, nivel_prioridad, id_urgencia)
            VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "ssi",
            $valoracion,
            $prioridad,
            $idUrgencia
        );

        $stmt->execute();
        $stmt->close();

        $db->commit();

        volver("Urgencia registrada y clasificada correctamente.");

    } catch (Throwable $e) {
        $db->rollback();
        volver("No se pudo registrar el ingreso: " . $e->getMessage());
    }
}

/* =====================================
   ACTUALIZAR ESTADO DE ATENCION
===================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'estado') {

    $idUrgencia = (int)($_POST['id_urgencia'] ?? 0);
    $nuevoEstado = $_POST['estado_atencion'] ?? '';

    if (
        $idUrgencia <= 0 ||
        !in_array($nuevoEstado, $estados, true)
    ) {
        volver("Los datos enviados no son válidos.");
    }

    $stmt = $db->prepare(
        "UPDATE urgencia
         SET estado_atencion = ?
         WHERE id_urgencia = ?"
    );

    $stmt->bind_param("si", $nuevoEstado, $idUrgencia);

    if ($stmt->execute()) {
        $stmt->close();
        volver("Estado de atención actualizado.");
    }

    $error = $stmt->error;
    $stmt->close();

    volver("No se pudo actualizar el estado: " . $error);
}

/* =====================================
   PACIENTES
===================================== */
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

/* =====================================
   FILTROS
===================================== */
$buscar = trim($_GET['buscar'] ?? '');
$filtroPrioridad = $_GET['prioridad'] ?? '';
$filtroEstado = $_GET['estado'] ?? '';

$sql = "
    SELECT
        u.id_urgencia,
        u.fecha_ingreso,
        u.hora_llegada,
        u.sintomas,
        u.estado_atencion,
        u.id_paciente,
        CONCAT(p.nombre, ' ', p.apellidos) AS paciente,
        t.id_triaje,
        t.valoracion_inicial,
        t.nivel_prioridad,
        t.fecha_hora_valoracion
    FROM urgencia u
    INNER JOIN paciente p
        ON u.id_paciente = p.id_paciente
    LEFT JOIN triaje t
        ON u.id_urgencia = t.id_urgencia
    WHERE 1=1
";

$parametros = [];
$tipos = "";

if ($buscar !== '') {
    $sql .= "
        AND (
            CONCAT(p.nombre, ' ', p.apellidos) LIKE ?
            OR u.sintomas LIKE ?
            OR t.valoracion_inicial LIKE ?
        )
    ";

    $termino = "%{$buscar}%";

    $parametros[] = $termino;
    $parametros[] = $termino;
    $parametros[] = $termino;

    $tipos .= "sss";
}

if (in_array($filtroPrioridad, $prioridades, true)) {
    $sql .= " AND t.nivel_prioridad = ?";
    $parametros[] = $filtroPrioridad;
    $tipos .= "s";
}

if (in_array($filtroEstado, $estados, true)) {
    $sql .= " AND u.estado_atencion = ?";
    $parametros[] = $filtroEstado;
    $tipos .= "s";
}

/*
 Los ingresos pendientes se muestran primero.
 Después se ordenan por gravedad y hora de llegada.
 Los casos finalizados quedan al final.
*/
$sql .= "
    ORDER BY
    CASE
        WHEN u.estado_atencion IN
        ('RECIBIDA','EN_VALORACION','EN_ATENCION')
        THEN 0
        ELSE 1
    END,
    CASE t.nivel_prioridad
        WHEN 'ROJO' THEN 1
        WHEN 'NARANJA' THEN 2
        WHEN 'AMARILLO' THEN 3
        WHEN 'VERDE' THEN 4
        WHEN 'AZUL' THEN 5
        ELSE 6
    END,
    u.fecha_ingreso ASC,
    u.hora_llegada ASC
";

$stmt = $db->prepare($sql);

if ($parametros) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$resultadoUrgencias = $stmt->get_result();

$urgencias = [];

while ($fila = $resultadoUrgencias->fetch_assoc()) {
    $urgencias[] = $fila;
}

$stmt->close();

/* =====================================
   ESTADISTICAS
===================================== */
$estadisticas = [
    'total' => 0,
    'pendientes' => 0,
    'inmediatas' => 0,
    'en_atencion' => 0,
    'hospitalizadas' => 0
];

$resultado = $db->query(
    "SELECT
        COUNT(*) AS total,
        SUM(estado_atencion IN ('RECIBIDA','EN_VALORACION')) AS pendientes,
        SUM(estado_atencion IN ('RECIBIDA','EN_VALORACION','EN_ATENCION')
            AND EXISTS (
                SELECT 1 FROM triaje t
                WHERE t.id_urgencia = urgencia.id_urgencia
                AND t.nivel_prioridad = 'ROJO'
            )
        ) AS inmediatas,
        SUM(estado_atencion = 'EN_ATENCION') AS en_atencion,
        SUM(estado_atencion = 'HOSPITALIZADA') AS hospitalizadas
     FROM urgencia"
);

if ($resultado) {
    $estadisticas = $resultado->fetch_assoc();
}

$mensaje = $_GET['mensaje'] ?? '';

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Urgencias y Triaje | Hospital System</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --violet:#2A123F;
    --amethyst:#4B1F6F;
    --lavender:#9C8CB9;
    --orchid:#C6B6DD;
    --pearl:#F1EDF7;
    --white:#FFFFFF;
    --text:#30243B;
    --muted:#82778D;
    --border:#E8E1EF;
    --green:#23865B;
    --red:#B84D5B;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    font-family:'Inter',sans-serif;
    background:var(--pearl);
    color:var(--text);
}

.layout {
    display:flex;
    min-height:100vh;
}

.sidebar {
    width:250px;
    background:var(--violet);
    color:white;
    padding:30px 18px;
    flex-shrink:0;
}

.brand {
    padding:0 12px 35px;
}

.brand-icon {
    width:42px;
    height:42px;
    background:var(--amethyst);
    border-radius:13px;
    display:grid;
    place-items:center;
    font-size:21px;
    margin-bottom:13px;
}

.brand h2 {
    font-size:19px;
    font-weight:800;
}

.brand p {
    color:var(--orchid);
    font-size:11px;
    margin-top:5px;
}

.menu-title {
    color:#A99AB9;
    font-size:10px;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:1.5px;
    margin:25px 12px 12px;
}

.menu a {
    display:flex;
    gap:12px;
    align-items:center;
    text-decoration:none;
    color:#D8CDE4;
    padding:13px 14px;
    border-radius:10px;
    font-size:13px;
    margin-bottom:5px;
}

.menu a:hover,
.menu a.active {
    background:var(--amethyst);
    color:white;
}

.main {
    flex:1;
    min-width:0;
    padding:34px;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:27px;
}

.topbar h1 {
    color:var(--violet);
    font-size:25px;
    font-weight:800;
}

.topbar p {
    color:var(--muted);
    font-size:13px;
    margin-top:7px;
}

.tag {
    background:#E3F3E9;
    color:var(--green);
    padding:9px 15px;
    border-radius:20px;
    font-size:11px;
    font-weight:700;
}

.stats {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:17px;
    margin-bottom:24px;
}

.stat {
    background:white;
    padding:21px;
    border-radius:15px;
    border:1px solid var(--border);
    box-shadow:0 4px 15px rgba(42,18,63,.04);
}

.stat small {
    color:var(--muted);
    font-size:12px;
    font-weight:600;
}

.stat h2 {
    color:var(--violet);
    font-size:27px;
    margin-top:12px;
}

.panel {
    background:white;
    border:1px solid var(--border);
    border-radius:16px;
    padding:25px;
    margin-bottom:24px;
    box-shadow:0 4px 15px rgba(42,18,63,.035);
}

.panel-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin-bottom:22px;
}

.panel-header h2 {
    color:var(--violet);
    font-size:17px;
}

.panel-header p {
    color:var(--muted);
    font-size:12px;
    margin-top:6px;
}

.form-grid {
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:17px;
}

.field {
    display:flex;
    flex-direction:column;
    gap:8px;
}

.field.full {
    grid-column:1/-1;
}

.field label {
    font-size:12px;
    font-weight:700;
}

.field input,
.field select,
.field textarea {
    width:100%;
    border:1px solid var(--border);
    background:#FCFBFD;
    padding:12px 13px;
    border-radius:9px;
    font-family:inherit;
    font-size:12px;
    color:var(--text);
    outline:none;
}

.field textarea {
    resize:vertical;
    min-height:85px;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color:var(--lavender);
    box-shadow:0 0 0 3px rgba(156,140,185,.13);
}

.priority-options {
    display:grid;
    grid-template-columns:repeat(5,1fr);
    gap:9px;
}

.priority-option input {
    display:none;
}

.priority-option label {
    display:block;
    padding:13px 7px;
    text-align:center;
    border:2px solid var(--border);
    border-radius:10px;
    cursor:pointer;
    font-size:11px;
    font-weight:800;
}

.priority-option input:checked + label {
    border-color:var(--amethyst);
    background:var(--pearl);
    box-shadow:0 0 0 2px rgba(75,31,111,.08);
}

.priority-option.rojo label {color:#B32635;}
.priority-option.naranja label {color:#D46B20;}
.priority-option.amarillo label {color:#A98213;}
.priority-option.verde label {color:#23865B;}
.priority-option.azul label {color:#3975B9;}

.priority-option.rojo input:checked + label {background:#FBE9EA;border-color:#B32635;}
.priority-option.naranja input:checked + label {background:#FFF0E5;border-color:#D46B20;}
.priority-option.amarillo input:checked + label {background:#FFF8DB;border-color:#A98213;}
.priority-option.verde input:checked + label {background:#E7F5EC;border-color:#23865B;}
.priority-option.azul input:checked + label {background:#E9F2FC;border-color:#3975B9;}

.priority-description {
    color:var(--muted);
    font-size:10px;
    margin-top:6px;
    line-height:1.5;
}

.btn {
    border:none;
    padding:12px 17px;
    border-radius:9px;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
    font-family:inherit;
    text-decoration:none;
    display:inline-block;
}

.btn-primary {
    background:var(--amethyst);
    color:white;
}

.btn-primary:hover {
    background:var(--violet);
}

.btn-light {
    background:var(--pearl);
    color:var(--amethyst);
}

.btn-small {
    padding:8px 10px;
    font-size:10px;
}

.actions {
    display:flex;
    justify-content:flex-end;
    margin-top:20px;
}

.alert {
    padding:14px 17px;
    background:#EAF5EE;
    border:1px solid #CBE6D4;
    color:#23734C;
    border-radius:10px;
    font-size:12px;
    margin-bottom:20px;
}

.filters {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:20px;
}

.filters input,
.filters select {
    border:1px solid var(--border);
    padding:11px 13px;
    border-radius:9px;
    font-family:inherit;
    font-size:12px;
    background:#FCFBFD;
    color:var(--text);
}

.filters input {
    min-width:200px;
    flex:1;
}

.table-wrap {
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:1000px;
}

th {
    background:#F8F5FB;
    color:var(--muted);
    text-align:left;
    padding:14px 12px;
    font-size:10px;
    text-transform:uppercase;
    letter-spacing:.5px;
}

td {
    padding:14px 12px;
    border-bottom:1px solid #F0ECF4;
    font-size:11px;
    vertical-align:middle;
}

td strong {
    color:var(--violet);
}

.subtext {
    display:block;
    color:var(--muted);
    font-size:10px;
    margin-top:4px;
}

.priority {
    display:inline-block;
    border-radius:20px;
    padding:7px 10px;
    font-size:9px;
    font-weight:800;
    white-space:nowrap;
}

.priority-ROJO {background:#FBE5E7;color:#B32635;}
.priority-NARANJA {background:#FFF0E5;color:#C15D19;}
.priority-AMARILLO {background:#FFF8DB;color:#97720B;}
.priority-VERDE {background:#E7F5EC;color:#23865B;}
.priority-AZUL {background:#E9F2FC;color:#3975B9;}

.state-form {
    display:flex;
    gap:5px;
    align-items:center;
}

.state-form select {
    border:1px solid var(--border);
    border-radius:7px;
    padding:7px;
    font-size:10px;
    max-width:145px;
}

.empty {
    text-align:center;
    padding:35px;
    color:var(--muted);
}

.footer {
    color:var(--muted);
    font-size:10px;
    text-align:center;
    padding:15px;
}

@media(max-width:1000px) {
    .stats {
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:700px) {
    .layout {
        display:block;
    }

    .sidebar {
        width:100%;
        padding:15px;
    }

    .brand {
        padding-bottom:10px;
    }

    .menu {
        display:flex;
        overflow-x:auto;
        gap:5px;
    }

    .menu-title {
        display:none;
    }

    .menu a {
        white-space:nowrap;
        margin:0;
    }

    .main {
        padding:20px 14px;
    }

    .form-grid {
        grid-template-columns:1fr;
    }

    .field.full {
        grid-column:auto;
    }

    .priority-options {
        grid-template-columns:repeat(2,1fr);
    }

    .topbar {
        align-items:flex-start;
    }
}
</style>
</head>

<body>

<div class="layout">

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
            <a href="citas.php">▣ Citas médicas</a>
        </nav>

        <div class="menu-title">Servicios</div>

        <nav class="menu">
            <a href="urgencias.php" class="active">✚ Urgencias</a>
            <a href="camas.php">▤ Camas</a>
            <a href="asignaciones.php">⇄ Asignaciones</a>
        </nav>

    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <h1>Urgencias y triaje</h1>
                <p>Registro, clasificación y seguimiento de pacientes.</p>
            </div>

            <span class="tag">● Servicio activo</span>
        </header>

        <?php if ($mensaje !== ''): ?>
            <div class="alert"><?= h($mensaje) ?></div>
        <?php endif; ?>

        <!-- ESTADISTICAS -->
        <section class="stats">

            <div class="stat">
                <small>Total de ingresos</small>
                <h2><?= (int)$estadisticas['total'] ?></h2>
            </div>

            <div class="stat">
                <small>Pendientes de atención</small>
                <h2><?= (int)$estadisticas['pendientes'] ?></h2>
            </div>

            <div class="stat">
                <small>Prioridad inmediata</small>
                <h2><?= (int)$estadisticas['inmediatas'] ?></h2>
            </div>

            <div class="stat">
                <small>Hospitalizados</small>
                <h2><?= (int)$estadisticas['hospitalizadas'] ?></h2>
            </div>

        </section>

        <!-- REGISTRO -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2>Registrar ingreso de urgencia</h2>
                    <p>Registra al paciente y su valoración inicial de triaje.</p>
                </div>
            </div>

            <?php if (count($pacientes) === 0): ?>

                <div class="alert">
                    No hay pacientes registrados.
                </div>

            <?php else: ?>

                <form method="POST" action="urgencias.php">

                    <input type="hidden" name="accion" value="registrar">

                    <div class="form-grid">

                        <div class="field full">
                            <label>Paciente *</label>

                            <select name="id_paciente" required>
                                <option value="">Seleccionar paciente</option>

                                <?php foreach ($pacientes as $p): ?>
                                    <option value="<?= (int)$p['id_paciente'] ?>">
                                        <?= h($p['nombre'] . ' ' . $p['apellidos']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="field full">
                            <label>Síntomas o motivo de ingreso *</label>

                            <textarea name="sintomas" required
                                placeholder="Describe los síntomas reportados por el paciente..."></textarea>
                        </div>

                        <div class="field full">
                            <label>Valoración inicial del personal de salud *</label>

                            <textarea name="valoracion_inicial" required
                                placeholder="Registra los hallazgos de la valoración inicial..."></textarea>
                        </div>

                        <div class="field full">
                            <label>Nivel de prioridad del triaje *</label>

                            <div class="priority-options">

                                <div class="priority-option rojo">
                                    <input type="radio" name="nivel_prioridad"
                                        id="rojo" value="ROJO" required>
                                    <label for="rojo">ROJO</label>
                                </div>

                                <div class="priority-option naranja">
                                    <input type="radio" name="nivel_prioridad"
                                        id="naranja" value="NARANJA">
                                    <label for="naranja">NARANJA</label>
                                </div>

                                <div class="priority-option amarillo">
                                    <input type="radio" name="nivel_prioridad"
                                        id="amarillo" value="AMARILLO">
                                    <label for="amarillo">AMARILLO</label>
                                </div>

                                <div class="priority-option verde">
                                    <input type="radio" name="nivel_prioridad"
                                        id="verde" value="VERDE">
                                    <label for="verde">VERDE</label>
                                </div>

                                <div class="priority-option azul">
                                    <input type="radio" name="nivel_prioridad"
                                        id="azul" value="AZUL">
                                    <label for="azul">AZUL</label>
                                </div>

                            </div>

                            <p class="priority-description">
                                El nivel debe ser asignado por personal de salud
                                después de realizar la valoración correspondiente.
                            </p>
                        </div>

                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            + Registrar ingreso y triaje
                        </button>
                    </div>

                </form>

            <?php endif; ?>

        </section>

        <!-- AGENDA DE URGENCIAS -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2>Cola de atención de urgencias</h2>
                    <p>Los pacientes se organizan por gravedad y después por hora de llegada.</p>
                </div>

                <span class="tag">
                    <?= count($urgencias) ?> registros
                </span>
            </div>

            <form method="GET" class="filters">

                <input
                    type="text"
                    name="buscar"
                    placeholder="Buscar paciente o síntomas..."
                    value="<?= h($buscar) ?>"
                >

                <select name="prioridad">
                    <option value="">Todas las prioridades</option>

                    <?php foreach ($prioridades as $p): ?>
                        <option value="<?= $p ?>"
                            <?= $filtroPrioridad === $p ? 'selected' : '' ?>>
                            <?= $p ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="estado">
                    <option value="">Todos los estados</option>

                    <?php foreach ($estados as $e): ?>
                        <option value="<?= $e ?>"
                            <?= $filtroEstado === $e ? 'selected' : '' ?>>
                            <?= str_replace('_', ' ', $e) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-primary">
                    Buscar
                </button>

                <a href="urgencias.php" class="btn btn-light">
                    Limpiar
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Ingreso</th>
                            <th>Paciente</th>
                            <th>Síntomas</th>
                            <th>Triaje</th>
                            <th>Valoración</th>
                            <th>Estado</th>
                            <th>Actualizar atención</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($urgencias) > 0): ?>

                        <?php foreach ($urgencias as $u): ?>

                            <tr>

                                <td>
                                    <strong>#<?= (int)$u['id_urgencia'] ?></strong>
                                    <span class="subtext">
                                        <?= date('d/m/Y', strtotime($u['fecha_ingreso'])) ?>
                                        · <?= substr($u['hora_llegada'], 0, 5) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong><?= h($u['paciente']) ?></strong>
                                </td>

                                <td>
                                    <?= h($u['sintomas']) ?>
                                </td>

                                <td>
                                    <?php if ($u['nivel_prioridad']): ?>

                                        <span class="priority priority-<?= h($u['nivel_prioridad']) ?>">
                                            <?= h($u['nivel_prioridad']) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="subtext">Sin triaje</span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= h($u['valoracion_inicial'] ?? 'Pendiente') ?>
                                </td>

                                <td>
                                    <?= h(str_replace('_', ' ', $u['estado_atencion'])) ?>
                                </td>

                                <td>

                                    <form method="POST" class="state-form">

                                        <input type="hidden" name="accion" value="estado">

                                        <input type="hidden" name="id_urgencia"
                                            value="<?= (int)$u['id_urgencia'] ?>">

                                        <select name="estado_atencion">

                                            <?php foreach ($estados as $e): ?>
                                                <option value="<?= $e ?>"
                                                    <?= $u['estado_atencion'] === $e ? 'selected' : '' ?>>
                                                    <?= str_replace('_', ' ', $e) ?>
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
                            <td colspan="7" class="empty">
                                No se encontraron ingresos de urgencias.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="footer">
            Hospital System · Gestión de urgencias y clasificación de triaje
        </footer>

    </main>

</div>

</body>
</html>
