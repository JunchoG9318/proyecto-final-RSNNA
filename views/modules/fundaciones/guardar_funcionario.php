<?php
define("BASE_URL", "http://localhost/RSNNA/");
session_start();

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: " . BASE_URL . "views/modules/login/login.php");
    exit();
}

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php");
    exit();
}

// Verificar permisos: solo icbf y fundacion pueden editar
if (!in_array($_SESSION['usuario_tipo'], ['icbf', 'fundacion'])) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("No tiene permisos para editar funcionarios"));
    exit();
}

require_once("../../../config/conexion.php");

$usuario_tipo        = $_SESSION['usuario_tipo'];
$id_fundacion_sesion = (int) ($_SESSION['id_fundacion'] ?? 0);

// Si es fundacion y no tiene id_fundacion en sesión, buscarlo en BD
if ($usuario_tipo == 'fundacion' && $id_fundacion_sesion <= 0) {
    $stmt_u = $conexion->prepare("SELECT id_fundacion FROM usuarios WHERE id = ?");
    $stmt_u->bind_param("i", $_SESSION['usuario_id']);
    $stmt_u->execute();
    $stmt_u->bind_result($id_fundacion_sesion);
    $stmt_u->fetch();
    $stmt_u->close();
    $_SESSION['id_fundacion'] = $id_fundacion_sesion;
}

// Obtener y validar el ID del funcionario
$id_funcionario = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id_funcionario <= 0) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("ID de funcionario no válido"));
    exit();
}

// Verificar que el funcionario exista y (si es fundacion) que pertenezca a su fundación
if ($usuario_tipo == 'icbf') {
    $stmt_v = $conexion->prepare("SELECT id FROM funcionarios WHERE id = ?");
    $stmt_v->bind_param("i", $id_funcionario);
} else {
    $stmt_v = $conexion->prepare("SELECT id FROM funcionarios WHERE id = ? AND id_fundacion = ?");
    $stmt_v->bind_param("ii", $id_funcionario, $id_fundacion_sesion);
}

$stmt_v->execute();
$stmt_v->store_result();

if ($stmt_v->num_rows === 0) {
    $stmt_v->close();
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("El funcionario no existe o no tiene permisos para editarlo"));
    exit();
}
$stmt_v->close();

// Obtener y sanitizar todos los campos del formulario
$nombre          = isset($_POST['nombre'])          ? trim($_POST['nombre'])          : '';
$apellidos       = isset($_POST['apellidos'])       ? trim($_POST['apellidos'])       : '';
$tipo_documento  = isset($_POST['tipo_documento'])  ? trim($_POST['tipo_documento'])  : '';
$documento       = isset($_POST['documento'])       ? trim($_POST['documento'])       : '';
$nacionalidad    = isset($_POST['nacionalidad'])    ? trim($_POST['nacionalidad'])    : '';
$genero          = isset($_POST['genero'])          ? trim($_POST['genero'])          : '';
$direccion       = isset($_POST['direccion'])       ? trim($_POST['direccion'])       : '';
$departamento    = isset($_POST['departamento'])    ? trim($_POST['departamento'])    : '';
$ciudad          = isset($_POST['ciudad'])          ? trim($_POST['ciudad'])          : '';
$pais            = isset($_POST['pais'])            ? trim($_POST['pais'])            : '';
$celular         = isset($_POST['celular'])         ? trim($_POST['celular'])         : '';
$correo          = isset($_POST['correo'])          ? trim($_POST['correo'])          : '';
$nivel_escolar   = isset($_POST['nivel_escolar'])   ? trim($_POST['nivel_escolar'])   : '';
$institucion     = isset($_POST['institucion'])     ? trim($_POST['institucion'])     : '';
$titulo_obtenido = isset($_POST['titulo_obtenido']) ? trim($_POST['titulo_obtenido']) : '';
$empresa         = isset($_POST['empresa'])         ? trim($_POST['empresa'])         : '';
$cargo           = isset($_POST['cargo'])           ? trim($_POST['cargo'])           : '';

