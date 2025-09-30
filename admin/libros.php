<?php
// Iniciar la sesión
session_start();

// Obtener el nombre del usuario de la sesión antes de cualquier otra lógica
$nombre_usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : '';

// Verificar si el usuario es un administrador y redirigir si no lo es
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'administrador') {
    header("Location: ../login.php");
    exit();
}

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

$mensaje = ''; // Variable para mensajes de éxito o error
if (isset($_GET['mensaje'])) {
    $mensaje = htmlspecialchars($_GET['mensaje']);
}

// Lógica para agregar un nuevo libro
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_libro'])) {
    $titulo = trim($_POST['titulo']);
    $autor = trim($_POST['autor']);
    $genero = trim($_POST['genero']);
    $portada_url = trim($_POST['portada_url']);
    $descripcion = trim($_POST['descripcion']);
    $ubicacion = trim($_POST['ubicacion']);
    $cantidad_copias = intval($_POST['cantidad_copias']);

    $sql = "INSERT INTO libros (titulo, autor, genero, portada_url, descripcion, ubicacion, cantidad_copias) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    $stmt->bind_param("ssssssi", $titulo, $autor, $genero, $portada_url, $descripcion, $ubicacion, $cantidad_copias);

    if ($stmt->execute()) {
        $mensaje = "Libro agregado exitosamente.";
    } else {
        $mensaje = "Error al agregar el libro: " . $conn->error;
    }
    $stmt->close();
    header("Location: libros.php?mensaje=" . urlencode($mensaje));
    exit();
}

// Lógica para eliminar un libro
if (isset($_GET['eliminar_id'])) {
    $id_libro = $_GET['eliminar_id'];
    $sql = "DELETE FROM libros WHERE id_libro = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_libro);

    if ($stmt->execute()) {
        $mensaje = "Libro eliminado exitosamente.";
    } else {
        $mensaje = "Error al eliminar el libro: " . $conn->error;
    }
    $stmt->close();
    header("Location: libros.php?mensaje=" . urlencode($mensaje));
    exit();
}

// Lógica para editar un libro
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_libro'])) {
    $id_libro = $_POST['id_libro'];
    $titulo = trim($_POST['titulo']);
    $autor = trim($_POST['autor']);
    $genero = trim($_POST['genero']);
    $portada_url = trim($_POST['portada_url']);
    $descripcion = trim($_POST['descripcion']);
    $ubicacion = trim($_POST['ubicacion']);
    $cantidad_copias = intval($_POST['cantidad_copias']);
    
    $sql_edit = "UPDATE libros SET titulo = ?, autor = ?, genero = ?, portada_url = ?, descripcion = ?, ubicacion = ?, cantidad_copias = ? WHERE id_libro = ?";
    $stmt_edit = $conn->prepare($sql_edit);
    
    $stmt_edit->bind_param("ssssssii", $titulo, $autor, $genero, $portada_url, $descripcion, $ubicacion, $cantidad_copias, $id_libro);

    if ($stmt_edit->execute()) {
        $mensaje = "Libro actualizado exitosamente.";
    } else {
        $mensaje = "Error al actualizar el libro: " . $conn->error;
    }
    $stmt_edit->close();

    header("Location: libros.php?mensaje=" . urlencode($mensaje));
    exit();
}

// Lógica para la barra de búsqueda
$search_query = "";
$libros = [];

if (isset($_GET['buscar']) && !empty(trim($_GET['buscar']))) {
    $search_query = trim($_GET['buscar']);
    $search_param = "%" . $search_query . "%";
    
    $sql_select = "SELECT * FROM libros WHERE titulo LIKE ? OR autor LIKE ? OR genero LIKE ?";
    $stmt = $conn->prepare($sql_select);
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $libros = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    // Si no hay búsqueda, mostrar todos los libros
    $sql_select = "SELECT * FROM libros";
    $result = $conn->query($sql_select);
    $libros = $result->fetch_all(MYSQLI_ASSOC);
}

