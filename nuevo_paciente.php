
<?php
require_once "conexion.php";

$error = "";
$guardado = false;
$nuevoId = null;

$nombre = "";
$apellidos = "";
$fecha = "";
$telefono = "";
$direccion = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $apellidos = trim($_POST["apellidos"] ?? "");
    $fecha = trim($_POST["fecha_nacimiento"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");

    if ($nombre === "" || $apellidos === "" || $fecha === "") {
        $error = "Completa los campos obligatorios.";
    } elseif (mb_strlen($nombre) > 80 ||
              mb_strlen($apellidos) > 120 ||
              mb_strlen($telefono) > 20 ||
              mb_strlen($direccion) > 180) {
        $error = "Uno de los campos supera la longitud permitida.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ||
              !checkdate(
                  (int)substr($fecha, 5, 2),
                  (int)substr($fecha, 8, 2),
                  (int)substr($fecha, 0, 4)
              ) || $fecha > date("Y-m-d")) {
        $error = "Ingresa una fecha de nacimiento válida.";
    } elseif ($telefono !== "" &&
              !preg_match('/^[0-9+\s()-]+$/', $telefono)) {
        $error = "Revisa el formato del teléfono.";
    } else {
        try {
            $stmt = $conexion->prepare(
                "CALL sp_registrar_paciente(?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $nombre,
                $apellidos,
                $fecha,
                $telefono,
                $direccion
            );

            $stmt->execute();

            $resultado = $stmt->get_result();

            if ($resultado) {
                $fila = $resultado->fetch_assoc();
                $nuevoId = $fila["nuevo_id_paciente"] ?? null;
                $resultado->free();
            }

            // Liberar los resultados pendientes del procedimiento.
            while ($conexion->more_results()) {
                $conexion->next_result();
                $pendiente = $conexion->store_result();

                if ($pendiente instanceof mysqli_result) {
                    $pendiente->free();
                }
            }

            $stmt->close();
            $guardado = true;

        } catch (Throwable $e) {
            $error = "No fue posible registrar el paciente. Verifica los datos e inténtalo nuevamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Nuevo paciente | Hospital System</title>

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
    width: 245px;
    height: 100vh;
    background: #2A123F;
    color: white;
    position: fixed;
    padding: 25px 15px;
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
    color: #F1EDF7;
    text-decoration: none;
    padding: 12px;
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
    margin-bottom: 25px;
}

.header h1 {
    font-size: 26px;
    margin-bottom: 7px;
}

.header p {
    color: #9C8CB9;
    font-size: 14px;
}

.panel {
    background: white;
    border: 1px solid #C6B6DD;
    border-radius: 12px;
    padding: 25px;
    max-width: 850px;
}

.panel h2 {
    margin-bottom: 8px;
}

.description {
    color: #9C8CB9;
    font-size: 13px;
    margin-bottom: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.field.full {
    grid-column: 1 / -1;
}

label {
    font-size: 13px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #C6B6DD;
    border-radius: 7px;
    font-size: 14px;
    background: #FFFFFF;
    color: #2A123F;
}

input:focus {
    outline: 2px solid #9C8CB9;
    border-color: #4B1F6F;
}

.help {
    color: #9C8CB9;
    font-size: 11px;
}

.actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.button {
    padding: 12px 18px;
    border-radius: 7px;
    border: none;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
    display: inline-block;
}

.primary {
    background: #4B1F6F;
    color: white;
}

.primary:hover {
    background: #2A123F;
}

.secondary {
    background: #C6B6DD;
    color: #2A123F;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.error {
    background: #FCE8EC;
    color: #922B48;
}

.success {
    background: #EEE8F6;
    color: #4B1F6F;
}

.success h2 {
    margin-bottom: 10px;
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

    .form-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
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
    <a href="pacientes.php">♙ Pacientes</a>
    <a href="index.php#medicos">⚕ Médicos</a>
    <a href="index.php#citas">▣ Citas médicas</a>
    <a href="index.php#urgencias">♥ Urgencias</a>
    <a href="index.php#camas">▤ Camas</a>
    <a href="index.php#atenciones">☷ Atenciones</a>
</aside>

<main class="main">

    <header class="header">
        <h1>Registrar nuevo paciente</h1>
        <p>Ingresa los datos para agregar un paciente al sistema.</p>
    </header>

    <section class="panel">

    <?php if ($guardado): ?>

        <div class="alert success">
            <h2>¡Paciente registrado correctamente!</h2>
            <p>El nuevo registro se guardó en la base de datos.</p>

            <?php if ($nuevoId !== null): ?>
                <p><strong>ID asignado:</strong>
                <?= htmlspecialchars((string)$nuevoId) ?></p>
            <?php endif; ?>
        </div>

        <div class="actions">
            <a href="pacientes.php" class="button primary">
                Ver listado de pacientes
            </a>

            <a href="nuevo_paciente.php" class="button secondary">
                Registrar otro paciente
            </a>
        </div>

    <?php else: ?>

        <h2>Datos personales</h2>

        <p class="description">
            Los campos marcados con * son obligatorios.
            El identificador se genera automáticamente.
        </p>

        <?php if ($error !== ""): ?>
            <div class="alert error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="nuevo_paciente.php">

            <div class="form-grid">

                <div class="field">
                    <label for="nombre">Nombre(s) *</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="80"
                        value="<?= htmlspecialchars($nombre) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label for="apellidos">Apellidos *</label>
                    <input
                        type="text"
                        id="apellidos"
                        name="apellidos"
                        maxlength="120"
                        value="<?= htmlspecialchars($apellidos) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label for="fecha_nacimiento">
                        Fecha de nacimiento *
                    </label>
                    <input
                        type="date"
                        id="fecha_nacimiento"
                        name="fecha_nacimiento"
                        max="<?= date('Y-m-d') ?>"
                        value="<?= htmlspecialchars($fecha) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label for="telefono">Teléfono</label>
                    <input
                        type="tel"
                        id="telefono"
                        name="telefono"
                        maxlength="20"
                        value="<?= htmlspecialchars($telefono) ?>"
                    >
                    <span class="help">Máximo 20 caracteres.</span>
                </div>

                <div class="field full">
                    <label for="direccion">Dirección</label>
                    <input
                        type="text"
                        id="direccion"
                        name="direccion"
                        maxlength="180"
                        value="<?= htmlspecialchars($direccion) ?>"
                    >
                    <span class="help">Máximo 180 caracteres.</span>
                </div>

            </div>

            <div class="actions">
                <button type="submit" class="button primary">
                    Guardar paciente
                </button>

                <a href="pacientes.php" class="button secondary">
                    Cancelar
                </a>
            </div>

        </form>

    <?php endif; ?>

    </section>

</main>

</body>
</html>

<?php
$conexion->close();
?>
