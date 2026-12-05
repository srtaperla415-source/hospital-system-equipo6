
<?php
require_once "conexion.php";

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

$busqueda = trim($_GET["buscar"] ?? "");

$sql = "
    SELECT
        p.id_paciente,
        p.nombre,
        p.apellidos,
        p.fecha_nacimiento,
        p.telefono,
        p.direccion,
        e.tipo_sangre,
        e.advertencias_medicas,
        TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad,
        (SELECT COUNT(*) FROM alergias a
         WHERE a.id_paciente = p.id_paciente) AS total_alergias,
        (SELECT COUNT(*) FROM enfermedades en
         WHERE en.id_paciente = p.id_paciente) AS total_enfermedades
    FROM paciente p
    LEFT JOIN expediente_clinico e
        ON e.id_paciente = p.id_paciente
";

if ($busqueda !== "") {
    $sql .= "
        WHERE CONCAT(p.nombre, ' ', p.apellidos) LIKE ?
        OR CAST(p.id_paciente AS CHAR) LIKE ?
    ";
}

$sql .= " ORDER BY p.id_paciente ASC";

$stmt = $conexion->prepare($sql);

if (!$stmt) {
    die("Error al preparar la consulta: " . escapar($conexion->error));
}

if ($busqueda !== "") {
    $filtro = "%" . $busqueda . "%";
    $stmt->bind_param("ss", $filtro, $filtro);
}

$stmt->execute();
$resultado = $stmt->get_result();

$pacientes = [];

while ($fila = $resultado->fetch_assoc()) {
    $pacientes[] = $fila;
}

$stmt->close();

$totalPacientes = count($pacientes);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pacientes | Hospital Imperial</title>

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

.sidebar {
    width: 245px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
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

.main {
    margin-left: 245px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
}

.topbar h1 {
    color: var(--violet);
    font-size: 28px;
}

.topbar p {
    color: var(--muted);
    font-size: 14px;
    margin-top: 7px;
}

.user {
    background: white;
    padding: 12px 18px;
    border-radius: 12px;
    color: var(--amethyst);
    font-weight: bold;
    font-size: 13px;
}

.summary {
    background: linear-gradient(120deg, var(--violet), var(--amethyst));
    color: white;
    padding: 25px;
    border-radius: 18px;
    margin-bottom: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.summary h2 {
    font-size: 17px;
    margin-bottom: 8px;
}

.summary p {
    color: var(--orchid);
    font-size: 13px;
}

.summary-number {
    font-size: 36px;
    font-weight: bold;
}

.search-panel {
    background: white;
    padding: 22px;
    border-radius: 16px;
    margin-bottom: 25px;
    border: 1px solid var(--border);
}

.search-panel form {
    display: flex;
    gap: 10px;
}

.search-panel input {
    flex: 1;
    min-width: 0;
    padding: 13px 15px;
    border: 1px solid var(--border);
    border-radius: 10px;
    font-size: 14px;
    outline: none;
}

.search-panel input:focus {
    border-color: var(--lavender);
}

.btn {
    border: none;
    border-radius: 10px;
    padding: 13px 20px;
    background: var(--amethyst);
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.btn:hover {
    background: var(--violet);
}

.btn-clear {
    background: var(--orchid);
    color: var(--violet);
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.section-heading h2 {
    color: var(--violet);
    font-size: 19px;
}

.section-heading span {
    color: var(--muted);
    font-size: 13px;
}

.patient-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(265px, 1fr));
    gap: 18px;
}

.patient-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 21px;
    transition: .2s;
}

.patient-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(42, 18, 63, .09);
}

.patient-header {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 18px;
}

.avatar {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--pearl);
    color: var(--amethyst);
    font-size: 18px;
    font-weight: bold;
}

.patient-name {
    font-size: 15px;
    font-weight: bold;
    color: var(--violet);
}

.patient-id {
    font-size: 11px;
    color: var(--muted);
    margin-top: 5px;
}

.patient-info {
    border-top: 1px solid var(--border);
    padding-top: 14px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
    margin-bottom: 11px;
}

.info-row span:first-child {
    color: var(--muted);
}

.info-row strong {
    text-align: right;
    color: var(--text);
}

.blood {
    background: var(--pearl);
    color: var(--amethyst);
    padding: 5px 9px;
    border-radius: 7px;
    font-weight: bold;
}

.counts {
    display: flex;
    gap: 8px;
    margin: 15px 0;
    flex-wrap: wrap;
}

.count-tag {
    background: #F6F2FA;
    color: var(--amethyst);
    border-radius: 8px;
    padding: 7px 9px;
    font-size: 11px;
}

.warning {
    font-size: 11px;
    color: #8A5A24;
    background: #FFF7E9;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 15px;
    line-height: 1.5;
}

.detail-btn {
    display: block;
    text-align: center;
    background: var(--amethyst);
    color: white;
    text-decoration: none;
    padding: 11px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: bold;
}

.detail-btn:hover {
    background: var(--violet);
}

