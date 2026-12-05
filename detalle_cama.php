
<?php
require_once 'conexion.php';

$db = null;
foreach (['conexion','conn','mysqli','db','con'] as $v) {
    if (isset($GLOBALS[$v]) && $GLOBALS[$v] instanceof mysqli) {
        $db = $GLOBALS[$v];
        break;
    }
}
if (!$db) die("No se encontró la conexión de conexion.php");
$db->set_charset("utf8mb4");

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die("Identificador de cama no válido.");

$check = $db->query("SHOW COLUMNS FROM asignacion_cama LIKE 'id_medico'");
$tieneMedico = $check && $check->num_rows > 0;

$medicoSelect = $tieneMedico ? "a.id_medico" : "NULL AS id_medico";
$medicoJoin = $tieneMedico
 ? "LEFT JOIN medico m ON m.id_medico=a.id_medico
    LEFT JOIN especialidad e ON e.id_especialidad=m.id_especialidad"
 : "LEFT JOIN medico m ON 1=0 LEFT JOIN especialidad e ON 1=0";

$sql = "
SELECT c.id_cama,c.codigo,c.ubicacion,c.estado,
       a.id_asignacion,a.fecha_hora_inicio,a.fecha_hora_fin,
       a.estado AS estado_asignacion,a.id_urgencia,
       a.id_paciente,$medicoSelect,
       CONCAT(p.nombre,' ',p.apellidos) AS paciente,
       p.fecha_nacimiento,p.telefono,p.direccion,
       u.fecha_ingreso,u.hora_llegada,u.sintomas,u.estado_atencion,
       t.nivel_prioridad,t.valoracion_inicial,t.fecha_hora_valoracion,
       CONCAT(m.nombre,' ',m.apellidos) AS medico,
       m.cedula_profesional,e.nombre AS especialidad
FROM cama c
LEFT JOIN asignacion_cama a
 ON a.id_cama=c.id_cama AND a.fecha_hora_fin IS NULL
LEFT JOIN paciente p ON p.id_paciente=a.id_paciente
LEFT JOIN urgencia u ON u.id_urgencia=a.id_urgencia
LEFT JOIN triaje t ON t.id_urgencia=u.id_urgencia
$medicoJoin
WHERE c.id_cama=?
LIMIT 1
";

$stmt=$db->prepare($sql);
$stmt->bind_param("i",$id);
$stmt->execute();
$cama=$stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cama) die("No se encontró la cama.");

$historialSql = "
SELECT a.id_asignacion,a.fecha_hora_inicio,a.fecha_hora_fin,a.estado,
       CONCAT(p.nombre,' ',p.apellidos) AS paciente,
       CONCAT(m.nombre,' ',m.apellidos) AS medico
FROM asignacion_cama a
INNER JOIN paciente p ON p.id_paciente=a.id_paciente
$medicoJoin
WHERE a.id_cama=?
ORDER BY a.fecha_hora_inicio DESC
";

$stmt=$db->prepare($historialSql);
$stmt->bind_param("i",$id);
$stmt->execute();
$res=$stmt->get_result();
$historial=[];
while($fila=$res->fetch_assoc()) $historial[]=$fila;
$stmt->close();

