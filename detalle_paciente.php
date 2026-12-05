
<?php
require_once "conexion.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

function mostrarDato($dato) {
    if ($dato === null || trim((string)$dato) === "") {
        return "No registrado";
    }

    return escapar($dato);
}

function mostrarFecha($fecha) {
    if (!$fecha || $fecha === "0000-00-00") {
        return "No registrada";
    }

    return date("d/m/Y", strtotime($fecha));
}

function consultarVarios($conexion, $sql, $id) {
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $datos = $resultado->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $datos;
}

function consultarUno($conexion, $sql, $id) {
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $dato = $resultado->fetch_assoc();

    $stmt->close();

    return $dato;
}

function etiquetaPreferencia($valor) {
    switch ($valor) {
        case "ACEPTA":
            return "Acepta";
        case "RECHAZA":
            return "Rechaza";
        case "PENDIENTE_CONFIRMACION":
            return "Pendiente de confirmación";
        default:
            return "No registrada";
    }
}

function clasePreferencia($valor) {
    switch ($valor) {
        case "ACEPTA":
            return "acepta";
        case "RECHAZA":
            return "rechaza";
        default:
            return "pendiente";
    }
}

// Identificador del paciente
$idPaciente = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$idPaciente || $idPaciente < 1) {
    die("Identificador de paciente no válido.");
}

// Datos personales
$sqlPaciente = "
    SELECT
        p.id_paciente,
        p.nombre,
        p.apellidos,
        p.fecha_nacimiento,
        p.telefono,
        p.direccion,
        TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad,
        e.id_expediente,
        e.tipo_sangre,
        e.advertencias_medicas,
        e.observaciones_generales,
        e.fecha_actualizacion
    FROM paciente p
    LEFT JOIN expediente_clinico e
        ON p.id_paciente = e.id_paciente
    WHERE p.id_paciente = ?
";

$paciente = consultarUno($conexion, $sqlPaciente, $idPaciente);

if (!$paciente) {
    die("No se encontró el paciente solicitado.");
}

// Alergias
$alergias = consultarVarios(
    $conexion,
    "SELECT * FROM alergias
     WHERE id_paciente = ?
     ORDER BY id_alergia",
    $idPaciente
);

// Enfermedades
$enfermedades = consultarVarios(
    $conexion,
    "SELECT * FROM enfermedades
     WHERE id_paciente = ?
     ORDER BY id_enfermedad",
    $idPaciente
);

// Cirugías
$cirugias = consultarVarios(
    $conexion,
    "SELECT * FROM cirugias
     WHERE id_paciente = ?
     ORDER BY id_cirugia",
    $idPaciente
);

// Antecedentes hereditarios
$antecedentes = consultarVarios(
    $conexion,
    "SELECT * FROM antecedentes_hereditarios
     WHERE id_paciente = ?
     ORDER BY id_antecedente",
    $idPaciente
);

// Contactos de emergencia
$contactos = consultarVarios(
    $conexion,
    "SELECT * FROM contactos_emergencia
     WHERE id_paciente = ?
     ORDER BY es_contacto_principal DESC, id_contacto",
    $idPaciente
);

// Preferencias médicas
$preferencias = consultarUno(
    $conexion,
    "SELECT * FROM preferencias_medicas
     WHERE id_paciente = ?",
    $idPaciente
);

$nombreCompleto = $paciente["nombre"] . " " . $paciente["apellidos"];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
Expediente clínico | Hospital Imperial
</title>

<style>

:root {
    --violet: #2A123F;
    --amethyst: #4B1F6F;
    --lavender: #9C8CB9;
    --orchid: #C6B6DD;
    --pearl: #F1EDF7;
    --white: #FFFFFF;
    --text: #332642;
    --muted: #81758F;
    --border: #E5DCEC;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: var(--pearl);
    color: var(--text);
}

/* MENU LATERAL */

