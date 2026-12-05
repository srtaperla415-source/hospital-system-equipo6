
<?php
require_once "conexion.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function h($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

function volver($id, $tab, $mensaje = "") {
    $url = "editar_expediente.php?id=" . (int)$id . "&tab=" . urlencode($tab);
    if ($mensaje !== "") {
        $url .= "&mensaje=" . urlencode($mensaje);
    }
    header("Location: " . $url);
    exit;
}

function ejecutar($conexion, $sql, $valores = []) {
    $stmt = $conexion->prepare($sql);

    if (!$valores) {
        $stmt->execute();
        return $stmt;
    }

    $tipos = str_repeat("s", count($valores));
    $referencias = [];

    foreach ($valores as $i => $valor) {
        $referencias[$i] = &$valores[$i];
    }

    $stmt->bind_param($tipos, ...$referencias);
    $stmt->execute();

    return $stmt;
}

function obtenerFilas($conexion, $sql, $valores = []) {
    $stmt = ejecutar($conexion, $sql, $valores);
    $resultado = $stmt->get_result();
    $filas = $resultado->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $filas;
}

function obtenerEnum($conexion, $tabla, $columna) {
    $sql = "
        SELECT COLUMN_TYPE
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ";

    $filas = obtenerFilas($conexion, $sql, [$tabla, $columna]);

    if (!$filas) {
        return [];
    }

    $tipo = $filas[0]["COLUMN_TYPE"];

    if (!preg_match('/^enum\((.*)\)$/i', $tipo, $coincidencia)) {
        return [];
    }

    return str_getcsv($coincidencia[1], ",", "'");
}

function obtenerValor($conexion, $sql, $valores = []) {
    $filas = obtenerFilas($conexion, $sql, $valores);
    return $filas[0] ?? null;
}

function campoTexto($nombre, $etiqueta, $valor = "", $tipo = "text", $obligatorio = false, $opciones = []) {
    $valor = (string)($valor ?? "");
    $required = $obligatorio ? "required" : "";

    echo '<div class="campo">';
    echo '<label for="' . h($nombre) . '">' . h($etiqueta) . '</label>';

    if ($tipo === "select") {
        echo '<select name="' . h($nombre) . '" id="' . h($nombre) . '" ' . $required . '>';
        echo '<option value="">Selecciona una opción</option>';

        foreach ($opciones as $opcion) {
            $seleccionado = ($valor === $opcion) ? "selected" : "";
            echo '<option value="' . h($opcion) . '" ' . $seleccionado . '>' . h($opcion) . '</option>';
        }

        echo '</select>';
    } elseif ($tipo === "textarea") {
        echo '<textarea name="' . h($nombre) . '" id="' . h($nombre) . '" rows="3" ' . $required . '>' . h($valor) . '</textarea>';
    } elseif ($tipo === "date") {
        echo '<input type="date" name="' . h($nombre) . '" id="' . h($nombre) . '" value="' . h($valor) . '" ' . $required . '>';
    } elseif ($tipo === "checkbox") {
        $checked = ((string)$valor === "1") ? "checked" : "";
        echo '<label class="check-line"><input type="checkbox" name="' . h($nombre) . '" value="1" ' . $checked . '> Sí, es el contacto principal</label>';
    } else {
        echo '<input type="' . h($tipo) . '" name="' . h($nombre) . '" id="' . h($nombre) . '" value="' . h($valor) . '" ' . $required . '>';
    }

    echo '</div>';
}

// Identificador del paciente
$idPaciente = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$idPaciente || $idPaciente < 1) {
    die("Identificador de paciente no válido.");
}

// Pestañas permitidas
$pestanas = [
    "general" => "Información general",
    "alergias" => "Alergias",
    "enfermedades" => "Enfermedades",
    "cirugias" => "Cirugías",
    "antecedentes" => "Antecedentes",
    "contactos" => "Contactos",
    "preferencias" => "Preferencias médicas"
];

$tab = $_GET["tab"] ?? "general";

if (!array_key_exists($tab, $pestanas)) {
    $tab = "general";
}

// Obtener paciente
$paciente = obtenerValor(
    $conexion,
    "SELECT id_paciente, nombre, apellidos, fecha_nacimiento
     FROM paciente WHERE id_paciente = ?",
    [$idPaciente]
);

