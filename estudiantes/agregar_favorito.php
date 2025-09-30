<?php
session_start();
header('Content-Type: application/json');

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado.']);
    exit();
}

$id_usuario = $_SESSION['id_usuario'];

// Obtener el ID del libro del cuerpo de la solicitud JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['id_libro'])) {
    $id_libro = $data['id_libro'];

    // Usar una declaración preparada para prevenir inyección SQL
    $sql = "INSERT INTO favoritos (id_usuario, id_libro) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);

    // Asignar los parámetros
    $stmt->bind_param("ii", $id_usuario, $id_libro);

    if ($stmt->execute()) {
        // Enviar respuesta exitosa si la inserción fue correcta
        echo json_encode(['success' => true, 'message' => 'Libro agregado a favoritos.']);
    } else {
        // Enviar respuesta de error si hubo un problema
        echo json_encode(['success' => false, 'message' => 'Error al agregar el libro a favoritos.', 'error_info' => $stmt->error]);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'ID de libro no recibido.']);
}

$conn->close();
?>