.empty {
    background: white;
    padding: 35px;
    border-radius: 15px;
    text-align: center;
    color: var(--muted);
}

.footer {
    text-align: center;
    margin-top: 35px;
    color: var(--muted);
    font-size: 11px;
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
        gap: 6px;
        flex-wrap: wrap;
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

@media(max-width: 480px) {
    .search-panel form {
        flex-direction: column;
    }

    .summary {
        padding: 19px;
    }

    .summary-number {
        font-size: 28px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">✚ HOSPITAL IMPERIAL</div>
    <div class="logo-sub">Sistema de gestión hospitalaria</div>

    <div class="menu-title">Principal</div>

    <nav class="menu">
        <a href="index.php">⌂ Panel principal</a>
        <a href="pacientes.php">♙ Pacientes</a>
        <a href="ver_pacientes.php" class="active">▤ Expedientes clínicos</a>
        <a href="index.php#medicos">✚ Médicos</a>
        <a href="index.php#citas">▣ Citas</a>
        <a href="index.php#urgencias">⚕ Urgencias</a>
        <a href="index.php#camas">▦ Camas</a>
    </nav>
</aside>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Expedientes clínicos</h1>
            <p>Consulta la información clínica de los pacientes registrados.</p>
        </div>

        <div class="user">Administración hospitalaria</div>
    </header>

    <section class="summary">
        <div>
            <h2>Directorio de expedientes</h2>
            <p>Información médica y antecedentes de los pacientes.</p>
        </div>

        <div class="summary-number">
            <?php echo $totalPacientes; ?>
        </div>
    </section>

    <section class="search-panel">
        <form method="GET" action="ver_pacientes.php">
            <input
                type="text"
                name="buscar"
                placeholder="Buscar por nombre, apellido o ID..."
                value="<?php echo escapar($busqueda); ?>"
            >

            <button class="btn" type="submit">Buscar</button>

            <a class="btn btn-clear" href="ver_pacientes.php">Limpiar</a>
        </form>
    </section>

    <div class="section-heading">
        <h2>Pacientes registrados</h2>
        <span><?php echo $totalPacientes; ?> resultado(s)</span>
    </div>

    <?php if ($totalPacientes > 0): ?>

        <section class="patient-grid">

            <?php foreach ($pacientes as $paciente): ?>

                <article class="patient-card">

                    <div class="patient-header">

                        <div class="avatar">
                            <?php
                            echo escapar(
                                strtoupper(
                                    substr($paciente["nombre"], 0, 1)
                                )
                            );
                            ?>
                        </div>

                        <div>
                            <div class="patient-name">
                                <?php
                                echo escapar(
                                    $paciente["nombre"] . " " .
                                    $paciente["apellidos"]
                                );
                                ?>
                            </div>

                            <div class="patient-id">
                                Expediente #<?php echo escapar($paciente["id_paciente"]); ?>
                            </div>
                        </div>

                    </div>

                    <div class="patient-info">

                        <div class="info-row">
                            <span>Edad</span>
                            <strong>
                                <?php echo escapar($paciente["edad"]); ?> años
                            </strong>
                        </div>

                        <div class="info-row">
                            <span>Fecha de nacimiento</span>
                            <strong>
                                <?php echo escapar($paciente["fecha_nacimiento"]); ?>
                            </strong>
                        </div>

                        <div class="info-row">
                            <span>Tipo de sangre</span>
                            <strong class="blood">
                                <?php echo escapar($paciente["tipo_sangre"] ?? "NO DOCUMENTADO"); ?>
                            </strong>
                        </div>

                        <div class="info-row">
                            <span>Teléfono</span>
                            <strong>
                                <?php echo escapar($paciente["telefono"] ?: "No registrado"); ?>
                            </strong>
                        </div>

                        <div class="info-row">
                            <span>Dirección</span>
                            <strong>
                                <?php echo escapar($paciente["direccion"] ?: "No registrada"); ?>
                            </strong>
                        </div>

                    </div>

                    <div class="counts">
                        <div class="count-tag">
                            Alergias: <?php echo escapar($paciente["total_alergias"]); ?>
                        </div>

                        <div class="count-tag">
                            Padecimientos: <?php echo escapar($paciente["total_enfermedades"]); ?>
                        </div>
                    </div>

                    <div class="warning">
                        <strong>Advertencias:</strong>
                        <?php
                        echo escapar(
                            $paciente["advertencias_medicas"]
                            ?: "Sin información registrada."
                        );
                        ?>
                    </div>

                    <a
                        class="detail-btn"
                        href="detalle_paciente.php?id=<?php echo urlencode($paciente["id_paciente"]); ?>"
                    >
                        Ver expediente completo →
                    </a>

                </article>

            <?php endforeach; ?>

        </section>

    <?php else: ?>

        <div class="empty">
            <h3>No se encontraron pacientes</h3>
            <p>Intenta buscar con otro nombre o identificador.</p>
        </div>

    <?php endif; ?>

    <footer class="footer">
        Hospital Imperial · Sistema académico de gestión hospitalaria
    </footer>

</main>

</body>
</html>
