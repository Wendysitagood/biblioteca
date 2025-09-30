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
    $sql = "DELETE FROM favoritos WHERE id_usuario = ? AND id_libro = ?";
    $stmt = $conn->prepare($sql);

    // Asignar los parámetros
    $stmt->bind_param("ii", $id_usuario, $id_libro);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Enviar respuesta exitosa si la eliminación fue correcta
            echo json_encode(['success' => true, 'message' => 'Libro eliminado de favoritos.']);
        } else {
            // Enviar respuesta si el libro no se encontró en favoritos
            echo json_encode(['success' => false, 'message' => 'El libro no se encontró en la lista de favoritos.']);
        }
    } else {
        // Enviar respuesta de error si hubo un problema
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el libro de favoritos.', 'error_info' => $stmt->error]);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'ID de libro no recibido.']);
}

$conn->close();
?>