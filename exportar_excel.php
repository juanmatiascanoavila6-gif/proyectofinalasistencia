<?php
session_start();
include 'config.php'; // usa la ruta correcta según dónde está tu archivo

// Conexión
$conn = getConnection();

// Consulta de asistencias
$sql = "SELECT a.id, e.nombres, e.apellidos, e.rude, a.fecha, a.hora, a.estado, a.observaciones 
        FROM asistencias a
        INNER JOIN estudiantes e ON a.estudiante_id = e.id
        ORDER BY a.fecha DESC";

$resultado = $conn->query($sql);

// Encabezados para exportar a Excel
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=asistencias.xls");
header("Pragma: no-cache");
header("Expires: 0");

// Construir tabla
echo "<table border='1'>";
echo "<tr>
        <th>ID</th>
        <th>Nombres</th>
        <th>Apellidos</th>
        <th>RUDE</th>
        <th>Fecha</th>
        <th>Hora</th>
        <th>Estado</th>
        <th>Observaciones</th>
      </tr>";

if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['nombres']}</td>
                <td>{$row['apellidos']}</td>
                <td>{$row['rude']}</td>
                <td>" . formatDate($row['fecha']) . "</td>
                <td>" . formatTime($row['hora']) . "</td>
                <td>{$row['estado']}</td>
                <td>{$row['observaciones']}</td>
              </tr>";
    }
}

echo "</table>";
$conn->close();
?>
