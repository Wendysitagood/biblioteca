<?php
// Incluir el archivo de conexión y la sesión
include 'includes/db_connection.php';
session_start();

// Verificar que el usuario esté logueado
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado.']);
    exit();
}

// Leer la solicitud JSON enviada desde JavaScript
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Verificar si la acción es para cerrar la alerta
if (isset($data['action']) && $data['action'] === 'dismiss_alert') {
    $userId = $_SESSION['id_usuario'];

    // Actualizar el valor en la base de datos
    $sql = "UPDATE usuarios SET mostrar_alerta = 0 WHERE id_usuario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);

    if ($stmt->execute()) {
        // Actualizar también la variable de sesión para que el cambio sea inmediato
        $_SESSION['mostrar_alerta'] = 0;
        echo json_encode(['success' => true, 'message' => 'Preferencia de alerta actualizada.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al actualizar la preferencia en la base de datos.']);
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida.']);
}

$conn->close();
?>