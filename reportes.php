<?php
// reportes.php - Reportes y estadísticas
require_once 'config.php';

// Verificar que sea docente
if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$conn = getConnection();

// Manejar peticiones AJAX
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['ajax']) {
        case 'stats_today':
            $fecha = date('Y-m-d');
            $stats = $conn->query("SELECT 
                COUNT(CASE WHEN estado = 'A' THEN 1 END) as asistencias,
                COUNT(CASE WHEN estado = 'F' THEN 1 END) as faltas,
                COUNT(CASE WHEN estado = 'R' THEN 1 END) as retrasos,
                COUNT(CASE WHEN estado = 'L' THEN 1 END) as licencias
                FROM asistencias WHERE fecha = '$fecha'")->fetch_assoc();
            echo json_encode($stats);
            exit;
            
        case 'reporte_fecha':
            $fecha = cleanInput($_GET['fecha']);
            if (empty($fecha)) {
                echo json_encode(['error' => 'Fecha requerida']);
                exit;
            }
            
            $query = "SELECT e.nombres, e.apellidos, e.foto, a.hora, a.estado, a.observaciones
                      FROM estudiantes e
                      LEFT JOIN asistencias a ON e.id = a.estudiante_id AND a.fecha = ?
                      WHERE e.estado = 'activo'
                      ORDER BY e.apellidos, e.nombres";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $fecha);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            
            echo json_encode($data);
            exit;
        
        case 'sin_asistencia_hoy':
            $fecha = date('Y-m-d');
            $query = "SELECT e.id, e.nombres, e.apellidos, e.foto, e.rude, e.carnet
                      FROM estudiantes e
                      WHERE e.estado = 'activo'
                      AND e.id NOT IN (
                          SELECT DISTINCT estudiante_id 
                          FROM asistencias 
                          WHERE fecha = ?
                      )
                      ORDER BY e.apellidos, e.nombres";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $fecha);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            
            echo json_encode($data);
            exit;
        
        case 'estadisticas_semanales':
            $fecha_hoy = date('Y-m-d');
            $fecha_hace_7_dias = date('Y-m-d', strtotime('-7 days'));
            
            $query = "SELECT DATE(fecha) as fecha, 
                             COUNT(CASE WHEN estado = 'A' THEN 1 END) as asistencias,
                             COUNT(CASE WHEN estado = 'F' THEN 1 END) as faltas,
                             COUNT(CASE WHEN estado = 'R' THEN 1 END) as retrasos,
                             COUNT(CASE WHEN estado = 'L' THEN 1 END) as licencias,
                             COUNT(*) as total
                      FROM asistencias
                      WHERE fecha BETWEEN ? AND ?
                      GROUP BY DATE(fecha)
                      ORDER BY fecha DESC";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ss", $fecha_hace_7_dias, $fecha_hoy);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            
            echo json_encode($data);
            exit;
    }
}

// Obtener estadísticas generales
$total_estudiantes = $conn->query("SELECT COUNT(*) as total FROM estudiantes WHERE estado = 'activo'")->fetch_assoc()['total'];

