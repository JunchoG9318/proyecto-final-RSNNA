<?php

class Controlador
{
    /**
     * Carga la plantilla principal (template.php)
     */
    public function cargarTemplate()
    {
        $templatePath = __DIR__ . '/../template.php';
        if (file_exists($templatePath)) {
            include $templatePath;
        } else {
            // Podrías lanzar una excepción o mostrar un error controlado
            die('Error: No se encuentra la plantilla principal.');
        }
    }

    /**
     * Gestiona los enlaces (páginas) solicitados vía GET
     */
    public function enlacesPaginasControlador()
    {
        // Limpiar y validar parámetros de entrada
        $accion = isset($_GET['action']) ? trim($_GET['action']) : 'inicio';
        $carpeta = isset($_GET['dato']) ? trim($_GET['dato']) : null;

        // Prevenir directory traversal eliminando caracteres peligrosos
        $accion = preg_replace('/[^a-zA-Z0-9_\-]/', '', $accion);
        if ($carpeta) {
            $carpeta = preg_replace('/[^a-zA-Z0-9_\-]/', '', $carpeta);
        }

        // Intentar con el modelo de enlaces
        try {
            // Incluir el modelo si existe
            $modeloPath = __DIR__ . '/EnlacesPaginasModelo.php';
            if (file_exists($modeloPath)) {
                require_once $modeloPath;
            }

            if (class_exists('EnlacesPaginasModelo')) {
                $modelo = new EnlacesPaginasModelo();
                // Obtener ruta relativa desde el modelo (ej: "views/modules/inicio.php")
                $rutaVista = $modelo->enlacesPaginas($accion, $carpeta);

                // Construir ruta absoluta de forma segura
                $rutaCompleta = $this->construirRutaSegura($rutaVista);

                if ($rutaCompleta && file_exists($rutaCompleta)) {
                    include_once $rutaCompleta;
                } else {
                    // Fallback a enrutamiento simple si la ruta no existe
                    $this->enrutamientoSimple($accion);
                }
            } else {
                // Si no hay modelo, usar enrutamiento simple
                $this->enrutamientoSimple($accion);
            }
        } catch (Exception $e) {
            // En producción, registra el error y muestra una página genérica
            error_log('Error en enlacesPaginasControlador: ' . $e->getMessage());
            $this->mostrarError('Ha ocurrido un error interno.');
        }
    }

    /**
     * Construye una ruta absoluta segura a partir de una ruta relativa.
     * Evita salir del directorio raíz de la aplicación.
     *
     * @param string $rutaRelativa Ruta relativa (ej: "views/modules/inicio.php")
     * @return string|false Ruta absoluta si es segura, false en caso contrario
     */
    private function construirRutaSegura($rutaRelativa)
    {
        // Definir la raíz del proyecto (ajusta según tu estructura)
        $raizProyecto = realpath(__DIR__ . '/../'); // Sube un nivel desde controllers/

        // Limpiar posibles intentos de salida del directorio
        $rutaRelativa = str_replace(['../', '..\\'], '', $rutaRelativa);
        // Eliminar caracteres no permitidos (mantener letras, números, guiones, puntos, barras)
        $rutaRelativa = preg_replace('/[^a-zA-Z0-9_\-\.\/]/', '', $rutaRelativa);

        $rutaAbsoluta = $raizProyecto . '/' . ltrim($rutaRelativa, '/');

        // Verificar que la ruta resultante está dentro de la raíz
        $realRuta = realpath($rutaAbsoluta);
        if ($realRuta && strpos($realRuta, $raizProyecto) === 0) {
            return $realRuta;
        }

        return false;
    }

    /**
     * Enrutamiento simple para casos donde no se use el modelo
     */
    private function enrutamientoSimple($accion)
    {
        // Mapa de acciones a rutas relativas (desde la raíz del proyecto)
        $mapaRutas = [
            'fundaciones'        => 'Fundaciones.php',
            'redes'              => 'Redes_de_apoyo.php',
            'registro'           => 'views/modules/login/registro.php',
            'login'              => 'views/modules/login/login.php',
            'registrar_fundacion' => 'views/modules/fundaciones/RegistrarFundacion.php',
        ];

        if (isset($mapaRutas[$accion])) {
            $rutaRelativa = $mapaRutas[$accion];
        } else {
            $rutaRelativa = 'inicio.php'; // Acción por defecto
        }

        $rutaCompleta = $this->construirRutaSegura($rutaRelativa);
        if ($rutaCompleta && file_exists($rutaCompleta)) {
            include_once $rutaCompleta;
        } else {
            $this->mostrarError("No se encontró la vista para la acción '$accion'.");
        }
    }

    /**
     * Muestra un mensaje de error al usuario (podrías personalizarlo)
     */
    private function mostrarError($mensaje)
    {
        // En un entorno real podrías cargar una vista de error
        echo "<div style='color: red; font-weight: bold;'>Error: $mensaje</div>";
    }
}