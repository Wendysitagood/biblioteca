<?php
session_start();
header('Content-Type: application/json');

// Verificar que el usuario sea administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'administrador') {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit();
}

include '../includes/db_connection.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['id_usuario'])) {
    $id_usuario = $data['id_usuario'];

    // Consulta para obtener el historial de préstamos del usuario
    $sql = "SELECT p.fecha_prestamo, p.fecha_devolucion, p.estado, l.titulo
            FROM prestamos p
            JOIN libros l ON p.id_libro = l.id_libro
            WHERE p.id_usuario = ?
            ORDER BY p.fecha_prestamo DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    $prestamos = [];
    while ($row = $result->fetch_assoc()) {
        $prestamos[] = $row;
    }

    echo json_encode(['success' => true, 'prestamos' => $prestamos]);

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no recibido.']);
}

$conn->close();
?>