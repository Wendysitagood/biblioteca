<?php
include 'includes/db_connection.php';

// Datos del administrador a registrar
$nombre = "Administrador";
$correo = "admin@colegio.com";
$contrasena_plana = "admin123";

// Encriptar la contraseña de forma segura
$contrasena_hash = password_hash($contrasena_plana, PASSWORD_DEFAULT);

// Preparar y ejecutar la inserción en la base de datos
$sql = "INSERT INTO usuarios (nombre, correo, contrasena, tipo_usuario) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$tipo_usuario = 'administrador';
$stmt->bind_param("ssss", $nombre, $correo, $contrasena_hash, $tipo_usuario);

if ($stmt->execute()) {
    echo "¡Administrador registrado exitosamente! Ahora puedes iniciar sesión con las credenciales: <br>";
    echo "Correo: " . $correo . "<br>";
    echo "Contraseña: " . $contrasena_plana;
} else {
    echo "Error al registrar el administrador: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>