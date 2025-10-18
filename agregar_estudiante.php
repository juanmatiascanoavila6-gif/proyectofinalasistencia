<?php
// agregar_estudiante.php - Gestión de estudiantes
require_once 'config.php';

// Verificar que sea docente
if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$conn = getConnection();
$editando = false;
$estudiante = null;

// Verificar si estamos editando
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $editando = true;
    $stmt = $conn->prepare("SELECT * FROM estudiantes WHERE id = ?");
    $stmt->bind_param("i", $_GET['edit']);
    $stmt->execute();
    $estudiante = $stmt->get_result()->fetch_assoc();
    
    if (!$estudiante) {
        redirect('admin.php');
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editando ? 'Editar' : 'Agregar' ?> Estudiante - <?= SITE_NAME ?></title>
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="modern-card">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-plus-fill fs-1 text-primary"></i>
                        <h3><?= $editando ? 'Editar Estudiante' : 'Agregar Nuevo Estudiante' ?></h3>
                        <p class="text-muted"><?= COURSE_NAME ?> - Campo Rosso</p>
                    </div>

                    <form id="estudianteForm" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="<?= $editando ? 'editar_estudiante' : 'agregar_estudiante' ?>">
                        <?php if ($editando): ?>
                            <input type="hidden" name="id" value="<?= $estudiante['id'] ?>">
                        <?php endif; ?>

                        <div class="row">
                            <!-- Información personal -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombres" class="form-label">
                                        <i class="bi bi-person me-1"></i>Nombres *
                                    </label>
                                    <input type="text" class="form-control" id="nombres" name="nombres" 
                                           value="<?= $editando ? $estudiante['nombres'] : '' ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="apellidos" class="form-label">
                                        <i class="bi bi-person me-1"></i>Apellidos *
                                    </label>
                                    <input type="text" class="form-control" id="apellidos" name="apellidos" 
                                           value="<?= $editando ? $estudiante['apellidos'] : '' ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="rude" class="form-label">
                                        <i class="bi bi-file-text me-1"></i>RUDE *
                                    </label>
                                    <input type="text" class="form-control" id="rude" name="rude" 
                                           value="<?= $editando ? $estudiante['rude'] : '' ?>" 
                                           maxlength="17" required>
                                    <small class="text-muted">Registro Único del Estudiante</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="carnet" class="form-label">
                                        <i class="bi bi-card-text me-1"></i>Carnet de Identidad *
                                    </label>
                                    <input type="text" class="form-control" id="carnet" name="carnet" 
                                           value="<?= $editando ? $estudiante['carnet'] : '' ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Credenciales de acceso -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuario" class="form-label">
                                        <i class="bi bi-at me-1"></i>Usuario *
                                    </label>
                                    <input type="text" class="form-control" id="usuario" name="usuario" 
                                           value="<?= $editando ? $estudiante['usuario'] : '' ?>" required>
                                    <small class="text-muted">Para iniciar sesión en el sistema</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="contraseña" class="form-label">
                                        <i class="bi bi-lock me-1"></i>Contraseña <?= $editando ? '' : '*' ?>
                                    </label>
                                    <input type="password" class="form-control" id="contraseña" name="contraseña" 
                                           <?= $editando ? '' : 'required' ?>>
                                    <?php if ($editando): ?>
                                        <small class="text-muted">Dejar vacío para mantener la actual</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Foto del estudiante -->
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="bi bi-camera me-1"></i>Foto del Estudiante
                            </label>
                            
                            <?php if ($editando && $estudiante['foto'] != 'default.jpg'): ?>
                                <div class="text-center mb-3">
                                    <img src="fotos/<?= $estudiante['foto'] ?>" alt="Foto actual" 
                                         class="rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                                    <div><small class="text-muted">Foto actual</small></div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="input-group">
                                <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                                <button type="button" class="btn btn-outline-secondary" onclick="previewImage()">
                                    <i class="bi bi-eye"></i> Vista previa
                                </button>
                            </div>
                            <small class="text-muted">Formatos permitidos: JPG, PNG, GIF (máx. 2MB)</small>
                            
                            <!-- Vista previa -->
                            <div id="preview" class="text-center mt-3" style="display: none;">
                                <img id="previewImage" class="rounded-circle" 
                                     style="width: 100px; height: 100px; object-fit: cover;">
                                <div><small class="text-muted">Vista previa</small></div>
                            </div>
                        </div>

                        <!-- Información del QR (solo al editar) -->
                        <?php if ($editando): ?>
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="bi bi-qr-code me-1"></i>Código QR
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="<?= $estudiante['qr_code'] ?>" readonly>
                                    <a href="generar_qr.php?id=<?= $estudiante['id'] ?>" 
                                       class="btn btn-outline-primary" target="_blank">
                                        <i class="bi bi-eye"></i> Ver QR
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Botones -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="admin.php" class="btn btn-outline-secondary me-md-2">
                                <i class="bi bi-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-gradient-primary" id="submitBtn">
                                <i class="bi bi-save"></i> <?= $editando ? 'Actualizar' : 'Guardar' ?> Estudiante
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Vista previa de imagen
        function previewImage() {
            const input = document.getElementById('foto');
            const preview = document.getElementById('preview');
            const previewImg = document.getElementById('previewImage');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Generar usuario automático
        document.getElementById('nombres').addEventListener('input', generateUsername);
        document.getElementById('apellidos').addEventListener('input', generateUsername);

        function generateUsername() {
            const nombres = document.getElementById('nombres').value.toLowerCase();
            const apellidos = document.getElementById('apellidos').value.toLowerCase();
            
            if (nombres && apellidos) {
                const username = nombres.split(' ')[0] + '.' + apellidos.split(' ')[0];
                document.getElementById('usuario').value = username.replace(/[^a-z0-9.]/g, '');
            }
        }

        // Enviar formulario
        document.getElementById('estudianteForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Procesando...';
            submitBtn.disabled = true;

            const formData = new FormData(this);

            fetch('procesar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: '¡Éxito!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'Continuar'
                    }).then(() => {
                        window.location.href = 'admin.php';
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: data.message,
                        icon: 'error'
                    });
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'Hubo un problema al procesar la solicitud',
                    icon: 'error'
                });
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Validaciones en tiempo real
        document.getElementById('rude').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        document.getElementById('carnet').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9A-Za-z]/g, '');
        });

        // Auto preview cuando se selecciona archivo
        document.getElementById('foto').addEventListener('change', previewImage);
    </script>
</body>
</html>