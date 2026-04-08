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
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=No se especificó el funcionario a editar");
    exit();
}

// Verificar permisos: solo icbf y fundacion pueden editar
if (!in_array($_SESSION['usuario_tipo'], ['icbf', 'fundacion'])) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=No tiene permisos para editar funcionarios");
    exit();
}

include("../../../header.php");
require_once("../../../config/conexion.php");

$id_funcionario      = (int) $_GET['id'];
$id_fundacion_sesion = (int) ($_SESSION['id_fundacion'] ?? 0);
$usuario_tipo        = $_SESSION['usuario_tipo'] ?? '';

// URL de regreso según tipo de usuario
$back_url  = BASE_URL . "views/modules/ICBF/panel_icbf.php";
$back_text = "Volver al Panel ICBF";
if ($usuario_tipo == 'fundacion') {
    $back_url  = BASE_URL . "views/modules/fundaciones/panel_fundacion.php";
    $back_text = "Volver al Panel de Fundación";
}

// Obtener datos del funcionario
$sql  = "SELECT * FROM funcionarios WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_funcionario);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=Funcionario no encontrado");
    exit();
}

$func = $resultado->fetch_assoc();

// Si es fundacion, verificar que el funcionario pertenezca a su fundación
if ($usuario_tipo == 'fundacion' && $func['id_fundacion'] != $id_fundacion_sesion) {
    header("Location: " . BASE_URL . "views/modules/fundaciones/F_R_F_Fundacion.php?error=1&mensaje=No tiene permisos para editar este funcionario");
    exit();
}

// Obtener fundaciones para el select
$sql_fundaciones    = "SELECT id, nombre, nit FROM fundaciones ORDER BY nombre ASC";
$resultado_fundaciones = $conexion->query($sql_fundaciones);

// Mensaje de éxito o error tras guardar
$mensaje      = '';
$tipo_mensaje = '';
if (isset($_GET['exito'])) {
    $mensaje      = 'Funcionario actualizado correctamente.';
    $tipo_mensaje = 'success';
} elseif (isset($_GET['error_guardar'])) {
    $mensaje      = 'Ocurrió un error al actualizar. Intente de nuevo.';
    $tipo_mensaje = 'danger';
}
?>

