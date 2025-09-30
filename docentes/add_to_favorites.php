<?php
session_start();
include '../includes/db_connection.php';

// Establecer el encabezado de la respuesta como JSON
header('Content-Type: application/json');

// Verificar que la solicitud sea por POST y que el usuario esté logueado
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$id_libro = $_POST['id_libro'] ?? null;
$action = $_POST['action'] ?? null;

// Verificar que los datos necesarios estén presentes
if ($id_libro === null || $action === null) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
    exit();
}

try {
    if ($action === 'add') {
        // Añadir a favoritos
        $sql = "INSERT INTO favoritos (id_usuario, id_libro) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id_usuario, $id_libro);
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Libro añadido a favoritos.']);
        
    } elseif ($action === 'remove') {
        // Eliminar de favoritos
        $sql = "DELETE FROM favoritos WHERE id_usuario = ? AND id_libro = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id_usuario, $id_libro);
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Libro eliminado de favoritos.']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
    }

} catch (mysqli_sql_exception $e) {
    // Manejar errores de duplicación si se intenta agregar un libro ya favorito
    if ($e->getCode() == 1062) { // Código de error para entrada duplicada
        echo json_encode(['success' => false, 'message' => 'El libro ya está en tus favoritos.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
    }
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    $conn->close();
}
?>