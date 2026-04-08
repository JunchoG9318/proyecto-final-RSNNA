<?php
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/RSNNA/');
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyecto curso PHP</title>

    <!-- CSS locales -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/flatpickr.min.css">

    <!-- Scripts en head (necesarios antes de cargar la página) -->
    <script src="<?php echo BASE_URL; ?>views/js/sweetalert2.js"></script>
</head>

<body>
    <?php
    // Incluir la vista de inicio
    include("inicio.php");

    // Instanciar el controlador y ejecutar el método para mostrar la página correspondiente
    $controlador = new Controlador();
    $controlador->enlacesPaginasControlador();
    ?>

    <!-- Scripts al final del body para mejorar el rendimiento de carga -->
    <script src="<?php echo BASE_URL; ?>js/popper.min.js"></script>
    <script src="<?php echo BASE_URL; ?>js/bootstrap.min.js"></script>
    <script src="<?php echo BASE_URL; ?>js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>js/flatpickr.min.js"></script>
    <script src="<?php echo BASE_URL; ?>js/buscar_interno.js"></script>
    <!-- El siguiente script está duplicado (ya incluido en head), pero se mantiene por solicitud de no borrar nada -->
    <script src="<?php echo BASE_URL; ?>js/sweetalert2.js"></script>
</body>

</html>