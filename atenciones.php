<?php
session_start();
require_once __DIR__ . '/conexion.php';

$db = null;
foreach (['conexion','conn','mysqli','db','con'] as $candidate) {
    if (isset($$candidate) && $$candidate instanceof mysqli) { $db = $$candidate; break; }
}
if (!$db) die('No se encontró una conexión mysqli válida. Revisa conexion.php.');
$db->set_charset('utf8mb4');

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function aviso($m,$t='success') { $_SESSION['atenciones_flash']=['m'=>$m,'t'=>$t]; }
function volver() { header('Location: atenciones.php'); exit; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??'';
    if ($action==='crear') {
        $tipo=$_POST['tipo_atencion']??'';
        $diag=trim($_POST['diagnostico_general']??'');
        $idCita=null; $idUrg=null;
        if ($tipo==='CONSULTA') {
            $idCita=filter_input(INPUT_POST,'id_cita',FILTER_VALIDATE_INT);
            if (!$idCita) { aviso('Selecciona una cita.','error'); volver(); }
            $q=$db->prepare('SELECT id_cita FROM cita WHERE id_cita=?');
            $q->bind_param('i',$idCita);
        } elseif ($tipo==='URGENCIA') {
            $idUrg=filter_input(INPUT_POST,'id_urgencia',FILTER_VALIDATE_INT);
            if (!$idUrg) { aviso('Selecciona un ingreso de urgencias.','error'); volver(); }
            $q=$db->prepare('SELECT id_urgencia FROM urgencia WHERE id_urgencia=?');
            $q->bind_param('i',$idUrg);
        } else { aviso('Tipo de atención no válido.','error'); volver(); }
        $q->execute(); $exists=$q->get_result()->num_rows>0; $q->close();
        if (!$exists) { aviso('El registro seleccionado no existe.','error'); volver(); }

        if ($tipo==='CONSULTA') {
            $q=$db->prepare('SELECT id_atencion FROM atencion_medica WHERE id_cita=?');
            $q->bind_param('i',$idCita);
        } else {
            $q=$db->prepare('SELECT id_atencion FROM atencion_medica WHERE id_urgencia=?');
            $q->bind_param('i',$idUrg);
        }
        $q->execute(); $duplicado=$q->get_result()->num_rows>0; $q->close();
        if ($duplicado) { aviso('Ese registro ya tiene una atención. Puedes editar su diagnóstico en el historial.','error'); volver(); }

        $q=$db->prepare('INSERT INTO atencion_medica (tipo_atencion,diagnostico_general,id_cita,id_urgencia) VALUES (?,?,?,?)');
        $q->bind_param('ssii',$tipo,$diag,$idCita,$idUrg);
        aviso($q->execute()?'Atención médica registrada correctamente.':'No se pudo registrar: '.$q->error,$q->errno?'error':'success');
        $q->close(); volver();
    }
    if ($action==='editar') {
        $id=filter_input(INPUT_POST,'id_atencion',FILTER_VALIDATE_INT);
        $diag=trim($_POST['diagnostico_general']??'');
        if (!$id) { aviso('No se identificó la atención.','error'); volver(); }
        $q=$db->prepare('UPDATE atencion_medica SET diagnostico_general=? WHERE id_atencion=?');
        $q->bind_param('si',$diag,$id);
        $ok=$q->execute(); aviso($ok?'Diagnóstico actualizado.':'No se pudo actualizar el diagnóstico.',$ok?'success':'error');
        $q->close(); volver();
    }
}
$flash=$_SESSION['atenciones_flash']??null; unset($_SESSION['atenciones_flash']);