if (!$paciente) {
    die("No se encontró el paciente.");
}

// Definición de campos editables
$config = [
    "alergias" => [
        "tabla" => "alergias",
        "id" => "id_alergia",
        "campos" => [
            "tipo" => ["Tipo de alergia", "enum"],
            "sustancia" => ["Sustancia", "text"],
            "reaccion" => ["Reacción", "textarea"],
            "gravedad" => ["Gravedad", "enum"],
            "observaciones" => ["Observaciones", "textarea"]
        ]
    ],
    "enfermedades" => [
        "tabla" => "enfermedades",
        "id" => "id_enfermedad",
        "campos" => [
            "nombre_enfermedad" => ["Nombre de la enfermedad", "text"],
            "tipo" => ["Tipo", "text"],
            "fecha_diagnostico" => ["Fecha de diagnóstico", "date"],
            "estado" => ["Estado", "enum"],
            "tratamiento" => ["Tratamiento", "textarea"],
            "observaciones" => ["Observaciones", "textarea"]
        ]
    ],
    "cirugias" => [
        "tabla" => "cirugias",
        "id" => "id_cirugia",
        "campos" => [
            "procedimiento" => ["Procedimiento", "text"],
            "fecha" => ["Fecha", "date"],
            "hospital" => ["Hospital", "text"],
            "resultado" => ["Resultado", "textarea"],
            "observaciones" => ["Observaciones", "textarea"]
        ]
    ],
    "antecedentes" => [
        "tabla" => "antecedentes_hereditarios",
        "id" => "id_antecedente",
        "campos" => [
            "familiar" => ["Familiar", "text"],
            "enfermedad" => ["Enfermedad", "text"],
            "observaciones" => ["Observaciones", "textarea"]
        ]
    ],
    "contactos" => [
        "tabla" => "contactos_emergencia",
        "id" => "id_contacto",
        "campos" => [
            "nombre_completo" => ["Nombre completo", "text"],
            "parentesco" => ["Parentesco", "text"],
            "telefono" => ["Teléfono", "text"],
            "direccion" => ["Dirección", "text"],
            "es_contacto_principal" => ["Contacto principal", "checkbox"],
            "observaciones" => ["Observaciones", "textarea"]
        ]
    ]
];

