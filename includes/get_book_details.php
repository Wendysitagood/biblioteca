<?php
// Incluir el archivo de conexión a la base de datos
include 'db_connection.php';

// Establecer el tipo de contenido para la respuesta
header('Content-Type: application/json');

// Verificar si se ha recibido el ID del libro
if (isset($_GET['id_libro']) && !empty($_GET['id_libro'])) {
    // Sanitizar el ID del libro para prevenir inyección SQL
    $id_libro = intval($_GET['id_libro']);

    // La consulta SQL ha sido corregida con los nombres de campo proporcionados
    $sql = "SELECT titulo, autor, genero, portada_url, descripcion, ubicacion, cantidad_copias, disponibilidad FROM libros WHERE id_libro = ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $id_libro);
        $stmt->execute();
        $result = $stmt->get_result();
        $libro = $result->fetch_assoc();
        $stmt->close();

        if ($libro) {
            // Devolver los datos del libro en formato JSON
            echo json_encode(['status' => 'success', 'data' => $libro]);
        } else {
            // Devolver un error si el libro no se encuentra
            echo json_encode(['status' => 'error', 'message' => 'Libro no encontrado.']);
        }
    } else {
        // Devolver un error si la preparación de la consulta falla
        // Este error ya no debería ocurrir con los campos corregidos
        echo json_encode(['status' => 'error', 'message' => 'Error en la preparación de la consulta.']);
    }
} else {
    // Devolver un error si no se proporciona el ID del libro
    echo json_encode(['status' => 'error', 'message' => 'ID de libro no proporcionado.']);
}

$conn->close();
?>