<body>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-10 mx-auto">

                <!-- ENCABEZADO -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                        <a href="<?php echo $back_url; ?>" class="btn btn-outline-success me-3">
                            <i class="bi bi-arrow-left me-2"></i><?php echo $back_text; ?>
                        </a>
                        <h2 class="fw-bold text-dark mb-0">EDITAR FUNCIONARIO</h2>
                    </div>
                    <span class="badge bg-light text-dark px-3 py-2 border">
                        <?php echo date('d/m/Y'); ?>
                    </span>
                </div>

                <!-- ALERTA DE RESULTADO -->
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show mb-4" role="alert">
                        <i class="bi bi-<?php echo $tipo_mensaje == 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <?php echo htmlspecialchars($mensaje); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- FORMULARIO -->
                <form method="POST" action="guardar_edicion_funcionario.php">
                    <input type="hidden" name="id" value="<?php echo $func['id']; ?>">

                    <!-- INFORMACIÓN PERSONAL -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-primary fw-bold mb-0">INFORMACIÓN PERSONAL</h5>
                        </div>
                        <div class="card-body">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="nombre" class="form-control" required
                                        value="<?php echo htmlspecialchars($func['nombre']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Apellidos</label>
                                    <input type="text" name="apellidos" class="form-control" required
                                        value="<?php echo htmlspecialchars($func['apellidos']); ?>">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label>Tipo Documento</label>
                                    <select name="tipo_documento" class="form-select">
                                        <option value="">Seleccione</option>
                                        <?php
                                        $tipos_doc = ['TI', 'REGISTRO CIVIL', 'CÉDULA', 'PASAPORTE', 'VISA'];
                                        foreach ($tipos_doc as $tipo):
                                        ?>
                                            <option <?php echo ($func['tipo_documento'] == $tipo) ? 'selected' : ''; ?>>
                                                <?php echo $tipo; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label>Número Documento</label>
                                    <input type="text" name="documento" class="form-control"
                                        value="<?php echo htmlspecialchars($func['documento'] ?? ''); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label>Fecha Nacimiento</label>
                                    <input type="date" name="fecha_nacimiento" class="form-control"
                                        value="<?php echo htmlspecialchars($func['fecha_nacimiento'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label>Dirección</label>
                                <input type="text" name="direccion" class="form-control"
                                    value="<?php echo htmlspecialchars($func['direccion'] ?? ''); ?>">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Celular</label>
                                    <input type="tel" name="celular" class="form-control"
                                        value="<?php echo htmlspecialchars($func['celular'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label>Correo</label>
                                    <input type="email" name="correo" class="form-control"
                                        value="<?php echo htmlspecialchars($func['correo'] ?? ''); ?>">
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- ESCOLARIDAD -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-success fw-bold mb-0">ESCOLARIDAD</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Nivel Educativo</label>
                                    <select name="nivel_escolar" class="form-select">
                                        <?php
                                        $niveles = ['Bachillerato', 'Técnico', 'Tecnólogo', 'Universitario', 'Postgrado'];
                                        foreach ($niveles as $nivel):
                                        ?>
                                            <option <?php echo ($func['nivel_escolar'] == $nivel) ? 'selected' : ''; ?>>
                                                <?php echo $nivel; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label>Institución</label>
                                    <input type="text" name="institucion" class="form-control"
                                        value="<?php echo htmlspecialchars($func['institucion'] ?? ''); ?>">
                                </div>
                                <div class="col-md-12">
                                    <label>Título Obtenido</label>
                                    <input type="text" name="titulo_obtenido" class="form-control"
                                        value="<?php echo htmlspecialchars($func['titulo_obtenido'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ÚLTIMO LUGAR DE TRABAJO -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-warning fw-bold mb-0">ÚLTIMO LUGAR DE TRABAJO</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Empresa</label>
                                    <input type="text" name="empresa" class="form-control"
                                        value="<?php echo htmlspecialchars($func['empresa'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label>Cargo</label>
                                    <input type="text" name="cargo" class="form-control"
                                        value="<?php echo htmlspecialchars($func['cargo'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label>Fecha Inicio</label>
                                    <input type="date" name="fecha_inicio" class="form-control"
                                        value="<?php echo htmlspecialchars($func['fecha_inicio'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label>Fecha Fin</label>
                                    <input type="date" name="fecha_fin" class="form-control"
                                        value="<?php echo htmlspecialchars($func['fecha_fin'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DATOS DE UBICACIÓN Y PERSONALES -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-info fw-bold mb-0">DATOS DE UBICACIÓN Y PERSONALES</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">

                                <div class="col-md-4">
                                    <label>Nacionalidad</label>
                                    <select name="nacionalidad" id="nacionalidad" class="form-select" required>
                                        <option value="" disabled>Seleccione nacionalidad</option>
                                        <?php
                                        $nacionalidades = ['Colombiana','Venezolana','Peruana','Ecuatoriana','Argentina','Chilena','Brasileña','Mexicana','Española','Estadounidense','Otra'];
                                        foreach ($nacionalidades as $nac):
                                        ?>
                                            <option value="<?php echo $nac; ?>"
                                                <?php echo ($func['nacionalidad'] == $nac) ? 'selected' : ''; ?>>
                                                <?php echo $nac; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label>Género</label>
                                    <select name="genero" class="form-select" required>
                                        <option value="">Seleccione</option>
                                        <option value="M" <?php echo ($func['genero'] == 'M') ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="F" <?php echo ($func['genero'] == 'F') ? 'selected' : ''; ?>>Femenino</option>
                                        <option value="O" <?php echo ($func['genero'] == 'O') ? 'selected' : ''; ?>>Otro</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label>País</label>
                                    <select name="pais" id="pais" class="form-select" required>
                                        <option value="">Seleccione un país</option>
                                        <?php
                                        $paises = ['Colombia','Venezuela','Ecuador','Perú','Chile','Otros'];
                                        foreach ($paises as $p):
                                        ?>
                                            <option value="<?php echo $p; ?>"
                                                <?php echo ($func['pais'] == $p) ? 'selected' : ''; ?>>
                                                <?php echo $p; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label>Departamento</label>
                                    <!-- Hidden como respaldo: siempre se envía aunque el select esté disabled -->
                                    <input type="hidden" name="departamento" id="departamento_hidden"
                                        value="<?php echo htmlspecialchars($func['departamento'] ?? ''); ?>">
                                    <select id="departamento" class="form-select">
                                        <option value="">Seleccione un departamento</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label>Ciudad</label>
                                    <!-- Hidden como respaldo: siempre se envía aunque el select esté disabled -->
                                    <input type="hidden" name="ciudad" id="ciudad_hidden"
                                        value="<?php echo htmlspecialchars($func['ciudad'] ?? ''); ?>">
                                    <select id="ciudad" class="form-select">
                                        <option value="">Seleccione una ciudad</option>
                                    </select>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- FUNDACIÓN -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-success fw-bold mb-0">FUNDACIÓN</h5>
                        </div>
                        <div class="card-body">
                            <label class="form-label">Seleccione la Fundación</label>
                            <select name="id_fundacion" class="form-select" required
                                <?php echo ($usuario_tipo == 'fundacion') ? 'disabled' : ''; ?>>
                                <option value="">Seleccione una fundación</option>
                                <?php
                                if ($resultado_fundaciones && $resultado_fundaciones->num_rows > 0) {
                                    while ($fundacion = $resultado_fundaciones->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $fundacion['id']; ?>"
                                        <?php echo ($fundacion['id'] == $func['id_fundacion']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($fundacion['nombre']) . ' (NIT: ' . htmlspecialchars($fundacion['nit']) . ')'; ?>
                                    </option>
                                <?php
                                    endwhile;
                                }
                                ?>
                            </select>
                            <?php if ($usuario_tipo == 'fundacion'): ?>
                                <input type="hidden" name="id_fundacion" value="<?php echo $func['id_fundacion']; ?>">
                                <small class="text-muted">La fundación no puede cambiarse desde este perfil.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- BOTONES -->
                    <div class="d-flex justify-content-end gap-2 mb-5">
                        <a href="<?php echo $back_url; ?>" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-warning text-white">
                            <i class="bi bi-pencil-square me-1"></i> Guardar Cambios
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

</body>

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<script>
    const colombiaData = {
        "Amazonas": ["Leticia", "Puerto Asís", "Puerto Nariño", "Mirití-Paraná"],
        "Antioquia": ["Medellín", "Bello", "Envigado", "Itagüí", "Rionegro", "Sabaneta", "Turbo", "Caucasia", "Apartadó"],
        "Arauca": ["Arauca", "Saravena", "Tame", "Fortul", "Cravo Norte"],
        "Atlántico": ["Barranquilla", "Soledad", "Malambo", "Baranoa", "Galapa", "Palmar de Varela"],
        "Bolívar": ["Cartagena", "Mompós", "Magangué", "Turbaco", "Zambrano", "Tiquisio"],
        "Boyacá": ["Tunja", "Duitama", "Sogamoso", "Villanueva", "Chiquinquirá", "Paipa", "Moniquirá"],
        "Caldas": ["Manizales", "Villamaría", "La Dorada", "Salamina"],
        "Caquetá": ["Florencia", "San Vicente del Caguán", "Solano", "San José del Fragua"],
        "Casanare": ["Yopal", "Aguazul", "Tauramena", "Villanueva", "Hato Corozal"],
        "Cauca": ["Popayán", "Santander de Quilichao", "Piendamó", "Buenos Aires"],
        "Cesar": ["Valledupar", "Aguachica", "Gamarra", "La Paz", "Becerril"],
        "Chocó": ["Quibdó", "Istmina", "Bojayá", "Riosucio", "Lloró"],
        "Córdoba": ["Montería", "Cereté", "Tierralta", "Los Córdobas", "Moñitos"],
        "Cundinamarca": ["Bogotá", "Zipaquirá", "Chía", "Cajicá", "Soacha", "Facatativá", "Girardot"],
        "Guainía": ["Inírida", "Mapiripana", "San Fernando de Guainía"],
        "Guaviare": ["San José del Guaviare", "Calamar", "El Retorno"],
        "Huila": ["Neiva", "Pitalito", "Garzón", "Páez", "Santa María"],
        "La Guajira": ["Riohacha", "Maicao", "Uribia", "San Juan del Cesar", "Albania"],
        "Magdalena": ["Santa Marta", "Ciénaga", "Fundación", "Plato", "Mompós"],
        "Meta": ["Villavicencio", "Granada", "Acacías", "Puerto López", "Puerto Carreño"],
        "Nariño": ["Pasto", "Ipiales", "Tumaco"],
        "Norte de Santander": ["Cúcuta", "Los Patios", "Ocaña", "Villa del Rosario", "Pamplona"],
        "Putumayo": ["Mocoa", "Sibundoy", "San Miguel", "Orito", "Colón"],
        "Quindío": ["Armenia", "Montenegro", "Salento", "Circasia"],
        "Risaralda": ["Pereira", "Dosquebradas", "Santa Rosa de Cabal", "La Virginia", "Marsella"],
        "San Andrés y Providencia": ["San Andrés", "Providencia", "Santa Catalina"],
        "Santander": ["Bucaramanga", "Floridablanca", "Girón", "Barbosa", "Villanueva"],
        "Sucre": ["Sincelejo", "Corozal", "San Onofre", "Los Palmitos", "Buenavista"],
        "Tolima": ["Ibagué", "Honda", "Mariquita", "Alpujarra"],
        "Valle del Cauca": ["Cali", "Buenaventura", "Palmira", "Tuluá", "Buga"],
        "Vaupés": ["Mitú", "Yavaraté", "Taraira", "Carurú"],
        "Vichada": ["Puerto Carreño", "La Primavera", "Santa Rosalía", "Cumaribo"]
    };

    const depGuardado    = "<?php echo addslashes($func['departamento'] ?? ''); ?>";
    const ciudadGuardada = "<?php echo addslashes($func['ciudad'] ?? ''); ?>";

    function llenarDepartamentos(preseleccionar) {
        const selectDep = document.getElementById('departamento');
        const hiddenDep = document.getElementById('departamento_hidden');
        const pais      = document.getElementById('pais').value;
        selectDep.innerHTML = '<option value="">Seleccione un departamento</option>';

        if (pais === 'Colombia') {
            selectDep.disabled = false;
            for (let dep in colombiaData) {
                const opt = document.createElement('option');
                opt.value = dep;
                opt.textContent = dep;
                if (preseleccionar && dep === preseleccionar) opt.selected = true;
                selectDep.appendChild(opt);
            }
            // Sincronizar hidden con el valor seleccionado
            hiddenDep.value = selectDep.value;
        } else {
            selectDep.disabled = true;
            hiddenDep.value = '';
            document.getElementById('ciudad').innerHTML = '<option value="">Seleccione una ciudad</option>';
            document.getElementById('ciudad').disabled = true;
            document.getElementById('ciudad_hidden').value = '';
        }
    }

    function llenarCiudades(preseleccionar) {
        const selectCiudad = document.getElementById('ciudad');
        const hiddenCiudad = document.getElementById('ciudad_hidden');
        const dep          = document.getElementById('departamento').value;
        selectCiudad.innerHTML = '<option value="">Seleccione una ciudad</option>';

        if (dep && colombiaData[dep]) {
            selectCiudad.disabled = false;
            colombiaData[dep].forEach(ciudad => {
                const opt = document.createElement('option');
                opt.value = ciudad;
                opt.textContent = ciudad;
                if (preseleccionar && ciudad === preseleccionar) opt.selected = true;
                selectCiudad.appendChild(opt);
            });
            // Sincronizar hidden con el valor seleccionado
            hiddenCiudad.value = selectCiudad.value;
        } else {
            selectCiudad.disabled = true;
            hiddenCiudad.value = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Preseleccionar departamento y ciudad al cargar
        llenarDepartamentos(depGuardado);
        llenarCiudades(ciudadGuardada);

        // Al cambiar país
        document.getElementById('pais').addEventListener('change', function () {
            llenarDepartamentos('');
            document.getElementById('ciudad').innerHTML = '<option value="">Seleccione una ciudad</option>';
            document.getElementById('ciudad').disabled = true;
            document.getElementById('ciudad_hidden').value = '';
        });

        // Al cambiar departamento → actualizar hidden y llenar ciudades
        document.getElementById('departamento').addEventListener('change', function () {
            document.getElementById('departamento_hidden').value = this.value;
            llenarCiudades('');
        });

        // Al cambiar ciudad → actualizar hidden
        document.getElementById('ciudad').addEventListener('change', function () {
            document.getElementById('ciudad_hidden').value = this.value;
        });
    });
</script>

<?php include("../../../footer.php"); ?>