.sidebar {
    width: 245px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: var(--violet);
    color: white;
    padding: 28px 18px;
    overflow-y: auto;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 8px;
}

.logo-sub {
    color: var(--orchid);
    font-size: 12px;
    margin-bottom: 40px;
}

.menu-title {
    color: var(--lavender);
    font-size: 11px;
    text-transform: uppercase;
    margin: 22px 10px 12px;
    letter-spacing: 1px;
}

.menu a {
    display: block;
    color: #E9E0F1;
    text-decoration: none;
    padding: 13px 14px;
    border-radius: 10px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: var(--amethyst);
    color: white;
}

/* CONTENIDO */

.main {
    margin-left: 245px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.topbar h1 {
    color: var(--violet);
    font-size: 27px;
}

.topbar p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 7px;
}

.actions {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
    align-items: center;
}

.btn {
    display: inline-block;
    padding: 12px 16px;
    border-radius: 9px;
    background: var(--amethyst);
    color: white;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
    transition: .2s;
}

.btn:hover {
    background: var(--violet);
    transform: translateY(-1px);
}

.btn-light {
    background: white;
    color: var(--amethyst);
    border: 1px solid var(--border);
}

.btn-light:hover {
    background: var(--pearl);
}

/* CABECERA DEL PACIENTE */

.patient-banner {
    background: linear-gradient(
        120deg,
        var(--violet),
        var(--amethyst)
    );

    color: white;
    border-radius: 18px;
    padding: 28px;
    margin-bottom: 23px;
}

.patient-banner-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.patient-name {
    font-size: 25px;
    margin-bottom: 9px;
}

.patient-id {
    color: var(--orchid);
    font-size: 13px;
}

.blood-banner {
    background: rgba(255,255,255,.15);
    padding: 15px 20px;
    border-radius: 12px;
    text-align: center;
}

.blood-banner strong {
    display: block;
    font-size: 25px;
    margin-top: 5px;
}

.blood-banner span {
    font-size: 11px;
    color: var(--orchid);
}

/* SECCIONES */

.section {
    background: white;
    padding: 24px;
    border-radius: 16px;
    border: 1px solid var(--border);
    margin-bottom: 20px;
}

.section-title {
    color: var(--violet);
    font-size: 18px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--border);
    margin-bottom: 18px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
}

.info-item {
    background: #FAF8FC;
    padding: 15px;
    border-radius: 10px;
    min-width: 0;
}

.info-label {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 8px;
}

.info-value {
    font-size: 14px;
    font-weight: bold;
    color: var(--text);
    overflow-wrap: anywhere;
}

.warning-box {
    background: #FFF7E9;
    border-left: 4px solid #D8A34D;
    padding: 16px;
    border-radius: 9px;
    line-height: 1.6;
    font-size: 13px;
    margin-top: 15px;
}

/* TABLAS */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th {
    text-align: left;
    padding: 13px;
    background: #F6F2FA;
    color: var(--amethyst);
    font-size: 12px;
}

td {
    padding: 13px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    line-height: 1.5;
}

tr:last-child td {
    border-bottom: none;
}

.empty {
    background: #FAF8FC;
    color: var(--muted);
    padding: 20px;
    border-radius: 10px;
    font-size: 13px;
    text-align: center;
}

/* PREFERENCIAS */

.preferences-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 13px;
}

.preference-card {
    background: #FAF8FC;
    padding: 17px;
    border-radius: 11px;
}

.preference-card p {
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 10px;
}

.preference-card strong {
    font-size: 13px;
}

.acepta {
    color: #26764B;
}

.rechaza {
    color: #A13E4B;
}

.pendiente {
    color: #9A722A;
}

.note {
    background: #F6F2FA;
    color: var(--muted);
    padding: 14px;
    border-radius: 9px;
    margin-top: 15px;
    font-size: 12px;
    line-height: 1.6;
}

