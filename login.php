<?php
// Iniciar la sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Incluir la conexión a la base de datos
include 'includes/db_connection.php';

$error_message = '';
$show_welcome_modal = true; // Variable de control para la modal de bienvenida

// Si el usuario ya está logueado, redirigirlo a su dashboard
if (isset($_SESSION['id_usuario'])) {
    if ($_SESSION['tipo_usuario'] === 'estudiante') {
        header("Location: estudiantes/dashboard.php");
    } elseif ($_SESSION['tipo_usuario'] === 'docente') {
        header("Location: docentes/dashboard.php");
    } elseif ($_SESSION['tipo_usuario'] === 'bibliotecario') {
        header("Location: bibliotecario/dashboard.php");
    } elseif ($_SESSION['tipo_usuario'] === 'administrador') {
        header("Location: admin/dashboard.php");
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $correo = $_POST['correo'];
    $contrasena = $_POST['contrasena'];

    // Asegurarse de que los campos no estén vacíos
    if (empty($correo) || empty($contrasena)) {
        $error_message = "Por favor, complete todos los campos.";
        $show_welcome_modal = false;
    } else {
        // Preparar la consulta SQL para evitar inyección SQL
        $sql = "SELECT id_usuario, nombre, contrasena, tipo_usuario FROM usuarios WHERE correo = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $correo);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                // Verificar la contraseña cifrada
                if (password_verify($contrasena, $user['contrasena'])) {
                    // Iniciar sesión y guardar los datos del usuario
                    $_SESSION['id_usuario'] = $user['id_usuario'];
                    $_SESSION['nombre_usuario'] = $user['nombre'];
                    $_SESSION['tipo_usuario'] = $user['tipo_usuario'];

                    // Redirigir según el tipo de usuario
                    // ¡AQUÍ ESTÁ EL CAMBIO CRUCIAL!
                    if ($user['tipo_usuario'] === 'estudiante') {
                        header("Location: estudiantes/dashboard.php");
                    } elseif ($user['tipo_usuario'] === 'docente') {
                        header("Location: docentes/dashboard.php");
                    } elseif ($user['tipo_usuario'] === 'bibliotecario') {
                        header("Location: bibliotecario/dashboard.php");
                    } elseif ($user['tipo_usuario'] === 'administrador') {
                        header("Location: admin/dashboard.php");
                    }
                    exit();
                } else {
                    $error_message = "Contraseña incorrecta. Inténtalo de nuevo.";
                    $show_welcome_modal = false;
                }
            } else {
                $error_message = "Correo electrónico no encontrado.";
                $show_welcome_modal = false;
            }
            $stmt->close();
        } else {
            $error_message = "Error en la preparación de la consulta: " . $conn->error;
            $show_welcome_modal = false;
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Biblioteca</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos para el carrusel de fondo */
        .background-carousel {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .background-carousel img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            transition: opacity 2s ease-in-out;
        }

        .background-carousel img.active {
            opacity: 1;
        }

        /* Estilos para el overlay y el modal de bienvenida */
        .welcome-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
        }

        .welcome-modal {
            background-color: #F8F5E9;
            color: #4A4A4A;
            padding: 40px 60px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transform: scale(1);
            transition: transform 0.5s ease-in-out;
            animation: modal-bounce 1s ease-out;
        }

        @keyframes modal-bounce {
            0% { transform: scale(0.8); opacity: 0; }
            50% { transform: scale(1.05); opacity: 1; }
            100% { transform: scale(1); }
        }

        .welcome-modal .icon {
            font-size: 5rem;
            color: #8C5F40;
            margin-bottom: 20px;
            animation: icon-float 3s ease-in-out infinite;
        }

        @keyframes icon-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .welcome-modal h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            color: #5A4333;
            margin: 0;
        }

        .welcome-modal button {
            margin-top: 30px;
            background-color: #8C5F40;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .welcome-modal button:hover {
            background-color: #5A4333;
            transform: translateY(-2px);
        }

        .hidden-modal {
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="background-carousel">
        <img src="assets/bg-images/bg1.jpg" alt="Fondo de libros 1" class="active">
        <img src="assets/bg-images/bg2.jpg" alt="Fondo de libros 2">
        <img src="assets/bg-images/bg3.jpg" alt="Fondo de libros 3">
        <img src="assets/bg-images/bg4.jpg" alt="Fondo de libros 4">
        <img src="assets/bg-images/bg5.jpg" alt="Fondo de libros 5">
    </div>

    <?php if ($show_welcome_modal): ?>
    <div id="welcome-modal-overlay" class="welcome-overlay">
        <div class="welcome-modal">
            <i class="fas fa-book-open icon"></i>
            <h1>Biblioteca</h1>
            <button id="start-button">Presiona para Iniciar</button>
        </div>
    </div>
    <?php endif; ?>

    <div class="login-container">
        <h2>Iniciar Sesión</h2>
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="correo">Correo Electrónico:</label>
                <input type="email" id="correo" name="correo" required>
            </div>
            <div class="form-group">
                <label for="contrasena">Contraseña:</label>
                <input type="password" id="contrasena" name="contrasena" required>
            </div>
            <button type="submit" class="btn">Acceder</button>
        </form>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Lógica para el carrusel de fondo
            const carousel = document.querySelector('.background-carousel');
            const images = carousel.querySelectorAll('img');
            let currentImage = 0;

            function changeImage() {
                images[currentImage].classList.remove('active');
                currentImage = (currentImage + 1) % images.length;
                images[currentImage].classList.add('active');
            }

            setInterval(changeImage, 5000); // Cambia la imagen cada 5 segundos

            // Lógica para el modal de bienvenida
            const welcomeModalOverlay = document.getElementById('welcome-modal-overlay');
            const startButton = document.getElementById('start-button');
            const loginContainer = document.querySelector('.login-container');

            const showModal = <?php echo json_encode($show_welcome_modal); ?>;
            if (showModal) {
                // Muestra la modal solo si no hay errores
                welcomeModalOverlay.style.display = 'flex';
                loginContainer.style.display = 'none';

                startButton.addEventListener('click', () => {
                    welcomeModalOverlay.classList.add('hidden-modal');
                    // Oculta el overlay después de la transición
                    setTimeout(() => {
                        welcomeModalOverlay.style.display = 'none';
                        loginContainer.style.display = 'block';
                    }, 500); // Coincide con la duración de la transición
                });
            } else {
                 // Si hay un error, el formulario se muestra directamente
                if (welcomeModalOverlay) {
                    welcomeModalOverlay.style.display = 'none';
                }
                loginContainer.style.display = 'block';
            }
        });
    </script>
</body>
</html>