// Procesar formularios
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $tabPost = $_POST["tab"] ?? "general";

    if (!array_key_exists($tabPost, $pestanas)) {
        die("Pestaña no válida.");
    }

    try {
        if ($tabPost === "general" && $accion === "guardar") {
            $tipoSangre = $_POST["tipo_sangre"] ?? "";
            $advertencias = $_POST["advertencias_medicas"] ?? "";
            $observaciones = $_POST["observaciones_generales"] ?? "";

            $opcionesSangre = obtenerEnum($conexion, "expediente_clinico", "tipo_sangre");

            if (!in_array($tipoSangre, $opcionesSangre, true)) {
                throw new Exception("Selecciona un tipo de sangre válido.");
            }

            ejecutar(
                $conexion,
                "INSERT INTO expediente_clinico
                    (id_paciente, tipo_sangre, advertencias_medicas, observaciones_generales)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    tipo_sangre = VALUES(tipo_sangre),
                    advertencias_medicas = VALUES(advertencias_medicas),
                    observaciones_generales = VALUES(observaciones_generales)",
                [$idPaciente, $tipoSangre, $advertencias, $observaciones]
            );

            volver($idPaciente, "general", "Información general guardada.");
        }

        if ($tabPost === "preferencias" && $accion === "guardar") {
            $camposPref = [
                "transfusiones",
                "donacion_sangre",
                "donacion_organos"
            ];

            $valoresPref = [];

            foreach ($camposPref as $campo) {
                $valor = $_POST[$campo] ?? "";
                $opciones = obtenerEnum($conexion, "preferencias_medicas", $campo);

                if (!in_array($valor, $opciones, true)) {
                    throw new Exception("Hay una preferencia médica no válida.");
                }

                $valoresPref[$campo] = $valor;
            }

            $documento = $_POST["documento_respaldo"] ?? "";
            $fechaRegistro = $_POST["fecha_registro"] ?? "";
            $observaciones = $_POST["observaciones"] ?? "";

            ejecutar(
                $conexion,
                "INSERT INTO preferencias_medicas
                    (id_paciente, transfusiones, donacion_sangre, donacion_organos,
                     documento_respaldo, fecha_registro, observaciones)
                 VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), ?)
                 ON DUPLICATE KEY UPDATE
                    transfusiones = VALUES(transfusiones),
                    donacion_sangre = VALUES(donacion_sangre),
                    donacion_organos = VALUES(donacion_organos),
                    documento_respaldo = VALUES(documento_respaldo),
                    fecha_registro = VALUES(fecha_registro),
                    observaciones = VALUES(observaciones)",
                [
                    $idPaciente,
                    $valoresPref["transfusiones"],
                    $valoresPref["donacion_sangre"],
                    $valoresPref["donacion_organos"],
                    $documento,
                    $fechaRegistro,
                    $observaciones
                ]
            );

            volver($idPaciente, "preferencias", "Preferencias guardadas.");
        }

        if (isset($config[$tabPost])) {
            $tabla = $config[$tabPost]["tabla"];
            $idCampo = $config[$tabPost]["id"];
            $campos = $config[$tabPost]["campos"];

            if ($accion === "eliminar") {
                $idRegistro = filter_input(INPUT_POST, "id_registro", FILTER_VALIDATE_INT);

                if (!$idRegistro) {
                    throw new Exception("Registro no válido.");
                }

                ejecutar(
                    $conexion,
                    "DELETE FROM `$tabla` WHERE `$idCampo` = ? AND id_paciente = ?",
                    [$idRegistro, $idPaciente]
                );

                volver($idPaciente, $tabPost, "Registro eliminado.");
            }

            if ($accion === "guardar_registro") {
                $idRegistro = (int)($_POST["id_registro"] ?? 0);
                $datos = [];

                foreach ($campos as $campo => $definicion) {
                    $valor = $_POST[$campo] ?? "";

                    if ($definicion[1] === "checkbox") {
                        $valor = isset($_POST[$campo]) ? "1" : "0";
                    }

                    if ($definicion[1] === "enum") {
                        $opciones = obtenerEnum($conexion, $tabla, $campo);

                        if (!in_array($valor, $opciones, true)) {
                            throw new Exception("Selecciona una opción válida en " . $definicion[0] . ".");
                        }
                    }

                    $datos[$campo] = $valor;
                }

                $requeridos = [
                    "alergias" => ["tipo", "sustancia", "gravedad"],
                    "enfermedades" => ["nombre_enfermedad", "estado"],
                    "cirugias" => ["procedimiento"],
                    "antecedentes" => ["familiar", "enfermedad"],
                    "contactos" => ["nombre_completo", "parentesco", "telefono"]
                ];

                foreach ($requeridos[$tabPost] as $requerido) {
                    if (trim((string)$datos[$requerido]) === "") {
                        throw new Exception("Completa el campo obligatorio: " . $campos[$requerido][0] . ".");
                    }
                }

                if ($tabPost === "contactos" && $datos["es_contacto_principal"] === "1") {
                    ejecutar(
                        $conexion,
                        "UPDATE contactos_emergencia
                         SET es_contacto_principal = 0
                         WHERE id_paciente = ?",
                        [$idPaciente]
                    );
                }

                if ($idRegistro > 0) {
                    $asignaciones = [];
                    $valores = [];

                    foreach ($datos as $campo => $valor) {
                        $asignaciones[] = "`$campo` = ?";
                        $valores[] = $valor;
                    }

                    $valores[] = $idRegistro;
                    $valores[] = $idPaciente;

                    $sql = "UPDATE `$tabla` SET " . implode(", ", $asignaciones) .
                           " WHERE `$idCampo` = ? AND id_paciente = ?";

                    ejecutar($conexion, $sql, $valores);
                } else {
                    $columnas = array_keys($datos);
                    $columnas[] = "id_paciente";

                    $marcadores = array_fill(0, count($columnas), "?");
                    $valores = array_values($datos);
                    $valores[] = $idPaciente;

                    $sql = "INSERT INTO `$tabla` (`" . implode("`,`", $columnas) .
                           "`) VALUES (" . implode(",", $marcadores) . ")";

                    ejecutar($conexion, $sql, $valores);
                }

                volver($idPaciente, $tabPost, "Registro guardado correctamente.");
            }
        }

    } catch (Throwable $e) {
        volver($idPaciente, $tabPost, "Error: " . $e->getMessage());
    }
}

