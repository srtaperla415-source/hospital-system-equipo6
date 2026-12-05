
<?php
require_once __DIR__ . '/conexion.php';

/* =====================================================
   CONEXION A LA BASE DE DATOS
===================================================== */

$db = null;

foreach (['conexion', 'conn', 'mysqli', 'db', 'con'] as $variable) {
    if (isset($$variable) && $$variable instanceof mysqli) {
        $db = $$variable;
        break;
    }
}

if (!$db) {
    die("No se encontró una conexión MySQLi válida. Revisa conexion.php.");
}

$db->set_charset("utf8mb4");

function h($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/* =====================================================
   FUNCION PARA CONTAR REGISTROS
===================================================== */

function contar($db, $sql) {
    $resultado = $db->query($sql);

    if ($resultado) {
        $fila = $resultado->fetch_row();
        return (int)($fila[0] ?? 0);
    }

    return 0;
}

/* =====================================================
   ESTADISTICAS GENERALES
===================================================== */

$totalPacientes = contar($db, "SELECT COUNT(*) FROM paciente");

$totalMedicos = contar($db, "SELECT COUNT(*) FROM medico");

$medicosActivos = contar(
    $db,
    "SELECT COUNT(*) FROM medico WHERE estado = 'ACTIVO'"
);

$totalCitas = contar($db, "SELECT COUNT(*) FROM cita");

$citasProgramadas = contar(
    $db,
    "SELECT COUNT(*) FROM cita WHERE estado = 'PROGRAMADA'"
);

$citasAtendidas = contar(
    $db,
    "SELECT COUNT(*) FROM cita WHERE estado = 'ATENDIDA'"
);

$totalUrgencias = contar($db, "SELECT COUNT(*) FROM urgencia");

$urgenciasActivas = contar(
    $db,
    "SELECT COUNT(*) FROM urgencia
     WHERE estado_atencion IN
     ('RECIBIDA','EN_VALORACION','EN_ATENCION','HOSPITALIZADA')"
);

$totalCamas = contar($db, "SELECT COUNT(*) FROM cama");

$camasDisponibles = contar(
    $db,
    "SELECT COUNT(*) FROM cama WHERE estado = 'DISPONIBLE'"
);

$camasOcupadas = contar(
    $db,
    "SELECT COUNT(*) FROM cama WHERE estado = 'OCUPADA'"
);

$camasFueraServicio = contar(
    $db,
    "SELECT COUNT(*) FROM cama WHERE estado = 'FUERA_SERVICIO'"
);

/* =====================================================
   CITAS RECIENTES
===================================================== */

$citasRecientes = [];

$sqlCitas = "
    SELECT
        c.id_cita,
        c.fecha,
        c.horario,
        c.estado,
        c.motivo,
        p.nombre AS paciente_nombre,
        p.apellidos AS paciente_apellidos,
        m.nombre AS medico_nombre,
        m.apellidos AS medico_apellidos
    FROM cita c
    INNER JOIN paciente p
        ON c.id_paciente = p.id_paciente
    INNER JOIN medico m
        ON c.id_medico = m.id_medico
    ORDER BY c.fecha DESC, c.horario DESC
    LIMIT 5
";

$resultadoCitas = $db->query($sqlCitas);

if ($resultadoCitas) {
    while ($fila = $resultadoCitas->fetch_assoc()) {
        $citasRecientes[] = $fila;
    }
}

/* =====================================================
   URGENCIAS RECIENTES
===================================================== */

$urgenciasRecientes = [];

$sqlUrgencias = "
    SELECT
        u.id_urgencia,
        u.fecha_ingreso,
        u.hora_llegada,
        u.estado_atencion,
        p.nombre,
        p.apellidos
    FROM urgencia u
    INNER JOIN paciente p
        ON u.id_paciente = p.id_paciente
    ORDER BY u.fecha_ingreso DESC, u.hora_llegada DESC
    LIMIT 5
";

$resultadoUrgencias = $db->query($sqlUrgencias);

if ($resultadoUrgencias) {
    while ($fila = $resultadoUrgencias->fetch_assoc()) {
        $urgenciasRecientes[] = $fila;
    }
}

/* =====================================================
   FECHA ACTUAL
===================================================== */

date_default_timezone_set('America/Mexico_City');

$fechaActual = date('d/m/Y');

$horaActual = date('H:i');

/* =====================================================
   CLASES PARA ESTADOS
===================================================== */

function claseEstado($estado) {
    $estado = strtoupper((string)$estado);

    if (in_array($estado, ['ACTIVO', 'ATENDIDA', 'ALTA', 'DISPONIBLE'], true)) {
        return 'verde';
    }

    if (in_array($estado, ['PROGRAMADA', 'RECIBIDA', 'EN_VALORACION'], true)) {
        return 'azul';
    }

    if (in_array($estado, ['EN_ATENCION', 'HOSPITALIZADA', 'OCUPADA'], true)) {
        return 'naranja';
    }

    return 'gris';
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Panel principal | Hospital System</title>

<style>

:root {
    --imperial: #2A123F;
    --amethyst: #4B1F6F;
    --lavender: #9C8CB9;
    --orchid: #C6B6DD;
    --pearl: #F1EDF7;
    --white: #FFFFFF;
    --text: #332842;
    --muted: #81778D;
    --border: #E8E1F0;
    --green: #23845A;
    --red: #B94A5A;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: var(--pearl);
    color: var(--text);
}

/* =====================================================
   ESTRUCTURA GENERAL
===================================================== */

.layout {
    display: flex;
    min-height: 100vh;
}

/* =====================================================
   MENU LATERAL
===================================================== */

.sidebar {
    width: 255px;
    background: var(--imperial);
    color: white;
    padding: 27px 17px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.brand {
    padding: 8px 12px 30px;
    border-bottom: 1px solid rgba(255,255,255,.15);
    margin-bottom: 25px;
}

.brand-icon {
    width: 45px;
    height: 45px;
    border-radius: 13px;
    background: var(--orchid);
    color: var(--imperial);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    margin-bottom: 13px;
}

.brand h2 {
    font-size: 20px;
    letter-spacing: .3px;
}

.brand p {
    font-size: 11px;
    color: var(--orchid);
    margin-top: 5px;
}

.menu-title {
    color: var(--lavender);
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1.5px;
    padding: 0 12px;
    margin: 17px 0 10px;
}

.menu {
    list-style: none;
}

.menu li {
    margin-bottom: 5px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 9px;
    color: #E9E0F1;
    text-decoration: none;
    font-size: 13px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: var(--amethyst);
    color: white;
}

.menu-icon {
    width: 22px;
    text-align: center;
    font-size: 16px;
}

.menu a.active {
    border-left: 3px solid var(--orchid);
}

.sidebar-bottom {
    margin-top: auto;
    padding: 17px 12px 0;
    border-top: 1px solid rgba(255,255,255,.15);
}

.sidebar-bottom p {
    color: var(--orchid);
    font-size: 11px;
    line-height: 1.6;
}

/* =====================================================
   CONTENIDO PRINCIPAL
===================================================== */

.content {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.welcome h1 {
    color: var(--imperial);
    font-size: 27px;
    margin-bottom: 7px;
}

.welcome p {
    color: var(--muted);
    font-size: 13px;
}

.date-box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 12px 17px;
    color: var(--amethyst);
    font-size: 12px;
    font-weight: bold;
}

/* =====================================================
   TARJETAS DE ESTADISTICAS
===================================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 17px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 21px;
    box-shadow: 0 4px 15px rgba(42,18,63,.04);
    min-width: 0;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.stat-label {
    font-size: 12px;
    color: var(--muted);
}

.stat-icon {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--pearl);
    color: var(--amethyst);
    font-size: 18px;
}

.stat-number {
    color: var(--imperial);
    font-size: 29px;
    font-weight: bold;
    margin-top: 13px;
}

.stat-detail {
    color: var(--muted);
    font-size: 11px;
    margin-top: 6px;
}

/* =====================================================
   PANELES
===================================================== */

.panels {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 20px;
    margin-bottom: 22px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 22px;
    box-shadow: 0 4px 15px rgba(42,18,63,.04);
    min-width: 0;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.panel-header h2 {
    font-size: 17px;
    color: var(--imperial);
}

.panel-header a {
    color: var(--amethyst);
    font-size: 11px;
    text-decoration: none;
    font-weight: bold;
}

.panel-header a:hover {
    text-decoration: underline;
}

/* =====================================================
   TABLAS
===================================================== */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 460px;
}

th {
    text-align: left;
    padding: 12px 9px;
    background: #F7F4FA;
    color: var(--amethyst);
    font-size: 10px;
    text-transform: uppercase;
}

td {
    padding: 13px 9px;
    border-bottom: 1px solid var(--border);
    font-size: 11px;
    vertical-align: middle;
}

tbody tr:last-child td {
    border-bottom: none;
}

.primary-text {
    color: var(--imperial);
    font-weight: bold;
}

.secondary-text {
    color: var(--muted);
    margin-top: 4px;
    font-size: 10px;
}

.badge {
    display: inline-block;
    padding: 6px 9px;
    border-radius: 30px;
    font-size: 9px;
    font-weight: bold;
    white-space: nowrap;
}

.verde {
    color: #236B48;
    background: #E5F5EC;
}

.azul {
    color: #315E9B;
    background: #E8F0FC;
}

.naranja {
    color: #9A5B18;
    background: #FFF0DD;
}

.gris {
    color: #68616F;
    background: #F0EDF2;
}

.empty {
    padding: 25px;
    text-align: center;
    color: var(--muted);
}

/* =====================================================
   RESUMEN DE CAMAS
===================================================== */

.bed-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}

.bed-item {
    padding: 14px 9px;
    border-radius: 10px;
    background: #F7F4FA;
    text-align: center;
}

.bed-item strong {
    display: block;
    font-size: 23px;
    color: var(--imperial);
    margin-bottom: 5px;
}

.bed-item span {
    color: var(--muted);
    font-size: 10px;
}

/* =====================================================
   ACCESOS RAPIDOS
===================================================== */

.quick-access {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 13px;
}

.quick-card {
    display: block;
    padding: 18px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    text-decoration: none;
    transition: .2s;
}

.quick-card:hover {
    border-color: var(--lavender);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(42,18,63,.07);
}

.quick-icon {
    font-size: 23px;
    margin-bottom: 12px;
}

.quick-card h3 {
    color: var(--imperial);
    font-size: 13px;
    margin-bottom: 5px;
}

.quick-card p {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.5;
}

/* =====================================================
   PIE
===================================================== */

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 10px;
    margin-top: 27px;
}

/* =====================================================
   RESPONSIVE
===================================================== */

@media(max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .quick-access {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 850px) {
    .sidebar {
        width: 205px;
    }

    .content {
        padding: 22px;
    }

    .panels {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 650px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 15px;
    }

    .brand {
        padding-bottom: 15px;
        margin-bottom: 10px;
    }

    .brand-icon {
        display: none;
    }

    .menu-title {
        margin-top: 10px;
    }

    .menu {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 4px;
    }

    .menu li {
        margin: 0;
    }

    .menu a {
        padding: 10px 8px;
        font-size: 11px;
    }

    .sidebar-bottom {
        display: none;
    }

    .content {
        padding: 17px 13px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-number {
        font-size: 24px;
    }

    .quick-access {
        grid-template-columns: repeat(2, 1fr);
    }

    .welcome h1 {
        font-size: 22px;
    }
}

@media(max-width: 370px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="layout">

    <!-- =============================================
         MENU LATERAL
    ============================================== -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">✚</div>

            <h2>Hospital System</h2>

            <p>Sistema de administración hospitalaria</p>

        </div>

        <div class="menu-title">MENÚ PRINCIPAL</div>

        <ul class="menu">

            <li>
                <a href="index.php" class="active">
                    <span class="menu-icon">⌂</span>
                    Inicio
                </a>
            </li>

            <li>
                <a href="pacientes.php">
                    <span class="menu-icon">♙</span>
                    Pacientes
                </a>
            </li>

            <li>
                <a href="ver_pacientes.php">
                    <span class="menu-icon">▤</span>
                    Expedientes clínicos
                </a>
            </li>

            <li>
                <a href="medicos.php">
                    <span class="menu-icon">⚕</span>
                    Personal médico
                </a>
            </li>

        </ul>

        <div class="menu-title">ÁREAS HOSPITALARIAS</div>

        <ul class="menu">

            <li>
                <a href="citas.php">
                    <span class="menu-icon">▦</span>
                    Citas médicas
                </a>
            </li>

            <li>
                <a href="urgencias.php">
                    <span class="menu-icon">✚</span>
                    Urgencias
                </a>
            </li>

            <li>
                <a href="camas.php">
                    <span class="menu-icon">▣</span>
                    Camas
                </a>
            </li>

            <li>
                <a href="asignaciones.php">
                    <span class="menu-icon">⇄</span>
                    Asignaciones
                </a>
            </li>

        </ul>

        <div class="sidebar-bottom">

            <p>
                Hospital System<br>
                Proyecto académico · Equipo 6
            </p>

        </div>

    </aside>

    <!-- =============================================
         CONTENIDO
    ============================================== -->

    <main class="content">

        <header class="topbar">

            <div class="welcome">

                <h1>Panel principal</h1>

                <p>
                    Bienvenido al sistema de administración hospitalaria.
                    Aquí puedes consultar el estado general del hospital.
                </p>

            </div>

            <div class="date-box">
                <?= h($fechaActual) ?> · <?= h($horaActual) ?>
            </div>

        </header>

        <!-- =========================================
             ESTADISTICAS
        ========================================== -->

        <section class="stats-grid">

            <article class="stat-card">

                <div class="stat-top">

                    <span class="stat-label">Pacientes registrados</span>

                    <div class="stat-icon">♙</div>

                </div>

                <div class="stat-number">
                    <?= $totalPacientes ?>
                </div>

                <p class="stat-detail">
                    Pacientes en la base de datos
                </p>

            </article>

            <article class="stat-card">

                <div class="stat-top">

                    <span class="stat-label">Personal médico</span>

                    <div class="stat-icon">⚕</div>

                </div>

                <div class="stat-number">
                    <?= $totalMedicos ?>
                </div>

                <p class="stat-detail">
                    <?= $medicosActivos ?> médicos activos
                </p>

            </article>

            <article class="stat-card">

                <div class="stat-top">

                    <span class="stat-label">Citas programadas</span>

                    <div class="stat-icon">▦</div>

                </div>

                <div class="stat-number">
                    <?= $citasProgramadas ?>
                </div>

                <p class="stat-detail">
                    <?= $citasAtendidas ?> citas atendidas
                </p>

            </article>

            <article class="stat-card">

                <div class="stat-top">

                    <span class="stat-label">Urgencias activas</span>

                    <div class="stat-icon">✚</div>

                </div>

                <div class="stat-number">
                    <?= $urgenciasActivas ?>
                </div>

                <p class="stat-detail">
                    <?= $totalUrgencias ?> ingresos registrados
                </p>

            </article>

        </section>

        <!-- =========================================
             TABLAS PRINCIPALES
        ========================================== -->

        <section class="panels">

            <!-- CITAS -->

            <article class="panel">

                <div class="panel-header">

                    <h2>Últimas citas registradas</h2>

                    <a href="citas.php">Ver módulo →</a>

                </div>

                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>Paciente</th>
                                <th>Médico</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($citasRecientes) > 0): ?>

                            <?php foreach ($citasRecientes as $cita): ?>

                                <tr>

                                    <td>
                                        <div class="primary-text">
                                            <?= h(
                                                $cita['paciente_nombre'] . ' ' .
                                                $cita['paciente_apellidos']
                                            ) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= h(
                                            $cita['medico_nombre'] . ' ' .
                                            $cita['medico_apellidos']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= h($cita['fecha']) ?><br>
                                        <span class="secondary-text">
                                            <?= h($cita['horario']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge <?= h(claseEstado($cita['estado'])) ?>">
                                            <?= h($cita['estado']) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty">
                                    No hay citas registradas.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </article>

            <!-- URGENCIAS -->

            <article class="panel">

                <div class="panel-header">

                    <h2>Últimas urgencias</h2>

                    <a href="urgencias.php">Ver módulo →</a>

                </div>

                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>Paciente</th>
                                <th>Ingreso</th>
                                <th>Estado</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($urgenciasRecientes) > 0): ?>

                            <?php foreach ($urgenciasRecientes as $urgencia): ?>

                                <tr>

                                    <td>
                                        <div class="primary-text">
                                            <?= h(
                                                $urgencia['nombre'] . ' ' .
                                                $urgencia['apellidos']
                                            ) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= h($urgencia['fecha_ingreso']) ?><br>
                                        <span class="secondary-text">
                                            <?= h($urgencia['hora_llegada']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge <?= h(claseEstado($urgencia['estado_atencion'])) ?>">
                                            <?= h($urgencia['estado_atencion']) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3" class="empty">
                                    No hay urgencias registradas.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </article>

        </section>

        <!-- =========================================
             ESTADO DE CAMAS
        ========================================== -->

        <section class="panel" style="margin-bottom:22px;">

            <div class="panel-header">

                <h2>Estado de camas hospitalarias</h2>

                <a href="camas.php">Consultar camas →</a>

            </div>

            <div class="bed-summary">

                <div class="bed-item">
                    <strong><?= $totalCamas ?></strong>
                    <span>Total de camas</span>
                </div>

                <div class="bed-item">
                    <strong><?= $camasDisponibles ?></strong>
                    <span>Disponibles</span>
                </div>

                <div class="bed-item">
                    <strong><?= $camasOcupadas ?></strong>
                    <span>Ocupadas</span>
                </div>

            </div>

            <?php if ($camasFueraServicio > 0): ?>

                <p class="secondary-text" style="margin-top:13px;">
                    <?= $camasFueraServicio ?> cama(s) fuera de servicio.
                </p>

            <?php endif; ?>

        </section>

        <!-- =========================================
             ACCESOS RAPIDOS
        ========================================== -->

        <section>

            <div class="panel-header">
                <h2>Accesos rápidos</h2>
            </div>

            <div class="quick-access">

                <a href="pacientes.php" class="quick-card">

                    <div class="quick-icon">♙</div>

                    <h3>Pacientes</h3>

                    <p>Consultar y administrar pacientes.</p>

                </a>

                <a href="ver_pacientes.php" class="quick-card">

                    <div class="quick-icon">▤</div>

                    <h3>Expedientes clínicos</h3>

                    <p>Consultar la información clínica.</p>

                </a>

                <a href="medicos.php" class="quick-card">

                    <div class="quick-icon">⚕</div>

                    <h3>Personal médico</h3>

                    <p>Administrar médicos y especialidades.</p>

                </a>

                <a href="citas.php" class="quick-card">

                    <div class="quick-icon">▦</div>

                    <h3>Citas médicas</h3>

                    <p>Consultar y organizar las citas.</p>

                </a>

            </div>

        </section>

        <footer class="footer">

            Hospital System · Equipo 6 · Proyecto académico

        </footer>

    </main>

</div>

</body>
</html>