.footer {
    text-align: center;
    margin-top: 30px;
    font-size: 11px;
    color: var(--muted);
}

/* RESPONSIVE */

@media(max-width: 1050px) {
    .info-grid,
    .preferences-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 850px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        padding: 18px;
    }

    .logo-sub {
        margin-bottom: 15px;
    }

    .menu-title {
        display: none;
    }

    .menu {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .menu a {
        margin: 0;
        padding: 10px;
        font-size: 12px;
    }

    .main {
        margin-left: 0;
        padding: 22px 15px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media(max-width: 550px) {

    .info-grid,
    .preferences-grid {
        grid-template-columns: 1fr;
    }

    .patient-banner-top {
        flex-direction: column;
        align-items: flex-start;
    }

    .patient-name {
        font-size: 21px;
    }
}

/* IMPRESION */

@media print {

    .sidebar,
    .actions {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 10px;
    }

    body {
        background: white;
    }

    .section,
    .patient-banner {
        break-inside: avoid;
    }
}

</style>

</head>

<body>

<!-- MENU LATERAL -->

<aside class="sidebar">

    <div class="logo">
        ✚ HOSPITAL IMPERIAL
    </div>

    <div class="logo-sub">
        Administración hospitalaria
    </div>

    <div class="menu-title">
        Principal
    </div>

    <nav class="menu">
        <a href="index.php">
            ⌂ Panel principal
        </a>
    </nav>

    <div class="menu-title">
        Administración
    </div>

    <nav class="menu">

        <a href="pacientes.php">
            ♙ Pacientes
        </a>

        <a href="ver_pacientes.php" class="active">
            ▤ Expedientes clínicos
        </a>

        <a href="index.php#medicos">
            ✚ Médicos
        </a>

        <a href="index.php#citas">
            ▣ Citas médicas
        </a>

        <a href="index.php#urgencias">
            ♥ Urgencias
        </a>

        <a href="index.php#camas">
            ▦ Camas
        </a>

    </nav>

</aside>

<!-- CONTENIDO PRINCIPAL -->

<main class="main">

    <!-- ENCABEZADO -->

    <header class="topbar">

        <div>
            <h1>Expediente clínico</h1>

            <p>
                Información personal, médica y antecedentes del paciente.
            </p>
        </div>

        <div class="actions">

            <a href="ver_pacientes.php" class="btn btn-light">
                ← Regresar
            </a>

            <a href="editar_expediente.php?id=<?php echo (int)$idPaciente; ?>"
               class="btn">
                ✎ Editar expediente
            </a>

            <button onclick="window.print()" class="btn btn-light">
                Imprimir expediente
            </button>

        </div>

    </header>

    <!-- DATOS PRINCIPALES -->

    <section class="patient-banner">

        <div class="patient-banner-top">

            <div>

                <h2 class="patient-name">
                    <?php echo escapar($nombreCompleto); ?>
                </h2>

                <p class="patient-id">
                    Expediente #<?php echo (int)$paciente["id_paciente"]; ?>
                </p>

            </div>

            <div class="blood-banner">

                <span>TIPO DE SANGRE</span>

                <strong>
                    <?php echo escapar($paciente["tipo_sangre"] ?? "NO DOCUMENTADO"); ?>
                </strong>

            </div>

        </div>

    </section>

    <!-- INFORMACION PERSONAL -->

    <section class="section">

        <h3 class="section-title">
            ♙ Información personal
        </h3>

        <div class="info-grid">

            <div class="info-item">
                <div class="info-label">Nombre completo</div>
                <div class="info-value">
                    <?php echo escapar($nombreCompleto); ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Edad</div>
                <div class="info-value">
                    <?php echo (int)$paciente["edad"]; ?> años
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Fecha de nacimiento</div>
                <div class="info-value">
                    <?php echo mostrarFecha($paciente["fecha_nacimiento"]); ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Teléfono</div>
                <div class="info-value">
                    <?php echo mostrarDato($paciente["telefono"]); ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Dirección</div>
                <div class="info-value">
                    <?php echo mostrarDato($paciente["direccion"]); ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Identificador</div>
                <div class="info-value">
                    #<?php echo (int)$paciente["id_paciente"]; ?>
                </div>
            </div>

        </div>

    </section>

    <!-- ADVERTENCIAS -->

    <section class="section">

        <h3 class="section-title">
            ⚠ Advertencias médicas
        </h3>

        <div class="warning-box">
            <?php echo mostrarDato($paciente["advertencias_medicas"]); ?>
        </div>

        <div class="note">

            <strong>Observaciones generales:</strong><br>

            <?php echo mostrarDato($paciente["observaciones_generales"]); ?>

        </div>

    </section>

    <!-- ALERGIAS -->

    <section class="section">

        <h3 class="section-title">
            ✚ Alergias registradas
        </h3>

        <?php if (count($alergias) > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Sustancia</th>
                            <th>Reacción</th>
                            <th>Gravedad</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($alergias as $a): ?>

                        <tr>
                            <td><?php echo escapar($a["tipo"]); ?></td>
                            <td><?php echo escapar($a["sustancia"]); ?></td>
                            <td><?php echo mostrarDato($a["reaccion"]); ?></td>
                            <td><?php echo escapar($a["gravedad"]); ?></td>
                            <td><?php echo mostrarDato($a["observaciones"]); ?></td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No hay alergias registradas.
            </div>

        <?php endif; ?>

    </section>

    <!-- ENFERMEDADES -->

    <section class="section">

        <h3 class="section-title">
            ♥ Enfermedades y padecimientos
        </h3>

        <?php if (count($enfermedades) > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Enfermedad</th>
                            <th>Tipo</th>
                            <th>Diagnóstico</th>
                            <th>Estado</th>
                            <th>Tratamiento</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($enfermedades as $e): ?>

                        <tr>
                            <td><?php echo escapar($e["nombre_enfermedad"]); ?></td>
                            <td><?php echo mostrarDato($e["tipo"]); ?></td>
                            <td><?php echo mostrarFecha($e["fecha_diagnostico"]); ?></td>
                            <td><?php echo escapar($e["estado"]); ?></td>
                            <td><?php echo mostrarDato($e["tratamiento"]); ?></td>
                            <td><?php echo mostrarDato($e["observaciones"]); ?></td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No hay enfermedades registradas.
            </div>

        <?php endif; ?>

    </section>

    <!-- CIRUGIAS -->

    <section class="section">

        <h3 class="section-title">
            ⚕ Cirugías y procedimientos anteriores
        </h3>

        <?php if (count($cirugias) > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Procedimiento</th>
                            <th>Fecha</th>
                            <th>Hospital</th>
                            <th>Resultado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($cirugias as $c): ?>

                        <tr>
                            <td><?php echo escapar($c["procedimiento"]); ?></td>
                            <td><?php echo mostrarFecha($c["fecha"]); ?></td>
                            <td><?php echo mostrarDato($c["hospital"]); ?></td>
                            <td><?php echo mostrarDato($c["resultado"]); ?></td>
                            <td><?php echo mostrarDato($c["observaciones"]); ?></td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No hay cirugías registradas.
            </div>

        <?php endif; ?>

    </section>

    <!-- ANTECEDENTES HEREDITARIOS -->

    <section class="section">

        <h3 class="section-title">
            ♧ Antecedentes hereditarios
        </h3>

        <?php if (count($antecedentes) > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Familiar</th>
                            <th>Enfermedad</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($antecedentes as $a): ?>

                        <tr>
                            <td><?php echo escapar($a["familiar"]); ?></td>
                            <td><?php echo escapar($a["enfermedad"]); ?></td>
                            <td><?php echo mostrarDato($a["observaciones"]); ?></td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No hay antecedentes hereditarios registrados.
            </div>

        <?php endif; ?>

    </section>

    <!-- CONTACTOS DE EMERGENCIA -->

    <section class="section">

        <h3 class="section-title">
            ☎ Contactos de emergencia
        </h3>

        <?php if (count($contactos) > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Parentesco</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Principal</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($contactos as $c): ?>

                        <tr>
                            <td><?php echo escapar($c["nombre_completo"]); ?></td>
                            <td><?php echo escapar($c["parentesco"]); ?></td>
                            <td><?php echo escapar($c["telefono"]); ?></td>
                            <td><?php echo mostrarDato($c["direccion"]); ?></td>
                            <td>
                                <?php echo ((int)$c["es_contacto_principal"] === 1) ? "Sí" : "No"; ?>
                            </td>
                            <td><?php echo mostrarDato($c["observaciones"]); ?></td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No hay contactos de emergencia registrados.
            </div>

        <?php endif; ?>

    </section>

    <!-- PREFERENCIAS MEDICAS -->

    <section class="section">

        <h3 class="section-title">
            ♡ Preferencias y decisiones médicas
        </h3>

        <?php if ($preferencias): ?>

            <div class="preferences-grid">

                <div class="preference-card">

                    <p>Transfusiones de sangre</p>

                    <strong class="<?php echo clasePreferencia($preferencias["transfusiones"]); ?>">
                        <?php echo escapar(etiquetaPreferencia($preferencias["transfusiones"])); ?>
                    </strong>

                </div>

                <div class="preference-card">

                    <p>Donación de sangre</p>

                    <strong class="<?php echo clasePreferencia($preferencias["donacion_sangre"]); ?>">
                        <?php echo escapar(etiquetaPreferencia($preferencias["donacion_sangre"])); ?>
                    </strong>

                </div>

                <div class="preference-card">

                    <p>Donación de órganos</p>

                    <strong class="<?php echo clasePreferencia($preferencias["donacion_organos"]); ?>">
                        <?php echo escapar(etiquetaPreferencia($preferencias["donacion_organos"])); ?>
                    </strong>

                </div>

            </div>

            <div class="note">

                <strong>Documento de respaldo:</strong>
                <?php echo mostrarDato($preferencias["documento_respaldo"]); ?>

                <br><br>

                <strong>Fecha de registro:</strong>
                <?php echo mostrarFecha($preferencias["fecha_registro"]); ?>

                <br><br>

                <strong>Observaciones:</strong>
                <?php echo mostrarDato($preferencias["observaciones"]); ?>

            </div>

        <?php else: ?>

            <div class="empty">
                No existen preferencias médicas registradas.
            </div>

        <?php endif; ?>

        <div class="note">
            Esta información corresponde a datos ficticios para demostración académica.
            Las preferencias registradas no sustituyen la verificación de documentos,
            consentimiento informado ni decisiones vigentes del paciente.
        </div>

    </section>

    <!-- ACTUALIZACION -->

    <section class="section">

        <h3 class="section-title">
            Información del expediente
        </h3>

        <div class="info-item">

            <div class="info-label">
                Última actualización
            </div>

            <div class="info-value">
                <?php
                echo $paciente["fecha_actualizacion"]
                    ? escapar($paciente["fecha_actualizacion"])
                    : "Sin fecha registrada";
                ?>
            </div>

        </div>

    </section>

    <!-- BOTONES FINALES -->

    <div class="actions">

        <a href="ver_pacientes.php" class="btn btn-light">
            ← Regresar a pacientes
        </a>

        <a href="editar_expediente.php?id=<?php echo (int)$idPaciente; ?>"
           class="btn">
            ✎ Editar expediente
        </a>

        <a href="index.php" class="btn btn-light">
            Ir al panel principal
        </a>

    </div>

    <footer class="footer">
        Hospital Imperial · Sistema académico de gestión hospitalaria
    </footer>

</main>

</body>
</html>
