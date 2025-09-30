<?php
// Iniciar la sesión y verificar si el usuario es un administrador
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'administrador') {
    header("Location: ../login.php");
    exit();
}

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

// Verificar que se haya pasado un ID de usuario válido
if (!isset($_GET['id_usuario']) || !is_numeric($_GET['id_usuario'])) {
    header("Location: usuarios.php?mensaje=" . urlencode("ID de usuario no válido."));
    exit();
}

$id_usuario = intval($_GET['id_usuario']);

// Obtener el nombre del usuario para el título de la página
$nombre_usuario_historial = '';
$sql_user = "SELECT nombre FROM usuarios WHERE id_usuario = ?";
$stmt_user = $conn->prepare($sql_user);
if ($stmt_user === false) {
    die("Error en la preparación de la consulta de usuario: " . $conn->error);
}
$stmt_user->bind_param("i", $id_usuario);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($user_data = $result_user->fetch_assoc()) {
    $nombre_usuario_historial = $user_data['nombre'];
}
$stmt_user->close();

// Obtener el historial de préstamos, calificación y observaciones
$historial = [];
$sql_historial = "
    SELECT 
        p.fecha_prestamo,
        p.fecha_vencimiento,
        p.fecha_devolucion,
        p.calificacion,
        p.observaciones, 
        l.titulo,
        l.autor
    FROM prestamos p
    JOIN libros l ON p.id_libro = l.id_libro
    WHERE p.id_usuario = ?
    ORDER BY p.fecha_prestamo DESC
";
$stmt_historial = $conn->prepare($sql_historial);

if ($stmt_historial === false) {
    die("Error en la preparación de la consulta de historial: " . $conn->error);
}

$stmt_historial->bind_param("i", $id_usuario);
$stmt_historial->execute();
$result_historial = $stmt_historial->get_result();
$historial = $result_historial->fetch_all(MYSQLI_ASSOC);
$stmt_historial->close();
$conn->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Préstamos de <?php echo htmlspecialchars($nombre_usuario_historial); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .history-table th, .history-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .history-table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: bold;
        }

        .history-table tr:hover {
            background-color: #f5f5f5;
        }

        .calificacion-buena {
            color: green;
            font-weight: bold;
        }
        .calificacion-mala {
            color: red;
            font-weight: bold;
        }
        .action-btn-mini {
            padding: 5px 10px;
            font-size: 0.8em;
            background-color: #17a2b8;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .action-btn-mini:hover {
            background-color: #138496;
        }
        
        /* Estilos de la modal */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0;
            top: 0;
            width: 100%; 
            height: 100%; 
            overflow: auto; 
            background-color: rgba(0,0,0,0.4); 
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fefefe;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.5);
            animation-name: animatetop;
            animation-duration: 0.4s;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
        @keyframes animatetop {
            from {top: -300px; opacity: 0}
            to {top: 0; opacity: 1}
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Historial de Préstamos</h1>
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

    <div class="container main-content">
        <h2>Historial de Préstamos de <?php echo htmlspecialchars($nombre_usuario_historial); ?></h2>
        <a href="usuarios.php" class="btn">Volver a Usuarios</a>

        <?php if (empty($historial)): ?>
            <p>Este usuario no tiene historial de préstamos.</p>
        <?php else: ?>
        <table class="history-table">
            <thead>
                <tr>
                    <th>Título del Libro</th>
                    <th>Autor</th>
                    <th>Fecha de Préstamo</th>
                    <th>Fecha de Vencimiento</th>
                    <th>Fecha de Devolución</th>
                    <th>Calificación</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($historial as $prestamo): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($prestamo['titulo']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['autor']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['fecha_prestamo']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['fecha_vencimiento']); ?></td>
                        <td>
                            <?php 
                                echo $prestamo['fecha_devolucion'] ? htmlspecialchars($prestamo['fecha_devolucion']) : 'Pendiente'; 
                            ?>
                        </td>
                        <td class="<?php echo ($prestamo['calificacion'] === 'Buena') ? 'calificacion-buena' : (($prestamo['calificacion'] === 'Mala') ? 'calificacion-mala' : ''); ?>">
                            <?php echo htmlspecialchars($prestamo['calificacion']); ?>
                        </td>
                        <td>
                            <?php if (!empty($prestamo['observaciones'])): ?>
                                <button class="action-btn-mini view-obs-btn" data-observaciones="<?php echo htmlspecialchars($prestamo['observaciones']); ?>">Ver</button>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div id="observacionesModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Observaciones del Préstamo</h3>
            <p id="modal-observaciones-texto"></p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Obtener la modal y los botones
            const modal = document.getElementById("observacionesModal");
            const span = document.getElementsByClassName("close")[0];
            const modalTexto = document.getElementById("modal-observaciones-texto");

            // Obtener todos los botones de la tabla
            const botonesVerObs = document.querySelectorAll(".view-obs-btn");

            // Asignar el evento a cada botón
            botonesVerObs.forEach(btn => {
                btn.addEventListener('click', function() {
                    const observaciones = this.getAttribute('data-observaciones');
                    modalTexto.textContent = observaciones;
                    modal.style.display = "flex";
                });
            });

            // Cerrar la modal al hacer clic en (x)
            span.onclick = function() {
                modal.style.display = "none";
            }

            // Cerrar la modal al hacer clic fuera de ella
            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            }
        });
    </script>
</body>
</html>