$ocupada=!empty($cama['id_asignacion']);
$estado=$ocupada?'OCUPADA':$cama['estado'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ficha de cama <?=h($cama['codigo'])?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--v:#2A123F;--a:#4B1F6F;--l:#9C8CB9;--p:#F1EDF7;--ink:#30243B;--muted:#81758C;--line:#E8E1EF}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,sans-serif;background:var(--p);color:var(--ink);padding:25px}
.container{max-width:1050px;margin:auto}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}
.top h1{font-size:24px;color:var(--v)}
.top p{font-size:12px;color:var(--muted);margin-top:6px}
.btn{display:inline-block;text-decoration:none;border:0;border-radius:9px;padding:11px 15px;background:var(--a);color:white;font-size:11px;font-weight:700}
.panel{background:white;border:1px solid var(--line);border-radius:15px;padding:22px;margin-bottom:18px}
.panel h2{font-size:16px;color:var(--v);margin-bottom:16px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.info{background:#F8F5FB;padding:14px;border-radius:10px;min-width:0}
.info small{display:block;color:var(--muted);font-size:10px;margin-bottom:6px}
.info strong{font-size:12px;overflow-wrap:anywhere;color:var(--v)}
.full{grid-column:1/-1}
.status{display:inline-block;padding:7px 11px;border-radius:20px;font-size:10px;font-weight:800;background:#E5F4EA;color:#23734C}
.status.red{background:#FBE9EA;color:#AD4350}
.status.gray{background:#EAE5EF;color:#71647F}
table{width:100%;border-collapse:collapse;min-width:560px}
th,td{text-align:left;padding:12px;border-bottom:1px solid var(--line);font-size:11px}
th{color:var(--muted);background:#FAF8FC;font-size:9px;text-transform:uppercase}
.table-wrap{overflow-x:auto}
.note{font-size:11px;color:var(--muted);line-height:1.6;margin-top:12px}
@media(max-width:600px){body{padding:13px}.grid{grid-template-columns:1fr}.full{grid-column:auto}.top{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body>
<div class="container">

<div class="top">
 <div>
  <h1>Ficha completa de cama</h1>
  <p>Información de hospitalización y registro histórico.</p>
 </div>
 <a class="btn" href="camas.php?cama=<?=$id?>">← Volver al mapa</a>
</div>

<section class="panel">
 <h2>Información general</h2>
 <div class="grid">
  <div class="info"><small>Código</small><strong><?=h($cama['codigo'])?></strong></div>
  <div class="info"><small>Estado</small><strong><span class="status <?=$estado==='OCUPADA'?'red':($estado==='FUERA_SERVICIO'?'gray':'')?>"><?=h(str_replace('_',' ',$estado))?></span></strong></div>
  <div class="info full"><small>Ubicación</small><strong><?=h($cama['ubicacion'])?></strong></div>
 </div>
</section>

<section class="panel">
 <h2>Paciente hospitalizado</h2>
 <?php if($ocupada): ?>
 <div class="grid">
  <div class="info full"><small>Nombre completo</small><strong><?=h($cama['paciente'] ?: 'No registrado')?></strong></div>
  <div class="info"><small>Fecha de nacimiento</small><strong><?=h($cama['fecha_nacimiento'] ?: 'No registrada')?></strong></div>
  <div class="info"><small>Teléfono</small><strong><?=h($cama['telefono'] ?: 'No registrado')?></strong></div>
  <div class="info full"><small>Dirección</small><strong><?=h($cama['direccion'] ?: 'No registrada')?></strong></div>
  <div class="info"><small>Fecha y hora de asignación</small><strong><?=h($cama['fecha_hora_inicio'] ? date('d/m/Y H:i',strtotime($cama['fecha_hora_inicio'])) : 'No registrada')?></strong></div>
  <div class="info"><small>Identificador de asignación</small><strong>#<?=h($cama['id_asignacion'])?></strong></div>
 </div>
 <?php else: ?>
 <p class="note">Esta cama no tiene una asignación activa en este momento.</p>
 <?php endif; ?>
</section>

<?php if($ocupada): ?>
<section class="panel">
 <h2>Urgencia y triaje relacionados</h2>
 <div class="grid">
  <div class="info"><small>Ingreso a urgencias</small><strong><?=h($cama['fecha_ingreso'] ?: 'No relacionado')?></strong></div>
  <div class="info"><small>Hora de llegada</small><strong><?=h($cama['hora_llegada'] ?: 'No registrada')?></strong></div>
  <div class="info"><small>Nivel de triaje</small><strong><?=h($cama['nivel_prioridad'] ?: 'No registrado')?></strong></div>
  <div class="info"><small>Estado de atención</small><strong><?=h($cama['estado_atencion'] ?: 'No registrado')?></strong></div>
  <div class="info full"><small>Síntomas o motivo de ingreso</small><strong><?=h($cama['sintomas'] ?: 'No registrado')?></strong></div>
  <div class="info full"><small>Valoración inicial de triaje</small><strong><?=h($cama['valoracion_inicial'] ?: 'No registrada')?></strong></div>
 </div>
</section>

<section class="panel">
 <h2>Médico responsable</h2>
 <div class="grid">
  <div class="info"><small>Nombre</small><strong><?=h($cama['medico'] ?: 'No asignado')?></strong></div>
  <div class="info"><small>Especialidad</small><strong><?=h($cama['especialidad'] ?: 'No registrada')?></strong></div>
  <div class="info full"><small>Cédula profesional</small><strong><?=h($cama['cedula_profesional'] ?: 'No registrada')?></strong></div>
 </div>
 <?php if(!$tieneMedico): ?>
 <p class="note">Para registrar al responsable de nuevas hospitalizaciones, agrega el campo id_medico a asignacion_cama.</p>
 <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
 <h2>Historial de ocupación</h2>
 <div class="table-wrap">
 <table>
  <thead><tr><th>Paciente</th><th>Ingreso</th><th>Salida</th><th>Médico responsable</th><th>Estado</th></tr></thead>
  <tbody>
  <?php if($historial): foreach($historial as $item): ?>
   <tr>
    <td><?=h($item['paciente'])?></td>
    <td><?=h(date('d/m/Y H:i',strtotime($item['fecha_hora_inicio'])))?></td>
    <td><?=$item['fecha_hora_fin']?h(date('d/m/Y H:i',strtotime($item['fecha_hora_fin']))):'Actualmente'?></td>
    <td><?=h($item['medico'] ?: 'No registrado')?></td>
    <td><?=h($item['estado'])?></td>
   </tr>
  <?php endforeach; else: ?>
   <tr><td colspan="5">No hay asignaciones registradas para esta cama.</td></tr>
  <?php endif; ?>
  </tbody>
 </table>
 </div>
</section>

</div>
</body>
</html>