// id_fundacion: si es fundacion usar el de sesión (el select viene disabled)
if ($usuario_tipo == 'fundacion') {
    $id_fundacion = $id_fundacion_sesion;
} else {
    $id_fundacion = isset($_POST['id_fundacion']) ? (int) $_POST['id_fundacion'] : 0;
}

// Manejo de fechas: si vienen vacías asignar null
$fecha_nacimiento = (isset($_POST['fecha_nacimiento']) && $_POST['fecha_nacimiento'] !== '') ? trim($_POST['fecha_nacimiento']) : null;
$fecha_inicio     = (isset($_POST['fecha_inicio'])     && $_POST['fecha_inicio']     !== '') ? trim($_POST['fecha_inicio'])     : null;
$fecha_fin        = (isset($_POST['fecha_fin'])        && $_POST['fecha_fin']        !== '') ? trim($_POST['fecha_fin'])        : null;

// Validar campos obligatorios
if (empty($nombre) || empty($apellidos) || empty($celular) || $id_fundacion <= 0) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/editar_funcionario.php?id={$id_funcionario}&error_guardar=1");
    exit();
}

// Validar género
if (!in_array($genero, ['M', 'F', 'O'])) {
    $genero = 'O';
}

// Validar formato de fechas
if ($fecha_nacimiento !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_nacimiento)) $fecha_nacimiento = null;
if ($fecha_inicio     !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_inicio))     $fecha_inicio     = null;
if ($fecha_fin        !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_fin))        $fecha_fin        = null;

// UPDATE con todos los campos del formulario
$sql = "UPDATE funcionarios SET
    id_fundacion     = ?,
    nombre           = ?,
    apellidos        = ?,
    tipo_documento   = ?,
    documento        = ?,
    fecha_nacimiento = ?,
    nacionalidad     = ?,
    genero           = ?,
    direccion        = ?,
    departamento     = ?,
    ciudad           = ?,
    pais             = ?,
    celular          = ?,
    correo           = ?,
    nivel_escolar    = ?,
    institucion      = ?,
    titulo_obtenido  = ?,
    empresa          = ?,
    cargo            = ?,
    fecha_inicio     = ?,
    fecha_fin        = ?
WHERE id = ?";

// Si es fundacion agregar restricción extra de seguridad
if ($usuario_tipo == 'fundacion') {
    $sql .= " AND id_fundacion = ?";
}

$stmt = $conexion->prepare($sql);

if (!$stmt) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/editar_funcionario.php?id={$id_funcionario}&error_guardar=1");
    exit();
}

if ($usuario_tipo == 'fundacion') {
    // 1(i) id_fundacion + 20(s) campos + 1(i) WHERE id + 1(i) AND id_fundacion = 23 params
    $stmt->bind_param(
        "issssssssssssssssssssii",
        $id_fundacion,
        $nombre,
        $apellidos,
        $tipo_documento,
        $documento,
        $fecha_nacimiento,
        $nacionalidad,
        $genero,
        $direccion,
        $departamento,
        $ciudad,
        $pais,
        $celular,
        $correo,
        $nivel_escolar,
        $institucion,
        $titulo_obtenido,
        $empresa,
        $cargo,
        $fecha_inicio,
        $fecha_fin,
        $id_funcionario,
        $id_fundacion_sesion
    );
} else {
    // 1(i) id_fundacion + 20(s) campos + 1(i) WHERE id = 22 params
    $stmt->bind_param(
        "issssssssssssssssssssi",
        $id_fundacion,
        $nombre,
        $apellidos,
        $tipo_documento,
        $documento,
        $fecha_nacimiento,
        $nacionalidad,
        $genero,
        $direccion,
        $departamento,
        $ciudad,
        $pais,
        $celular,
        $correo,
        $nivel_escolar,
        $institucion,
        $titulo_obtenido,
        $empresa,
        $cargo,
        $fecha_inicio,
        $fecha_fin,
        $id_funcionario
    );
}

if ($stmt->execute()) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/editar_funcionario.php?id={$id_funcionario}&exito=1");
} else {
    header("Location: " . BASE_URL . "views/modules/fundaciones/editar_funcionario.php?id={$id_funcionario}&error_guardar=1");
}

$stmt->close();
$conexion->close();
exit();
?>