// Obtener información general
$general = obtenerValor(
    $conexion,
    "SELECT * FROM expediente_clinico WHERE id_paciente = ?",
    [$idPaciente]
);

// Obtener preferencias
$preferencias = obtenerValor(
    $conexion,
    "SELECT * FROM preferencias_medicas WHERE id_paciente = ?",
    [$idPaciente]
);

// Registro en edición
$editar = null;
$idEditar = filter_input(INPUT_GET, "editar", FILTER_VALIDATE_INT);

if ($idEditar && isset($config[$tab])) {
    $tabla = $config[$tab]["tabla"];
    $idCampo = $config[$tab]["id"];

    $editar = obtenerValor(
        $conexion,
        "SELECT * FROM `$tabla` WHERE `$idCampo` = ? AND id_paciente = ?",
        [$idEditar, $idPaciente]
    );
}

// Obtener registros de la pestaña actual
$registros = [];

if (isset($config[$tab])) {
    $tabla = $config[$tab]["tabla"];

    $registros = obtenerFilas(
        $conexion,
        "SELECT * FROM `$tabla` WHERE id_paciente = ? ORDER BY 1 DESC",
        [$idPaciente]
    );
}

$mensaje = $_GET["mensaje"] ?? "";
$nombreCompleto = $paciente["nombre"] . " " . $paciente["apellidos"];

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Editar expediente | Hospital Imperial</title>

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
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: var(--pearl);
    color: var(--text);
}

.sidebar {
    width: 245px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: var(--violet);
    color: white;
    padding: 28px 18px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 8px;
}

.logo-sub {
    color: var(--orchid);
    font-size: 12px;
    margin-bottom: 35px;
}

.menu-title {
    color: var(--lavender);
    font-size: 11px;
    margin: 22px 10px 12px;
    text-transform: uppercase;
}

.menu a {
    display: block;
    padding: 13px;
    margin-bottom: 7px;
    border-radius: 9px;
    color: white;
    text-decoration: none;
    font-size: 13px;
}

.menu a:hover,
.menu a.active {
    background: var(--amethyst);
}

.main {
    margin-left: 245px;
    padding: 35px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.header h1 {
    color: var(--violet);
    font-size: 27px;
}

.header p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 7px;
}

.patient {
    background: linear-gradient(120deg, var(--violet), var(--amethyst));
    color: white;
    padding: 22px;
    border-radius: 15px;
    margin-bottom: 22px;
}

.patient strong {
    font-size: 20px;
}

.patient small {
    display: block;
    color: var(--orchid);
    margin-top: 7px;
}

