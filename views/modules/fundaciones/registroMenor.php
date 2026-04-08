<?php
define("BASE_URL", "http://localhost/RSNNA/");
session_start();
include("../../../config/conexion.php");

if (!isset($_SESSION['usuario_id'])) {
    header("Location: " . BASE_URL . "views/modules/login/login.php");
    exit();
}

$usuario_id     = $_SESSION['usuario_id'];
$usuario_tipo   = $_SESSION['usuario_tipo']   ?? '';
$usuario_nombre = $_SESSION['usuario_nombre'] ?? '';
$usuario_correo = $_SESSION['usuario_correo'] ?? '';

// ── Obtener fundación (misma lógica que internos_por_fundacion.php) ──────────
$fundacion_id     = 0;
$fundacion_nombre = '';

if ($usuario_tipo == 'fundacion') {
    if (isset($_SESSION['id_fundacion']) && $_SESSION['id_fundacion'] > 0) {
        $fundacion_id = $_SESSION['id_fundacion'];
        $r = mysqli_query($conexion, "SELECT nombre FROM fundaciones WHERE id = $fundacion_id");
        if ($r && mysqli_num_rows($r) > 0) $fundacion_nombre = mysqli_fetch_assoc($r)['nombre'];
    } else {
        $r = mysqli_query($conexion, "SELECT id_fundacion FROM usuarios WHERE id = $usuario_id");
        if ($r && mysqli_num_rows($r) > 0) {
            $row = mysqli_fetch_assoc($r);
            if (!empty($row['id_fundacion'])) {
                $fundacion_id = $row['id_fundacion'];
                $r2 = mysqli_query($conexion, "SELECT nombre FROM fundaciones WHERE id = $fundacion_id");
                if ($r2 && mysqli_num_rows($r2) > 0) {
                    $fundacion_nombre = mysqli_fetch_assoc($r2)['nombre'];
                    $_SESSION['id_fundacion'] = $fundacion_id;
                }
            }
        }
        if ($fundacion_id <= 0) {
            $un = mysqli_real_escape_string($conexion, $usuario_nombre);
            $r = mysqli_query($conexion, "SELECT id, nombre FROM fundaciones WHERE nombre LIKE '%$un%' LIMIT 1");
            if ($r && mysqli_num_rows($r) > 0) {
                $row = mysqli_fetch_assoc($r); $fundacion_id = $row['id']; $fundacion_nombre = $row['nombre'];
                $_SESSION['id_fundacion'] = $fundacion_id;
            }
        }
        if ($fundacion_id <= 0) {
            $uc = mysqli_real_escape_string($conexion, $usuario_correo);
            $r = mysqli_query($conexion, "SELECT id, nombre FROM fundaciones WHERE correo_director = '$uc' LIMIT 1");
            if ($r && mysqli_num_rows($r) > 0) {
                $row = mysqli_fetch_assoc($r); $fundacion_id = $row['id']; $fundacion_nombre = $row['nombre'];
                $_SESSION['id_fundacion'] = $fundacion_id;
            }
        }
    }
} elseif ($usuario_tipo == 'icbf' && isset($_GET['id'])) {
    $fundacion_id = intval($_GET['id']);
    $r = mysqli_query($conexion, "SELECT nombre FROM fundaciones WHERE id = $fundacion_id");
    if ($r && mysqli_num_rows($r) > 0) $fundacion_nombre = mysqli_fetch_assoc($r)['nombre'];
}

// Rutas de retorno
$back_url  = $usuario_tipo == 'fundacion'
    ? BASE_URL . "views/modules/fundaciones/panel_fundacion.php"
    : BASE_URL . "views/modules/ICBF/panel_icbf.php";
$back_text = $usuario_tipo == 'fundacion' ? "Volver al Panel" : "Volver";

