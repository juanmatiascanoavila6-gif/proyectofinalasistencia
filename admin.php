<?php
// admin.php - Panel del docente
require_once 'config.php';

// Verificar que sea docente
if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$conn = getConnection();

// Obtener estadísticas
$total_estudiantes = $conn->query("SELECT COUNT(*) as total FROM estudiantes WHERE estado = 'activo'")->fetch_assoc()['total'];
$asistencias_hoy = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE fecha = CURDATE() AND estado = 'A'")->fetch_assoc()['total'];
$faltas_hoy = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE fecha = CURDATE() AND estado = 'F'")->fetch_assoc()['total'];
$retrasos_hoy = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE fecha = CURDATE() AND estado = 'R'")->fetch_assoc()['total'];

// Obtener lista de estudiantes
$estudiantes = $conn->query("SELECT * FROM estudiantes WHERE estado = 'activo' ORDER BY apellidos, nombres");

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Docente - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="admin.php">
                <i class="bi bi-mortarboard-fill me-2"></i>Campo Rosso - Docente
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
        <!-- Estadísticas del día -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-people-fill text-primary fs-1"></i>
                    <div class="stats-number"><?= $total_estudiantes ?></div>
                    <div class="text-muted">Estudiantes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-check-circle-fill text-success fs-1"></i>
                    <div class="stats-number"><?= $asistencias_hoy ?></div>
                    <div class="text-muted">Asistencias Hoy</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-x-circle-fill text-danger fs-1"></i>
                    <div class="stats-number"><?= $faltas_hoy ?></div>
                    <div class="text-muted">Faltas Hoy</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-clock-fill text-warning fs-1"></i>
                    <div class="stats-number"><?= $retrasos_hoy ?></div>
                    <div class="text-muted">Retrasos Hoy</div>
                </div>
            </div>
        </div>

        <!-- Acciones rápidas -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="modern-card">
                    <h5><i class="bi bi-lightning-fill text-warning me-2"></i>Acciones Rápidas</h5>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="agregar_estudiante.php" class="btn btn-gradient-primary">
                            <i class="bi bi-person-plus"></i> Agregar Estudiante
                        </a>
                        <a href="registrar_asistencia.php" class="btn btn-gradient-success">
                            <i class="bi bi-qr-code-scan"></i> Escanear QR
                        </a>
                        <a href="reportes.php" class="btn btn-gradient-warning">
                            <i class="bi bi-graph-up"></i> Ver Reportes
                        </a>
                        <button class="btn btn-gradient-danger" onclick="marcarFaltasDelDia()">
                            <i class="bi bi-x-circle"></i> Marcar Faltas del Día
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de estudiantes -->
        <div class="modern-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5><i class="bi bi-people-fill me-2"></i>Lista de Estudiantes</h5>
                <span class="badge bg-primary"><?= $total_estudiantes ?> estudiantes</span>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nombre Completo</th>
                            <th>RUDE</th>
                            <th>Carnet</th>
                            <th>Usuario</th>
                            <th>QR</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($estudiantes->num_rows > 0): ?>
                            <?php while($estudiante = $estudiantes->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <img src="fotos/<?= $estudiante['foto'] ?>" alt="Foto" 
                                             class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                    </td>
                                    <td>
                                        <strong><?= $estudiante['nombres'] . ' ' . $estudiante['apellidos'] ?></strong>
                                    </td>
                                    <td><?= $estudiante['rude'] ?></td>
                                    <td><?= $estudiante['carnet'] ?></td>
                                    <td><code><?= $estudiante['usuario'] ?></code></td>
                                    <td>
                                        <a href="generar_qr.php?id=<?= $estudiante['id'] ?>" 
                                           class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="bi bi-qr-code"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="agregar_estudiante.php?edit=<?= $estudiante['id'] ?>" 
                                               class="btn btn-outline-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button class="btn btn-outline-success" 
                                                    onclick="marcarAsistencia(<?= $estudiante['id'] ?>, 'A')"
                                                    title="Presente">
                                                <i class="bi bi-check"></i>
                                            </button>
                                            <button class="btn btn-outline-info" 
                                                    onclick="marcarAsistencia(<?= $estudiante['id'] ?>, 'R')"
                                                    title="Retraso">
                                                <i class="bi bi-hourglass-split"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" 
                                                    onclick="marcarAsistencia(<?= $estudiante['id'] ?>, 'F')"
                                                    title="Falta">
                                                <i class="bi bi-x"></i>
                                            </button>
                                            <button class="btn btn-outline-secondary" 
                                                    onclick="eliminarEstudiante(<?= $estudiante['id'] ?>)"
                                                    title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No hay estudiantes registrados
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Marcar asistencia individual
        function marcarAsistencia(estudianteId, estado) {
            const estados = {
                'A': 'Asistencia',
                'F': 'Falta',
                'R': 'Retraso',
                'L': 'Licencia'
            };

            Swal.fire({
                title: `¿Marcar ${estados[estado]}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, marcar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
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
                            Swal.fire('¡Éxito!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Eliminar estudiante
        function eliminarEstudiante(estudianteId) {
            Swal.fire({
                title: '¿Eliminar estudiante?',
                text: 'Esta acción no se puede deshacer',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                confirmButtonColor: '#dc3545',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('procesar.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `accion=eliminar_estudiante&id=${estudianteId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminado!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Marcar faltas del día
        function marcarFaltasDelDia() {
            Swal.fire({
                title: '¿Marcar faltas del día?',
                text: 'Se marcará falta a todos los estudiantes que no tengan asistencia registrada hoy',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, marcar faltas',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('procesar.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'accion=marcar_faltas_dia'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Completado!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>