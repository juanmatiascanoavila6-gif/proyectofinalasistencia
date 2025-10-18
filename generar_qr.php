<?php
// generar_qr.php - Generar y mostrar códigos QR como IMAGEN
require_once 'config.php';

// Verificar que esté logueado
if (!isLoggedIn()) {
    redirect('index.php');
}

$conn = getConnection();
$estudiante = null;

// Verificar ID del estudiante
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Si es estudiante, solo puede ver su propio QR
    if (!isAdmin() && $id != $_SESSION['user_id']) {
        redirect('estudiante.php');
    }
    
    $stmt = $conn->prepare("SELECT * FROM estudiantes WHERE id = ? AND estado = 'activo'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $estudiante = $stmt->get_result()->fetch_assoc();
    
    if (!$estudiante) {
        redirect(isAdmin() ? 'admin.php' : 'estudiante.php');
    }
} else {
    redirect(isAdmin() ? 'admin.php' : 'estudiante.php');
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código QR - <?= $estudiante['nombres'] . ' ' . $estudiante['apellidos'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .qr-card { box-shadow: none !important; border: 2px solid #000 !important; }
        }
        
        .qr-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <!-- Botones de navegación -->
        <div class="no-print mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <a href="<?= isAdmin() ? 'admin.php' : 'estudiante.php' ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
                <div>
                    <button class="btn btn-gradient-primary me-2" onclick="descargarQR()">
                        <i class="bi bi-download"></i> Descargar
                    </button>
                    <button class="btn btn-gradient-success" onclick="imprimirQR()">
                        <i class="bi bi-printer"></i> Imprimir
                    </button>
                </div>
            </div>
        </div>

        <!-- Card del QR -->
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card border-0 shadow-lg">
                    <div class="card-header text-center bg-gradient text-white" style="background: var(--primary-gradient);">
                        <h4><i class="bi bi-qr-code me-2"></i>Código QR</h4>
                        <p class="mb-0">Sistema de Asistencias</p>
                    </div>
                    
                    <div class="card-body text-center p-4">
                        <!-- Información del estudiante -->
                        <div class="mb-4">
                            <img src="fotos/<?= $estudiante['foto'] ?>" alt="Foto" 
                                 class="rounded-circle mb-3 border border-3 border-primary" 
                                 style="width: 100px; height: 100px; object-fit: cover;">
                            <h5 class="fw-bold"><?= $estudiante['nombres'] . ' ' . $estudiante['apellidos'] ?></h5>
                            <p class="text-muted mb-1">
                                <strong>RUDE:</strong> <?= $estudiante['rude'] ?><br>
                                <strong>Carnet:</strong> <?= $estudiante['carnet'] ?>
                            </p>
                        </div>

                        <!-- Código QR (IMAGEN) -->
                        <div class="qr-container mb-4">
                            <div id="qrcode"></div>
                        </div>

                        <!-- Código en texto -->
                        <div class="mt-3">
                            <code class="bg-light p-2 rounded"><?= $estudiante['qr_code'] ?></code>
                        </div>

                        <!-- Información adicional -->
                        <div class="border-top pt-3">
                            <h6 class="text-primary"><i class="bi bi-building me-1"></i>Campo Rosso</h6>
                            <p class="mb-1"><strong><?= COURSE_NAME ?></strong></p>
                            <small class="text-muted">
                                Generado el <?= formatDate(date('Y-m-d')) ?> a las <?= formatTime(date('H:i:s')) ?>
                            </small>
                        </div>
                    </div>

                    <div class="card-footer text-center bg-light">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Presenta este código para marcar tu asistencia
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Instrucciones (solo visible en pantalla) -->
        <div class="no-print mt-4">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="modern-card">
                        <h6><i class="bi bi-lightbulb text-warning me-2"></i>Instrucciones de uso</h6>
                        <ul class="list-unstyled mt-3">
                            <li class="mb-2">
                                <i class="bi bi-check-circle text-success me-2"></i>
                                <strong>Imprime</strong> este código y llévalo contigo
                            </li>
                            <li class="mb-2">
                                <i class="bi bi-check-circle text-success me-2"></i>
                                <strong>Descarga</strong> la imagen para tenerla en tu celular
                            </li>
                            <li class="mb-2">
                                <i class="bi bi-check-circle text-success me-2"></i>
                                <strong>Muestra</strong> el código al docente para marcar asistencia
                            </li>
                            <li>
                                <i class="bi bi-check-circle text-success me-2"></i>
                                <strong>Guarda</strong> este código, es único y personal
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- LIBRERÍA CORRECTA PARA GENERAR QR COMO IMAGEN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        // Generar QR Code como IMAGEN
        document.addEventListener('DOMContentLoaded', function() {
            const qrData = '<?= $estudiante['qr_code'] ?>';
            
            // Limpiar contenedor anterior si existe
            const container = document.getElementById('qrcode');
            container.innerHTML = '';
            
            // Generar QR (esto crea un canvas con la imagen del QR)
            try {
                new QRCode(container, {
                    text: qrData,
                    width: 250,
                    height: 250,
                    colorDark: "#2c3e50",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
                
                // Obtener canvas después de ser generado
                setTimeout(function() {
                    const canvas = container.querySelector('canvas');
                    if (canvas) {
                        window.qrCanvas = canvas;
                        canvas.className = 'border rounded shadow-sm';
                    }
                }, 500);
                
            } catch(error) {
                console.error('Error generando QR:', error);
                container.innerHTML = '<div class="alert alert-danger">Error al generar el código QR</div>';
            }
        });

        // Descargar QR como imagen PNG
        function descargarQR() {
            try {
                const canvas = document.getElementById('qrcode').querySelector('canvas');
                
                if (!canvas) {
                    alert('El código QR aún se está generando, espera un momento');
                    return;
                }
                
                const link = document.createElement('a');
                link.download = 'QR_<?= $estudiante['usuario'] ?>_<?= date('Y-m-d') ?>.png';
                link.href = canvas.toDataURL('image/png');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Mostrar confirmación
                const toast = document.createElement('div');
                toast.className = 'toast-container position-fixed bottom-0 end-0 p-3';
                toast.innerHTML = `
                    <div class="toast show" role="alert">
                        <div class="toast-header">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong class="me-auto">Descarga exitosa</strong>
                        </div>
                        <div class="toast-body">
                            El código QR se ha descargado correctamente como imagen PNG
                        </div>
                    </div>
                `;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 3000);
                
            } catch(error) {
                console.error('Error al descargar:', error);
                alert('Error al descargar la imagen');
            }
        }

        // Imprimir QR
        function imprimirQR() {
            const canvas = document.getElementById('qrcode').querySelector('canvas');
            
            if (!canvas) {
                alert('El código QR aún se está generando, espera un momento');
                return;
            }
            
            window.print();
        }

        // Prevenir clic derecho en el QR (protección básica)
        document.addEventListener('contextmenu', function(e) {
            if (e.target.tagName === 'CANVAS') {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>