<?php
// Configuración de la base de datos
$servername = "localhost"; // Generalmente 'localhost'
$username = "root";       // Tu nombre de usuario de la base de datos
$password = "";           // Tu contraseña de la base de datos (vacía por defecto en XAMPP)
$dbname = "biblioteca_colegio"; // El nombre de la base de datos que creamos

// Crear la conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    // Si la conexión falla, muestra un mensaje de error y termina el script
    die("Conexión fallida: " . $conn->connect_error);
}
?>