// Estadísticas de hoy
$fecha_hoy = date('Y-m-d');
$stats_hoy = $conn->query("SELECT 
    COUNT(CASE WHEN estado = 'A' THEN 1 END) as asistencias,
    COUNT(CASE WHEN estado = 'F' THEN 1 END) as faltas,
    COUNT(CASE WHEN estado = 'R' THEN 1 END) as retrasos,
    COUNT(CASE WHEN estado = 'L' THEN 1 END) as licencias,
    COUNT(*) as total_registros
    FROM asistencias WHERE fecha = '$fecha_hoy'")->fetch_assoc();

// Porcentaje de asistencia general
$total_asistencias_general = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE estado = 'A'")->fetch_assoc()['total'];
$total_registros_general = $conn->query("SELECT COUNT(*) as total FROM asistencias")->fetch_assoc()['total'];
$porcentaje_general = $total_registros_general > 0 ? round(($total_asistencias_general / $total_registros_general) * 100, 1) : 0;

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="admin.php">
                <i class="bi bi-arrow-left me-2"></i>Volver al Panel
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-link">Bienvenido, <?= $_SESSION['user_name'] ?></span>
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Salir
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Header -->
        <div class="text-center mb-4">
            <i class="bi bi-graph-up fs-1 text-primary"></i>
            <h2>Reportes y Estadísticas</h2>
            <p class="text-muted"><?= COURSE_NAME ?> - Campo Rosso</p>
        </div>

        <!-- Estadísticas generales -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-people-fill text-primary fs-2"></i>
                    <div class="stats-number"><?= $total_estudiantes ?></div>
                    <div class="text-muted">Total Estudiantes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-calendar-check text-success fs-2"></i>
                    <div class="stats-number"><?= $stats_hoy['asistencias'] ?></div>
                    <div class="text-muted">Asistencias Hoy</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-x-circle text-danger fs-2"></i>
                    <div class="stats-number"><?= $stats_hoy['faltas'] ?></div>
                    <div class="text-muted">Faltas Hoy</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-percent text-info fs-2"></i>
                    <div class="stats-number"><?= $porcentaje_general ?>%</div>
                    <div class="text-muted">Asistencia General</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Reporte por fecha -->
            <div class="col-md-6">
                <div class="modern-card">
                    <h5><i class="bi bi-calendar-date me-2"></i>Reporte por Fecha</h5>
                    <div class="mb-3">
                        <label for="fecha-reporte" class="form-label">Seleccionar fecha</label>
                        <input type="date" class="form-control" id="fecha-reporte" value="<?= date('Y-m-d') ?>">
                    </div>
                    <button class="btn btn-gradient-primary w-100" onclick="generarReporteFecha()">
                        <i class="bi bi-search"></i> Generar Reporte
                    </button>
                </div>

                <!-- Resumen de la fecha seleccionada -->
                <div class="modern-card mt-3" id="resumen-fecha" style="display: none;">
                    <h6><i class="bi bi-bar-chart me-2"></i>Resumen del día</h6>
                    <div id="estadisticas-fecha"></div>
                </div>
            </div>

            <!-- Acciones rápidas -->
            <div class="col-md-6">
                <div class="modern-card">
                    <h5><i class="bi bi-lightning-fill me-2"></i>Acciones Rápidas</h5>
                    
                    <div class="d-grid gap-2">
                        <button class="btn btn-gradient-success" onclick="exportarReporteHoy()">
                            <i class="bi bi-file-excel"></i> Exportar Reporte de Hoy
                        </button>
                        
                        <button class="btn btn-gradient-warning" onclick="verEstudiantesSinAsistencia()">
                            <i class="bi bi-exclamation-triangle"></i> Estudiantes sin Asistencia Hoy
                        </button>
                        
                        <button class="btn btn-gradient-info" onclick="mostrarEstadisticasSemanales()">
                            <i class="bi bi-calendar-week"></i> Estadísticas de la Semana
                        </button>
                        
                        <a href="admin.php" class="btn btn-outline-primary">
                            <i class="bi bi-house"></i> Volver al Panel Principal
                        </a>
                    </div>
                </div>

                <!-- Información adicional -->
                <div class="modern-card mt-3">
                    <h6><i class="bi bi-info-circle me-2"></i>Información</h6>
                    <p class="mb-2"><strong>Fecha actual:</strong> <?= formatDate(date('Y-m-d')) ?></p>
                    <p class="mb-2"><strong>Hora actual:</strong> <span id="hora-actual"><?= formatTime(date('H:i:s')) ?></span></p>
                    <p class="mb-0"><strong>Docente:</strong> <?= $_SESSION['user_name'] ?></p>
                </div>
            </div>
        </div>

        <!-- Tabla de reporte -->
        <div class="modern-card mt-4" id="tabla-reporte" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5><i class="bi bi-table me-2"></i>Reporte de Asistencias</h5>
                <button class="btn btn-sm btn-outline-primary" onclick="imprimirReporte()">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-custom" id="tabla-asistencias">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Estudiante</th>
                            <th>Hora</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-asistencias">
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabla de estudiantes sin asistencia -->
        <div class="modern-card mt-4" id="tabla-sin-asistencia" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5><i class="bi bi-exclamation-circle me-2"></i>Estudiantes sin Asistencia Hoy 
                    <span class="badge bg-warning" id="badge-sin-asistencia">0</span>
                </h5>
                <button class="btn btn-sm btn-outline-primary" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Actualizar
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Estudiante</th>
                            <th>RUDE</th>
                            <th>Carnet</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-sin-asistencia">
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Actualizar hora cada segundo
        setInterval(() => {
            const ahora = new Date();
            document.getElementById('hora-actual').textContent = ahora.toLocaleTimeString('es-BO');
        }, 1000);

        // Generar reporte por fecha
        function generarReporteFecha() {
            const fecha = document.getElementById('fecha-reporte').value;
            
            if (!fecha) {
                Swal.fire('Atención', 'Selecciona una fecha', 'warning');
                return;
            }

            Swal.fire({
                title: 'Generando reporte...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch(`reportes.php?ajax=reporte_fecha&fecha=${fecha}`)
                .then(response => response.json())
                .then(data => {
                    Swal.close();
                    
                    if (data.error) {
                        Swal.fire('Error', data.error, 'error');
                        return;
                    }

                    mostrarReporte(data, fecha);
                    generarResumen(data);
                })
                .catch(error => {
                    Swal.close();
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al generar el reporte', 'error');
                });
        }

        // Mostrar reporte en tabla
        function mostrarReporte(data, fecha) {
            const tbody = document.getElementById('tbody-asistencias');
            tbody.innerHTML = '';

            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay datos para esta fecha</td></tr>';
            } else {
                data.forEach(estudiante => {
                    const hora = estudiante.hora || '-';
                    const observaciones = estudiante.observaciones || '-';
                    
                    let badgeClass = 'bg-secondary';
                    let estadoTexto = 'Sin registro';
                    
                    switch(estudiante.estado) {
                        case 'A':
                            badgeClass = 'bg-success';
                            estadoTexto = 'Asistencia';
                            break;
                        case 'F':
                            badgeClass = 'bg-danger';
                            estadoTexto = 'Falta';
                            break;
                        case 'R':
                            badgeClass = 'bg-warning';
                            estadoTexto = 'Retraso';
                            break;
                        case 'L':
                            badgeClass = 'bg-info';
                            estadoTexto = 'Licencia';
                            break;
                    }

                    tbody.innerHTML += `
                        <tr>
                            <td>
                                <img src="fotos/${estudiante.foto}" alt="Foto" 
                                     class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                            </td>
                            <td>${estudiante.nombres} ${estudiante.apellidos}</td>
                            <td>${hora}</td>
                            <td>
                                <span class="badge ${badgeClass}">${estadoTexto}</span>
                            </td>
                            <td>${observaciones}</td>
                        </tr>
                    `;
                });
            }

            document.getElementById('tabla-reporte').style.display = 'block';
        }

        // Generar resumen estadístico
        function generarResumen(data) {
            let asistencias = 0, faltas = 0, retrasos = 0, licencias = 0, sinRegistro = 0;

            data.forEach(estudiante => {
                switch(estudiante.estado) {
                    case 'A': asistencias++; break;
                    case 'F': faltas++; break;
                    case 'R': retrasos++; break;
                    case 'L': licencias++; break;
                    default: sinRegistro++; break;
                }
            });

            const total = data.length;
            const porcentaje = total > 0 ? Math.round((asistencias / total) * 100) : 0;

            document.getElementById('estadisticas-fecha').innerHTML = `
                <div class="row text-center">
                    <div class="col-3">
                        <div class="text-success fw-bold fs-4">${asistencias}</div>
                        <div>Asistencias</div>
                    </div>
                    <div class="col-3">
                        <div class="text-danger fw-bold fs-4">${faltas}</div>
                        <div>Faltas</div>
                    </div>
                    <div class="col-3">
                        <div class="text-warning fw-bold fs-4">${retrasos}</div>
                        <div>Retrasos</div>
                    </div>
                    <div class="col-3">
                        <div class="text-info fw-bold fs-4">${licencias}</div>
                        <div>Licencias</div>
                    </div>
                </div>
                <div class="mt-2 text-center">
                    <span class="fw-bold">Asistencia del día: ${porcentaje}%</span>
                </div>
            `;
            
            document.getElementById('resumen-fecha').style.display = 'block';
        }
        
        // Exportar reporte de hoy
        function exportarReporteHoy() {
            const fecha = new Date().toISOString().split('T')[0];
            window.location.href = `exportar_excel.php?fecha=${fecha}`;
        }

        // Ver estudiantes sin asistencia
        function verEstudiantesSinAsistencia() {
            Swal.fire({
                title: 'Cargando...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('reportes.php?ajax=sin_asistencia_hoy')
                .then(response => response.json())
                .then(data => {
                    Swal.close();
                    mostrarEstudiantesSinAsistencia(data);
                })
                .catch(error => {
                    Swal.close();
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al cargar los datos', 'error');
                });
        }

        // Mostrar tabla de estudiantes sin asistencia
        function mostrarEstudiantesSinAsistencia(estudiantes) {
            const tbody = document.getElementById('tbody-sin-asistencia');
            tbody.innerHTML = '';

            if (estudiantes.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-success py-4"><strong>¡Todos los estudiantes tienen asistencia registrada hoy!</strong></td></tr>';
            } else {
                estudiantes.forEach(estudiante => {
                    tbody.innerHTML += `
                        <tr>
                            <td>
                                <img src="fotos/${estudiante.foto}" alt="Foto" 
                                     class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                            </td>
                            <td><strong>${estudiante.nombres} ${estudiante.apellidos}</strong></td>
                            <td>${estudiante.rude}</td>
                            <td>${estudiante.carnet}</td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-success" onclick="marcarAsistenciaRapido(${estudiante.id}, 'A')" title="Presente">
                                        <i class="bi bi-check"></i>
                                    </button>
                                    <button class="btn btn-outline-info" onclick="marcarAsistenciaRapido(${estudiante.id}, 'R')" title="Retraso">
                                        <i class="bi bi-hourglass-split"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="marcarAsistenciaRapido(${estudiante.id}, 'F')" title="Falta">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }

            document.getElementById('badge-sin-asistencia').textContent = estudiantes.length;
            document.getElementById('tabla-sin-asistencia').style.display = 'block';
        }

        // Marcar asistencia rápida desde la tabla
        function marcarAsistenciaRapido(estudianteId, estado) {
            const estados = {
                'A': 'Asistencia',
                'F': 'Falta',
                'R': 'Retraso'
            };

            fetch('procesar.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `accion=marcar_asistencia&estudiante_id=${estudianteId}&estado=${estado}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: '¡Éxito!',
                        text: data.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        verEstudiantesSinAsistencia();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }

        // Mostrar estadísticas semanales
        function mostrarEstadisticasSemanales() {
            Swal.fire({
                title: 'Estadísticas de la Semana',
                html: `
                    <p>Esta función está en construcción.</p>
                    <p class="text-muted" style="font-size: 12px;">Pronto podrás ver estadísticas semanales completas</p>
                `,
                icon: 'info',
                confirmButtonText: 'Entendido'
            });
        }

        // Imprimir reporte
        function imprimirReporte() {
            const printContent = document.getElementById('tabla-reporte').innerHTML;
            const ventana = window.open('', '', 'width=900,height=700');
            ventana.document.write('<html><head><title>Reporte</title></head><body>');
            ventana.document.write(printContent);
            ventana.document.write('</body></html>');
            ventana.document.close();
            ventana.print();
        }
    </script>
</body>
</html>