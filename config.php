<?php
// config.php - Configuración del sistema
session_start();

// Configuración de la base de datos
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_DATABASE', 'asistencias_campo_rosso');

// Configuración del sistema
define('SITE_NAME', 'Sistema de Asistencias - Campo Rosso');
define('COURSE_NAME', 'Sistemas Informáticos');

// Conexión a la base de datos
function getConnection() {
    $connection = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
    
    if ($connection->connect_error) {
        die("Error de conexión: " . $connection->connect_error);
    }
    
    $connection->set_charset("utf8");
    return $connection;
}

// Función para verificar si el usuario está logueado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Función para verificar si es admin (docente)
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'docente';
}

// Función para redirigir
function redirect($url) {
    header("Location: $url");
    exit();
}

// Función para generar código QR único
function generateQRCode() {
    return 'QR_' . uniqid() . '_' . date('Y');
}

// Función para formatear fecha
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Función para formatear hora
function formatTime($time) {
    return date('H:i', strtotime($time));
}

// Función para limpiar datos de entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para mostrar alertas
function showAlert($message, $type = 'info') {
    return "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}
?>

<?php
// Script SQL para crear la base de datos (ejecutar una sola vez)
/*
CREATE DATABASE asistencias_campo_rosso;
USE asistencias_campo_rosso;

CREATE TABLE docentes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    contraseña VARCHAR(100) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE estudiantes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    contraseña VARCHAR(100) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    rude VARCHAR(20) UNIQUE NOT NULL,
    carnet VARCHAR(20) UNIQUE NOT NULL,
    foto VARCHAR(200) DEFAULT 'default.jpg',
    qr_code VARCHAR(100) UNIQUE NOT NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE asistencias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    estudiante_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estado ENUM('A', 'F', 'R', 'L') NOT NULL COMMENT 'A=Asistencia, F=Falta, R=Retraso, L=Licencia',
    observaciones TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_asistencia (estudiante_id, fecha)
);

-- Datos de prueba
INSERT INTO docentes (usuario, contraseña, nombres, apellidos) 
VALUES ('admin', 'admin123', 'Profesor', 'Campo Rosso');

INSERT INTO estudiantes (usuario, contraseña, nombres, apellidos, rude, carnet, qr_code) 
VALUES 
('estudiante1', 'pass123', 'Juan', 'Pérez', '12345678901', '1234567', 'QR_juan_001'),
('estudiante2', 'pass123', 'María', 'García', '12345678902', '1234568', 'QR_maria_002');
*/
?>