<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/conexion.php';

$db = null;
foreach (['conexion','conn','mysqli','db','con'] as $v) {
    if (isset($$v) && $$v instanceof mysqli) { $db = $$v; break; }
}
if (!$db) {
    http_response_code(500);
    exit('No se encontró una conexión MySQLi válida en conexion.php.');
}
$db->set_charset('utf8mb4');

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirectMsg($msg) {
    header('Location: asignaciones.php?msg=' . urlencode($msg));
    exit;
}

$msg = $_GET['msg'] ?? '';
$error = '';

/* Acciones: asignar y liberar. La estructura coincide con hospital_db. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'asignar') {
            $idCama = filter_input(INPUT_POST, 'id_cama', FILTER_VALIDATE_INT);
            $idPaciente = filter_input(INPUT_POST, 'id_paciente', FILTER_VALIDATE_INT);
            $idUrgenciaRaw = trim($_POST['id_urgencia'] ?? '');
            $idUrgencia = $idUrgenciaRaw === '' ? null : (int)$idUrgenciaRaw;
            $idMedicoRaw = trim($_POST['id_medico'] ?? '');
            $idMedico = $idMedicoRaw === '' ? null : (int)$idMedicoRaw;

            if (!$idCama || !$idPaciente) {
                throw new RuntimeException('Selecciona una cama y un paciente.');
            }

            $db->begin_transaction();

            $st = $db->prepare("SELECT estado FROM cama WHERE id_cama = ? FOR UPDATE");
            $st->bind_param('i', $idCama);
            $st->execute();
            $cama = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$cama) throw new RuntimeException('La cama seleccionada no existe.');
            if ($cama['estado'] !== 'DISPONIBLE') throw new RuntimeException('La cama ya no está disponible.');

            $st = $db->prepare("SELECT id_paciente FROM paciente WHERE id_paciente = ?");
            $st->bind_param('i', $idPaciente);
            $st->execute();
            $pacienteExiste = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$pacienteExiste) throw new RuntimeException('El paciente seleccionado no existe.');

            if ($idUrgencia !== null) {
                $st = $db->prepare("SELECT id_urgencia FROM urgencia WHERE id_urgencia = ? AND id_paciente = ?");
                $st->bind_param('ii', $idUrgencia, $idPaciente);
                $st->execute();
                $urgenciaExiste = $st->get_result()->fetch_assoc();
                $st->close();
                if (!$urgenciaExiste) throw new RuntimeException('La urgencia no corresponde al paciente seleccionado.');
            }

            if ($idMedico !== null) {
                $st = $db->prepare("SELECT id_medico FROM medico WHERE id_medico = ?");
                $st->bind_param('i', $idMedico);
                $st->execute();
                $medicoExiste = $st->get_result()->fetch_assoc();
                $st->close();
                if (!$medicoExiste) throw new RuntimeException('El médico seleccionado no existe.');
            }

            $st = $db->prepare("SELECT id_asignacion FROM asignacion_cama WHERE id_cama = ? AND fecha_hora_fin IS NULL LIMIT 1");
            $st->bind_param('i', $idCama);
            $st->execute();
            $activa = $st->get_result()->fetch_assoc();
            $st->close();
            if ($activa) throw new RuntimeException('Esta cama ya tiene una asignación activa.');

            $st = $db->prepare("INSERT INTO asignacion_cama (id_cama, id_paciente, id_urgencia, id_medico, fecha_hora_inicio, fecha_hora_fin, estado) VALUES (?, ?, ?, ?, NOW(), NULL, 'ACTIVA')");
            $st->bind_param('iiii', $idCama, $idPaciente, $idUrgencia, $idMedico);
            $st->execute();
            $st->close();

            $st = $db->prepare("UPDATE cama SET estado = 'OCUPADA' WHERE id_cama = ?");
            $st->bind_param('i', $idCama);
            $st->execute();
            $st->close();

            if ($idUrgencia !== null) {
                $st = $db->prepare("UPDATE urgencia SET estado_atencion = 'HOSPITALIZADA' WHERE id_urgencia = ?");
                $st->bind_param('i', $idUrgencia);
                $st->execute();
                $st->close();
            }

            $db->commit();
            redirectMsg('La cama fue asignada correctamente.');
        }

        if ($accion === 'liberar') {
            $idAsignacion = filter_input(INPUT_POST, 'id_asignacion', FILTER_VALIDATE_INT);
            if (!$idAsignacion) throw new RuntimeException('No se recibió una asignación válida.');

            $db->begin_transaction();
            $st = $db->prepare("SELECT id_cama, id_urgencia FROM asignacion_cama WHERE id_asignacion = ? AND fecha_hora_fin IS NULL FOR UPDATE");
            $st->bind_param('i', $idAsignacion);
            $st->execute();
            $asig = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$asig) throw new RuntimeException('La asignación ya fue liberada o no existe.');

            $st = $db->prepare("UPDATE asignacion_cama SET fecha_hora_fin = NOW(), estado = 'FINALIZADA' WHERE id_asignacion = ? AND fecha_hora_fin IS NULL");
            $st->bind_param('i', $idAsignacion);
            $st->execute();
            $st->close();

            /* El trigger trg_liberar_cama también actualiza el estado; se mantiene esta actualización como respaldo. */
            $st = $db->prepare("UPDATE cama SET estado = 'DISPONIBLE' WHERE id_cama = ? AND NOT EXISTS (SELECT 1 FROM asignacion_cama WHERE id_cama = ? AND fecha_hora_fin IS NULL)");
            $st->bind_param('ii', $asig['id_cama'], $asig['id_cama']);
            $st->execute();
            $st->close();

            $db->commit();
            redirectMsg('La cama fue liberada y el historial se conservó.');
        }

        throw new RuntimeException('La acción solicitada no es válida.');
    } catch (Throwable $ex) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $error = $ex->getMessage();
    }
}