$citas=[];
$sql="SELECT c.id_cita,c.fecha,c.horario,c.motivo,p.nombre paciente_nombre,p.apellidos paciente_apellidos,
m.nombre medico_nombre,m.apellidos medico_apellidos,e.nombre especialidad
FROM cita c JOIN paciente p ON p.id_paciente=c.id_paciente
JOIN medico m ON m.id_medico=c.id_medico
LEFT JOIN especialidad e ON e.id_especialidad=m.id_especialidad
LEFT JOIN atencion_medica a ON a.id_cita=c.id_cita
WHERE a.id_atencion IS NULL ORDER BY c.fecha DESC,c.horario DESC";
$r=$db->query($sql); if($r) while($x=$r->fetch_assoc()) $citas[]=$x;

$urgencias=[];
$sql="SELECT u.id_urgencia,u.fecha_ingreso,u.hora_llegada,u.sintomas,u.estado_atencion,
p.nombre paciente_nombre,p.apellidos paciente_apellidos,t.nivel_prioridad
FROM urgencia u JOIN paciente p ON p.id_paciente=u.id_paciente
LEFT JOIN triaje t ON t.id_urgencia=u.id_urgencia
LEFT JOIN atencion_medica a ON a.id_urgencia=u.id_urgencia
WHERE a.id_atencion IS NULL ORDER BY u.fecha_ingreso DESC,u.hora_llegada DESC";
$r=$db->query($sql); if($r) while($x=$r->fetch_assoc()) $urgencias[]=$x;

