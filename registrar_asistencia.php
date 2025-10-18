<?php
// registrar_asistencia.php - Escáner de códigos QR
require_once 'config.php';

// Verificar que sea docente
if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Procesar escaneo de QR
if ($_POST && isset($_POST['qr_code'])) {
    header('Content-Type: application/json');
    
    $conn = getConnection();
    $qr_code = cleanInput($_POST['qr_code']);
    $estado = cleanInput($_POST['estado'] ?? 'A');
    $observaciones = cleanInput($_POST['observaciones'] ?? '');
    
    // Buscar estudiante por código QR
    $stmt = $conn->prepare("SELECT id, nombres, apellidos, foto FROM estudiantes WHERE qr_code = ? AND estado = 'activo'");
    $stmt->bind_param("s", $qr_code);
    $stmt->execute();
    $estudiante = $stmt->get_result()->fetch_assoc();
    
    if (!$estudiante) {
        echo json_encode(['success' => false, 'message' => 'Código QR no válido o estudiante inactivo']);
        exit;
    }
    
    // Registrar asistencia
    $fecha = date('Y-m-d');
    $hora = date('H:i:s');
    
    // Verificar si ya tiene registro hoy
    $stmt = $conn->prepare("SELECT id, estado FROM asistencias WHERE estudiante_id = ? AND fecha = ?");
    $stmt->bind_param("is", $estudiante['id'], $fecha);
    $stmt->execute();
    $registro_existente = $stmt->get_result()->fetch_assoc();
    
    if ($registro_existente) {
        // Actualizar registro existente
        $stmt = $conn->prepare("UPDATE asistencias SET estado = ?, hora = ?, observaciones = ? WHERE estudiante_id = ? AND fecha = ?");
        $stmt->bind_param("sssis", $estado, $hora, $observaciones, $estudiante['id'], $fecha);
        $accion = 'actualizada';
    } else {
        // Crear nuevo registro
        $stmt = $conn->prepare("INSERT INTO asistencias (estudiante_id, fecha, hora, estado, observaciones) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $estudiante['id'], $fecha, $hora, $estado, $observaciones);
        $accion = 'registrada';
    }
    
    if ($stmt->execute()) {
        $estados = ['A' => 'Asistencia', 'F' => 'Falta', 'R' => 'Retraso', 'L' => 'Licencia'];
        echo json_encode([
            'success' => true, 
            'message' => $estados[$estado] . ' ' . $accion . ' exitosamente',
            'estudiante' => $estudiante['nombres'] . ' ' . $estudiante['apellidos'],
            'estado' => $estados[$estado],
            'hora' => formatTime($hora)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al registrar la asistencia']);
    }
    
    $conn->close();
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escáner QR - <?= SITE_NAME ?></title>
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
            <i class="bi bi-qr-code-scan fs-1 text-primary"></i>
            <h2>Escáner de Códigos QR</h2>
            <p class="text-muted">Escanea el código QR del estudiante para registrar su asistencia</p>
        </div>

        <div class="row">
            <!-- Escáner QR -->
            <div class="col-md-8">
                <div class="modern-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="bi bi-camera-fill me-2"></i>Cámara</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-primary" onclick="iniciarEscaner()" id="startBtn">
                                <i class="bi bi-play-fill"></i> Iniciar
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="detenerEscaner()" id="stopBtn" style="display: none;">
                                <i class="bi bi-stop-fill"></i> Detener
                            </button>
                        </div>
                    </div>

                    <!-- Área del escáner -->
                    <div id="reader" style="width: 100%;"></div>
                    
                    <!-- Input manual como alternativa -->
                    <div class="mt-3">
                        <label for="qr-manual" class="form-label">
                            <i class="bi bi-keyboard me-1"></i>O ingresa el código manualmente:
                        </label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="qr-manual" placeholder="Ej: QR_juan_001" autofocus>
                            <button class="btn btn-outline-primary" onclick="procesarCodigoManual()">
                                <i class="bi bi-check"></i> Procesar
                            </button>
                        </div>
                        <small class="text-muted d-block mt-2">💡 Prueba escaneando o escribiendo el código QR aquí</small>
                    </div>
                </div>
            </div>

            <!-- Panel de control -->
            <div class="col-md-4">
                <div class="modern-card">
                    <h5><i class="bi bi-gear-fill me-2"></i>Configuración</h5>
                    
                    <!-- Tipo de asistencia -->
                    <div class="mb-3">
                        <label class="form-label">Tipo de asistencia</label>
                        <select class="form-select" id="tipo-asistencia">
                            <option value="A">Asistencia</option>
                            <option value="R">Retraso</option>
                            <option value="F">Falta</option>
                            <option value="L">Licencia</option>
                        </select>
                    </div>

                    <!-- Observaciones -->
                    <div class="mb-3">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-control" id="observaciones" rows="3" placeholder="Observaciones adicionales..."></textarea>
                    </div>

                    <!-- Información de la sesión -->
                    <div class="border-top pt-3">
                        <h6>Información del día</h6>
                        <p class="mb-1"><strong>Fecha:</strong> <?= formatDate(date('Y-m-d')) ?></p>
                        <p class="mb-1"><strong>Hora:</strong> <span id="hora-actual"><?= formatTime(date('H:i:s')) ?></span></p>
                        <p class="mb-0"><strong>Docente:</strong> <?= $_SESSION['user_name'] ?></p>
                    </div>
                </div>

                <!-- Estadísticas del día -->
                <div class="modern-card mt-3">
                    <h6><i class="bi bi-graph-up me-2"></i>Estadísticas de hoy</h6>
                    <div id="estadisticas-dia">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Asistencias:</span>
                            <span class="badge bg-success" id="count-asistencias">0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Retrasos:</span>
                            <span class="badge bg-warning" id="count-retrasos">0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Faltas:</span>
                            <span class="badge bg-danger" id="count-faltas">0</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Licencias:</span>
                            <span class="badge bg-secondary" id="count-licencias">0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Últimos registros -->
        <div class="modern-card mt-4">
            <h5><i class="bi bi-clock-history me-2"></i>Últimos registros</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Hora</th>
                            <th>Estudiante</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody id="ultimos-registros">
                        <tr>
                            <td colspan="4" class="text-center text-muted">No hay registros aún</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let video = null;
        let canvasElement = null;
        let canvas = null;
        let scannerActivo = false;
        let registros = [];

        document.addEventListener('DOMContentLoaded', function() {
            actualizarHora();
            cargarEstadisticas();
            setInterval(actualizarHora, 1000);
            
            // Crear video y canvas para escaneo
            crearElementosEscaneo();
        });

        function crearElementosEscaneo() {
            const reader = document.getElementById('reader');
            
            video = document.createElement('video');
            video.style.width = '100%';
            video.style.borderRadius = '8px';
            video.style.display = 'block';
            
            canvasElement = document.createElement('canvas');
            canvasElement.style.display = 'none';
            canvas = canvasElement.getContext('2d');
            
            reader.appendChild(video);
            reader.appendChild(canvasElement);
        }

        function actualizarHora() {
            const ahora = new Date();
            const horaFormateada = ahora.toLocaleTimeString('es-BO', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('hora-actual').textContent = horaFormateada;
        }

        function iniciarEscaner() {
            if (scannerActivo) return;
            
            scannerActivo = true;
            document.getElementById('startBtn').style.display = 'none';
            document.getElementById('stopBtn').style.display = 'inline-block';

            navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'environment',
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                } 
            })
            .then(stream => {
                video.srcObject = stream;
                video.play();
                escanearQR();
            })
            .catch(err => {
                console.error('Error de cámara:', err);
                Swal.fire('Error', 'No se puede acceder a la cámara: ' + err.message, 'error');
                scannerActivo = false;
                document.getElementById('startBtn').style.display = 'inline-block';
                document.getElementById('stopBtn').style.display = 'none';
            });
        }

        function detenerEscaner() {
            scannerActivo = false;
            if (video && video.srcObject) {
                video.srcObject.getTracks().forEach(track => track.stop());
            }
            document.getElementById('startBtn').style.display = 'inline-block';
            document.getElementById('stopBtn').style.display = 'none';
        }

        function escanearQR() {
            if (!scannerActivo) {
                return;
            }

            // Esperar a que el video esté listo
            if (video.readyState !== video.HAVE_ENOUGH_DATA) {
                setTimeout(escanearQR, 100);
                return;
            }

            // Validar dimensiones del video
            if (video.videoWidth === 0 || video.videoHeight === 0) {
                console.warn('Video aún no tiene dimensiones');
                setTimeout(escanearQR, 100);
                return;
            }

            try {
                canvasElement.width = video.videoWidth;
                canvasElement.height = video.videoHeight;
                
                canvas.drawImage(video, 0, 0, canvasElement.width, canvasElement.height);
                
                const imageData = canvas.getImageData(0, 0, canvasElement.width, canvasElement.height);
                
                // Validar datos de imagen
                if (!imageData || imageData.data.length === 0) {
                    throw new Error('ImageData inválida');
                }
                
                const code = jsQR(imageData.data, imageData.width, imageData.height, {
                    inversionAttempts: 'dontInvert',
                });

                if (code) {
                    const codigoQR = code.data;
                    console.log('QR Detectado:', codigoQR);
                    procesarCodigoQR(codigoQR);
                    detenerEscaner();
                } else {
                    if (scannerActivo) {
                        setTimeout(escanearQR, 100);
                    }
                }
            } catch (error) {
                console.error('Error en escaneo:', error);
                if (scannerActivo) {
                    setTimeout(escanearQR, 100);
                }
            }
        }

        function procesarCodigoManual() {
            const codigo = document.getElementById('qr-manual').value.trim();
            if (codigo) {
                procesarCodigoQR(codigo);
                document.getElementById('qr-manual').value = '';
            } else {
                Swal.fire('Atención', 'Ingresa un código QR válido', 'warning');
            }
        }

        function procesarCodigoQR(codigoQR) {
            const estado = document.getElementById('tipo-asistencia').value;
            const observaciones = document.getElementById('observaciones').value;

            Swal.fire({
                title: 'Procesando...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('registrar_asistencia.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `qr_code=${encodeURIComponent(codigoQR)}&estado=${estado}&observaciones=${encodeURIComponent(observaciones)}`
            })
            .then(response => response.json())
            .then(data => {
                Swal.close();
                
                if (data.success) {
                    Swal.fire({
                        title: '¡Registrado!',
                        html: `<strong>${data.estudiante}</strong><br>${data.estado} - ${data.hora}`,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    agregarRegistro(data);
                    document.getElementById('observaciones').value = '';
                    cargarEstadisticas();

                    setTimeout(() => {
                        document.getElementById('qr-manual').focus();
                        if (!scannerActivo) {
                            iniciarEscaner();
                        }
                    }, 2000);
                } else {
                    Swal.fire('Error', data.message, 'error');
                    document.getElementById('qr-manual').focus();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.close();
                Swal.fire('Error', 'Error de conexión: ' + error.message, 'error');
            });
        }

        function agregarRegistro(data) {
            const tabla = document.getElementById('ultimos-registros');
            
            if (registros.length === 0) {
                tabla.innerHTML = '';
            }

            const clases = {
                'A': 'bg-success',
                'R': 'bg-warning',
                'F': 'bg-danger',
                'L': 'bg-secondary'
            };

            const estado_key = document.getElementById('tipo-asistencia').value;
            
            const nuevaFila = `
                <tr>
                    <td>${data.hora}</td>
                    <td>${data.estudiante}</td>
                    <td><span class="badge ${clases[estado_key]}">${data.estado}</span></td>
                    <td>${document.getElementById('observaciones').value || '-'}</td>
                </tr>
            `;

            tabla.insertAdjacentHTML('afterbegin', nuevaFila);
            registros.unshift(data);

            if (registros.length > 5) {
                registros.pop();
                tabla.deleteRow(-1);
            }
        }

        function cargarEstadisticas() {
            fetch('reportes.php?ajax=stats_today')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('count-asistencias').textContent = data.asistencias || 0;
                    document.getElementById('count-retrasos').textContent = data.retrasos || 0;
                    document.getElementById('count-faltas').textContent = data.faltas || 0;
                    document.getElementById('count-licencias').textContent = data.licencias || 0;
                })
                .catch(error => console.error('Error:', error));
        }

        document.getElementById('qr-manual').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                procesarCodigoManual();
            }
        });

        window.addEventListener('beforeunload', function() {
            if (scannerActivo) {
                detenerEscaner();
            }
        });
    </script>
</body>
</html>