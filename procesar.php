<?php
// procesar.php - Procesar todas las operaciones CRUD
require_once 'config.php';

// Verificar que sea docente para operaciones administrativas
if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');
$conn = getConnection();

if ($_POST) {
    $accion = $_POST['accion'] ?? '';

    switch ($accion) {
        case 'agregar_estudiante':
            agregarEstudiante($conn);
            break;
        
        case 'editar_estudiante':
            editarEstudiante($conn);
            break;
        
        case 'eliminar_estudiante':
            eliminarEstudiante($conn);
            break;
        
        case 'marcar_asistencia':
            marcarAsistencia($conn);
            break;
        
        case 'marcar_faltas_dia':
            marcarFaltasDelDia($conn);
            break;
        
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}

$conn->close();

// Función para agregar estudiante
function agregarEstudiante($conn) {
    $nombres = cleanInput($_POST['nombres']);
    $apellidos = cleanInput($_POST['apellidos']);
    $rude = cleanInput($_POST['rude']);
    $carnet = cleanInput($_POST['carnet']);
    $usuario = cleanInput($_POST['usuario']);
    $contraseña = cleanInput($_POST['contraseña']);
    
    // Validar campos obligatorios
    if (empty($nombres) || empty($apellidos) || empty($rude) || empty($carnet) || empty($usuario) || empty($contraseña)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos obligatorios deben ser completados']);
        return;
    }

    // Verificar que no existan duplicados
    $stmt = $conn->prepare("SELECT id FROM estudiantes WHERE rude = ? OR carnet = ? OR usuario = ?");
    $stmt->bind_param("sss", $rude, $carnet, $usuario);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Ya existe un estudiante con ese RUDE, carnet o usuario']);
        return;
    }

    // Procesar foto
    $nombreFoto = 'default.jpg';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == UPLOAD_ERR_OK) {
        $nombreFoto = subirFoto($_FILES['foto'], $usuario);
        if (!$nombreFoto) {
            echo json_encode(['success' => false, 'message' => 'Error al subir la foto']);
            return;
        }
    }

    // Generar código QR único
    $qrCode = generateQRCode();
    
    // Insertar estudiante
    $stmt = $conn->prepare("INSERT INTO estudiantes (usuario, contraseña, nombres, apellidos, rude, carnet, foto, qr_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $usuario, $contraseña, $nombres, $apellidos, $rude, $carnet, $nombreFoto, $qrCode);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Estudiante agregado exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al agregar el estudiante: ' . $conn->error]);
    }
}

// Función para editar estudiante
function editarEstudiante($conn) {
    $id = intval($_POST['id']);
    $nombres = cleanInput($_POST['nombres']);
    $apellidos = cleanInput($_POST['apellidos']);
    $rude = cleanInput($_POST['rude']);
    $carnet = cleanInput($_POST['carnet']);
    $usuario = cleanInput($_POST['usuario']);
    $contraseña = cleanInput($_POST['contraseña']);
    
    // Validar campos obligatorios
    if (empty($nombres) || empty($apellidos) || empty($rude) || empty($carnet) || empty($usuario)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos obligatorios deben ser completados']);
        return;
    }

    // Obtener datos actuales
    $stmt = $conn->prepare("SELECT foto FROM estudiantes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $estudiante_actual = $stmt->get_result()->fetch_assoc();
    
    if (!$estudiante_actual) {
        echo json_encode(['success' => false, 'message' => 'Estudiante no encontrado']);
        return;
    }

    // Verificar duplicados (excluyendo el estudiante actual)
    $stmt = $conn->prepare("SELECT id FROM estudiantes WHERE (rude = ? OR carnet = ? OR usuario = ?) AND id != ?");
    $stmt->bind_param("sssi", $rude, $carnet, $usuario, $id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Ya existe otro estudiante con ese RUDE, carnet o usuario']);
        return;
    }

    // Procesar nueva foto si se subió
    $nombreFoto = $estudiante_actual['foto'];
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == UPLOAD_ERR_OK) {
        $nuevaFoto = subirFoto($_FILES['foto'], $usuario);
        if ($nuevaFoto) {
            // Eliminar foto anterior si no es la default
            if ($nombreFoto != 'default.jpg' && file_exists('fotos/' . $nombreFoto)) {
                unlink('fotos/' . $nombreFoto);
            }
            $nombreFoto = $nuevaFoto;
        }
    }

    // Construir query de actualización
    if (!empty($contraseña)) {
        $stmt = $conn->prepare("UPDATE estudiantes SET usuario = ?, contraseña = ?, nombres = ?, apellidos = ?, rude = ?, carnet = ?, foto = ? WHERE id = ?");
        $stmt->bind_param("sssssssi", $usuario, $contraseña, $nombres, $apellidos, $rude, $carnet, $nombreFoto, $id);
    } else {
        $stmt = $conn->prepare("UPDATE estudiantes SET usuario = ?, nombres = ?, apellidos = ?, rude = ?, carnet = ?, foto = ? WHERE id = ?");
        $stmt->bind_param("ssssssi", $usuario, $nombres, $apellidos, $rude, $carnet, $nombreFoto, $id);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Estudiante actualizado exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el estudiante: ' . $conn->error]);
    }
}

