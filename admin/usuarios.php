<?php
// Iniciar la sesión y verificar si el usuario es un administrador
session_start();

// Obtener el nombre del usuario de la sesión antes de cualquier otra lógica
$nombre_usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : '';

if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'administrador') {
    header("Location: ../login.php");
    exit();
}

// Incluir la conexión a la base de datos
include '../includes/db_connection.php';

$mensaje = '';
if(isset($_GET['mensaje'])) {
    $mensaje = htmlspecialchars($_GET['mensaje']);
}

// Lógica para registrar un nuevo usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_usuario'])) {
    $nombre = $_POST['nombre'];
    $correo = $_POST['correo'];
    $contrasena = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);
    $tipo_usuario = $_POST['tipo_usuario'];

    $sql = "INSERT INTO usuarios (nombre, correo, contrasena, tipo_usuario) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $nombre, $correo, $contrasena, $tipo_usuario);

    if ($stmt->execute()) {
        $mensaje = "Usuario registrado exitosamente.";
    } else {
        $mensaje = "Error al registrar el usuario: " . $conn->error;
    }
    $stmt->close();
}

// Lógica para eliminar un usuario
if (isset($_GET['eliminar_id'])) {
    $id_usuario = $_GET['eliminar_id'];
    $sql = "DELETE FROM usuarios WHERE id_usuario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_usuario);

    if ($stmt->execute()) {
        $mensaje = "Usuario eliminado exitosamente.";
    } else {
        $mensaje = "Error al eliminar el usuario: " . $conn->error;
    }
    $stmt->close();
    header("Location: usuarios.php?mensaje=" . urlencode($mensaje));
    exit();
}

// Lógica para la búsqueda de usuarios
$search_query = "";
$search_param = "";
$sql_select = "SELECT * FROM usuarios";

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['buscar'])) {
    $search_query = $_GET['buscar'];
    $search_param = "%" . $search_query . "%";
    
    $sql_select = "SELECT * FROM usuarios WHERE nombre LIKE ? OR correo LIKE ?";
    $stmt = $conn->prepare($sql_select);
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query($sql_select);
}

$usuarios = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        /* Estilos para los formularios en cuadrícula */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-grid .form-group {
            margin: 0;
        }

        /* Estilos de botones de acción */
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
        
        .view-history-btn {
            background-color: #008CBA;
            color: white;
        }
        
        .delete-btn {
            background-color: #f44336;
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        /* Estilos de la tabla de usuarios */
        .user-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .user-table th, .user-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .user-table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: bold;
        }

        .user-table tr:hover {
            background-color: #f5f5f5;
        }

        .user-table .actions {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Gestión de Usuarios</h1>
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
        <?php if (!empty($nombre_usuario)): ?>
            <div class="bienvenida-banner">
            </div>
        <?php endif; ?>

        <?php if (!empty($mensaje)): ?>
            <p class="message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <h2>Registrar Nuevo Usuario</h2>
        <form action="usuarios.php" method="POST">
            <div class="form-grid two-columns">
                <div class="form-group grid-item">
                    <label for="nombre">Nombre Completo:</label>
                    <input type="text" id="nombre" name="nombre" required>
                </div>
                <div class="form-group grid-item">
                    <label for="correo">Correo Electrónico:</label>
                    <input type="email" id="correo" name="correo" required>
                </div>
                <div class="form-group grid-item">
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" id="contrasena" name="contrasena" required>
                </div>
                <div class="form-group grid-item">
                    <label for="tipo_usuario">Tipo de Usuario:</label>
                    <select id="tipo_usuario" name="tipo_usuario">
                        <option value="estudiante">Estudiante</option>
                        <option value="docente">Docente</option>
                        <option value="administrador">Administrador</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="registrar_usuario" class="btn">Registrar</button>
            </div>
        </form>

        <h2>Listado de Usuarios</h2>
        <form action="usuarios.php" method="GET" class="search-form">
            <input type="text" name="buscar" placeholder="Buscar por nombre o correo..." value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit" class="btn">Buscar</button>
        </form>
        
        <table class="user-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Tipo de Usuario</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $usuario): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['correo']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['tipo_usuario']); ?></td>
                        <td class="actions">
                            <a href="prestamos_historial.php?id_usuario=<?php echo htmlspecialchars($usuario['id_usuario']); ?>" 
                               class="action-btn view-history-btn">Ver Historial</a>
                            <a href="usuarios.php?eliminar_id=<?php echo htmlspecialchars($usuario['id_usuario']); ?>" 
                               onclick="return confirm('¿Estás seguro de que quieres eliminar a este usuario?');" 
                               class="action-btn delete-btn">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($usuarios)): ?>
                    <tr><td colspan="4">No se encontraron usuarios.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>