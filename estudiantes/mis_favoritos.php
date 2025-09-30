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

// Obtener la lista de libros favoritos del usuario desde la base de datos
$sql = "SELECT libros.* FROM favoritos JOIN libros ON favoritos.id_libro = libros.id_libro WHERE favoritos.id_usuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();
$favoritos = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Favoritos - Biblioteca</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .no-favorites {
            text-align: center;
            padding: 50px;
            font-size: 1.2em;
            color: #777;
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
        .book-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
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
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1>Mis Libros Favoritos</h1>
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
        <?php if (empty($favoritos)): ?>
            <p class="no-favorites">No tienes libros en tu lista de favoritos todavía. ¡Explora el <a href="catalogo.php">catálogo</a> y añade algunos!</p>
        <?php else: ?>
            <div class="book-card-grid">
                <?php foreach ($favoritos as $libro): ?>
                    <div class="book-card">
                        <img src="<?php echo htmlspecialchars($libro['portada_url']); ?>" alt="Portada de <?php echo htmlspecialchars($libro['titulo']); ?>">
                        <h3><?php echo htmlspecialchars($libro['titulo']); ?></h3>
                        <p>Autor: <?php echo htmlspecialchars($libro['autor']); ?></p>
                        <p>Género: <?php echo htmlspecialchars($libro['genero']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>