// Función para eliminar estudiante
function eliminarEstudiante($conn) {
    $id = intval($_POST['id']);
    
    // Obtener foto del estudiante
    $stmt = $conn->prepare("SELECT foto FROM estudiantes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();
    
    if (!$resultado) {
        echo json_encode(['success' => false, 'message' => 'Estudiante no encontrado']);
        return;
    }

    // Eliminar estudiante (las asistencias se eliminan por CASCADE)
    $stmt = $conn->prepare("DELETE FROM estudiantes WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Eliminar foto si no es la default
        if ($resultado['foto'] != 'default.jpg' && file_exists('fotos/' . $resultado['foto'])) {
            unlink('fotos/' . $resultado['foto']);
        }
        echo json_encode(['success' => true, 'message' => 'Estudiante eliminado exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el estudiante: ' . $conn->error]);
    }
}

// Función para marcar asistencia individual
function marcarAsistencia($conn) {
    $estudiante_id = intval($_POST['estudiante_id']);
    $estado = cleanInput($_POST['estado']);
    $observaciones = cleanInput($_POST['observaciones'] ?? '');
    $fecha = date('Y-m-d');
    $hora = date('H:i:s');
    
    // Validar estado
    if (!in_array($estado, ['A', 'F', 'R', 'L'])) {
        echo json_encode(['success' => false, 'message' => 'Estado de asistencia no válido']);
        return;
    }

    // Verificar si ya existe registro para hoy
    $stmt = $conn->prepare("SELECT id FROM asistencias WHERE estudiante_id = ? AND fecha = ?");
    $stmt->bind_param("is", $estudiante_id, $fecha);
    $stmt->execute();
    $existe = $stmt->get_result()->fetch_assoc();

    if ($existe) {
        // Actualizar registro existente
        $stmt = $conn->prepare("UPDATE asistencias SET estado = ?, hora = ?, observaciones = ? WHERE estudiante_id = ? AND fecha = ?");
        $stmt->bind_param("sssis", $estado, $hora, $observaciones, $estudiante_id, $fecha);
        $mensaje = 'Asistencia actualizada exitosamente';
    } else {
        // Crear nuevo registro
        $stmt = $conn->prepare("INSERT INTO asistencias (estudiante_id, fecha, hora, estado, observaciones) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $estudiante_id, $fecha, $hora, $estado, $observaciones);
        $mensaje = 'Asistencia registrada exitosamente';
    }

    if ($stmt->execute()) {
        $estados = ['A' => 'Asistencia', 'F' => 'Falta', 'R' => 'Retraso', 'L' => 'Licencia'];
        echo json_encode(['success' => true, 'message' => $estados[$estado] . ' marcada exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al registrar la asistencia: ' . $conn->error]);
    }
}

// Función para marcar faltas del día
function marcarFaltasDelDia($conn) {
    $fecha = date('Y-m-d');
    $hora = date('H:i:s');
    
    // Obtener estudiantes que no tienen registro de hoy
    $query = "INSERT INTO asistencias (estudiante_id, fecha, hora, estado, observaciones) 
              SELECT e.id, ?, ?, 'F', 'Falta automática del día' 
              FROM estudiantes e 
              WHERE e.estado = 'activo' 
              AND e.id NOT IN (
                  SELECT a.estudiante_id 
                  FROM asistencias a 
                  WHERE a.fecha = ?
              )";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $fecha, $hora, $fecha);
    
    if ($stmt->execute()) {
        $faltas_marcadas = $stmt->affected_rows;
        echo json_encode(['success' => true, 'message' => "Se marcaron $faltas_marcadas faltas para el día de hoy"]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al marcar las faltas: ' . $conn->error]);
    }
}

// Función para subir foto
function subirFoto($archivo, $usuario) {
    $directorio = 'fotos/';
    
    // Crear directorio si no existe
    if (!is_dir($directorio)) {
        mkdir($directorio, 0777, true);
    }

    // Validar tipo de archivo
    $tipos_permitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($archivo['type'], $tipos_permitidos)) {
        return false;
    }

    // Validar tamaño (máximo 2MB)
    if ($archivo['size'] > 2 * 1024 * 1024) {
        return false;
    }

    // Generar nombre único
    $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
    $nombreArchivo = $usuario . '_' . time() . '.' . $extension;
    $rutaCompleta = $directorio . $nombreArchivo;

    // Mover archivo
    if (move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        return $nombreArchivo;
    }

    return false;
}
?>