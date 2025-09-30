<?php
// Iniciar la sesión para verificar si el usuario está autenticado
session_start();

// Verificar si el usuario ha iniciado sesión y si es un DOCENTE
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'docente') {
    header("Location: ../login.php");
    exit();
}

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

// --- Lógica para el tutorial de bienvenida (basada en la BD) ---
$id_usuario = $_SESSION['id_usuario'];
$mostrar_tutorial = false;

// CORRECCIÓN: La columna debería llamarse 'mostrar_alerta', como definimos en el prompt anterior.
// Si tu columna se llama 'tutorial_visto', esta lógica ya está bien. Usaremos 'mostrar_alerta' para ser consistentes.
$sql_check_tutorial = "SELECT mostrar_alerta FROM usuarios WHERE id_usuario = ?";
$stmt_check = $conn->prepare($sql_check_tutorial);
if ($stmt_check) {
    $stmt_check->bind_param("i", $id_usuario);
    $stmt_check->execute();
    $stmt_check->bind_result($mostrar_alerta_db);
    $stmt_check->fetch();
    $stmt_check->close();

    if ($mostrar_alerta_db == 1) { // 1 significa que debe mostrarse
        $mostrar_tutorial = true;
    }
}

// Lógica para procesar la solicitud AJAX de no volver a mostrar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['no_mostrar_alerta']) && $_POST['no_mostrar_alerta'] === 'true') {
    $sql_update_tutorial = "UPDATE usuarios SET mostrar_alerta = 0 WHERE id_usuario = ?";
    $stmt_update = $conn->prepare($sql_update_tutorial);
    if ($stmt_update) {
        $stmt_update->bind_param("i", $id_usuario);
        $stmt_update->execute();
        $stmt_update->close();
    }
    echo json_encode(['status' => 'success']);
    exit();
}
// ----------------------------------------

// --- Consultas para el dashboard ---
$prestamos_activos = [];
$historial_prestamos = [];
$novedades = [];

// 1. Obtener préstamos activos del docente
$sql_prestamos_activos = "SELECT p.fecha_prestamo, p.fecha_vencimiento, l.titulo
                          FROM prestamos p
                          JOIN libros l ON p.id_libro = l.id_libro
                          WHERE p.id_usuario = ? AND p.estado = 'pendiente'
                          ORDER BY p.fecha_vencimiento ASC";
$stmt_activos = $conn->prepare($sql_prestamos_activos);
if ($stmt_activos) {
    $stmt_activos->bind_param("i", $id_usuario);
    $stmt_activos->execute();
    $result_activos = $stmt_activos->get_result();
    $prestamos_activos = $result_activos->fetch_all(MYSQLI_ASSOC);
    $stmt_activos->close();
}

// 2. Obtener el historial de préstamos devueltos
$sql_historial = "SELECT p.fecha_devolucion, l.titulo, l.autor, p.calificacion, p.observaciones
                  FROM prestamos p
                  JOIN libros l ON p.id_libro = l.id_libro
                  WHERE p.id_usuario = ? AND p.estado = 'devuelto'
                  ORDER BY p.fecha_devolucion DESC";
$stmt_historial = $conn->prepare($sql_historial);
if ($stmt_historial) {
    $stmt_historial->bind_param("i", $id_usuario);
    $stmt_historial->execute();
    $result_historial = $stmt_historial->get_result();
    $historial_prestamos = $result_historial->fetch_all(MYSQLI_ASSOC);
    $stmt_historial->close();
}

