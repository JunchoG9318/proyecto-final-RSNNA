<?php
define("BASE_URL", "http://localhost/RSNNA/");
session_start();

$back_url = BASE_URL . "views/modules/ICBF/panel_icbf.php";
$back_text = "Volver al Panel ICBF";

if (isset($_SESSION['usuario_tipo'])) {
    if ($_SESSION['usuario_tipo'] == 'fundacion') {
        $back_url = BASE_URL . "views/modules/fundaciones/panel_fundacion.php";
        $back_text = "Volver al Panel de Fundación";
    } elseif ($_SESSION['usuario_tipo'] == 'familia') {
        $back_url = BASE_URL . "views/modules/Familias/panel_familia.php";
        $back_text = "Volver al Panel Familiar";
    }
}

include("../../../header.php");
require_once("../../../config/conexion.php");

/* FUNDACION DE LA SESION */
$id_fundacion = (int) ($_SESSION['id_fundacion'] ?? 0);
$usuario_tipo = $_SESSION['usuario_tipo'] ?? '';

// Consulta para obtener todas las fundaciones para el desplegable
$sql_fundaciones = "SELECT id, nombre, nit FROM fundaciones ORDER BY nombre ASC";
$resultado_fundaciones = $conexion->query($sql_fundaciones);

// ── Consulta de funcionarios filtrada por usuario logueado ────────────────────
// Si el usuario es 'icbf' ve TODOS los funcionarios.
// Si es 'fundacion' o 'familia' solo ve los de su propia fundación.
if ($usuario_tipo == 'icbf') {
    $sql_funcionarios = "
        SELECT 
            f.id,
            f.nombre,
            f.apellidos,
            f.tipo_documento,
            f.documento,
            f.fecha_nacimiento,
            f.celular,
            f.correo,
            f.cargo,
            f.empresa,
            f.ciudad,
            f.departamento,
            f.pais,
            f.nivel_escolar,
            f.titulo_obtenido,
            fn.nombre AS nombre_fundacion
        FROM funcionarios f
        LEFT JOIN fundaciones fn ON f.id_fundacion = fn.id
        ORDER BY f.id DESC
    ";
    $resultado_funcionarios = $conexion->query($sql_funcionarios);
} else {
    // Fundación / Familia: solo ve los de su propia fundación usando prepared statement
    $sql_funcionarios = "
        SELECT 
            f.id,
            f.nombre,
            f.apellidos,
            f.tipo_documento,
            f.documento,
            f.fecha_nacimiento,
            f.celular,
            f.correo,
            f.cargo,
            f.empresa,
            f.ciudad,
            f.departamento,
            f.pais,
            f.nivel_escolar,
            f.titulo_obtenido,
            fn.nombre AS nombre_fundacion
        FROM funcionarios f
        LEFT JOIN fundaciones fn ON f.id_fundacion = fn.id
        WHERE f.id_fundacion = ?
        ORDER BY f.id DESC
    ";
    $stmt = $conexion->prepare($sql_funcionarios);
    $stmt->bind_param("i", $id_fundacion);
    $stmt->execute();
    $resultado_funcionarios = $stmt->get_result();
}

$total_funcionarios = ($resultado_funcionarios) ? $resultado_funcionarios->num_rows : 0;
?>

