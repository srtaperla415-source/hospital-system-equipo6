
<?php
require_once __DIR__ . '/conexion.php';

/* =====================================================
   CONEXION
===================================================== */

$db = null;

foreach (['conexion', 'conn', 'mysqli', 'db', 'con'] as $variable) {
    if (isset($$variable) && $$variable instanceof mysqli) {
        $db = $$variable;
        break;
    }
}

if (!$db) {
    die("No se encontró una conexión MySQLi válida en conexion.php. Revisa el nombre de la variable de conexión.");
}

$db->set_charset("utf8mb4");

function escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$mensaje = "";
$tipoMensaje = "exito";

/* =====================================================
   GUARDAR MEDICO
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {

        $id = (int)($_POST['id_medico'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $apellidos = trim($_POST['apellidos'] ?? '');
        $cedula = trim($_POST['cedula_profesional'] ?? '');
        $especialidad = (int)($_POST['id_especialidad'] ?? 0);
        $estado = $_POST['estado'] ?? 'ACTIVO';

        if (
            $nombre === '' ||
            $apellidos === '' ||
            $cedula === '' ||
            $especialidad <= 0 ||
            !in_array($estado, ['ACTIVO', 'INACTIVO'], true)
        ) {
            $mensaje = "Completa todos los campos obligatorios.";
            $tipoMensaje = "error";

        } else {

            if ($id > 0) {

                $sql = "UPDATE medico
                        SET nombre = ?,
                            apellidos = ?,
                            cedula_profesional = ?,
                            estado = ?,
                            id_especialidad = ?
                        WHERE id_medico = ?";

                $stmt = $db->prepare($sql);
                $stmt->bind_param(
                    "ssssii",
                    $nombre,
                    $apellidos,
                    $cedula,
                    $estado,
                    $especialidad,
                    $id
                );

            } else {

                $sql = "INSERT INTO medico
                        (nombre, apellidos, cedula_profesional, estado, id_especialidad)
                        VALUES (?, ?, ?, ?, ?)";

                $stmt = $db->prepare($sql);
                $stmt->bind_param(
                    "ssssi",
                    $nombre,
                    $apellidos,
                    $cedula,
                    $estado,
                    $especialidad
                );
            }

            if ($stmt->execute()) {
                header("Location: medicos.php?mensaje=guardado");
                exit;
            } else {
                $mensaje = "No fue posible guardar el médico. Verifica que la cédula profesional no esté registrada y que la especialidad exista.";
                $tipoMensaje = "error";
            }

            $stmt->close();
        }
    }

    /* =================================================
       CAMBIAR ESTADO DEL MEDICO
    ================================================= */

    if ($accion === 'cambiar_estado') {

        $id = (int)($_POST['id_medico'] ?? 0);
        $nuevoEstado = $_POST['nuevo_estado'] ?? '';

        if ($id > 0 && in_array($nuevoEstado, ['ACTIVO', 'INACTIVO'], true)) {

            $stmt = $db->prepare(
                "UPDATE medico SET estado = ? WHERE id_medico = ?"
            );

            $stmt->bind_param("si", $nuevoEstado, $id);

            if ($stmt->execute()) {
                header("Location: medicos.php?mensaje=estado");
                exit;
            } else {
                $mensaje = "No se pudo actualizar el estado.";
                $tipoMensaje = "error";
            }

            $stmt->close();
        }
    }
}

/* =====================================================
   MENSAJES
===================================================== */

if (isset($_GET['mensaje'])) {
    if ($_GET['mensaje'] === 'guardado') {
        $mensaje = "Los datos del médico se guardaron correctamente.";
    } elseif ($_GET['mensaje'] === 'estado') {
        $mensaje = "El estado del médico se actualizó correctamente.";
    }
}

/* =====================================================
   OBTENER ESPECIALIDADES
===================================================== */

$especialidades = [];

$resultadoEspecialidades = $db->query(
    "SELECT id_especialidad, nombre
     FROM especialidad
     ORDER BY nombre ASC"
);