// 3. Obtener los libros más recientes en el catálogo
$sql_novedades = "SELECT titulo, autor, portada_url FROM libros ORDER BY fecha_registro DESC LIMIT 4";
$result_novedades = $conn->query($sql_novedades);
if ($result_novedades) {
    $novedades = $result_novedades->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard del Docente - Biblioteca</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos de la modal */
        .tutorial-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .tutorial-modal {
            background-color: #fff;
            padding: 1.5rem; /* Reducido de 2rem */
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            width: 80%; /* Reducido de 90% */
            max-width: 450px; /* Reducido de 600px */
            text-align: left;
            font-family: Arial, sans-serif;
            position: relative;
        }

        /* Ajustes adicionales para que el contenido se vea bien */
        .tutorial-modal h2 {
            margin-top: 0;
            font-size: 1.5rem; /* Reducido de 1.8rem */
            border-bottom: 2px solid #eee;
            padding-bottom: 8px; /* Reducido de 10px */
        }

        .tutorial-modal p {
            font-size: 0.9rem; /* Reducido de 1rem */
            line-height: 1.5;
            color: #555;
            margin-bottom: 15px; /* Reducido de 20px */
        }

        .tutorial-modal ul {
            list-style: none;
            padding: 0;
            margin-bottom: 15px; /* Reducido de 20px */
        }
        
        .tutorial-modal li {
            margin-bottom: 10px; /* Reducido de 15px */
            display: flex;
            align-items: flex-start;
        }
        
        .tutorial-modal li i {
            font-size: 1.2rem; /* Reducido de 1.5rem */
            margin-right: 15px;
            color: #17a2b8;
        }
        
        .tutorial-modal .fa-book-open { color: #007bff; }
        .tutorial-modal .fa-clipboard-list { color: #28a745; }
        .tutorial-modal .fa-user-check { color: #dc3545; }
        .tutorial-modal .fa-bell { color: #ffc107; }

        .tutorial-modal .btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 16px; /* Reducido de 10px 20px */
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem; /* Reducido de 1rem */
            transition: background-color 0.3s;
            float: right;
        }
        
        .tutorial-modal .btn:hover {
            background-color: #218838;
        }

        .tutorial-modal .option {
            margin-top: 15px;
            font-size: 0.8rem; /* Reducido de 0.9rem */
            color: #777;
        }

        .tutorial-modal .option input {
            margin-right: 5px;
        }

        /* --- Estilos para el dashboard del usuario --- */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        @media (min-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        .dashboard-section {
            background-color: #fff;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .dashboard-section h3 {
            margin-top: 0;
            border-bottom: 2px solid #eee;
            padding-bottom: 1rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        /* Estilos para las listas de préstamos que permiten desplazamiento */
        .loan-list {
            max-height: 400px; /* Altura máxima fija */
            overflow-y: auto;  /* Habilita el desplazamiento vertical */
            padding-right: 15px; /* Evita que el texto se pegue al borde del scroll */
        }

        .loan-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .loan-item:last-child {
            border-bottom: none;
        }

        .loan-item .title {
            font-weight: bold;
            color: #555;
        }
        .loan-item .date {
            font-size: 0.9em;
            color: #999;
        }
        
        .novedades-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 15px;
            text-align: center;
        }
        
        .novedad-card {
            font-size: 0.8em;
        }
        
        .novedad-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .novedad-card p {
            margin: 5px 0 0;
            color: #555;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1>Dashboard del Docente</h1>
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

    <?php if ($mostrar_tutorial): ?>
    <div id="tutorial-modal-overlay" class="tutorial-modal-overlay">
        <div class="tutorial-modal">
            <h2>¡Bienvenido a la Biblioteca!</h2>
            <p>Te mostramos un breve paso a paso para que aproveches al máximo la página:</p>
            <ul>
                <li>
                    <i class="fas fa-book-open"></i>
                    <div>
                        <p><strong>Ver libros:</strong> Explora el catálogo para encontrar todos los libros disponibles. Puedes filtrarlos por género, autor, o buscarlos por título.</p>
                    </div>
                </li>
                <li>
                    <i class="fas fa-clipboard-list"></i>
                    <div>
                        <p><strong>Descripción detallada:</strong> Haz clic en la portada de cualquier libro para ver su sinopsis, número de copias disponibles y su ubicación.</p>
                    </div>
                </li>
                <li>
                    <i class="fas fa-user-check"></i>
                    <div>
                        <p><strong>Solicitud:</strong> Si eres estudiante o docente, puedes solicitar un préstamo desde el punto físico de la biblioteca.</p>
                    </div>
                </li>
                <li>
                    <i class="fas fa-user-check"></i>
                    <div>
                        <p><strong>Mis préstamos:</strong> Revisa tu panel de préstamos para estar al tanto de tus préstamos, favoritos y observaciones.</p>
                    </div>
                </li>
                <li>
                    <i class="fas fa-bell"></i>
                    <div>
                        <p><strong>Novedades:</strong> Mantente al día con los nuevos títulos de la biblioteca.</p>
                    </div>
                </li>
            </ul>
            <label class="option">
                <input type="checkbox" id="do-not-show-again"> No volver a mostrar esta alerta
            </label>
            <button id="close-tutorial" class="btn">Entendido</button>
        </div>
    </div>
    <?php endif; ?>

    <div class="container main-content user-dashboard">
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></h2>
        
        <div class="dashboard-grid">
            <div class="dashboard-section">
                <h3><i class="fas fa-hand-holding-heart"></i> Mis Préstamos Activos</h3>
                <div class="loan-list">
                    <?php if (empty($prestamos_activos)): ?>
                        <p>No tienes préstamos activos en este momento. ¡Explora el catálogo!</p>
                    <?php else: ?>
                        <?php foreach ($prestamos_activos as $prestamo): ?>
                            <div class="loan-item">
                                <span class="title"><?php echo htmlspecialchars($prestamo['titulo']); ?></span>
                                <span class="date">Vencimiento: <?php echo htmlspecialchars($prestamo['fecha_vencimiento']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dashboard-section">
                <h3><i class="fas fa-history"></i> Historial de Préstamos</h3>
                <div class="loan-list">
                    <?php if (empty($historial_prestamos)): ?>
                        <p>Aún no has devuelto ningún libro.</p>
                    <?php else: ?>
                        <?php foreach ($historial_prestamos as $prestamo): ?>
                            <div class="loan-item">
                                <span class="title"><?php echo htmlspecialchars($prestamo['titulo']); ?></span>
                                <span class="date">Devuelto: <?php echo htmlspecialchars($prestamo['fecha_devolucion']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="dashboard-section">
                <h3><i class="fas fa-plus-circle"></i> Novedades en la Biblioteca</h3>
                <div class="novedades-grid">
                    <?php if (empty($novedades)): ?>
                        <p>No hay novedades en este momento.</p>
                    <?php else: ?>
                        <?php foreach ($novedades as $libro): ?>
                            <div class="novedad-card">
                                <img src="<?php echo htmlspecialchars($libro['portada_url']); ?>" alt="Portada de <?php echo htmlspecialchars($libro['titulo']); ?>">
                                <p><?php echo htmlspecialchars($libro['titulo']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tutorialOverlay = document.getElementById('tutorial-modal-overlay');
            const closeBtn = document.getElementById('close-tutorial');
            const doNotShowCheckbox = document.getElementById('do-not-show-again');

            if (tutorialOverlay) {
                function hideTutorialModal() {
                    tutorialOverlay.style.display = 'none';
                }

                closeBtn.addEventListener('click', () => {
                    if (doNotShowCheckbox.checked) {
                        fetch('dashboard.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'no_mostrar_alerta=true'
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                hideTutorialModal();
                            }
                        })
                        .catch(error => {
                            console.error('Error al guardar la preferencia:', error);
                            hideTutorialModal();
                        });
                    } else {
                        hideTutorialModal();
                    }
                });
            }
        });
    </script>
</body>
</html>