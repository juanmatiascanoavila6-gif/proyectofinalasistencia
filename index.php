<?php
// index.php - Página de login
require_once 'config.php';

// Si ya está logueado, redirigir
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin.php');
    } else {
        redirect('estudiante.php');
    }
}

$error = '';

// Procesar login
if ($_POST) {
    $usuario = cleanInput($_POST['usuario']);
    $contraseña = cleanInput($_POST['contraseña']);
    
    if (!empty($usuario) && !empty($contraseña)) {
        $conn = getConnection();
        
        // Verificar si es docente
        $stmt = $conn->prepare("SELECT id, nombres, apellidos FROM docentes WHERE usuario = ? AND contraseña = ?");
        $stmt->bind_param("ss", $usuario, $contraseña);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'docente';
            $_SESSION['user_name'] = $user['nombres'] . ' ' . $user['apellidos'];
            redirect('admin.php');
        } else {
            // Verificar si es estudiante
            $stmt = $conn->prepare("SELECT id, nombres, apellidos FROM estudiantes WHERE usuario = ? AND contraseña = ? AND estado = 'activo'");
            $stmt->bind_param("ss", $usuario, $contraseña);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = 'estudiante';
                $_SESSION['user_name'] = $user['nombres'] . ' ' . $user['apellidos'];
                redirect('estudiante.php');
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
        }
        $conn->close();
    } else {
        $error = 'Por favor complete todos los campos';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
                <img src="fotos/logo.png" alt="Campo Rosso" class="logo" style="width: 80px;">
                <h2 class="mt-3">Campo Rosso</h2>
                <p class="text-muted"><?= COURSE_NAME ?></p>
            </div>

            <?php if ($error): ?>
                <?= showAlert($error, 'danger') ?>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="usuario" class="form-label">Usuario</label>
                    <input type="text" class="form-control" id="usuario" name="usuario" required>
                </div>
                <div class="mb-3">
                    <label for="contraseña" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="contraseña" name="contraseña" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-3">Iniciar Sesión</button>
            </form>

            <div class="text-center">
                <small class="text-muted">
                    <strong>Usuarios de prueba:</strong><br>
                    Docente: admin / admin123<br>
                    Estudiante: estudiante1 / pass123
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>