if ($resultadoEspecialidades) {
    while ($fila = $resultadoEspecialidades->fetch_assoc()) {
        $especialidades[] = $fila;
    }
}

/* =====================================================
   OBTENER MEDICO PARA EDICION
===================================================== */

$medicoEditar = null;

if (isset($_GET['editar'])) {

    $idEditar = (int)$_GET['editar'];

    if ($idEditar > 0) {

        $stmt = $db->prepare(
            "SELECT * FROM medico WHERE id_medico = ?"
        );

        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $medicoEditar = $resultado->fetch_assoc();

        $stmt->close();
    }
}

/* =====================================================
   BUSQUEDA Y FILTROS
===================================================== */

$busqueda = trim($_GET['buscar'] ?? '');
$filtroEstado = $_GET['estado'] ?? '';

$sql = "SELECT
            m.id_medico,
            m.nombre,
            m.apellidos,
            m.cedula_profesional,
            m.estado,
            m.id_especialidad,
            e.nombre AS especialidad,
            (SELECT COUNT(*)
             FROM cita c
             WHERE c.id_medico = m.id_medico) AS total_citas
        FROM medico m
        INNER JOIN especialidad e
            ON m.id_especialidad = e.id_especialidad
        WHERE 1=1";

$parametros = [];
$tipos = "";

if ($busqueda !== '') {
    $sql .= " AND (
        m.nombre LIKE ?
        OR m.apellidos LIKE ?
        OR m.cedula_profesional LIKE ?
        OR e.nombre LIKE ?
    )";

    $textoBusqueda = "%" . $busqueda . "%";

    $parametros[] = $textoBusqueda;
    $parametros[] = $textoBusqueda;
    $parametros[] = $textoBusqueda;
    $parametros[] = $textoBusqueda;

    $tipos .= "ssss";
}

if (in_array($filtroEstado, ['ACTIVO', 'INACTIVO'], true)) {
    $sql .= " AND m.estado = ?";
    $parametros[] = $filtroEstado;
    $tipos .= "s";
}

$sql .= " ORDER BY m.id_medico ASC";

$stmt = $db->prepare($sql);

if (!empty($parametros)) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$resultadoMedicos = $stmt->get_result();

$medicos = [];

while ($fila = $resultadoMedicos->fetch_assoc()) {
    $medicos[] = $fila;
}

$stmt->close();

/* =====================================================
   ESTADISTICAS
===================================================== */

$totalMedicos = count($medicos);

$resultadoEstadisticas = $db->query(
    "SELECT
        COUNT(*) AS total,
        SUM(estado = 'ACTIVO') AS activos,
        SUM(estado = 'INACTIVO') AS inactivos
     FROM medico"
);

$estadisticas = $resultadoEstadisticas->fetch_assoc();

$mostrarFormulario = isset($_GET['nuevo']) || $medicoEditar;
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Médicos | Hospital System</title>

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
}

body {
    margin: 0;
    background: var(--pearl);
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
}

