<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'estudiante') {
    header("Location: ../login.php");
    exit();
}

include '../includes/db_connection.php';

$id_usuario = $_SESSION['id_usuario'];

// Obtener el historial de préstamos del estudiante
$sql_prestamos = "
    SELECT l.titulo AS titulo_libro, p.fecha_prestamo, p.fecha_vencimiento, p.fecha_devolucion
    FROM prestamos p
    JOIN libros l ON p.id_libro = l.id_libro
    WHERE p.id_usuario = ? AND p.estado = 'devuelto'
    ORDER BY p.fecha_prestamo DESC
";
$stmt_prestamos = $conn->prepare($sql_prestamos);
$stmt_prestamos->bind_param("i", $id_usuario);
$stmt_prestamos->execute();
$result_prestamos = $stmt_prestamos->get_result();
$prestamos = $result_prestamos->fetch_all(MYSQLI_ASSOC);
$stmt_prestamos->close();

// Obtener las calificaciones del estudiante
$sql_calificaciones = "
    SELECT calificacion, fecha_calificacion, observaciones
    FROM calificaciones
    WHERE id_usuario = ?
    ORDER BY fecha_calificacion DESC
";
$stmt_calificaciones = $conn->prepare($sql_calificaciones);
$stmt_calificaciones->bind_param("i", $id_usuario);
$stmt_calificaciones->execute();
$result_calificaciones = $stmt_calificaciones->get_result();
$calificaciones = $result_calificaciones->fetch_all(MYSQLI_ASSOC);
$stmt_calificaciones->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Historial de Préstamos</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
</head>
<body>
    <header>
        <div class="container">
            <h1>Mi Historial de Préstamos</h1>
            <nav>
                <ul>
                    <li><a href="catalogo.php">Catálogo</a></li>
                    <li><a href="mis_prestamos.php">Mis Préstamos</a></li>
                    <li><a href="prestamos_historial.php">Historial</a></li>
                    <li><a href="../logout.php">Cerrar Sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container main-content">
        <h2>Historial de Préstamos</h2>
        <?php if (empty($prestamos)): ?>
            <p>No tienes préstamos en tu historial.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Libro</th>
                        <th>Fecha de Préstamo</th>
                        <th>Fecha de Vencimiento</th>
                        <th>Fecha de Devolución</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prestamos as $prestamo): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($prestamo['titulo_libro']); ?></td>
                            <td><?php echo htmlspecialchars($prestamo['fecha_prestamo']); ?></td>
                            <td><?php echo htmlspecialchars($prestamo['fecha_vencimiento']); ?></td>
                            <td><?php echo htmlspecialchars($prestamo['fecha_devolucion']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2>Mis Calificaciones</h2>
        <?php if (empty($calificaciones)): ?>
            <p>Aún no tienes calificaciones.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Calificación</th>
                        <th>Fecha</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($calificaciones as $calificacion): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($calificacion['calificacion']); ?> / 5</td>
                            <td><?php echo htmlspecialchars($calificacion['fecha_calificacion']); ?></td>
                            <td><?php echo htmlspecialchars($calificacion['observaciones']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>