include("../../../header.php");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registro de Ingreso</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
:root {
    --v: #006341; --vl: #e6f2ec; --vm: #00a86b;
    --bg: #f5f7fa; --bd: #dee2e6; --r: 10px;
}
* { box-sizing: border-box; }
body { background: var(--bg); font-size: .9rem; color: #333; }
.pw { max-width: 1140px; margin: 0 auto; padding: 1.5rem 1rem 3rem; }

/* Sección card */
.sc { background: #fff; border-radius: var(--r); border: 1px solid var(--bd); margin-bottom: 1.5rem; overflow: hidden; }
.sc-head {
    background: var(--v); color: #fff; padding: .75rem 1.2rem;
    display: flex; align-items: center; gap: .5rem; font-weight: 700; font-size: .95rem;
}
.sc-body { padding: 1.2rem 1.4rem; }

/* Separador interno */
.sec-label {
    font-size: .72rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase;
    color: var(--v); border-left: 3px solid var(--v); padding-left: .5rem;
    margin: 1rem 0 .65rem;
}
.sec-label:first-child { margin-top: 0; }
hr.sep { border: none; border-top: 1px dashed #dee2e6; margin: 1rem 0; }

/* Campos */
.form-label { font-size: .8rem; font-weight: 600; color: #555; margin-bottom: .2rem; }
.form-control, .form-select {
    font-size: .87rem; border-radius: 6px; padding: .4rem .65rem;
    border: 1px solid #ced4da; transition: border-color .2s, box-shadow .2s;
}
.form-control:focus, .form-select:focus {
    border-color: var(--v); box-shadow: 0 0 0 3px rgba(0,99,65,.12); outline: none;
}
.form-control::placeholder { color: #bbb; font-size: .83rem; }
.form-check-input:checked { background-color: var(--v); border-color: var(--v); }

/* Botones */
.btn-v  { background: var(--v); color: #fff; border: none; border-radius: 7px; padding: .48rem 1.5rem; font-weight: 600; font-size: .88rem; }
.btn-v:hover { background: #004d33; color: #fff; }
.btn-ov { border: 1.5px solid var(--v); color: var(--v); background: transparent; border-radius: 7px; padding: .45rem 1.2rem; font-weight: 600; font-size: .88rem; }
.btn-ov:hover { background: var(--v); color: #fff; }

/* Tabla */
.tc { background: #fff; border-radius: var(--r); border: 1px solid var(--bd); overflow: hidden; }
.th { background: #2d3748; color: #fff; padding: .8rem 1.2rem; display: flex; justify-content: space-between; align-items: center; }
.th h5 { margin: 0; font-size: .95rem; font-weight: 700; }
.table { font-size: .83rem; margin: 0; }
.table thead th { background: #f1f3f5; font-size: .76rem; text-transform: uppercase; letter-spacing: .04em; color: #666; padding: .6rem .7rem; border-bottom: 2px solid #dee2e6; }
.table tbody td { padding: .55rem .7rem; vertical-align: middle; border-bottom: 1px solid #f1f3f5; }
.table tbody tr:hover { background: #f9fafb; }

/* Alerta flotante */
.af { position: fixed; top: 1rem; right: 1rem; z-index: 9999; min-width: 280px; max-width: 360px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,.15); display: none; font-size: .88rem; }

@media(max-width:768px) { .pw { padding: 1rem .5rem 2rem; } .sc-body { padding: .9rem 1rem; } }
</style>
</head>
<body>
<div class="pw">

<div class="af alert" id="af" role="alert"></div>

<!-- Encabezado -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--v)"><i class="fas fa-clipboard-list me-2"></i>Registro de Ingreso</h4>
        <?php if ($fundacion_nombre): ?>
        <small class="text-muted"><i class="fas fa-building me-1"></i><?php echo htmlspecialchars($fundacion_nombre); ?></small>
        <?php endif; ?>
    </div>
    <a href="<?php echo $back_url; ?>" class="btn-ov btn"><i class="fas fa-arrow-left me-1"></i><?php echo $back_text; ?></a>
</div>

<form id="formCompleto">

<!-- ══ 1. FUNDACIÓN E INGRESO ══════════════════════════════════════ -->
<div class="sc">
    <div class="sc-head"><i class="fas fa-building"></i> Fundación e Ingreso</div>
    <div class="sc-body">

        <div class="sec-label"><i class="fas fa-building me-1"></i>Datos de la Fundación</div>
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label">Nombre de la Fundación</label>
                <select class="form-select" name="fundacion_nombre" id="fundacion_nombre">
                    <option value="" disabled selected>Seleccione una fundación</option>
                    <?php
                    $qf = "SELECT id, nombre FROM fundaciones WHERE estado = 1 ORDER BY nombre";
                    $rf = mysqli_query($conexion, $qf);
                    while ($f = mysqli_fetch_assoc($rf)):
                        $sel = ($f['nombre'] === $fundacion_nombre) ? 'selected' : '';
                    ?>
                    <option value="<?php echo htmlspecialchars($f['nombre']); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($f['nombre']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Dirección de la Fundación</label>
                <input type="text" class="form-control" name="fundacion_direccion" placeholder="Dirección completa">
            </div>
        </div>

        <hr class="sep">
        <div class="sec-label"><i class="fas fa-user-tie me-1"></i>Responsable del Ingreso</div>
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label">Teléfono</label>
                <input type="tel" class="form-control" name="resp_telefono" placeholder="Número de contacto">
            </div>
            <div class="col-md-4">
                <label class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="resp_email" placeholder="correo@ejemplo.com">
            </div>
            <div class="col-md-4">
                <label class="form-label">Cargo</label>
                <input type="text" class="form-control" name="resp_cargo" placeholder="Cargo del responsable">
            </div>
        </div>

        <hr class="sep">
        <div class="sec-label"><i class="fas fa-calendar-alt me-1"></i>Datos del Ingreso</div>
        <div class="row g-2 mb-2">
            <div class="col-md-3 col-6">
                <label class="form-label">Fecha de ingreso <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="fecha_ingreso" id="fecha_ingreso" required>
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label">Hora de ingreso</label>
                <input type="time" class="form-control" name="hora_ingreso">
            </div>
            <div class="col-md-3">
                <label class="form-label">Motivo de ingreso</label>
                <select class="form-select" name="motivo_ingreso">
                    <option value="" disabled selected>Seleccione</option>
                    <option>Emergencia social</option>
                    <option>Remisión ICBF</option>
                    <option>Abandono</option>
                    <option>Violencia intrafamiliar</option>
                    <option>Medida de protección</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tipo de ingreso</label>
                <select class="form-select" name="tipo_ingreso">
                    <option value="" disabled selected>Seleccione</option>
                    <option>Voluntario</option>
                    <option>Protección</option>
                    <option>Judicial</option>
                </select>
            </div>
        </div>
        <div class="row g-2">
            <div class="col-md-3">
                <label class="form-label">Responsable que remite</label>
                <input type="text" class="form-control" name="responsable_remite" placeholder="Nombre">
            </div>
            <div class="col-md-3">
                <label class="form-label">Entidad que remite</label>
                <input type="text" class="form-control" name="entidad_remite" placeholder="Entidad">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo doc. responsable</label>
                <select class="form-select" name="doc_tipo">
                    <option value="">Seleccione</option>
                    <option>Cédula de Ciudadanía</option>
                    <option>Cédula de Extranjería</option>
                    <option>Tarjeta de Identidad</option>
                    <option>Pasaporte</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">N° documento</label>
                <input type="text" class="form-control" name="doc_numero" placeholder="Número">
            </div>
            <div class="col-md-2">
                <label class="form-label">N° proceso / expediente</label>
                <input type="text" class="form-control" name="numero_proceso" placeholder="Número">
            </div>
        </div>
        <div class="row g-2 mt-0">
            <div class="col-md-3">
                <label class="form-label">Fecha de remisión</label>
                <input type="date" class="form-control" name="fecha_remision">
            </div>
        </div>
    </div>
</div>

<!-- ══ 2. DATOS DEL MENOR ══════════════════════════════════════════ -->
<div class="sc">
    <div class="sc-head"><i class="fas fa-child"></i> Datos del Menor</div>
    <div class="sc-body">

        <div class="row g-2 mb-2">
            <div class="col-md-5">
                <label class="form-label">Nombres y apellidos <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="menor_nombres" id="menor_nombres" placeholder="Nombres completos" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo documento</label>
                <select class="form-select" name="menor_tipo_doc">
                    <option>RC</option><option>TI</option><option>CC</option><option>CE</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">N° documento</label>
                <input type="text" class="form-control" name="menor_num_doc" placeholder="Número">
            </div>
            <div class="col-md-2">
                <label class="form-label">Sexo</label>
                <select class="form-select" name="sexo">
                    <option value="">Seleccione</option>
                    <option value="M">Masculino</option>
                    <option value="F">Femenino</option>
                </select>
            </div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-md-3">
                <!-- Fecha nacimiento → calcula edad automáticamente -->
                <label class="form-label">Fecha de nacimiento</label>
                <input type="date" class="form-control" name="fecha_nacimiento" id="fecha_nacimiento_menor">
            </div>
            <div class="col-md-2">
                <label class="form-label">Edad (años)</label>
                <input type="number" class="form-control" name="edad" id="edad_menor" placeholder="Auto" min="0" max="18" readonly style="background:#f9fafb">
            </div>
            <div class="col-md-3">
                <label class="form-label">Nacionalidad</label>
                <select class="form-select" name="nacionalidad">
                    <option value="" disabled selected>Seleccione</option>
                    <?php foreach(['Colombiana','Venezolana','Ecuatoriana','Peruana','Brasileña','Argentina','Chilena','Mexicana','Española','Estadounidense','Otro'] as $n): ?>
                    <option><?php echo $n; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Lugar de nacimiento</label>
                <input type="text" class="form-control" name="lugar_nacimiento" placeholder="Ciudad / Departamento">
            </div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-md-4">
                <label class="form-label">Dirección de domicilio</label>
                <input type="text" class="form-control" name="direccion_domicilio" placeholder="Dirección completa">
            </div>
            <div class="col-md-4">
                <label class="form-label">EPS / Seguro médico</label>
                <input type="text" class="form-control" name="eps" placeholder="EPS">
            </div>
            <div class="col-md-4">
                <!-- Desplegable estado de salud -->
                <label class="form-label">Estado de salud general</label>
                <select class="form-select" name="salud_general">
                    <option value="" disabled selected>Seleccione</option>
                    <option>Bueno</option>
                    <option>Regular</option>
                    <option>Malo</option>
                    <option>Excelente</option>
                    <option>Con tratamiento médico</option>
                    <option>Requiere atención urgente</option>
                </select>
            </div>
        </div>

        <div class="row g-2">
            <!-- Alergias: Sí / No -->
            <div class="col-md-3">
                <label class="form-label">¿Tiene alergias / condiciones?</label>
                <select class="form-select" name="alergias" id="sel_alergias" onchange="toggleAlergias()">
                    <option value="No" selected>No</option>
                    <option value="Sí">Sí</option>
                </select>
            </div>
            <div class="col-md-5" id="div_alergias_detalle" style="display:none">
                <label class="form-label">Especifique la alergia / condición</label>
                <input type="text" class="form-control" name="alergias_detalle" id="alergias_detalle" placeholder="Describa la alergia o condición">
            </div>

            <!-- Discapacidad: Sí / No -->
            <div class="col-md-2">
                <label class="form-label">¿Tiene discapacidad?</label>
                <select class="form-select" name="discapacidad" id="sel_disc" onchange="toggleDisc()">
                    <option value="No" selected>No</option>
                    <option value="Sí">Sí</option>
                </select>
            </div>
            <!-- Tipo de discapacidad: desplegable -->
            <div class="col-md-4" id="div_disc" style="display:none">
                <label class="form-label">Tipo de discapacidad</label>
                <select class="form-select" name="cual_discapacidad">
                    <option value="" disabled selected>Seleccione tipo</option>
                    <option>Discapacidad física / motora</option>
                    <option>Discapacidad visual</option>
                    <option>Discapacidad auditiva</option>
                    <option>Discapacidad del habla / lenguaje</option>
                    <option>Discapacidad intelectual / cognitiva</option>
                    <option>Discapacidad psicosocial / mental</option>
                    <option>Discapacidad múltiple</option>
                    <option>Trastorno del espectro autista (TEA)</option>
                    <option>Síndrome de Down</option>
                    <option>Otra</option>
                </select>
            </div>
        </div>

    </div>
</div>

<!-- ══ 3. PADRE / MADRE / ACUDIENTE ═══════════════════════════════ -->
<div class="sc">
    <div class="sc-head"><i class="fas fa-users"></i> Padre / Madre / Acudiente</div>
    <div class="sc-body">

        <!-- Acudiente -->
        <div class="sec-label" style="background:var(--vl);padding:.3rem .6rem;border-radius:4px;display:inline-block;border-left:3px solid var(--v)">
            <i class="fas fa-user-tie me-1"></i>Acudiente principal
        </div>
        <div class="row g-2 mb-2 mt-1">
            <div class="col-md-4">
                <label class="form-label">Nombres y apellidos</label>
                <input type="text" class="form-control" name="acudiente_nombres" placeholder="Nombre completo">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo doc.</label>
                <select class="form-select" name="acudiente_tipo_doc">
                    <option>CC</option><option>CE</option><option>TI</option><option>RC</option><option>PAS</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">N° documento</label>
                <input type="text" class="form-control" name="acudiente_num_doc" placeholder="Número">
            </div>
            <div class="col-md-3">
                <!-- Desplegable parentesco -->
                <label class="form-label">Parentesco</label>
                <select class="form-select" name="acudiente_parentesco">
                    <option value="" disabled selected>Seleccione</option>
                    <option>Madre</option><option>Padre</option><option>Abuelo/a</option>
                    <option>Tío/a</option><option>Hermano/a</option><option>Padrino / Madrina</option>
                    <option>Representante Legal</option><option>Tutor/a</option><option>Otro</option>
                </select>
            </div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-md-4">
                <label class="form-label">Dirección</label>
                <input type="text" class="form-control" name="acudiente_direccion" placeholder="Dirección">
            </div>
            <div class="col-md-3">
                <label class="form-label">Teléfono</label>
                <input type="tel" class="form-control" name="acudiente_tel" placeholder="Teléfono">
            </div>
            <div class="col-md-3">
                <label class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="acudiente_email" placeholder="Email">
            </div>
            <div class="col-md-2">
                <label class="form-label">Ocupación</label>
                <input type="text" class="form-control" name="acudiente_ocupacion" placeholder="Ocupación">
            </div>
        </div>
        <div class="row g-2 mb-1">
            <div class="col-auto d-flex align-items-center gap-3">
                <span class="form-label mb-0">Responsable legal:</span>
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="responsable_legal" value="Sí" id="rl_si"><label class="form-check-label" for="rl_si">SÍ</label></div>
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="responsable_legal" value="No" id="rl_no" checked><label class="form-check-label" for="rl_no">NO</label></div>
            </div>
        </div>

        <hr class="sep">

        <!-- Padre -->
        <div class="sec-label" style="background:#e8f0fe;color:#1a56db;padding:.3rem .6rem;border-radius:4px;display:inline-block;border-left:3px solid #1a56db">
            <i class="fas fa-male me-1"></i>Padre
        </div>
        <div class="row g-2 mb-2 mt-1">
            <div class="col-md-4">
                <label class="form-label">Nombres y apellidos</label>
                <input type="text" class="form-control" name="padre_nombres" placeholder="Nombre del padre">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo doc.</label>
                <select class="form-select" name="padre_tipo_doc"><option>CC</option><option>CE</option><option>PAS</option></select>
            </div>
            <div class="col-md-3">
                <label class="form-label">N° documento</label>
                <input type="text" class="form-control" name="padre_num_doc" placeholder="Número">
            </div>
            <div class="col-md-3">
                <label class="form-label">Teléfono</label>
                <input type="tel" class="form-control" name="padre_tel" placeholder="Teléfono">
            </div>
        </div>
        <div class="row g-2 mb-1">
            <div class="col-md-4">
                <label class="form-label">Dirección</label>
                <input type="text" class="form-control" name="padre_direccion" placeholder="Dirección">
            </div>
            <div class="col-md-3">
                <label class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="padre_email" placeholder="Email">
            </div>
            <div class="col-md-3">
                <label class="form-label">Ocupación</label>
                <input type="text" class="form-control" name="padre_ocupacion" placeholder="Ocupación">
            </div>
            <div class="col-md-2">
                <label class="form-label">Contacto alterno</label>
                <input type="text" class="form-control" name="padre_contacto" placeholder="Alterno">
            </div>
        </div>

        <hr class="sep">

        <!-- Madre -->
        <div class="sec-label" style="background:#fce8e8;color:#c53030;padding:.3rem .6rem;border-radius:4px;display:inline-block;border-left:3px solid #c53030">
            <i class="fas fa-female me-1"></i>Madre
        </div>
        <div class="row g-2 mb-2 mt-1">
            <div class="col-md-4">
                <label class="form-label">Nombres y apellidos</label>
                <input type="text" class="form-control" name="madre_nombres" placeholder="Nombre de la madre">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo doc.</label>
                <select class="form-select" name="madre_tipo_doc"><option>CC</option><option>CE</option><option>PAS</option></select>
            </div>
            <div class="col-md-3">
                <label class="form-label">N° documento</label>
                <input type="text" class="form-control" name="madre_num_doc" placeholder="Número">
            </div>
            <div class="col-md-3">
                <label class="form-label">Teléfono</label>
                <input type="tel" class="form-control" name="madre_tel" placeholder="Teléfono">
            </div>
        </div>
        <div class="row g-2 mb-1">
            <div class="col-md-4">
                <label class="form-label">Dirección</label>
                <input type="text" class="form-control" name="madre_direccion" placeholder="Dirección">
            </div>
            <div class="col-md-3">
                <label class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="madre_email" placeholder="Email">
            </div>
            <div class="col-md-3">
                <label class="form-label">Ocupación</label>
                <input type="text" class="form-control" name="madre_ocupacion" placeholder="Ocupación">
            </div>
            <div class="col-md-2">
                <label class="form-label">Contacto alterno</label>
                <input type="text" class="form-control" name="madre_contacto" placeholder="Alterno">
            </div>
        </div>

    </div>
</div>

<!-- ══ 4. PSICOSOCIAL Y ACUERDO ════════════════════════════════════ -->
<div class="sc">
    <div class="sc-head"><i class="fas fa-brain"></i> Información Psicosocial y Acuerdo</div>
    <div class="sc-body">

        <div class="sec-label"><i class="fas fa-graduation-cap me-1"></i>Escolaridad</div>
        <div class="row g-2 mb-2">
            <div class="col-md-4">
                <!-- Desplegable escolaridad actual -->
                <label class="form-label">Escolaridad actual</label>
                <select class="form-select" name="escolaridad">
                    <option value="" disabled selected>Seleccione</option>
                    <optgroup label="Preescolar">
                        <option>Jardín</option><option>Transición</option>
                    </optgroup>
                    <optgroup label="Básica Primaria">
                        <option>1° grado</option><option>2° grado</option><option>3° grado</option>
                        <option>4° grado</option><option>5° grado</option>
                    </optgroup>
                    <optgroup label="Básica Secundaria">
                        <option>6° grado</option><option>7° grado</option><option>8° grado</option><option>9° grado</option>
                    </optgroup>
                    <optgroup label="Media">
                        <option>10° grado</option><option>11° grado</option>
                    </optgroup>
                    <optgroup label="Otro">
                        <option>Sin escolaridad</option><option>Educación especial</option><option>No aplica</option>
                    </optgroup>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Institución educativa</label>
                <input type="text" class="form-control" name="institucion" placeholder="Nombre de la institución">
            </div>
            <div class="col-md-4">
                <!-- Desplegable último grado cursado -->
                <label class="form-label">Último grado cursado</label>
                <select class="form-select" name="ultimo_grado">
                    <option value="" disabled selected>Seleccione</option>
                    <option>Jardín</option><option>Transición</option>
                    <option>1° grado</option><option>2° grado</option><option>3° grado</option>
                    <option>4° grado</option><option>5° grado</option>
                    <option>6° grado</option><option>7° grado</option><option>8° grado</option><option>9° grado</option>
                    <option>10° grado</option><option>11° grado</option>
                    <option>Sin escolaridad</option><option>Educación especial</option>
                </select>
            </div>
        </div>

        <hr class="sep">
        <div class="sec-label"><i class="fas fa-notes-medical me-1"></i>Observaciones</div>
        <div class="row g-2 mb-2">
            <div class="col-md-6">
                <label class="form-label">Observaciones psicológicas</label>
                <textarea class="form-control" name="obs_psicologicas" rows="2" placeholder="Área psicológica…"></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Observaciones sociales</label>
                <textarea class="form-control" name="obs_sociales" rows="2" placeholder="Área social…"></textarea>
            </div>
        </div>

        <hr class="sep">
        <div class="sec-label"><i class="fas fa-handshake me-1"></i>Acuerdo</div>
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Funcionario que recibe</label>
                <input type="text" class="form-control" name="funcionario_recibe" placeholder="Nombre del funcionario">
            </div>
            <div class="col-md-6">
                <label class="form-label">Remitente</label>
                <input type="text" class="form-control" name="remitente_final" placeholder="Persona que remite">
            </div>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="acuerdo_check" required>
            <label class="form-check-label" for="acuerdo_check" style="font-size:.84rem;font-weight:600">
                Declaro que los datos son verídicos y autorizo el tratamiento de información según la Ley 1581 de 2012.
                <span class="text-danger">*</span>
            </label>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="<?php echo $back_url; ?>" class="btn-ov btn"><i class="fas fa-times me-1"></i>Cancelar</a>
            <button type="submit" class="btn-v btn" id="btnGuardar">
                <i class="fas fa-save me-2"></i>Guardar Registro
            </button>
        </div>
    </div>
</div>
</form>

<!-- ══ TABLA DE MENORES ════════════════════════════════════════════ -->
<div class="tc">
    <div class="th">
        <h5><i class="fas fa-users me-2"></i>Internos registrados<?php if ($fundacion_nombre): ?> — <?php echo htmlspecialchars($fundacion_nombre); ?><?php endif; ?></h5>
        <?php
        $cnt = 0;
        if (!empty($fundacion_nombre)) {
            $fn_e = mysqli_real_escape_string($conexion, $fundacion_nombre);
            $rc = mysqli_query($conexion, "SELECT COUNT(*) c FROM ingresos_fundacion WHERE fundacion_nombre='$fn_e'");
            if ($rc) $cnt = mysqli_fetch_assoc($rc)['c'];
        }
        ?>
        <span class="badge bg-success"><?php echo $cnt; ?> registro(s)</span>
    </div>
    <div class="table-responsive">
        <?php if (empty($fundacion_nombre)): ?>
        <div class="text-center py-5 text-warning">
            <i class="fas fa-exclamation-triangle fa-2x mb-2 d-block"></i>
            No se pudo identificar la fundación asociada a tu usuario.
        </div>
        <?php else:
            $fn_e = mysqli_real_escape_string($conexion, $fundacion_nombre);
            $qm = "SELECT id, menor_nombres, menor_tipo_doc, menor_num_doc,
                          fecha_ingreso, motivo_ingreso, acudiente_nombres
                   FROM ingresos_fundacion
                   WHERE fundacion_nombre = '$fn_e'
                   ORDER BY fecha_ingreso DESC";
            $rm = mysqli_query($conexion, $qm);
            $rows = $rm ? mysqli_num_rows($rm) : 0;
        ?>
        <?php if ($rows === 0): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No hay menores registrados aún.
        </div>
        <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>#</th><th>Nombre del Menor</th><th>Documento</th>
                    <th>Fecha Ingreso</th><th>Motivo</th><th>Acudiente</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php $n=1; while ($m = mysqli_fetch_assoc($rm)): ?>
            <tr>
                <td class="text-muted"><?php echo $n++; ?></td>
                <td><strong><?php echo htmlspecialchars($m['menor_nombres'] ?: '—'); ?></strong></td>
                <td><small class="text-muted"><?php echo htmlspecialchars($m['menor_tipo_doc']); ?></small> <?php echo htmlspecialchars($m['menor_num_doc'] ?: '—'); ?></td>
                <td><?php echo $m['fecha_ingreso'] ? date('d/m/Y', strtotime($m['fecha_ingreso'])) : '—'; ?></td>
                <td><?php echo htmlspecialchars($m['motivo_ingreso'] ?: '—'); ?></td>
                <td><?php echo htmlspecialchars($m['acudiente_nombres'] ?: '—'); ?></td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-info me-1" onclick="verDetalles(<?php echo $m['id']; ?>)" title="Ver"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editarRegistro(<?php echo $m['id']; ?>)" title="Editar"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="eliminarRegistro(<?php echo $m['id']; ?>)" title="Eliminar"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php if ($rows > 0): ?>
    <div style="padding:.65rem 1rem;border-top:1px solid var(--bd);background:#f9fafb;display:flex;justify-content:space-between;align-items:center">
        <small class="text-muted">Mostrando <?php echo $rows; ?> registro(s)</small>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i>Imprimir</button>
    </div>
    <?php endif; ?>
</div>

</div><!-- /pw -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const BASE_URL = '<?php echo BASE_URL; ?>';

// ── Auto-calcular edad ───────────────────────────────────────────
document.getElementById('fecha_nacimiento_menor').addEventListener('change', function() {
    const fn = new Date(this.value);
    if (isNaN(fn)) { document.getElementById('edad_menor').value = ''; return; }
    const hoy = new Date();
    let edad = hoy.getFullYear() - fn.getFullYear();
    const m = hoy.getMonth() - fn.getMonth();
    if (m < 0 || (m === 0 && hoy.getDate() < fn.getDate())) edad--;
    document.getElementById('edad_menor').value = edad >= 0 ? edad : '';
});

// ── Mostrar/ocultar detalle alergia ─────────────────────────────
function toggleAlergias() {
    const v = document.getElementById('sel_alergias').value;
    document.getElementById('div_alergias_detalle').style.display = v === 'Sí' ? '' : 'none';
    if (v !== 'Sí') document.getElementById('alergias_detalle').value = '';
}

// ── Mostrar/ocultar tipo discapacidad ───────────────────────────
function toggleDisc() {
    const v = document.getElementById('sel_disc').value;
    document.getElementById('div_disc').style.display = v === 'Sí' ? '' : 'none';
}

// ── Alerta flotante ──────────────────────────────────────────────
function alerta(msg, tipo='success') {
    const a = document.getElementById('af');
    a.className = `af alert alert-${tipo}`;
    a.innerHTML = `<i class="fas fa-${tipo==='success'?'check-circle':'exclamation-triangle'} me-2"></i>${msg}`;
    a.style.display = 'block';
    setTimeout(() => a.style.display = 'none', 4000);
}

// ── Envío del formulario ─────────────────────────────────────────
let idEdicion = null;
document.getElementById('formCompleto').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!document.getElementById('acuerdo_check').checked) { alerta('Debe aceptar los términos.', 'warning'); return; }
    if (!document.getElementById('fecha_ingreso').value || !document.getElementById('menor_nombres').value.trim()) {
        alerta('Fecha de ingreso y nombre del menor son obligatorios.', 'warning'); return;
    }
    const btn = document.getElementById('btnGuardar');
    const ori = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando…'; btn.disabled = true;
    const fd = new FormData(this);
    fd.append('accion', idEdicion ? 'actualizar' : 'guardar');
    if (idEdicion) fd.append('id', idEdicion);
    fetch(BASE_URL + 'views/modules/fundaciones/controlador_registro_interno.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) { alerta('Registro guardado correctamente.'); setTimeout(() => location.reload(), 1500); }
            else { alerta('Error: ' + (res.error||'Error desconocido'), 'danger'); btn.innerHTML=ori; btn.disabled=false; }
        })
        .catch(err => { alerta('Error de conexión: '+err.message,'danger'); btn.innerHTML=ori; btn.disabled=false; });
});

// ── Editar ────────────────────────────────────────────────────────
function editarRegistro(id) {
    fetch(BASE_URL + 'views/modules/fundaciones/controlador_registro_interno.php?accion=obtener&id=' + id)
        .then(r => r.json())
        .then(r => {
            if (r.error) { alerta(r.error,'danger'); return; }
            idEdicion = id;
            const campos = [
                'fundacion_nombre','fundacion_direccion','resp_telefono','resp_email','resp_cargo',
                'fecha_ingreso','hora_ingreso','motivo_ingreso','tipo_ingreso','responsable_remite',
                'entidad_remite','doc_tipo','doc_numero','numero_proceso','fecha_remision',
                'menor_nombres','menor_tipo_doc','menor_num_doc','sexo','nacionalidad',
                'lugar_nacimiento','direccion_domicilio','eps','salud_general',
                'acudiente_nombres','acudiente_tipo_doc','acudiente_num_doc','acudiente_parentesco',
                'acudiente_direccion','acudiente_tel','acudiente_email','acudiente_ocupacion',
                'padre_nombres','padre_tipo_doc','padre_num_doc','padre_direccion','padre_tel','padre_email','padre_ocupacion','padre_contacto',
                'madre_nombres','madre_tipo_doc','madre_num_doc','madre_direccion','madre_tel','madre_email','madre_ocupacion','madre_contacto',
                'escolaridad','institucion','ultimo_grado','obs_psicologicas','obs_sociales','funcionario_recibe','remitente_final'
            ];
            campos.forEach(c => {
                const el = document.querySelector(`[name="${c}"]`);
                if (el) el.value = r[c] || '';
            });
            // Fecha nacimiento y edad
            if (r.fecha_nacimiento) {
                document.getElementById('fecha_nacimiento_menor').value = r.fecha_nacimiento;
                document.getElementById('fecha_nacimiento_menor').dispatchEvent(new Event('change'));
            }
            // Radios
            ['responsable_legal'].forEach(n => {
                const rd = document.querySelector(`input[name="${n}"][value="${r[n]}"]`);
                if (rd) rd.checked = true;
            });
            // Alergias / discapacidad
            if (r.alergias && r.alergias !== 'No') {
                document.getElementById('sel_alergias').value = 'Sí';
                toggleAlergias();
                document.getElementById('alergias_detalle').value = r.alergias;
            }
            if (r.discapacidad === 'Sí') {
                document.getElementById('sel_disc').value = 'Sí';
                toggleDisc();
                const sd = document.querySelector('[name="cual_discapacidad"]');
                if (sd) sd.value = r.cual_discapacidad || '';
            }
            document.getElementById('btnGuardar').innerHTML = '<i class="fas fa-save me-2"></i>Actualizar Registro';
            window.scrollTo({ top: 0, behavior: 'smooth' });
            alerta('Datos cargados. Modifique y guarde.', 'info');
        })
        .catch(err => alerta('Error al cargar: '+err.message,'danger'));
}

// ── Ver detalles ─────────────────────────────────────────────────
function verDetalles(id) {
    fetch(BASE_URL + 'views/modules/fundaciones/controlador_registro_interno.php?accion=obtener&id=' + id)
        .then(r => r.json())
        .then(f => {
            if (f.error) { alerta(f.error,'danger'); return; }
            const fn = v => v || '—';
            const fd = v => v ? new Date(v).toLocaleDateString('es-CO') : '—';
            const wrap = document.createElement('div');
            wrap.innerHTML = `
            <div class="modal fade" id="mdDet" tabindex="-1">
              <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                  <div class="modal-header" style="background:var(--v);color:#fff">
                    <h5 class="modal-title"><i class="fas fa-user-circle me-2"></i>Detalles del Menor</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body" style="font-size:.87rem">
                    <div class="row g-3">
                      <div class="col-md-6"><div style="background:#f8f9fa;border-left:4px solid var(--v);border-radius:8px;padding:1rem">
                        <h6 style="color:var(--v)"><i class="fas fa-child me-1"></i>Menor</h6>
                        <p><b>Nombre:</b> ${fn(f.menor_nombres)}</p>
                        <p><b>Doc:</b> ${fn(f.menor_tipo_doc)} ${fn(f.menor_num_doc)} | <b>Sexo:</b> ${f.sexo==='M'?'Masculino':f.sexo==='F'?'Femenino':fn(f.sexo)}</p>
                        <p><b>Nacimiento:</b> ${fd(f.fecha_nacimiento)} | <b>Edad:</b> ${fn(f.edad)}</p>
                        <p><b>Nacionalidad:</b> ${fn(f.nacionalidad)} | <b>Lugar:</b> ${fn(f.lugar_nacimiento)}</p>
                        <p><b>EPS:</b> ${fn(f.eps)} | <b>Salud:</b> ${fn(f.salud_general)}</p>
                        <p><b>Alergias:</b> ${fn(f.alergias)} | <b>Discapacidad:</b> ${fn(f.discapacidad)} ${f.cual_discapacidad?'— '+f.cual_discapacidad:''}</p>
                      </div></div>
                      <div class="col-md-6"><div style="background:#f8f9fa;border-left:4px solid #0d6efd;border-radius:8px;padding:1rem">
                        <h6 style="color:#0d6efd"><i class="fas fa-calendar-check me-1"></i>Ingreso</h6>
                        <p><b>Fecha:</b> ${fd(f.fecha_ingreso)} ${fn(f.hora_ingreso)}</p>
                        <p><b>Motivo:</b> ${fn(f.motivo_ingreso)} | <b>Tipo:</b> ${fn(f.tipo_ingreso)}</p>
                        <p><b>Remite:</b> ${fn(f.responsable_remite)} — ${fn(f.entidad_remite)}</p>
                        <p><b>N° proceso:</b> ${fn(f.numero_proceso)}</p>
                        <p><b>Fundación:</b> ${fn(f.fundacion_nombre)}</p>
                      </div></div>
                      <div class="col-md-6"><div style="background:#f8f9fa;border-left:4px solid #198754;border-radius:8px;padding:1rem">
                        <h6 style="color:#198754"><i class="fas fa-users me-1"></i>Acudiente</h6>
                        <p><b>Nombre:</b> ${fn(f.acudiente_nombres)} | <b>Parentesco:</b> ${fn(f.acudiente_parentesco)}</p>
                        <p><b>Doc:</b> ${fn(f.acudiente_tipo_doc)} ${fn(f.acudiente_num_doc)}</p>
                        <p><b>Tel:</b> ${fn(f.acudiente_tel)} | <b>Correo:</b> ${fn(f.acudiente_email)}</p>
                        <p><b>Resp. legal:</b> ${fn(f.responsable_legal)}</p>
                      </div></div>
                      <div class="col-md-6"><div style="background:#f8f9fa;border-left:4px solid #6f42c1;border-radius:8px;padding:1rem">
                        <h6 style="color:#6f42c1"><i class="fas fa-graduation-cap me-1"></i>Psicosocial</h6>
                        <p><b>Escolaridad:</b> ${fn(f.escolaridad)} — ${fn(f.institucion)}</p>
                        <p><b>Último grado:</b> ${fn(f.ultimo_grado)}</p>
                        <p><b>Obs. psicológicas:</b> ${fn(f.obs_psicologicas)}</p>
                        <p><b>Obs. sociales:</b> ${fn(f.obs_sociales)}</p>
                      </div></div>
                    </div>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                  </div>
                </div>
              </div>
            </div>`;
            document.body.appendChild(wrap);
            const bsm = new bootstrap.Modal(wrap.querySelector('.modal'));
            bsm.show();
            wrap.querySelector('.modal').addEventListener('hidden.bs.modal', () => wrap.remove());
        })
        .catch(err => alerta('Error al cargar detalles: '+err.message,'danger'));
}

// ── Eliminar ─────────────────────────────────────────────────────
function eliminarRegistro(id) {
    if (!confirm('¿Eliminar este registro? Esta acción no se puede deshacer.')) return;
    const fd = new FormData(); fd.append('accion','eliminar'); fd.append('id',id);
    fetch(BASE_URL+'views/modules/fundaciones/controlador_registro_interno.php',{method:'POST',body:fd})
        .then(r=>r.json())
        .then(res => {
            if (res.success) { alerta('Registro eliminado.'); setTimeout(()=>location.reload(),1200); }
            else alerta('Error: '+(res.error||''),'danger');
        });
}
</script>
</body>
</html>
<?php include("../../../footer.php"); ?>