<?php
// Iniciar la sesión para verificar si el usuario está autenticado
session_start();

// Verificar si el usuario ha iniciado sesión y si es un estudiante
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'estudiante') {
    header("Location: ../login.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

// Obtener la lista de libros favoritos del usuario
$favoritos = [];
$sql_favoritos = "SELECT id_libro FROM favoritos WHERE id_usuario = ?";
$stmt_favoritos = $conn->prepare($sql_favoritos);
if ($stmt_favoritos) {
    $stmt_favoritos->bind_param("i", $id_usuario);
    $stmt_favoritos->execute();
    $result_favoritos = $stmt_favoritos->get_result();
    while ($row = $result_favoritos->fetch_assoc()) {
        $favoritos[] = $row['id_libro'];
    }
    $stmt_favoritos->close();
}

// Inicializar variables de búsqueda y filtro
$search_query = "";
$filter_genero = "";
$search_param = [];
$param_types = "";

// Lógica de búsqueda y filtro
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
}

if (isset($_GET['genero']) && !empty(trim($_GET['genero']))) {
    $filter_genero = trim($_GET['genero']);
}

// Construir la consulta SQL dinámicamente
$sql_libros = "SELECT *, descripcion FROM libros WHERE 1=1";

if (!empty($search_query)) {
    $sql_libros .= " AND (titulo LIKE ? OR autor LIKE ?)";
    $search_param[] = "%" . $search_query . "%";
    $search_param[] = "%" . $search_query . "%";
    $param_types .= "ss";
}

if (!empty($filter_genero)) {
    $sql_libros .= " AND genero LIKE ?";
    $search_param[] = "%" . $filter_genero . "%";
    $param_types .= "s";
}

$sql_libros .= " ORDER BY titulo ASC";

// Prepara y ejecuta la consulta
$stmt_libros = $conn->prepare($sql_libros);
if ($stmt_libros) {
    if (!empty($search_param)) {
        $stmt_libros->bind_param($param_types, ...$search_param);
    }
    $stmt_libros->execute();
    $result_libros = $stmt_libros->get_result();
}

$libros = [];
if (isset($result_libros) && $result_libros->num_rows > 0) {
    $libros = $result_libros->fetch_all(MYSQLI_ASSOC);
}

// Obtener la lista de géneros para el filtro
$sql_generos = "SELECT DISTINCT genero FROM libros ORDER BY genero ASC";
$result_generos = $conn->query($sql_generos);
$generos = [];
if ($result_generos && $result_generos->num_rows > 0) {
    while($row = $result_generos->fetch_assoc()) {
        $generos[] = $row['genero'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo - Biblioteca</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .search-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin: 2rem 0;
        }
        .search-bar {
            display: flex;
            gap: 10px;
        }
        .search-bar input[type="text"] {
            flex-grow: 1;
            padding: 10px;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .search-bar button {
            padding: 10px 15px;
            font-size: 1rem;
            border: none;
            background-color: #007bff;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .search-bar button:hover {
            background-color: #0056b3;
        }
        .book-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            padding: 2rem 0;
            justify-content: center;
        }
        .book-card {
            background-color: #fff;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            transition: transform 0.3s ease;
            max-width: 300px;
            margin: 0 auto;
        }
        .book-card:hover {
            transform: translateY(-5px);
        }
        .book-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
            cursor: pointer;
        }
        .book-card h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: #333;
        }
        .book-card p {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        .book-card .availability {
            font-size: 1rem;
            font-weight: bold;
            margin-top: 1rem;
            color: #28a745;
        }
        .book-card .availability.unavailable {
            color: #dc3545;
        }
        .no-books {
            text-align: center;
            padding: 50px;
            font-size: 1.2em;
            color: #777;
        }
        .filter-section {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-section label {
            font-weight: bold;
        }
        .filter-section select {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .filter-section button {
            padding: 8px 12px;
            border: none;
            background-color: #007bff;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }
        .filter-section button:hover {
            background-color: #0056b3;
        }
        /* Estilos del modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            overflow: auto;
            padding-top: 50px;
        }
        .modal-content {
            background-color: #fefefe;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 90%;
            max-width: 800px;
            border-radius: 10px;
            animation: modal-open 0.4s ease-out;
            position: relative;
        }
        @keyframes modal-open {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .close-button {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            top: 10px;
            right: 20px;
            transition: color 0.3s;
        }
        .close-button:hover,
        .close-button:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
        }
        .modal-body {
            display: flex;
            flex-direction: column;
            gap: 20px;
            align-items: center;
        }
        .modal-image-container {
            flex-shrink: 0;
            width: 100%;
            max-width: 300px;
        }
        .modal-image {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }
        .modal-info-container {
            flex-grow: 1;
            text-align: left;
        }
        .modal-title {
            margin-top: 0;
            font-size: 1.5rem;
        }
        .modal-description {
            line-height: 1.6;
        }
        @media (min-width: 768px) {
            .modal-body {
                flex-direction: row;
                align-items: flex-start;
            }
        }
        /* Estilos para el botón de favoritos */
        .favorite-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 24px;
            color: #ccc;
            transition: color 0.3s ease;
        }
        .favorite-btn.active {
            color: gold;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1>Catálogo de Libros</h1>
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
        <form action="catalogo.php" method="GET" class="search-container">
            <div class="search-bar">
                <input type="text" name="search" placeholder="Buscar por título o autor..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit"><i class="fas fa-search"></i> Buscar</button>
            </div>
            <div class="filter-section">
                <label for="genero_filtro">Filtrar por Género:</label>
                <select name="genero" id="genero_filtro">
                    <option value="">Todos los géneros</option>
                    <?php foreach ($generos as $genero): ?>
                        <option value="<?php echo htmlspecialchars($genero); ?>" <?php echo ($filter_genero === $genero) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($genero); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Filtrar</button>
            </div>
        </form>

        <div class="book-card-grid">
            <?php if (empty($libros)): ?>
                <p class="no-books">
                    <?php echo empty($search_query) && empty($filter_genero) ? 'No hay libros disponibles en el catálogo en este momento.' : 'Lo sentimos, no se encontraron libros que coincidan con su búsqueda.'; ?>
                </p>
            <?php else: ?>
                <?php
                $sql_prestados = "SELECT COUNT(*) AS copias_prestadas FROM prestamos WHERE id_libro = ? AND estado = 'pendiente'";
                $stmt_prestados = $conn->prepare($sql_prestados);

                foreach ($libros as $libro):
                    $copias_prestadas = 0;
                    if ($stmt_prestados) {
                        $stmt_prestados->bind_param("i", $libro['id_libro']);
                        $stmt_prestados->execute();
                        $result_prestados = $stmt_prestados->get_result();
                        if ($result_prestados->num_rows > 0) {
                            $row = $result_prestados->fetch_assoc();
                            $copias_prestadas = $row['copias_prestadas'];
                        }
                    }

                    $copias_disponibles = $libro['cantidad_copias'] - $copias_prestadas;
                    $clase_disponibilidad = ($copias_disponibles > 0) ? '' : 'unavailable';
                    $texto_disponibilidad = ($copias_disponibles > 0)
                        ? "Disponibles: " . $copias_disponibles
                        : "Ocupado";

                    // Determinar si el libro es un favorito del usuario
                    $is_favorite = in_array($libro['id_libro'], $favoritos);
                    $star_class = $is_favorite ? 'fa-solid' : 'fa-regular';
                    ?>
                    <div class="book-card">
                        <button class="favorite-btn <?php echo $is_favorite ? 'active' : ''; ?>" data-id-libro="<?php echo $libro['id_libro']; ?>">
                            <i class="fa-star <?php echo $star_class; ?>"></i>
                        </button>
                        <img src="<?php echo htmlspecialchars($libro['portada_url']); ?>"
                             alt="Portada de <?php echo htmlspecialchars($libro['titulo']); ?>"
                             data-id-libro="<?php echo $libro['id_libro']; ?>" class="book-image">
                        <h3><?php echo htmlspecialchars($libro['titulo']); ?></h3>
                        <p>Autor: <?php echo htmlspecialchars($libro['autor']); ?></p>
                        <p>Género: <?php echo htmlspecialchars($libro['genero']); ?></p>
                        <p>Ubicación: <?php echo htmlspecialchars($libro['ubicacion']); ?></p>
                        <span class="availability <?php echo $clase_disponibilidad; ?>">
                            <?php echo $texto_disponibilidad; ?>
                        </span>
                    </div>
                <?php endforeach;
                if ($stmt_prestados) {
                    $stmt_prestados->close();
                }
                $conn->close();
                ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="bookModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <div class="modal-body">
                <div class="modal-image-container">
                    <img id="modal-image" class="modal-image" src="" alt="Portada del libro">
                </div>
                <div class="modal-info-container">
                    <h2 id="modal-title" class="modal-title"></h2>
                    <p id="modal-description" class="modal-description"></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Lógica para el modal de descripción del libro
        const modal = document.getElementById('bookModal');
        const bookImages = document.querySelectorAll('.book-image');
        const closeBtn = document.querySelector('.close-button');

        // Función para abrir la modal (AHORA SIN ARGUMENTOS DE TEXTO LARGO)
        function showBookModal(title, imageUrl, description) {
            document.getElementById('modal-title').textContent = title;
            document.getElementById('modal-image').src = imageUrl;
            document.getElementById('modal-description').textContent = description;
            modal.style.display = 'block';
        }

        // Lógica para obtener los datos del libro con AJAX y luego mostrar la modal
        bookImages.forEach(image => {
            image.addEventListener('click', function() {
                const bookId = this.dataset.idLibro;
                
                // Realizar la solicitud al servidor para obtener la descripción
                fetch(`../includes/get_book_details.php?id_libro=${bookId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            // Si la solicitud fue exitosa, mostrar la modal
                            showBookModal(data.data.titulo, data.data.portada_url, data.data.descripcion);
                        } else {
                            // Manejar el error si el libro no se encuentra
                            console.error('Error:', data.message);
                            alert('No se pudo cargar la descripción del libro.');
                        }
                    })
                    .catch(error => {
                        // Manejar errores de la red o del servidor
                        console.error('Error de red:', error);
                        alert('Ocurrió un error al conectar con el servidor.');
                    });
            });
        });

        function closeBookModal() {
            modal.style.display = 'none';
        }

        closeBtn.addEventListener('click', closeBookModal);
        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeBookModal();
            }
        });

        // Lógica para el botón de favoritos (AJAX)
        document.querySelectorAll('.favorite-btn').forEach(button => {
            button.addEventListener('click', function() {
                const idLibro = this.dataset.idLibro;
                const isFavorite = this.classList.contains('active');
                const action = isFavorite ? 'remove' : 'add';
                const icon = this.querySelector('i');

                // Enviar la solicitud al servidor
                fetch('add_to_favorites.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_libro=${idLibro}&action=${action}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Cambiar la clase para actualizar el estilo visual
                        this.classList.toggle('active', !isFavorite);
                        icon.classList.toggle('fa-solid', !isFavorite);
                        icon.classList.toggle('fa-regular', isFavorite);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Hubo un error al procesar tu solicitud.');
                });
            });
        });
    </script>
</body>
</html>