// Cerrar la conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Libros - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        /* Estilos generales de la modal */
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
            width: 90%;
            max-width: 600px;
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
        
        /* Estilos para el formulario de agregar/editar */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .form-grid .form-group {
            margin: 0;
        }
        .form-grid input, .form-grid textarea {
            width: 100%;
            box-sizing: border-box;
        }
        .form-grid .full-width {
            grid-column: 1 / -1;
        }
        
        /* Estilos de botones de acción */
        .book-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
        }
        .card-actions {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        .action-btn {
            padding: 8px 15px;
            font-size: 0.9em;
            border: none;
            border-radius: 20px;
            margin: 0 5px;
            cursor: pointer;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .edit-btn {
            background-color: #4CAF50;
            color: white;
        }
        .delete-btn {
            background-color: #f44336;
            color: white;
        }
        .update-btn {
            background-color: #008CBA;
            color: white;
        }
        .cancel-btn {
            background-color: #e0e0e0;
            color: #333;
        }
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }
        .message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            text-align: center;
        }
        .empty-list-message {
            text-align: center;
            color: #8C5F40;
            font-style: italic;
        }
        /* Estilos para la barra de búsqueda */
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-form input[type="text"] {
            flex-grow: 1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .search-form .btn {
            padding: 10px 20px;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Gestión de Libros</h1>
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

    <div class="bienvenida-banner">
        <div class="container">
            <?php if (!empty($nombre_usuario)): ?>
            <?php else: ?>
                <h2>Bienvenido a nuestra Biblioteca</h2>
                <p>Descubre un mundo de conocimiento.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="container main-content">
        <?php if (!empty($mensaje)): ?>
            <p class="message"><?php echo $mensaje; ?></p>
        <?php endif; ?>

        <h2>Agregar Nuevo Libro</h2>
        <form action="libros.php" method="POST">
            <div class="form-grid two-columns">
                <div class="form-group grid-item">
                    <label for="titulo">Título:</label>
                    <input type="text" id="titulo" name="titulo" required>
                </div>
                <div class="form-group grid-item">
                    <label for="autor">Autor:</label>
                    <input type="text" id="autor" name="autor" required>
                </div>
                <div class="form-group grid-item">
                    <label for="genero">Género:</label>
                    <input type="text" id="genero" name="genero" required>
                </div>
                <div class="form-group grid-item">
                    <label for="ubicacion">Ubicación (Estante/Fila):</label>
                    <input type="text" id="ubicacion" name="ubicacion">
                </div>
                <div class="form-group grid-item">
                    <label for="cantidad_copias">Cantidad de Copias:</label>
                    <input type="number" id="cantidad_copias" name="cantidad_copias" min="1" value="1" required>
                </div>
                <div class="form-group grid-item full-width">
                    <label for="portada_url">URL de la Portada:</label>
                    <input type="text" id="portada_url" name="portada_url">
                </div>
                <div class="form-group grid-item full-width">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" rows="4"></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="agregar_libro" class="btn">Agregar Libro</button>
            </div>
        </form>

        <h2>Listado de Libros</h2>
        <form action="libros.php" method="GET" class="search-form">
            <input type="text" name="buscar" placeholder="Buscar por título, autor o género..." value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit" class="btn">Buscar</button>
        </form>

        <div class="book-list">
            <?php foreach ($libros as $libro): ?>
                <div class="book-card admin-book-card">
                    <img src="<?php echo htmlspecialchars($libro['portada_url']); ?>" alt="Portada de <?php echo htmlspecialchars($libro['titulo']); ?>">
                    <div class="book-info">
                        <h3><?php echo htmlspecialchars($libro['titulo']); ?></h3>
                        <p>Autor: <?php echo htmlspecialchars($libro['autor']); ?></p>
                        <p>Género: <?php echo htmlspecialchars($libro['genero']); ?></p>
                        <p>Ubicación: <?php echo htmlspecialchars($libro['ubicacion']); ?></p>
                        <p>Copias: <?php echo htmlspecialchars($libro['cantidad_copias']); ?></p>
                    </div>
                    <div class="card-actions">
                        <button class="action-btn edit-btn" 
                                data-id="<?php echo htmlspecialchars($libro['id_libro']); ?>"
                                data-titulo="<?php echo htmlspecialchars($libro['titulo']); ?>"
                                data-autor="<?php echo htmlspecialchars($libro['autor']); ?>"
                                data-genero="<?php echo htmlspecialchars($libro['genero']); ?>"
                                data-ubicacion="<?php echo htmlspecialchars($libro['ubicacion']); ?>"
                                data-copias="<?php echo htmlspecialchars($libro['cantidad_copias']); ?>"
                                data-portada="<?php echo htmlspecialchars($libro['portada_url']); ?>"
                                data-descripcion="<?php echo htmlspecialchars($libro['descripcion']); ?>"
                                onclick="openEditModal(this)">Editar</button>
                        <a href="libros.php?eliminar_id=<?php echo htmlspecialchars($libro['id_libro']); ?>" 
                           onclick="return confirm('¿Estás seguro de que quieres eliminar este libro?');" 
                           class="action-btn delete-btn">Eliminar</a>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($libros)): ?>
                <p class="empty-list-message">No se encontraron libros que coincidan con la búsqueda.</p>
            <?php endif; ?>
        </div>
    </div>

    <div id="editBookModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Editar Libro</h3>
            <form id="editForm" action="libros.php" method="POST">
                <input type="hidden" id="edit_id_libro" name="id_libro">
                <div class="form-grid two-columns">
                    <div class="form-group grid-item">
                        <label for="edit_titulo">Título:</label>
                        <input type="text" id="edit_titulo" name="titulo" required>
                    </div>
                    <div class="form-group grid-item">
                        <label for="edit_autor">Autor:</label>
                        <input type="text" id="edit_autor" name="autor" required>
                    </div>
                    <div class="form-group grid-item">
                        <label for="edit_genero">Género:</label>
                        <input type="text" id="edit_genero" name="genero" required>
                    </div>
                    <div class="form-group grid-item">
                        <label for="edit_ubicacion">Ubicación:</label>
                        <input type="text" id="edit_ubicacion" name="ubicacion">
                    </div>
                    <div class="form-group grid-item">
                        <label for="edit_cantidad_copias">Cantidad de Copias:</label>
                        <input type="number" id="edit_cantidad_copias" name="cantidad_copias" min="1" required>
                    </div>
                    <div class="form-group grid-item full-width">
                        <label for="edit_portada">URL de la Portada:</label>
                        <input type="text" id="edit_portada" name="portada_url">
                    </div>
                    <div class="form-group grid-item full-width">
                        <label for="edit_descripcion">Descripción:</label>
                        <textarea id="edit_descripcion" name="descripcion" rows="4"></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="editar_libro" class="action-btn update-btn">Actualizar</button>
                    <button type="button" class="action-btn cancel-btn" onclick="closeModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Obtener la modal y los elementos
        const modal = document.getElementById("editBookModal");
        const span = document.getElementsByClassName("close")[0];

        function openEditModal(button) {
            // Obtener los datos del libro desde los atributos de datos del botón
            const id = button.getAttribute('data-id');
            const titulo = button.getAttribute('data-titulo');
            const autor = button.getAttribute('data-autor');
            const genero = button.getAttribute('data-genero');
            const ubicacion = button.getAttribute('data-ubicacion');
            const copias = button.getAttribute('data-copias');
            const portada = button.getAttribute('data-portada');
            const descripcion = button.getAttribute('data-descripcion');

            // Llenar el formulario de la modal con los datos
            document.getElementById('edit_id_libro').value = id;
            document.getElementById('edit_titulo').value = titulo;
            document.getElementById('edit_autor').value = autor;
            document.getElementById('edit_genero').value = genero;
            document.getElementById('edit_ubicacion').value = ubicacion;
            document.getElementById('edit_cantidad_copias').value = copias;
            document.getElementById('edit_portada').value = portada;
            document.getElementById('edit_descripcion').value = descripcion;

            // Mostrar la modal
            modal.style.display = "flex";
        }

        function closeModal() {
            modal.style.display = "none";
        }

        // Cerrar la modal al hacer clic en (x)
        span.onclick = function() {
            closeModal();
        }

        // Cerrar la modal al hacer clic fuera de ella
        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>