.tabs {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.tabs a {
    text-decoration: none;
    background: white;
    color: var(--amethyst);
    border: 1px solid var(--border);
    padding: 12px 14px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: bold;
}

.tabs a.active,
.tabs a:hover {
    background: var(--amethyst);
    color: white;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 20px;
}

.panel h2 {
    color: var(--violet);
    font-size: 19px;
    margin-bottom: 18px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 13px;
}

.campo label {
    font-size: 12px;
    font-weight: bold;
    color: var(--amethyst);
}

.campo input,
.campo select,
.campo textarea {
    width: 100%;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 12px;
    background: #FCFAFE;
    color: var(--text);
    font: inherit;
    font-size: 13px;
}

.campo textarea {
    resize: vertical;
}

.check-line {
    display: flex;
    align-items: center;
    gap: 9px;
    font-weight: normal !important;
}

.check-line input {
    width: auto;
}

.btn {
    border: none;
    display: inline-block;
    background: var(--amethyst);
    color: white;
    padding: 11px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
}

.btn:hover {
    background: var(--violet);
}

.btn-light {
    background: #EEE8F4;
    color: var(--amethyst);
}

.btn-danger {
    background: #A33F55;
}

.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.mensaje {
    background: #EEE8F4;
    border-left: 4px solid var(--amethyst);
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 17px;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.registro {
    border: 1px solid var(--border);
    background: #FCFAFE;
    padding: 17px;
    border-radius: 11px;
    margin-bottom: 12px;
}

.registro h3 {
    color: var(--amethyst);
    font-size: 15px;
    margin-bottom: 10px;
}

.registro p {
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.vacio {
    background: #F8F5FA;
    color: var(--muted);
    padding: 20px;
    text-align: center;
    border-radius: 9px;
    font-size: 13px;
}

.nota {
    color: var(--muted);
    background: #F7F3FA;
    padding: 13px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 15px;
}

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    margin-top: 30px;
}

@media(max-width: 850px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin: 0;
        padding: 20px;
    }

    .grid {
        grid-template-columns: 1fr;
    }

    .header {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">✚ HOSPITAL IMPERIAL</div>
    <div class="logo-sub">Administración hospitalaria</div>

    <div class="menu-title">Principal</div>
    <nav class="menu">
        <a href="index.php">⌂ Panel principal</a>
    </nav>

    <div class="menu-title">Administración</div>
    <nav class="menu">
        <a href="pacientes.php">♙ Pacientes</a>
        <a href="ver_pacientes.php" class="active">▤ Expedientes clínicos</a>
    </nav>
</aside>

<main class="main">

    <header class="header">
        <div>
            <h1>Edición de expediente</h1>
            <p>Administración de información clínica del paciente</p>
        </div>

        <a class="btn btn-light"
           href="detalle_paciente.php?id=<?php echo (int)$idPaciente; ?>">
           ← Volver al expediente
        </a>
    </header>

    <section class="patient">
        <strong><?php echo h($nombreCompleto); ?></strong>
        <small>Expediente número <?php echo (int)$idPaciente; ?></small>
    </section>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje"><?php echo h($mensaje); ?></div>
    <?php endif; ?>

    <nav class="tabs">
        <?php foreach ($pestanas as $clave => $nombre): ?>
            <a class="<?php echo $tab === $clave ? 'active' : ''; ?>"
               href="editar_expediente.php?id=<?php echo (int)$idPaciente; ?>&tab=<?php echo h($clave); ?>">
                <?php echo h($nombre); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === "general"): ?>

        <section class="panel">
            <h2>Información general</h2>

            <form method="POST">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="tab" value="general">

                <div class="grid">
                    <div class="campo">
                        <label>Tipo de sangre</label>
                        <select name="tipo_sangre" required>
                            <option value="">Selecciona</option>
                            <?php
                            $opciones = obtenerEnum($conexion, "expediente_clinico", "tipo_sangre");
                            foreach ($opciones as $opcion):
                            ?>
                                <option value="<?php echo h($opcion); ?>"
                                    <?php echo (($general["tipo_sangre"] ?? "") === $opcion) ? "selected" : ""; ?>>
                                    <?php echo h($opcion); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php
                campoTexto("advertencias_medicas", "Advertencias médicas",
                    $general["advertencias_medicas"] ?? "", "textarea");

                campoTexto("observaciones_generales", "Observaciones generales",
                    $general["observaciones_generales"] ?? "", "textarea");
                ?>

                <div class="actions">
                    <button class="btn" type="submit">Guardar información</button>
                </div>
            </form>
        </section>

    <?php elseif ($tab === "preferencias"): ?>

        <section class="panel">
            <h2>Preferencias médicas</h2>

            <form method="POST">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="tab" value="preferencias">

                <?php foreach (["transfusiones" => "Transfusiones de sangre",
                    "donacion_sangre" => "Donación de sangre",
                    "donacion_organos" => "Donación de órganos"] as $campo => $etiqueta): ?>

                    <div class="campo">
                        <label><?php echo h($etiqueta); ?></label>
                        <select name="<?php echo h($campo); ?>" required>
                            <option value="">Selecciona una opción</option>
                            <?php
                            $opciones = obtenerEnum($conexion, "preferencias_medicas", $campo);
                            foreach ($opciones as $opcion):
                            ?>
                                <option value="<?php echo h($opcion); ?>"
                                    <?php echo (($preferencias[$campo] ?? "PENDIENTE_CONFIRMACION") === $opcion) ? "selected" : ""; ?>>
                                    <?php echo h($opcion); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                <?php endforeach; ?>

                <?php
                campoTexto("documento_respaldo", "Documento de respaldo",
                    $preferencias["documento_respaldo"] ?? "");

                campoTexto("fecha_registro", "Fecha de registro",
                    $preferencias["fecha_registro"] ?? "", "date");

                campoTexto("observaciones", "Observaciones",
                    $preferencias["observaciones"] ?? "", "textarea");
                ?>

                <div class="nota">
                    Los datos de esta sección son de demostración académica.
                    Una selección no sustituye el consentimiento informado ni la documentación legal correspondiente.
                </div>

                <div class="actions">
                    <button class="btn" type="submit">Guardar preferencias</button>
                </div>
            </form>
        </section>

    <?php else: ?>

        <?php
        $tabla = $config[$tab]["tabla"];
        $idCampo = $config[$tab]["id"];
        $campos = $config[$tab]["campos"];
        ?>

        <section class="panel">

            <h2>
                <?php echo h($pestanas[$tab]); ?>
                <?php echo $editar ? " — Modificar registro" : " — Agregar registro"; ?>
            </h2>

            <form method="POST">
                <input type="hidden" name="accion" value="guardar_registro">
                <input type="hidden" name="tab" value="<?php echo h($tab); ?>">
                <input type="hidden" name="id_registro" value="<?php echo (int)($editar[$idCampo] ?? 0); ?>">

                <div class="grid">

                    <?php foreach ($campos as $campo => $definicion): ?>

                        <?php
                        $valor = $editar[$campo] ?? "";

                        if ($definicion[1] === "enum") {
                            $opciones = obtenerEnum($conexion, $tabla, $campo);
                            campoTexto($campo, $definicion[0], $valor, "select", true, $opciones);
                        } else {
                            campoTexto(
                                $campo,
                                $definicion[0],
                                $valor,
                                $definicion[1],
                                in_array($campo, [
                                    "sustancia",
                                    "nombre_enfermedad",
                                    "procedimiento",
                                    "familiar",
                                    "enfermedad",
                                    "nombre_completo",
                                    "parentesco",
                                    "telefono"
                                ], true)
                            );
                        }
                        ?>

                    <?php endforeach; ?>

                </div>

                <div class="actions">
                    <button type="submit" class="btn">
                        <?php echo $editar ? "Guardar cambios" : "Agregar registro"; ?>
                    </button>

                    <?php if ($editar): ?>
                        <a class="btn btn-light"
                           href="editar_expediente.php?id=<?php echo (int)$idPaciente; ?>&tab=<?php echo h($tab); ?>">
                            Cancelar edición
                        </a>
                    <?php endif; ?>
                </div>
            </form>

        </section>

        <section class="panel">

            <h2>Registros existentes</h2>

            <?php if (!$registros): ?>

                <div class="vacio">
                    Todavía no hay registros en esta sección.
                </div>

            <?php else: ?>

                <?php foreach ($registros as $registro): ?>

                    <article class="registro">

                        <h3>
                            Registro #<?php echo (int)$registro[$idCampo]; ?>
                        </h3>

                        <?php foreach ($campos as $campo => $definicion): ?>

                            <p>
                                <strong><?php echo h($definicion[0]); ?>:</strong>
                                <?php echo h($registro[$campo] ?? "No registrado"); ?>
                            </p>

                        <?php endforeach; ?>

                        <div class="actions">

                            <a class="btn"
                               href="editar_expediente.php?id=<?php echo (int)$idPaciente; ?>&tab=<?php echo h($tab); ?>&editar=<?php echo (int)$registro[$idCampo]; ?>">
                                Modificar
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('¿Seguro que deseas eliminar este registro?');">

                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="tab" value="<?php echo h($tab); ?>">
                                <input type="hidden" name="id_registro" value="<?php echo (int)$registro[$idCampo]; ?>">

                                <button type="submit" class="btn btn-danger">
                                    Eliminar
                                </button>

                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    <?php endif; ?>

    <footer class="footer">
        Hospital Imperial · Sistema académico de gestión hospitalaria
    </footer>

</main>

</body>
</html>
