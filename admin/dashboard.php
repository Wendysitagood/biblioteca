<?php
// Iniciar la sesión
session_start();

// Verificar si el usuario ha iniciado sesión y si es un administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'administrador') {
    // Si no es un administrador, redirigir a la página de login
    header("Location: ../login.php");
    exit();
}

// Incluir el archivo de conexión a la base de datos
include '../includes/db_connection.php';

// --- CONSULTAS PARA ESTADÍSTICAS ---

// 1. Contar el número total de libros
$sql_total_libros = "SELECT COUNT(*) AS total_libros FROM libros";
$result_total_libros = $conn->query($sql_total_libros);
$total_libros = $result_total_libros->fetch_assoc()['total_libros'];

// 2. Contar el número de libros disponibles
$sql_libros_disponibles = "SELECT COUNT(*) AS libros_disponibles FROM libros WHERE disponibilidad = 1";
$result_libros_disponibles = $conn->query($sql_libros_disponibles);
$libros_disponibles = $result_libros_disponibles->fetch_assoc()['libros_disponibles'];

// 3. Contar el número total de usuarios
$sql_total_usuarios = "SELECT COUNT(*) AS total_usuarios FROM usuarios WHERE tipo_usuario != 'administrador'";
$result_total_usuarios = $conn->query($sql_total_usuarios);
$total_usuarios = $result_total_usuarios->fetch_assoc()['total_usuarios'];

// 4. Contar el número de préstamos activos (pendientes)
$sql_prestamos_pendientes = "SELECT COUNT(*) AS prestamos_pendientes FROM prestamos WHERE estado = 'pendiente'";
$result_prestamos_pendientes = $conn->query($sql_prestamos_pendientes);
$prestamos_pendientes = $result_prestamos_pendientes->fetch_assoc()['prestamos_pendientes'];

// --- CONSULTAS PARA TABLAS DE ACTIVIDAD RECIENTE ---

// 5. Obtener los últimos 5 préstamos registrados
$sql_ultimos_prestamos = "
    SELECT p.fecha_prestamo, l.titulo AS titulo_libro, u.nombre AS nombre_usuario
    FROM prestamos p
    JOIN libros l ON p.id_libro = l.id_libro
    JOIN usuarios u ON p.id_usuario = u.id_usuario
    ORDER BY p.fecha_prestamo DESC
    LIMIT 5
";
$result_ultimos_prestamos = $conn->query($sql_ultimos_prestamos);
$ultimos_prestamos = [];
if ($result_ultimos_prestamos->num_rows > 0) {
    while ($row = $result_ultimos_prestamos->fetch_assoc()) {
        $ultimos_prestamos[] = $row;
    }
}

// 6. Obtener los 5 libros más prestados
$sql_libros_mas_prestados = "
    SELECT l.titulo, COUNT(p.id_libro) AS total_prestamos
    FROM prestamos p
    JOIN libros l ON p.id_libro = l.id_libro
    GROUP BY l.id_libro
    ORDER BY total_prestamos DESC
    LIMIT 5
";
$result_libros_mas_prestados = $conn->query($sql_libros_mas_prestados);
$libros_mas_prestados = [];
if ($result_libros_mas_prestados->num_rows > 0) {
    while ($row = $result_libros_mas_prestados->fetch_assoc()) {
        $libros_mas_prestados[] = $row;
    }
}

// Cerrar la conexión a la base de datos
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Biblioteca</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos específicos para el dashboard */
        .dashboard-container {
            display: grid;
            gap: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        .stat-card .icon {
            font-size: 2.5rem;
            color: #4CAF50; /* Color de icono por defecto */
            margin-bottom: 10px;
        }

        .stat-card.books .icon { color: #2196F3; }
        .stat-card.available .icon { color: #4CAF50; }
        .stat-card.users .icon { color: #FFC107; }
        .stat-card.loans .icon { color: #F44336; }

        .stat-card h3 {
            margin: 0;
            font-size: 1.1rem;
            color: #555;
        }

        .stat-card p {
            font-size: 2.5rem;
            font-weight: bold;
            color: #333;
            margin: 5px 0 0;
        }

        .recent-activity {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .recent-activity {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        .activity-card {
            background-color: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .activity-card h3 {
            margin-top: 0;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            color: #333;
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .activity-list li {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .activity-list li:last-child {
            border-bottom: none;
        }

        .activity-list .title {
            font-weight: bold;
            color: #555;
        }
        .activity-list .info {
            font-size: 0.9em;
            color: #777;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1>Panel de Administración</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Inicio</a></li>
                    <li><a href="libros.php">Gestión de Libros</a></li>
                    <li><a href="usuarios.php">Gestión de Usuarios</a></li>
                    <li><a href="prestamos.php">Gestión de Préstamos</a></li>
                    
                    <li><a href="../logout.php">Cerrar Sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container main-content admin-dashboard">
        <h2>Bienvenido, Administrador</h2>
        
        <div class="dashboard-container">
            <h3>Estadísticas Clave</h3>
            <div class="stats-grid">
                <div class="stat-card books">
                    <i class="fas fa-book icon"></i>
                    <h3>Total de Libros</h3>
                    <p><?php echo htmlspecialchars($total_libros); ?></p>
                </div>
                <div class="stat-card available">
                    <i class="fas fa-check-circle icon"></i>
                    <h3>Libros Disponibles</h3>
                    <p><?php echo htmlspecialchars($libros_disponibles); ?></p>
                </div>
                <div class="stat-card users">
                    <i class="fas fa-users icon"></i>
                    <h3>Usuarios Registrados</h3>
                    <p><?php echo htmlspecialchars($total_usuarios); ?></p>
                </div>
                <div class="stat-card loans">
                    <i class="fas fa-hand-holding-heart icon"></i>
                    <h3>Préstamos Pendientes</h3>
                    <p><?php echo htmlspecialchars($prestamos_pendientes); ?></p>
                </div>
            </div>
        </div>

        <hr>

        <div class="recent-activity dashboard-container">
            <div class="activity-card">
                <h3>Últimos 5 Préstamos</h3>
                <ul class="activity-list">
                    <?php if (!empty($ultimos_prestamos)): ?>
                        <?php foreach ($ultimos_prestamos as $prestamo): ?>
                            <li>
                                <span class="title">Libro: <?php echo htmlspecialchars($prestamo['titulo_libro']); ?></span><br>
                                <span class="info">Usuario: <?php echo htmlspecialchars($prestamo['nombre_usuario']); ?></span><br>
                                <span class="info">Fecha: <?php echo htmlspecialchars($prestamo['fecha_prestamo']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No hay préstamos recientes.</li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="activity-card">
                <h3>Libros Más Prestados</h3>
                <ul class="activity-list">
                    <?php if (!empty($libros_mas_prestados)): ?>
                        <?php foreach ($libros_mas_prestados as $libro): ?>
                            <li>
                                <span class="title">Título: <?php echo htmlspecialchars($libro['titulo']); ?></span><br>
                                <span class="info">Total de Préstamos: <?php echo htmlspecialchars($libro['total_prestamos']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No hay datos de préstamos.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

    </div>

</body>
</html>