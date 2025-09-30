<?php
// Iniciar la sesión y verificar si el usuario ha iniciado sesión como estudiante
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'estudiante') {
    header("Location: ../login.php");
    exit();
}

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

// Obtener el ID del usuario de la sesión
$id_usuario = $_SESSION['id_usuario'];

// Consulta para obtener los préstamos del usuario logueado
$sql = "
    SELECT 
        p.fecha_prestamo,
        p.fecha_vencimiento,
        l.titulo,
        l.autor,
        l.portada_url
    FROM prestamos p
    JOIN libros l ON p.id_libro = l.id_libro
    WHERE p.id_usuario = ? AND p.fecha_devolucion IS NULL
    ORDER BY p.fecha_vencimiento ASC
";

// Usar una declaración preparada para la consulta
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();
$prestamos = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $prestamos[] = $row;
    }
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Préstamos - Biblioteca</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
</head>
<body>
    <header>
        <div class="container">
            <h1>Mis Préstamos</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Inicio</a></li>
                    <li><a href="catalogo.php">Catálogo</a></li>
                    <li><a href="mis_prestamos.php">Mis Préstamos</a></li>
                    <li><a href="mis_favoritos.php">Mis Favoritos</a></li>
                    <li><a href="../logout.php">Cerrar Sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container main-content">
        <h2>Libros Prestados</h2>
        <?php if (empty($prestamos)): ?>
            <p>No tienes ningún libro prestado en este momento.</p>
        <?php else: ?>
        <div class="loan-list">
            <?php foreach ($prestamos as $prestamo): ?>
                <div class="loan-card">
                    <img src="<?php echo htmlspecialchars($prestamo['portada_url']); ?>" alt="Portada de <?php echo htmlspecialchars($prestamo['titulo']); ?>">
                    <div class="loan-info">
                        <h3><?php echo htmlspecialchars($prestamo['titulo']); ?></h3>
                        <p>Autor: <?php echo htmlspecialchars($prestamo['autor']); ?></p>
                        <p>Fecha de Préstamo: <strong><?php echo $prestamo['fecha_prestamo']; ?></strong></p>
                        <p>Fecha de Devolución: <strong><?php echo $prestamo['fecha_vencimiento']; ?></strong></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>