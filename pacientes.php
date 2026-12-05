
<?php
require_once "conexion.php";

$busqueda = trim($_GET["buscar"] ?? "");

$sql = "SELECT * FROM PACIENTE";
$parametros = [];
$tipos = "";

if ($busqueda !== "") {
    $sql .= " WHERE nombre LIKE ? OR apellidos LIKE ?";
    $valor = "%" . $busqueda . "%";
    $parametros = [$valor, $valor];
    $tipos = "ss";
}

$sql .= " ORDER BY apellidos ASC, nombre ASC";

$stmt = $conexion->prepare($sql);

if (!$stmt) {
    die("Error al preparar la consulta.");
}

if ($parametros) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$resultado = $stmt->get_result();
$total = $resultado->num_rows;
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pacientes | Hospital System</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #F1EDF7;
    color: #2A123F;
}

.sidebar {
    position: fixed;
    width: 245px;
    height: 100vh;
    background: #2A123F;
    padding: 25px 15px;
    color: white;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 8px;
}

.sublogo {
    color: #C6B6DD;
    font-size: 12px;
    margin-bottom: 35px;
}

.sidebar h4 {
    color: #9C8CB9;
    font-size: 11px;
    margin: 20px 10px 10px;
}

.sidebar a {
    display: block;
    padding: 12px;
    color: #F1EDF7;
    text-decoration: none;
    border-radius: 7px;
    margin-bottom: 5px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #4B1F6F;
}

.main {
    margin-left: 245px;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.header h1 {
    font-size: 26px;
    margin-bottom: 6px;
}

.header p {
    color: #9C8CB9;
    font-size: 14px;
}

.button {
    background: #4B1F6F;
    color: white;
    padding: 11px 16px;
    border-radius: 7px;
    text-decoration: none;
    border: none;
    cursor: pointer;
}

.button:hover {
    background: #2A123F;
}

.panel {
    background: white;
    padding: 23px;
    border-radius: 12px;
    border: 1px solid #C6B6DD;
    margin-bottom: 20px;
}

.search {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.search input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #C6B6DD;
    border-radius: 7px;
    font-size: 14px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    min-width: 500px;
}

th {
    background: #4B1F6F;
    color: white;
    text-align: left;
    padding: 13px;
    font-size: 13px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #E8E1EF;
    font-size: 13px;
}

tr:hover td {
    background: #F8F5FB;
}

.total {
    color: #9C8CB9;
    font-size: 13px;
    margin-top: 10px;
}

.empty {
    padding: 25px;
    text-align: center;
    color: #9C8CB9;
}

@media(max-width: 700px) {
    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">✚ HOSPITAL SYSTEM</div>
    <div class="sublogo">Administración hospitalaria</div>

    <h4>PRINCIPAL</h4>
    <a href="index.php">⌂ Panel principal</a>

    <h4>ADMINISTRACIÓN</h4>
    <a class="active" href="pacientes.php">♙ Pacientes</a>
    <a href="index.php#medicos">⚕ Médicos</a>
    <a href="index.php#citas">▣ Citas médicas</a>
    <a href="index.php#urgencias">♥ Urgencias</a>
    <a href="index.php#camas">▤ Camas</a>
    <a href="index.php#atenciones">☷ Atenciones</a>
</aside>

<main class="main">

    <header class="header">
        <div>
            <h1>Pacientes</h1>
            <p>Consulta y búsqueda de pacientes registrados</p>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <a class="button" href="nuevo_paciente.php">
        + Registrar paciente
    </a>

    <a class="button" href="index.php">
        Volver al panel
    </a>
</div>
    </header>

    <section class="panel">
        <h3>Buscar pacientes</h3>

        <form class="search" method="GET" action="pacientes.php">
            <input
                type="search"
                name="buscar"
                placeholder="Escribe un nombre o apellido..."
                value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
            >

            <button class="button" type="submit">
                Buscar
            </button>

            <a class="button" href="pacientes.php">
                Limpiar
            </a>
        </form>

        <p class="total">
            Resultados encontrados: <?= $total ?>
        </p>
    </section>

    <section class="panel">
        <h3>Listado de pacientes</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Apellidos</th>
                        <th>Teléfono</th>
                        <th>Dirección</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($total > 0): ?>
                    <?php while ($paciente = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$paciente["id_paciente"]) ?></td>
                            <td><?= htmlspecialchars($paciente["nombre"] ?? "") ?></td>
                            <td><?= htmlspecialchars($paciente["apellidos"] ?? "") ?></td>
                            <td><?= htmlspecialchars($paciente["telefono"] ?? "") ?></td>
                            <td><?= htmlspecialchars($paciente["direccion"] ?? "") ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty">
                            No se encontraron pacientes.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>

<?php
$stmt->close();
$conexion->close();
?>