$atenciones=[];
$sql="SELECT a.id_atencion,a.tipo_atencion,a.diagnostico_general,a.id_cita,a.id_urgencia,
c.fecha cita_fecha,c.horario cita_horario,pc.nombre cita_paciente_nombre,pc.apellidos cita_paciente_apellidos,
m.nombre medico_nombre,m.apellidos medico_apellidos,e.nombre especialidad,
u.fecha_ingreso,u.hora_llegada,u.estado_atencion,pu.nombre urgencia_paciente_nombre,pu.apellidos urgencia_paciente_apellidos
FROM atencion_medica a
LEFT JOIN cita c ON c.id_cita=a.id_cita
LEFT JOIN paciente pc ON pc.id_paciente=c.id_paciente
LEFT JOIN medico m ON m.id_medico=c.id_medico
LEFT JOIN especialidad e ON e.id_especialidad=m.id_especialidad
LEFT JOIN urgencia u ON u.id_urgencia=a.id_urgencia
LEFT JOIN paciente pu ON pu.id_paciente=u.id_paciente
ORDER BY a.id_atencion DESC";
$r=$db->query($sql); if($r) while($x=$r->fetch_assoc()) $atenciones[]=$x;
$total=count($atenciones); $consultas=0; $urgTotal=0;
foreach($atenciones as $a) { if($a['tipo_atencion']==='CONSULTA')$consultas++; else $urgTotal++; }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Atenciones médicas | Hospital</title>
<style>
:root{--v:#2A123F;--a:#4B1F6F;--l:#9C8CB9;--o:#C6B6DD;--p:#F1EDF7;--ink:#30243a;--muted:#756b80;--line:#e6deef}
*{box-sizing:border-box}body{margin:0;background:#f7f4fa;color:var(--ink);font-family:Segoe UI,Arial,sans-serif}
.sidebar{position:fixed;inset:0 auto 0 0;width:245px;background:linear-gradient(180deg,var(--v),#35164f);padding:26px 18px;color:#fff}
.brand{font-size:20px;font-weight:800;padding:8px 12px 28px}.brand small{display:block;font-size:11px;color:#d8cbe7;margin-top:5px;font-weight:500}
.nav a{display:block;color:#f5effb;text-decoration:none;padding:13px 14px;border-radius:12px;margin:5px 0;font-weight:600}.nav a:hover,.nav a.active{background:#67418a}
main{margin-left:245px;padding:30px;max-width:1600px}h1{margin:0;color:var(--v);font-size:29px}.sub{color:var(--muted);margin:7px 0 22px;font-size:14px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:15px}.stat,.panel{background:#fff;border:1px solid var(--line);border-radius:17px;box-shadow:0 8px 25px #2a123f0b}
.stat{padding:19px}.stat span{font-size:13px;color:var(--muted)}.stat strong{display:block;font-size:29px;color:var(--a);margin-top:7px}
.panel{padding:22px;margin:18px 0}.panel h2{margin:0 0 17px;color:var(--v);font-size:19px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:flex;flex-direction:column;gap:7px}.full{grid-column:1/-1}label{font-size:13px;font-weight:700;color:#51445f}
input,select,textarea{width:100%;border:1px solid #d9cfe5;border-radius:10px;padding:11px 12px;background:#fff;color:var(--ink);font:inherit}textarea{min-height:90px;resize:vertical}
.btn{border:0;border-radius:10px;padding:11px 16px;background:var(--a);color:#fff;font-weight:700;cursor:pointer}.btn.alt{background:#eee7f5;color:var(--a)}
.notice{padding:13px 16px;border-radius:11px;margin:14px 0;font-size:14px}.success{background:#e7f5ee;color:#17613f}.error{background:#fff0f1;color:#9b2c42}
.wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{padding:12px 10px;border-bottom:1px solid #eee8f4;text-align:left;vertical-align:top;font-size:13px}th{background:#f5f0f9;color:#59446e;font-size:12px;text-transform:uppercase}
.pill{display:inline-block;padding:5px 9px;border-radius:20px;background:#eee7f5;color:#5a3679;font-size:11px;font-weight:800}.pill.urg{background:#fff0e5;color:#a4551b}
.edit{display:flex;gap:7px;min-width:230px}.edit textarea{min-width:160px;min-height:58px}.empty{text-align:center;color:var(--muted);padding:22px}
@media(max-width:900px){.sidebar{position:static;width:auto;padding:12px}.brand{padding:5px 8px 12px}.nav{display:flex;overflow:auto;gap:5px}.nav a{white-space:nowrap;margin:0;padding:10px}main{margin:0;padding:18px}.stats,.grid{grid-template-columns:1fr}.full{grid-column:auto}}
</style></head><body>
<aside class="sidebar"><div class="brand">HOSPITAL SYSTEM<small>Administración hospitalaria</small></div><nav class="nav">
<a href="index.php">⌂ Inicio</a><a href="pacientes.php">♙ Pacientes</a><a href="ver_pacientes.php">▤ Expedientes</a><a href="medicos.php">✚ Médicos</a><a href="citas.php">▣ Citas médicas</a><a href="urgencias.php">♥ Urgencias</a><a href="camas.php">▤ Camas</a><a class="active" href="atenciones.php">☷ Atenciones</a>
</nav></aside>
<main><h1>Atenciones médicas</h1><div class="sub">Registro y seguimiento administrativo de consultas y urgencias.</div>
<?php if($flash): ?><div class="notice <?=h($flash['t'])?>"><?=h($flash['m'])?></div><?php endif; ?>
<section class="stats"><div class="stat"><span>Atenciones registradas</span><strong><?=$total?></strong></div><div class="stat"><span>Por consulta</span><strong><?=$consultas?></strong></div><div class="stat"><span>Por urgencia</span><strong><?=$urgTotal?></strong></div></section>
<section class="panel"><h2>Registrar nueva atención</h2>
<form method="post"><input type="hidden" name="action" value="crear"><div class="grid">
<div class="field"><label for="tipo">Tipo de atención</label><select id="tipo" name="tipo_atencion"><option value="CONSULTA">Consulta médica</option><option value="URGENCIA">Urgencia</option></select></div>
<div class="field" id="citaBox"><label for="id_cita">Cita sin atención registrada</label><select id="id_cita" name="id_cita"><option value="">Selecciona una cita</option><?php foreach($citas as $c): ?><option value="<?=(int)$c['id_cita']?>">#<?=(int)$c['id_cita']?> · <?=h($c['paciente_nombre'].' '.$c['paciente_apellidos'])?> · <?=h($c['fecha'].' '.$c['horario'])?> · Dr. <?=h($c['medico_nombre'].' '.$c['medico_apellidos'])?></option><?php endforeach; ?></select></div>
<div class="field" id="urgBox" style="display:none"><label for="id_urgencia">Ingreso de urgencias sin atención</label><select id="id_urgencia" name="id_urgencia" disabled><option value="">Selecciona un ingreso</option><?php foreach($urgencias as $u): ?><option value="<?=(int)$u['id_urgencia']?>">#<?=(int)$u['id_urgencia']?> · <?=h($u['paciente_nombre'].' '.$u['paciente_apellidos'])?> · <?=h($u['fecha_ingreso'].' '.$u['hora_llegada'])?> · <?=h($u['nivel_prioridad']?:'Sin triaje')?></option><?php endforeach; ?></select></div>
<div class="field full"><label for="diag">Diagnóstico general / descripción</label><textarea id="diag" name="diagnostico_general" placeholder="Escribe el diagnóstico general o la descripción administrativa de la atención."></textarea></div>
<div class="field full"><button class="btn" type="submit">Guardar atención médica</button></div>
</div></form></section>
<section class="panel"><h2>Historial de atenciones</h2><div class="wrap"><table><thead><tr><th>ID</th><th>Tipo</th><th>Paciente</th><th>Fecha y hora</th><th>Médico / origen</th><th>Diagnóstico general</th></tr></thead><tbody>
<?php if(!$atenciones): ?><tr><td colspan="6" class="empty">Todavía no hay atenciones registradas.</td></tr><?php else: foreach($atenciones as $a):
$isC=$a['tipo_atencion']==='CONSULTA';$pac=$isC?trim(($a['cita_paciente_nombre']??'').' '.($a['cita_paciente_apellidos']??'')):trim(($a['urgencia_paciente_nombre']??'').' '.($a['urgencia_paciente_apellidos']??''));$fecha=$isC?trim(($a['cita_fecha']??'').' '.($a['cita_horario']??'')):trim(($a['fecha_ingreso']??'').' '.($a['hora_llegada']??''));$origen=$isC?'Cita #'.(int)$a['id_cita'].' · Dr. '.trim(($a['medico_nombre']??'').' '.($a['medico_apellidos']??'')):'Urgencia #'.(int)$a['id_urgencia'].' · '.($a['estado_atencion']??'');
?><tr><td><strong>#<?=(int)$a['id_atencion']?></strong></td><td><span class="pill <?=$isC?'':'urg'?>"><?=h($a['tipo_atencion'])?></span></td><td><?=h($pac?:'Paciente no disponible')?></td><td><?=h($fecha?:'Sin fecha')?></td><td><?=h($origen)?><?php if($isC&&!empty($a['especialidad'])): ?><br><small><?=h($a['especialidad'])?></small><?php endif; ?></td><td><form method="post" class="edit"><input type="hidden" name="action" value="editar"><input type="hidden" name="id_atencion" value="<?=(int)$a['id_atencion']?>"><textarea name="diagnostico_general"><?=h($a['diagnostico_general'])?></textarea><button class="btn alt" type="submit">Guardar</button></form></td></tr>
<?php endforeach; endif; ?></tbody></table></div></section></main>
<script>
const tipo=document.getElementById('tipo'),citaBox=document.getElementById('citaBox'),urgBox=document.getElementById('urgBox'),cita=document.getElementById('id_cita'),urg=document.getElementById('id_urgencia');
function cambiar(){const u=tipo.value==='URGENCIA';citaBox.style.display=u?'none':'flex';urgBox.style.display=u?'flex':'none';cita.disabled=u;cita.required=!u;urg.disabled=!u;urg.required=u;}tipo.addEventListener('change',cambiar);cambiar();
</script></body></html>
