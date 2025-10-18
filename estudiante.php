<?php
// estudiante.php - Panel del estudiante
require_once 'config.php';

// Verificar que sea estudiante
if (!isLoggedIn() || isAdmin()) {
    redirect('index.php');
}

$conn = getConnection();

// Obtener datos del estudiante
$stmt = $conn->prepare("SELECT * FROM estudiantes WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$estudiante = $stmt->get_result()->fetch_assoc();

// Obtener estadísticas del estudiante
$stmt = $conn->prepare("SELECT 
    COUNT(CASE WHEN estado = 'A' THEN 1 END) as asistencias,
    COUNT(CASE WHEN estado = 'F' THEN 1 END) as faltas,
    COUNT(CASE WHEN estado = 'R' THEN 1 END) as retrasos,
    COUNT(CASE WHEN estado = 'L' THEN 1 END) as licencias,
    COUNT(*) as total
    FROM asistencias WHERE estudiante_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Obtener historial reciente (últimos 10 registros)
$stmt = $conn->prepare("SELECT fecha, hora, estado, observaciones 
    FROM asistencias WHERE estudiante_id = ? 
    ORDER BY fecha DESC, hora DESC LIMIT 10");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$historial = $stmt->get_result();

$conn->close();

// Calcular porcentaje de asistencia
$porcentaje_asistencia = $stats['total'] > 0 ? round(($stats['asistencias'] / $stats['total']) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="estudiante.php">
                <i class="bi bi-person-fill me-2"></i>Campo Rosso - Estudiante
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
        <!-- Perfil del estudiante -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="modern-card student-profile">
                    <img src="fotos/<?= $estudiante['foto'] ?>" alt="Mi foto" class="student-photo">
                    <h4><?= $estudiante['nombres'] . ' ' . $estudiante['apellidos'] ?></h4>
                    <p class="text-muted">
                        <strong>RUDE:</strong> <?= $estudiante['rude'] ?><br>
                        <strong>Carnet:</strong> <?= $estudiante['carnet'] ?><br>
                        <strong>Usuario:</strong> <?= $estudiante['usuario'] ?>
                    </p>
                    <a href="generar_qr.php?id=<?= $estudiante['id'] ?>" 
                       class="btn btn-gradient-primary" target="_blank">
                        <i class="bi bi-qr-code"></i> Ver mi Código QR
                    </a>
                </div>
            </div>
            
            <div class="col-md-8">
                <!-- Estadísticas personales -->
                <div class="row">
                    <div class="col-6 col-md-3">
                        <div class="stats-card">
                            <i class="bi bi-check-circle-fill text-success fs-2"></i>
                            <div class="stats-number"><?= $stats['asistencias'] ?></div>
                            <div class="text-muted">Asistencias</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stats-card">
                            <i class="bi bi-x-circle-fill text-danger fs-2"></i>
                            <div class="stats-number"><?= $stats['faltas'] ?></div>
                            <div class="text-muted">Faltas</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stats-card">
                            <i class="bi bi-clock-fill text-warning fs-2"></i>
                            <div class="stats-number"><?= $stats['retrasos'] ?></div>
                            <div class="text-muted">Retrasos</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stats-card">
                            <i class="bi bi-file-earmark-text-fill text-info fs-2"></i>
                            <div class="stats-number"><?= $stats['licencias'] ?></div>
                            <div class="text-muted">Licencias</div>
                        </div>
                    </div>
                </div>

                <!-- Porcentaje de asistencia -->
                <div class="modern-card mt-3">
                    <h6><i class="bi bi-graph-up text-primary me-2"></i>Porcentaje de Asistencia</h6>
                    <div class="progress mt-3" style="height: 20px;">
                        <div class="progress-bar" role="progressbar" 
                             style="width: <?= $porcentaje_asistencia ?>%; background: var(--success-gradient);" 
                             aria-valuenow="<?= $porcentaje_asistencia ?>" aria-valuemin="0" aria-valuemax="100">
                            <?= $porcentaje_asistencia ?>%
                        </div>
                    </div>
                    <small class="text-muted mt-2 d-block">
                        Total de días registrados: <?= $stats['total'] ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- Mi código QR -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="modern-card qr-container">
                    <h5><i class="bi bi-qr-code text-primary me-2"></i>Mi Código QR</h5>
                    <p class="text-muted">Usa este código para marcar tu asistencia</p>
                    <div id="qrcode"></div>
                    <button class="btn btn-gradient-success mt-3" onclick="descargarQR()">
                        <i class="bi bi-download"></i> Descargar QR
                    </button>
                </div>
            </div>

            <!-- Instrucciones -->
            <div class="col-md-6">
                <div class="modern-card">
                    <h5><i class="bi bi-info-circle text-info me-2"></i>¿Cómo marcar asistencia?</h5>
                    <div class="mt-3">
                        <div class="d-flex align-items-start mb-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                 style="width: 30px; height: 30px; font-size: 14px;">1</div>
                            <div>
                                <strong>Muestra tu QR</strong><br>
                                <small class="text-muted">Presenta tu código QR al docente o usa el escáner</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-start mb-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                 style="width: 30px; height: 30px; font-size: 14px;">2</div>
                            <div>
                                <strong>Escaneo automático</strong><br>
                                <small class="text-muted">El sistema registrará automáticamente tu asistencia</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-start">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                 style="width: 30px; height: 30px; font-size: 14px;">3</div>
                            <div>
                                <strong>Confirmación</strong><br>
                                <small class="text-muted">Recibirás confirmación de que tu asistencia fue registrada</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial de asistencias -->
        <div class="modern-card">
            <h5><i class="bi bi-calendar2-check text-primary me-2"></i>Mi Historial de Asistencias</h5>
            
            <div class="table-responsive mt-3">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($historial->num_rows > 0): ?>
                            <?php while($registro = $historial->fetch_assoc()): ?>
                                <tr>
                                    <td><?= formatDate($registro['fecha']) ?></td>
                                    <td><?= formatTime($registro['hora']) ?></td>
                                    <td>
                                        <?php 
                                        $estados = [
                                            'A' => '<span class="badge-asistencia">Asistencia</span>',
                                            'F' => '<span class="badge-falta">Falta</span>',
                                            'R' => '<span class="badge-retraso">Retraso</span>',
                                            'L' => '<span class="badge-licencia">Licencia</span>'
                                        ];
                                        echo $estados[$registro['estado']];
                                        ?>
                                    </td>
                                    <td><?= $registro['observaciones'] ?: '-' ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No tienes registros de asistencia
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($stats['total'] > 10): ?>
                <div class="text-center mt-3">
                    <small class="text-muted">Mostrando los últimos 10 registros</small>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <script>
        // Generar QR en la página
        document.addEventListener('DOMContentLoaded', function() {
            const qrCode = '<?= $estudiante['qr_code'] ?>';
            QRCode.toCanvas(document.createElement('canvas'), qrCode, {
                width: 200,
                margin: 2,
                color: {
                    dark: '#2c3e50',
                    light: '#ffffff'
                }
            }, function(error, canvas) {
                if (error) console.error(error);
                else {
                    const container = document.getElementById('qrcode');
                    canvas.className = 'qr-code';
                    container.appendChild(canvas);
                }
            });
        });

        // Descargar QR
        function descargarQR() {
            const canvas = document.querySelector('#qrcode canvas');
            const link = document.createElement('a');
            link.download = 'mi_qr_<?= $estudiante['usuario'] ?>.png';
            link.href = canvas.toDataURL();
            link.click();
        }
    </script>
</body>
</html>