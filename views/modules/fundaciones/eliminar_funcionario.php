<?php
define("BASE_URL", "http://localhost/RSNNA/");
session_start();

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: " . BASE_URL . "views/modules/login/login.php");
    exit();
}

// Verificar que se haya enviado un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("No se especificó el funcionario a eliminar"));
    exit();
}

// Verificar permisos: solo icbf y fundacion pueden eliminar
if (!in_array($_SESSION['usuario_tipo'], ['icbf', 'fundacion'])) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("No tiene permisos para eliminar funcionarios"));
    exit();
}

require_once("../../../config/conexion.php");

$id_funcionario      = (int) $_GET['id'];
$usuario_tipo        = $_SESSION['usuario_tipo'];
$id_fundacion_sesion = (int) ($_SESSION['id_fundacion'] ?? 0);

// Si la sesión no trae id_fundacion, buscarlo en la tabla usuarios (solo para fundacion)
if ($usuario_tipo == 'fundacion' && $id_fundacion_sesion <= 0) {
    $stmt_u = $conexion->prepare("SELECT id_fundacion FROM usuarios WHERE id = ?");
    $stmt_u->bind_param("i", $_SESSION['usuario_id']);
    $stmt_u->execute();
    $stmt_u->bind_result($id_fundacion_sesion);
    $stmt_u->fetch();
    $stmt_u->close();
    $_SESSION['id_fundacion'] = $id_fundacion_sesion;
}

if ($usuario_tipo == 'fundacion' && $id_fundacion_sesion <= 0) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("No se encontró la fundación asociada a su usuario"));
    exit();
}

// Verificar que el funcionario exista y (si es fundacion) que pertenezca a su fundación
if ($usuario_tipo == 'icbf') {
    // ICBF puede eliminar cualquier funcionario
    $stmt_v = $conexion->prepare("SELECT id, nombre, apellidos FROM funcionarios WHERE id = ?");
    $stmt_v->bind_param("i", $id_funcionario);
} else {
    // Fundación solo puede eliminar sus propios funcionarios
    $stmt_v = $conexion->prepare("SELECT id, nombre, apellidos FROM funcionarios WHERE id = ? AND id_fundacion = ?");
    $stmt_v->bind_param("ii", $id_funcionario, $id_fundacion_sesion);
}

$stmt_v->execute();
$resultado = $stmt_v->get_result();

if ($resultado->num_rows === 0) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("El funcionario no existe o no tiene permisos para eliminarlo"));
    exit();
}

$funcionario      = $resultado->fetch_assoc();
$nombre_funcionario = $funcionario['nombre'] . ' ' . $funcionario['apellidos'];
$stmt_v->close();

// Eliminación lógica: cambiar estado a 0
if ($usuario_tipo == 'icbf') {
    $stmt_e = $conexion->prepare("UPDATE funcionarios SET estado = 0, fecha_fin = NOW() WHERE id = ?");
    $stmt_e->bind_param("i", $id_funcionario);
} else {
    $stmt_e = $conexion->prepare("UPDATE funcionarios SET estado = 0, fecha_fin = NOW() WHERE id = ? AND id_fundacion = ?");
    $stmt_e->bind_param("ii", $id_funcionario, $id_fundacion_sesion);
}

if ($stmt_e->execute() && $stmt_e->affected_rows > 0) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?success=1&mensaje=" . urlencode("El funcionario $nombre_funcionario ha sido eliminado correctamente"));
} else {
    $error_msg = $conexion->error;
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=" . urlencode("Error al eliminar el funcionario: $error_msg"));
}

$stmt_e->close();
$conexion->close();
exit();
?>