<body>

    <!-- ═══════════════════════════════════════════════════════════
         FORMULARIO DE REGISTRO
    ═══════════════════════════════════════════════════════════ -->
    <form method="POST" action="guardar_funcionario.php">

        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-lg-10 mx-auto">

                    <!-- ENCABEZADO -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="d-flex align-items-center">
                            <a href="<?php echo $back_url; ?>" class="btn btn-outline-success me-3">
                                <i class="bi bi-arrow-left me-2"></i><?php echo $back_text; ?>
                            </a>
                            <h2 class="fw-bold text-dark mb-0">
                                REGISTRO DE INFORMACIÓN PERSONAL
                            </h2>
                        </div>
                        <span class="badge bg-light text-dark px-3 py-2 border">
                            <?php echo date('d/m/Y'); ?>
                        </span>
                    </div>

                    <!-- INFORMACION PERSONAL -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-primary fw-bold">INFORMACIÓN PERSONAL</h5>
                        </div>
                        <div class="card-body">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="nombre" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Apellidos</label>
                                    <input type="text" name="apellidos" class="form-control" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label>Tipo Documento</label>
                                    <select name="tipo_documento" class="form-select">
                                        <option value="">Seleccione</option>
                                        <option>TI</option>
                                        <option>REGISTRO CIVIL</option>
                                        <option>CÉDULA</option>
                                        <option>PASAPORTE</option>
                                        <option>VISA</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label>Número Documento</label>
                                    <input type="text" name="documento" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label>Fecha Nacimiento</label>
                                    <input type="date" name="fecha_nacimiento" class="form-control">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label>Dirección</label>
                                <input type="text" name="direccion" class="form-control">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Celular</label>
                                    <input type="tel" name="celular" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label>Correo</label>
                                    <input type="email" name="correo" class="form-control">
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- ESCOLARIDAD -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-success fw-bold">ESCOLARIDAD</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Nivel Educativo</label>
                                    <select name="nivel_escolar" class="form-select">
                                        <option>Bachillerato</option>
                                        <option>Técnico</option>
                                        <option>Tecnólogo</option>
                                        <option>Universitario</option>
                                        <option>Postgrado</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label>Institución</label>
                                    <input type="text" name="institucion" class="form-control">
                                </div>
                                <div class="col-md-12">
                                    <label>Título Obtenido</label>
                                    <input type="text" name="titulo_obtenido" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- EXPERIENCIA LABORAL -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-warning fw-bold">ÚLTIMO LUGAR DE TRABAJO</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Empresa</label>
                                    <input type="text" name="empresa" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label>Cargo</label>
                                    <input type="text" name="cargo" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label>Fecha Inicio</label>
                                    <input type="date" name="fecha_inicio" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label>Fecha Fin</label>
                                    <input type="date" name="fecha_fin" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DATOS DE UBICACIÓN Y PERSONALES -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-info fw-bold">DATOS DE UBICACIÓN Y PERSONALES</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">

                                <div class="col-md-4">
                                    <label>Nacionalidad</label>
                                    <select name="nacionalidad" id="nacionalidad" class="form-select" required>
                                        <option value="" disabled selected>Seleccione nacionalidad</option>
                                        <option value="Colombiana">Colombiana</option>
                                        <option value="Venezolana">Venezolana</option>
                                        <option value="Peruana">Peruana</option>
                                        <option value="Ecuatoriana">Ecuatoriana</option>
                                        <option value="Argentina">Argentina</option>
                                        <option value="Chilena">Chilena</option>
                                        <option value="Brasileña">Brasileña</option>
                                        <option value="Mexicana">Mexicana</option>
                                        <option value="Española">Española</option>
                                        <option value="Estadounidense">Estadounidense</option>
                                        <option value="Otra">Otra</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label>Género</label>
                                    <select name="genero" class="form-select" required>
                                        <option value="">Seleccione</option>
                                        <option value="M">Masculino</option>
                                        <option value="F">Femenino</option>
                                        <option value="O">Otro</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label>País</label>
                                    <select name="pais" id="pais" class="form-select" required>
                                        <option value="">Seleccione un país</option>
                                        <option value="Colombia" selected>Colombia</option>
                                        <option value="Venezuela">Venezuela</option>
                                        <option value="Ecuador">Ecuador</option>
                                        <option value="Perú">Perú</option>
                                        <option value="Chile">Chile</option>
                                        <option value="Otros">Otros</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label>Departamento</label>
                                    <!-- Hidden como respaldo: siempre se envía aunque el select esté disabled -->
                                    <input type="hidden" name="departamento" id="departamento_hidden" value="">
                                    <select id="departamento" class="form-select">
                                        <option value="">Seleccione un departamento</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label>Ciudad</label>
                                    <!-- Hidden como respaldo: siempre se envía aunque el select esté disabled -->
                                    <input type="hidden" name="ciudad" id="ciudad_hidden" value="">
                                    <select id="ciudad" class="form-select">
                                        <option value="">Seleccione una ciudad</option>
                                    </select>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- FUNDACION -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="text-success fw-bold">FUNDACIÓN</h5>
                        </div>
                        <div class="card-body">
                            <label class="form-label">Seleccione la Fundación</label>
                            <select name="id_fundacion" class="form-select" required>
                                <option value="">Seleccione una fundación</option>
                                <?php
                                if ($resultado_fundaciones && $resultado_fundaciones->num_rows > 0) {
                                    while ($fundacion = $resultado_fundaciones->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $fundacion['id']; ?>"
                                        <?php echo ($fundacion['id'] == $id_fundacion) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($fundacion['nombre']) . ' (NIT: ' . htmlspecialchars($fundacion['nit']) . ')'; ?>
                                    </option>
                                <?php
                                    endwhile;
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <!-- BOTONES -->
                    <div class="d-flex justify-content-end gap-2 mb-5">
                        <button type="reset" class="btn btn-secondary">
                            <i class="bi bi-eraser me-1"></i> Limpiar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-person-plus me-1"></i> Registrar
                        </button>
                    </div>

                </div>
            </div>
        </div>

    </form>
    <!-- FIN FORMULARIO -->


    <!-- ═══════════════════════════════════════════════════════════
         TABLA DE FUNCIONARIOS REGISTRADOS
    ═══════════════════════════════════════════════════════════ -->
    <div class="container-fluid pb-5">
        <div class="row">
            <div class="col-lg-10 mx-auto">

                <div class="card border-0 shadow-sm">

                    <!-- Encabezado -->
                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-people-fill text-primary fs-5"></i>
                            <h5 class="fw-bold mb-0 text-dark">
                                FUNCIONARIOS REGISTRADOS
                                <?php if ($usuario_tipo != 'icbf'): ?>
                                    <small class="text-muted fw-normal" style="font-size:13px;">
                                        — Solo de tu fundación
                                    </small>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <span class="badge bg-primary rounded-pill px-3 py-2">
                            <?php echo $total_funcionarios; ?> registro(s)
                        </span>
                    </div>

                    <!-- Buscador -->
                    <div class="card-body border-bottom py-2 px-3">
                        <div class="input-group" style="max-width: 320px;">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search text-muted"></i>
                            </span>
                            <input type="text" id="buscadorFuncionarios" class="form-control border-start-0"
                                placeholder="Buscar funcionario..." onkeyup="filtrarTabla()">
                        </div>
                    </div>

                    <!-- Tabla -->
                    <div class="card-body p-0">

                        <?php if ($total_funcionarios > 0): ?>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="tablaFuncionarios">

                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3" style="width:50px;">#</th>
                                            <th>Nombre Completo</th>
                                            <th>Documento</th>
                                            <th>Contacto</th>
                                            <th>Cargo / Empresa</th>
                                            <th>Ubicación</th>                                            
                                            <th>Fundación</th>
                                            <th class="text-center pe-3" style="width:110px;">Acciones</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php while ($func = $resultado_funcionarios->fetch_assoc()): ?>
                                            <tr>

                                                <!-- ID -->
                                                <td class="ps-3 text-muted small"><?php echo $func['id']; ?></td>

                                                <!-- Nombre con avatar -->
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                                            style="width:38px;height:38px;background-color:#e8f0fe;">
                                                            <span class="fw-bold text-primary" style="font-size:13px;">
                                                                <?php
                                                                echo strtoupper(mb_substr($func['nombre'], 0, 1)) .
                                                                     strtoupper(mb_substr($func['apellidos'], 0, 1));
                                                                ?>
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold" style="font-size:14px;">
                                                                <?php echo htmlspecialchars($func['nombre'] . ' ' . $func['apellidos']); ?>
                                                            </div>
                                                            <?php if (!empty($func['fecha_nacimiento'])): ?>
                                                                <div class="text-muted" style="font-size:11px;">
                                                                    <i class="bi bi-calendar3 me-1"></i>
                                                                    <?php echo date('d/m/Y', strtotime($func['fecha_nacimiento'])); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>

                                                <!-- Documento -->
                                                <td>
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:11px;">
                                                        <?php echo htmlspecialchars($func['tipo_documento'] ?? ''); ?>
                                                    </span>
                                                    <div style="font-size:13px;"><?php echo htmlspecialchars($func['documento'] ?? ''); ?></div>
                                                </td>

                                                <!-- Contacto -->
                                                <td style="font-size:13px;">
                                                    <?php if (!empty($func['celular'])): ?>
                                                        <div>
                                                            <i class="bi bi-telephone text-muted me-1"></i>
                                                            <?php echo htmlspecialchars($func['celular']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($func['correo'])): ?>
                                                        <div>
                                                            <i class="bi bi-envelope text-muted me-1"></i>
                                                            <a href="mailto:<?php echo htmlspecialchars($func['correo']); ?>"
                                                               class="text-decoration-none text-info" style="font-size:12px;">
                                                                <?php echo htmlspecialchars($func['correo']); ?>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- Cargo / Empresa -->
                                                <td style="font-size:13px;">
                                                    <?php if (!empty($func['cargo'])): ?>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($func['cargo']); ?></div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($func['empresa'])): ?>
                                                        <div class="text-muted" style="font-size:12px;">
                                                            <i class="bi bi-building me-1"></i>
                                                            <?php echo htmlspecialchars($func['empresa']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- Ubicación -->
                                                <td style="font-size:13px;">
                                                    <?php if (!empty($func['ciudad'])): ?>
                                                        <div>
                                                            <i class="bi bi-geo-alt text-muted me-1"></i>
                                                            <?php echo htmlspecialchars($func['ciudad']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($func['departamento'])): ?>
                                                        <div class="text-muted" style="font-size:12px;">
                                                            <?php echo htmlspecialchars($func['departamento']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- Fundación -->
                                                <td>
                                                    <span class="badge bg-success bg-opacity-10 " style="font-size:12px;">
                                                        <i class="bi bi-house-heart me-1"></i>
                                                        <?php echo htmlspecialchars($func['nombre_fundacion'] ?? 'Sin asignar'); ?>
                                                    </span>
                                                </td>

                                                <!-- Acciones -->
                                                <td class="text-center pe-3">
                                                    <div class="d-flex gap-1 justify-content-center">
                                                        <a href="editar_funcionario.php?id=<?php echo $func['id']; ?>"
                                                           class="btn btn-sm btn-outline-primary"
                                                           title="Editar funcionario">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                        <a href="eliminar_funcionario.php?id=<?php echo $func['id']; ?>"
                                                           class="btn btn-sm btn-outline-danger"
                                                           title="Eliminar funcionario"
                                                           onclick="return confirm('¿Está seguro de que desea eliminar a este funcionario? Esta acción no se puede deshacer.')">
                                                            <i class="bi bi-trash3"></i>
                                                        </a>
                                                    </div>
                                                </td>

                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>

                                </table>
                            </div>

                            <!-- Sin resultados en búsqueda -->
                            <div id="sinResultados" class="text-center py-4 text-muted d-none">
                                <i class="bi bi-search fs-2 d-block mb-2"></i>
                                No se encontraron funcionarios con ese criterio de búsqueda.
                            </div>

                        <?php else: ?>

                            <!-- Sin registros en BD -->
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">No hay funcionarios registrados aún.</p>
                                <p class="small">Complete el formulario de arriba para agregar el primero.</p>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>
        </div>
    </div>
    <!-- FIN TABLA FUNCIONARIOS -->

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

    function llenarDepartamentos() {
        const selectDepartamento = document.getElementById('departamento');
        const hiddenDep          = document.getElementById('departamento_hidden');
        const selectPais         = document.getElementById('pais');
        selectDepartamento.innerHTML = '<option value="">Seleccione un departamento</option>';

        if (selectPais.value === 'Colombia') {
            selectDepartamento.disabled = false;
            for (let dep in colombiaData) {
                const option = document.createElement('option');
                option.value = dep;
                option.textContent = dep;
                selectDepartamento.appendChild(option);
            }
        } else {
            selectDepartamento.disabled = true;
            hiddenDep.value = '';
            const selectCiudad = document.getElementById('ciudad');
            selectCiudad.innerHTML = '<option value="">Seleccione una ciudad</option>';
            selectCiudad.disabled = true;
            document.getElementById('ciudad_hidden').value = '';
        }
    }

    function llenarCiudades() {
        const selectCiudad       = document.getElementById('ciudad');
        const hiddenCiudad       = document.getElementById('ciudad_hidden');
        const selectDepartamento = document.getElementById('departamento');
        selectCiudad.innerHTML = '<option value="">Seleccione una ciudad</option>';

        const dep = selectDepartamento.value;
        if (dep && !selectDepartamento.disabled && colombiaData[dep]) {
            selectCiudad.disabled = false;
            colombiaData[dep].forEach(ciudad => {
                const option = document.createElement('option');
                option.value = ciudad;
                option.textContent = ciudad;
                selectCiudad.appendChild(option);
            });
        } else {
            selectCiudad.disabled = true;
            hiddenCiudad.value = '';
        }
    }

    function filtrarTabla() {
        const filtro = document.getElementById('buscadorFuncionarios').value.toLowerCase();
        const tabla = document.getElementById('tablaFuncionarios');
        const sinResultados = document.getElementById('sinResultados');
        if (!tabla) return;

        const filas = tabla.getElementsByTagName('tr');
        let visibles = 0;

        for (let i = 1; i < filas.length; i++) {
            const texto = filas[i].textContent.toLowerCase();
            if (texto.includes(filtro)) {
                filas[i].style.display = '';
                visibles++;
            } else {
                filas[i].style.display = 'none';
            }
        }

        if (sinResultados) {
            sinResultados.classList.toggle('d-none', visibles > 0);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('pais').addEventListener('change', function () {
            llenarDepartamentos();
            document.getElementById('ciudad').innerHTML = '<option value="">Seleccione una ciudad</option>';
            document.getElementById('ciudad').disabled = true;
            document.getElementById('ciudad_hidden').value = '';
        });

        document.getElementById('departamento').addEventListener('change', function () {
            document.getElementById('departamento_hidden').value = this.value;
            llenarCiudades();
        });

        document.getElementById('ciudad').addEventListener('change', function () {
            document.getElementById('ciudad_hidden').value = this.value;
        });

        llenarDepartamentos();
    });
</script>

<?php include("../../../footer.php"); ?>