.main {
    padding: 35px;
    max-width: 1500px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.header h1 {
    margin: 0 0 8px;
    color: var(--imperial);
    font-size: 30px;
}

.header p {
    margin: 0;
    color: var(--muted);
}

.btn {
    display: inline-block;
    border: none;
    padding: 12px 18px;
    border-radius: 10px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.btn-primary {
    background: var(--amethyst);
    color: white;
}

.btn-primary:hover {
    background: var(--imperial);
}

.btn-light {
    background: var(--white);
    color: var(--amethyst);
    border: 1px solid var(--border);
}

.btn-small {
    padding: 8px 11px;
    font-size: 12px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 23px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 15px rgba(42,18,63,.04);
}

.stat-card span {
    color: var(--muted);
    font-size: 13px;
}

.stat-card h2 {
    color: var(--amethyst);
    font-size: 30px;
    margin: 10px 0 0;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 16px;
    border: 1px solid var(--border);
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(42,18,63,.04);
}

.panel h2 {
    margin: 0 0 20px;
    color: var(--imperial);
    font-size: 20px;
}

.alert {
    padding: 14px 17px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert.exito {
    background: #E5F5EC;
    color: #236B48;
}

.alert.error {
    background: #FBE9EC;
    color: #A52F42;
}

.filters {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filters input,
.filters select,
.form-grid input,
.form-grid select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    background: white;
    color: var(--text);
    font-size: 14px;
}

.filters input {
    flex: 1;
    min-width: 220px;
}

.filters select {
    width: 180px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: bold;
    color: var(--amethyst);
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 22px;
    flex-wrap: wrap;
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
    background: #F5F1F9;
    color: var(--amethyst);
    font-size: 12px;
    text-align: left;
    padding: 15px 12px;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
}

tbody tr:hover {
    background: #FAF8FC;
}

.doctor-name {
    font-weight: bold;
    color: var(--imperial);
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: bold;
}

.badge.active {
    background: #E5F5EC;
    color: var(--green);
}

.badge.inactive {
    background: #FBE9EC;
    color: var(--red);
}

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
    flex-wrap: wrap;
}

.empty {
    padding: 35px;
    text-align: center;
    color: var(--muted);
}

.inline-form {
    display: inline;
}

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 12px;
    margin-top: 30px;
}

@media(max-width: 750px) {
    .main {
        padding: 20px 14px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .header h1 {
        font-size: 25px;
    }
}
</style>
</head>

<body>

<main class="main">

    <header class="header">
        <div>
            <h1>Personal médico</h1>
            <p>Administración y consulta del personal médico del hospital.</p>
        </div>

        <a href="index.php" class="btn btn-light">
            ← Volver al panel
        </a>
    </header>

    <?php if ($mensaje !== ''): ?>
        <div class="alert <?= escapar($tipoMensaje) ?>">
            <?= escapar($mensaje) ?>
        </div>
    <?php endif; ?>

    <!-- ESTADISTICAS -->

    <section class="stats">

        <div class="stat-card">
            <span>Total de médicos</span>
            <h2><?= (int)$estadisticas['total'] ?></h2>
        </div>

        <div class="stat-card">
            <span>Médicos activos</span>
            <h2><?= (int)$estadisticas['activos'] ?></h2>
        </div>

        <div class="stat-card">
            <span>Médicos inactivos</span>
            <h2><?= (int)$estadisticas['inactivos'] ?></h2>
        </div>

    </section>

    <!-- FORMULARIO -->

    <?php if ($mostrarFormulario): ?>

    <section class="panel">

        <h2>
            <?= $medicoEditar ? 'Editar médico' : 'Registrar nuevo médico' ?>
        </h2>

        <form method="POST" action="medicos.php">

            <input type="hidden" name="accion" value="guardar">

            <input type="hidden"
                   name="id_medico"
                   value="<?= escapar($medicoEditar['id_medico'] ?? 0) ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Nombre *</label>
                    <input
                        type="text"
                        name="nombre"
                        maxlength="80"
                        required
                        value="<?= escapar($medicoEditar['nombre'] ?? '') ?>"
                        placeholder="Nombre del médico">
                </div>

                <div class="form-group">
                    <label>Apellidos *</label>
                    <input
                        type="text"
                        name="apellidos"
                        maxlength="120"
                        required
                        value="<?= escapar($medicoEditar['apellidos'] ?? '') ?>"
                        placeholder="Apellidos del médico">
                </div>

                <div class="form-group">
                    <label>Cédula profesional *</label>
                    <input
                        type="text"
                        name="cedula_profesional"
                        maxlength="30"
                        required
                        value="<?= escapar($medicoEditar['cedula_profesional'] ?? '') ?>"
                        placeholder="Ej. CED-10009">
                </div>

                <div class="form-group">
                    <label>Especialidad *</label>
                    <select name="id_especialidad" required>
                        <option value="">Selecciona una especialidad</option>

                        <?php foreach ($especialidades as $esp): ?>
                            <option
                                value="<?= (int)$esp['id_especialidad'] ?>"
                                <?= isset($medicoEditar['id_especialidad']) &&
                                    (int)$medicoEditar['id_especialidad'] ===
                                    (int)$esp['id_especialidad']
                                    ? 'selected' : '' ?>>
                                <?= escapar($esp['nombre']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group full">
                    <label>Estado del médico *</label>

                    <select name="estado" required>
                        <option value="ACTIVO"
                            <?= ($medicoEditar['estado'] ?? 'ACTIVO') === 'ACTIVO'
                                ? 'selected' : '' ?>>
                            Activo
                        </option>

                        <option value="INACTIVO"
                            <?= ($medicoEditar['estado'] ?? '') === 'INACTIVO'
                                ? 'selected' : '' ?>>
                            Inactivo
                        </option>
                    </select>
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    Guardar médico
                </button>

                <a href="medicos.php" class="btn btn-light">
                    Cancelar
                </a>

            </div>

        </form>

    </section>

    <?php endif; ?>

    <!-- LISTADO DE MEDICOS -->

    <section class="panel">

        <div class="header">
            <div>
                <h2>Directorio médico</h2>
                <p><?= $totalMedicos ?> resultado(s) encontrados.</p>
            </div>

            <a href="medicos.php?nuevo=1" class="btn btn-primary">
                + Registrar médico
            </a>
        </div>

        <form method="GET" action="medicos.php" class="filters">

            <input
                type="text"
                name="buscar"
                value="<?= escapar($busqueda) ?>"
                placeholder="Buscar por nombre, cédula o especialidad...">

            <select name="estado">
                <option value="">Todos los estados</option>

                <option value="ACTIVO"
                    <?= $filtroEstado === 'ACTIVO' ? 'selected' : '' ?>>
                    Activos
                </option>

                <option value="INACTIVO"
                    <?= $filtroEstado === 'INACTIVO' ? 'selected' : '' ?>>
                    Inactivos
                </option>
            </select>

            <button type="submit" class="btn btn-primary">
                Buscar
            </button>

            <a href="medicos.php" class="btn btn-light">
                Limpiar
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Médico</th>
                        <th>Cédula profesional</th>
                        <th>Especialidad</th>
                        <th>Citas registradas</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($medicos) > 0): ?>

                    <?php foreach ($medicos as $medico): ?>

                    <tr>

                        <td>#<?= (int)$medico['id_medico'] ?></td>

                        <td class="doctor-name">
                            <?= escapar(
                                $medico['nombre'] . ' ' . $medico['apellidos']
                            ) ?>
                        </td>

                        <td><?= escapar($medico['cedula_profesional']) ?></td>

                        <td><?= escapar($medico['especialidad']) ?></td>

                        <td><?= (int)$medico['total_citas'] ?></td>

                        <td>
                            <?php if ($medico['estado'] === 'ACTIVO'): ?>
                                <span class="badge active">ACTIVO</span>
                            <?php else: ?>
                                <span class="badge inactive">INACTIVO</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="actions">

                                <a
                                    href="medicos.php?editar=<?= (int)$medico['id_medico'] ?>"
                                    class="btn btn-light btn-small">
                                    Editar
                                </a>

                                <form
                                    method="POST"
                                    action="medicos.php"
                                    class="inline-form"
                                    onsubmit="return confirm('¿Deseas cambiar el estado de este médico?');">

                                    <input
                                        type="hidden"
                                        name="accion"
                                        value="cambiar_estado">

                                    <input
                                        type="hidden"
                                        name="id_medico"
                                        value="<?= (int)$medico['id_medico'] ?>">

                                    <input
                                        type="hidden"
                                        name="nuevo_estado"
                                        value="<?= $medico['estado'] === 'ACTIVO'
                                            ? 'INACTIVO' : 'ACTIVO' ?>">

                                    <button type="submit"
                                            class="btn btn-primary btn-small">
                                        <?= $medico['estado'] === 'ACTIVO'
                                            ? 'Desactivar' : 'Activar' ?>
                                    </button>

                                </form>

                            </div>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No se encontraron médicos con esos criterios.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="footer">
        Hospital System · Administración hospitalaria
    </footer>

</main>

</body>
</html>