/* Catálogos para los formularios */
$pacientes = $db->query("SELECT id_paciente, nombre, apellidos FROM paciente ORDER BY apellidos, nombre")->fetch_all(MYSQLI_ASSOC);
$medicos = $db->query("SELECT id_medico, nombre, apellidos FROM medico WHERE estado = 'ACTIVO' ORDER BY apellidos, nombre")->fetch_all(MYSQLI_ASSOC);
$urgencias = $db->query("
    SELECT u.id_urgencia, u.id_paciente, CONCAT(p.nombre,' ',p.apellidos) AS paciente,
           u.fecha_ingreso, u.estado_atencion
    FROM urgencia u JOIN paciente p ON p.id_paciente=u.id_paciente
    WHERE u.estado_atencion NOT IN ('ALTA','REFERIDA')
    ORDER BY u.fecha_ingreso DESC, u.hora_llegada DESC
")->fetch_all(MYSQLI_ASSOC);

/* Historial completo: una fila por asignación, incluidas las finalizadas. */
$sql = "
SELECT ac.id_asignacion, ac.fecha_hora_inicio, ac.fecha_hora_fin, ac.estado AS estado_asignacion,
       c.id_cama, c.codigo AS cama, c.ubicacion, c.estado AS estado_cama,
       CONCAT(p.nombre,' ',p.apellidos) AS paciente,
       p.telefono,
       CONCAT(COALESCE(m.nombre,''),' ',COALESCE(m.apellidos,'')) AS medico,
       ac.id_urgencia, u.sintomas, u.estado_atencion,
       t.nivel_prioridad
FROM asignacion_cama ac
JOIN cama c ON c.id_cama=ac.id_cama
JOIN paciente p ON p.id_paciente=ac.id_paciente
LEFT JOIN medico m ON m.id_medico=ac.id_medico
LEFT JOIN urgencia u ON u.id_urgencia=ac.id_urgencia
LEFT JOIN triaje t ON t.id_urgencia=u.id_urgencia
ORDER BY (ac.fecha_hora_fin IS NULL) DESC, ac.fecha_hora_inicio DESC
";
$asignaciones = $db->query($sql)->fetch_all(MYSQLI_ASSOC);

$activas = 0; $finalizadas = 0;
foreach ($asignaciones as $a) {
    if ($a['fecha_hora_fin'] === null) $activas++; else $finalizadas++;
}
$camasDisponibles = (int)$db->query("SELECT COUNT(*) n FROM cama WHERE estado='DISPONIBLE'")->fetch_assoc()['n'];
$camasOcupadas = (int)$db->query("SELECT COUNT(*) n FROM cama WHERE estado='OCUPADA'")->fetch_assoc()['n'];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hospital System | Asignaciones</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--v:#2A123F;--p:#4B1F6F;--lav:#9C8CB9;--orchid:#C6B6DD;--bg:#F1EDF7;--white:#fff;--green:#16845b;--red:#c04455;--muted:#766b82;--line:#e8e1ef}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Inter,Arial,sans-serif;color:#30243b}.layout{display:flex;min-height:100vh}.sidebar{width:245px;background:var(--v);color:#fff;padding:26px 16px;flex-shrink:0}.brand{padding:0 12px 26px}.brand-icon{width:42px;height:42px;border-radius:13px;background:var(--p);display:grid;place-items:center;font-size:22px;margin-bottom:12px}.brand h2{font-size:18px;margin:0}.brand p{font-size:11px;color:#c9bad8;margin:6px 0}.menu-title{font-size:10px;letter-spacing:1.4px;color:#a998ba;margin:20px 12px 9px;text-transform:uppercase}.menu a{display:block;text-decoration:none;color:#e7dff0;padding:12px;border-radius:10px;font-size:13px;margin:4px 0}.menu a:hover,.menu a.active{background:#4B1F6F;color:#fff}.main{padding:32px;width:calc(100% - 245px);max-width:1500px;margin:0 auto}.top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:24px}.top h1{font-size:27px;color:var(--v);margin:0}.top p{font-size:13px;color:var(--muted);margin:7px 0 0}.back{color:var(--p);text-decoration:none;font-size:12px;font-weight:700}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}.stat,.panel{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 5px 18px #3020400a}.stat{padding:18px}.stat span{font-size:11px;color:var(--muted)}.stat strong{display:block;font-size:27px;color:var(--v);margin-top:7px}.panel{padding:22px;margin-bottom:20px}.panel h2{font-size:16px;color:var(--v);margin:0 0 6px}.hint{font-size:12px;color:var(--muted);margin:0 0 18px}.form-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;align-items:end}.field label{display:block;font-size:11px;font-weight:700;color:#5d5068;margin-bottom:7px}.field select{width:100%;height:42px;border:1px solid #ddd3e8;border-radius:9px;padding:0 10px;background:white;color:#30243b;font:12px Inter}.btn{border:0;border-radius:9px;background:var(--p);color:white;padding:12px 16px;font-weight:700;font-size:12px;cursor:pointer}.btn:hover{background:var(--v)}.btn.release{background:#fff0f1;color:#b23245;border:1px solid #f1c9ce;padding:8px 11px}.alert{padding:12px 15px;border-radius:10px;margin-bottom:17px;font-size:12px;background:#e7f6ef;color:#146c4b}.alert.error{background:#fff0f1;color:#a62f40}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th{text-align:left;font-size:10px;letter-spacing:.5px;text-transform:uppercase;color:#83778d;background:#faf8fc;padding:12px}td{padding:13px 12px;border-bottom:1px solid #eee8f3;font-size:12px;vertical-align:top}td strong{color:var(--v)}.pill{display:inline-block;padding:5px 8px;border-radius:20px;font-size:10px;font-weight:800}.pill.active{background:#e5f6ee;color:#16734f}.pill.done{background:#f0edf4;color:#756980}.small{font-size:10px;color:var(--muted);margin-top:4px;line-height:1.5}.empty{text-align:center;color:var(--muted);padding:28px;font-size:12px}
@media(max-width:950px){.stats{grid-template-columns:repeat(2,1fr)}.form-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.layout{display:block}.sidebar{width:100%;padding:14px}.brand{padding:0 8px 12px}.menu-title{display:none}.menu{display:flex;gap:4px;overflow:auto}.menu a{white-space:nowrap;padding:10px}.main{width:100%;padding:20px 14px}.top{align-items:flex-start}.top h1{font-size:22px}.stats{gap:8px}.stat{padding:13px}.stat strong{font-size:23px}.form-grid{grid-template-columns:1fr}.panel{padding:16px}}
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar">
 <div class="brand"><div class="brand-icon">✚</div><h2>Hospital System</h2><p>Administración hospitalaria</p></div>
 <div class="menu-title">Principal</div><nav class="menu">
  <a href="index.php">▦ Inicio</a><a href="pacientes.php">♙ Pacientes</a><a href="ver_pacientes.php">▤ Expedientes</a><a href="medicos.php">⚕ Médicos</a>
 </nav>
 <div class="menu-title">Servicios</div><nav class="menu">
  <a href="citas.php">▣ Citas médicas</a><a href="urgencias.php">✚ Urgencias</a><a href="camas.php">▤ Camas</a><a class="active" href="asignaciones.php">⇄ Asignaciones</a>
 </nav>
</aside>
<main class="main">
<header class="top"><div><h1>Asignaciones de camas</h1><p>Registra ingresos a cama, consulta ocupaciones y conserva el historial de liberaciones.</p></div><a class="back" href="index.php">← Volver al panel</a></header>

<?php if($msg!==''):?><div class="alert"><?=h($msg)?></div><?php endif;?>
<?php if($error!==''):?><div class="alert error"><?=h($error)?></div><?php endif;?>

<section class="stats">
 <div class="stat"><span>Camas disponibles</span><strong><?=$camasDisponibles?></strong></div>
 <div class="stat"><span>Camas ocupadas</span><strong><?=$camasOcupadas?></strong></div>
 <div class="stat"><span>Asignaciones activas</span><strong><?=$activas?></strong></div>
 <div class="stat"><span>Asignaciones finalizadas</span><strong><?=$finalizadas?></strong></div>
</section>

<section class="panel">
 <h2>Registrar nueva asignación</h2>
 <p class="hint">Solo aparecerán camas disponibles. La urgencia y el médico son opcionales.</p>
 <form method="post" class="form-grid">
  <input type="hidden" name="accion" value="asignar">
  <div class="field"><label for="id_cama">Cama disponible *</label><select id="id_cama" name="id_cama" required><option value="">Selecciona una cama</option>
  <?php
  $disponibles=$db->query("SELECT id_cama,codigo,ubicacion FROM cama WHERE estado='DISPONIBLE' ORDER BY codigo")->fetch_all(MYSQLI_ASSOC);
  foreach($disponibles as $c):?><option value="<?=$c['id_cama']?>"><?=h($c['codigo'])?> — <?=h($c['ubicacion'])?></option><?php endforeach;?>
  </select></div>
  <div class="field"><label for="id_paciente">Paciente *</label><select id="id_paciente" name="id_paciente" required><option value="">Selecciona un paciente</option><?php foreach($pacientes as $p):?><option value="<?=$p['id_paciente']?>"><?=h($p['apellidos'].', '.$p['nombre'])?></option><?php endforeach;?></select></div>
  <div class="field"><label for="id_urgencia">Ingreso por urgencias (opcional)</label><select id="id_urgencia" name="id_urgencia"><option value="">Sin urgencia asociada</option><?php foreach($urgencias as $u):?><option value="<?=$u['id_urgencia']?>" data-paciente="<?=$u['id_paciente']?>">#<?=$u['id_urgencia']?> · <?=h($u['paciente'])?> · <?=h($u['fecha_ingreso'])?></option><?php endforeach;?></select></div>
  <div class="field"><label for="id_medico">Médico responsable (opcional)</label><select id="id_medico" name="id_medico"><option value="">Sin asignar</option><?php foreach($medicos as $m):?><option value="<?=$m['id_medico']?>"><?=h($m['apellidos'].', '.$m['nombre'])?></option><?php endforeach;?></select></div>
  <div class="field"><button class="btn" type="submit">＋ Asignar cama</button></div>
 </form>
</section>

<section class="panel">
 <h2>Historial de asignaciones</h2>
 <p class="hint">Las asignaciones activas se muestran primero. Al liberar una cama, se registra la fecha y hora de finalización sin borrar el historial.</p>
 <div class="table-wrap"><table>
 <thead><tr><th>Cama</th><th>Paciente</th><th>Ingreso / motivo</th><th>Inicio</th><th>Fin</th><th>Estado</th><th>Acción</th></tr></thead>
 <tbody>
 <?php if(!$asignaciones):?><tr><td colspan="7" class="empty">Todavía no hay asignaciones registradas.</td></tr><?php else: foreach($asignaciones as $a): $activa=$a['fecha_hora_fin']===null;?>
 <tr>
  <td><strong><?=h($a['cama'])?></strong><div class="small"><?=h($a['ubicacion'])?></div></td>
  <td><strong><?=h($a['paciente'])?></strong><div class="small">Tel. <?=h($a['telefono'])?><?php if($a['medico']!==' '):?><br>Médico: <?=h(trim($a['medico']))?><?php endif;?></div></td>
  <td><?php if($a['id_urgencia']):?><strong>Urgencia #<?=$a['id_urgencia']?></strong><div class="small"><?=h($a['sintomas'])?><br>Triaje: <?=h($a['nivel_prioridad'] ?: 'Sin registrar')?></div><?php else:?><span class="small">Sin urgencia asociada</span><?php endif;?></td>
  <td><?=h($a['fecha_hora_inicio'])?></td><td><?= $a['fecha_hora_fin'] ? h($a['fecha_hora_fin']) : '—' ?></td>
  <td><span class="pill <?=$activa?'active':'done'?>"><?=$activa?'ACTIVA':'FINALIZADA'?></span></td>
  <td><?php if($activa):?><form method="post" onsubmit="return confirm('¿Liberar esta cama? Se conservará el historial de la asignación.');"><input type="hidden" name="accion" value="liberar"><input type="hidden" name="id_asignacion" value="<?=$a['id_asignacion']?>"><button class="btn release" type="submit">Liberar cama</button></form><?php else:?><span class="small">Sin acciones</span><?php endif;?></td>
 </tr>
 <?php endforeach; endif;?>
 </tbody></table></div>
</section>
</main>
</div>
<script>
const paciente=document.getElementById('id_paciente');
const urgencia=document.getElementById('id_urgencia');
paciente.addEventListener('change',()=>{
  const id=paciente.value;
  [...urgencia.options].forEach((op,i)=>{
    if(i===0){op.hidden=false;return;}
    op.hidden=!!id && op.dataset.paciente!==id;
  });
  if(urgencia.selectedOptions[0]?.hidden) urgencia.value='';
});
</script>
</body>
</html>