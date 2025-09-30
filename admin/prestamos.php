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

$mensaje = '';
if(isset($_GET['mensaje'])) {
    $mensaje = htmlspecialchars($_GET['mensaje']);
}

// Lógica para registrar un nuevo préstamo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_prestamo'])) {
    $id_libro = $_POST['id_libro'];
    $id_usuario = $_POST['id_usuario'];
    $fecha_prestamo = $_POST['fecha_prestamo'];
    $fecha_vencimiento = $_POST['fecha_vencimiento'];

    $sql_disponibilidad = "SELECT cantidad_copias FROM libros WHERE id_libro = ?";
    $stmt_disp = $conn->prepare($sql_disponibilidad);
    if ($stmt_disp === false) {
        $mensaje = "Error al preparar la consulta de disponibilidad: " . $conn->error;
    } else {
        $stmt_disp->bind_param("i", $id_libro);
        $stmt_disp->execute();
        $result_disp = $stmt_disp->get_result();
        $libro_disp = $result_disp->fetch_assoc();
        $stmt_disp->close();

        if ($libro_disp['cantidad_copias'] > 0) {
            $conn->begin_transaction();

            try {
                $sql_prestamo = "INSERT INTO prestamos (id_libro, id_usuario, fecha_prestamo, fecha_vencimiento, estado) VALUES (?, ?, ?, ?, 'pendiente')";
                $stmt_prestamo = $conn->prepare($sql_prestamo);
                if ($stmt_prestamo === false) {
                    throw new Exception("Error al preparar la consulta de préstamo: " . $conn->error);
                }

                $stmt_prestamo->bind_param("iiss", $id_libro, $id_usuario, $fecha_prestamo, $fecha_vencimiento);
                $stmt_prestamo->execute();
                $stmt_prestamo->close();

                $sql_update_libro = "UPDATE libros SET cantidad_copias = cantidad_copias - 1 WHERE id_libro = ?";
                $stmt_update = $conn->prepare($sql_update_libro);
                if ($stmt_update === false) {
                    throw new Exception("Error al preparar la consulta de actualización de libro: " . $conn->error);
                }
                $stmt_update->bind_param("i", $id_libro);
                $stmt_update->execute();
                $stmt_update->close();

                $conn->commit();
                $mensaje = "Préstamo registrado exitosamente.";
            } catch (Exception $e) {
                $conn->rollback();
                $mensaje = "Error al registrar el préstamo: " . $e->getMessage();
            }
        } else {
            $mensaje = "El libro no tiene copias disponibles para préstamo.";
        }
    }
    header("Location: prestamos.php?mensaje=" . urlencode($mensaje));
    exit();
}

// Lógica para procesar la calificación de la devolución desde la modal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['calificar_devolucion'])) {
    $id_prestamo = $_POST['id_prestamo'];
    $calificacion = $_POST['calificacion']; // Ya es el texto (Excelente, Malo, etc.)
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';
    $fecha_devolucion = date('Y-m-d H:i:s');
    
    // Iniciar transacción
    $conn->begin_transaction();

    try {
        // Obtener el ID del libro asociado al préstamo
        $sql_libro_id = "SELECT id_libro FROM prestamos WHERE id_prestamo = ?";
        $stmt_libro_id = $conn->prepare($sql_libro_id);
        $stmt_libro_id->bind_param("i", $id_prestamo);
        $stmt_libro_id->execute();
        $result_libro_id = $stmt_libro_id->get_result();
        $libro_id = $result_libro_id->fetch_assoc()['id_libro'];
        $stmt_libro_id->close();
        
        // CORRECCIÓN: Actualizar la tabla 'prestamos' directamente con la calificación y observaciones
        $sql_prestamo = "UPDATE prestamos SET fecha_devolucion = ?, estado = 'devuelto', calificacion = ?, observaciones = ? WHERE id_prestamo = ?";
        $stmt_prestamo = $conn->prepare($sql_prestamo);
        if ($stmt_prestamo === false) {
            throw new Exception("Error al preparar la consulta de devolución: " . $conn->error);
        }
        $stmt_prestamo->bind_param("sssi", $fecha_devolucion, $calificacion, $observaciones, $id_prestamo);
        $stmt_prestamo->execute();
        $stmt_prestamo->close();
        
        // Actualizar la cantidad de copias del libro, sumando 1
        $sql_libro = "UPDATE libros SET cantidad_copias = cantidad_copias + 1 WHERE id_libro = ?";
        $stmt_libro = $conn->prepare($sql_libro);
        $stmt_libro->bind_param("i", $libro_id);
        $stmt_libro->execute();
        $stmt_libro->close();
        
        $conn->commit();
        $mensaje = "Devolución registrada y calificada correctamente.";

    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error al procesar la devolución: " . $e->getMessage();
    }
    header("Location: prestamos.php?mensaje=" . urlencode($mensaje));
    exit();
}

// Obtener libros disponibles para el formulario
$sql_libros = "SELECT id_libro, titulo, cantidad_copias FROM libros WHERE cantidad_copias > 0";
$result_libros = $conn->query($sql_libros);
if ($result_libros === false) {
    $mensaje .= " Error al obtener libros: " . $conn->error;
}

$libros_disponibles = [];
if ($result_libros && $result_libros->num_rows > 0) {
    while($row = $result_libros->fetch_assoc()) {
        $libros_disponibles[] = $row;
    }
}

// Obtener usuarios (estudiantes y docentes) para el formulario
$sql_usuarios = "SELECT id_usuario, nombre, tipo_usuario FROM usuarios WHERE tipo_usuario = 'estudiante' OR tipo_usuario = 'docente'";
$result_usuarios = $conn->query($sql_usuarios);
if ($result_usuarios === false) {
    $mensaje .= " Error al obtener usuarios: " . $conn->error;
}

$usuarios_prestamo = [];
if ($result_usuarios && $result_usuarios->num_rows > 0) {
    while($row = $result_usuarios->fetch_assoc()) {
        $usuarios_prestamo[] = $row;
    }
}

// Lógica para la búsqueda
$search_query = "";
$sql_prestamos_pendientes = "
    SELECT p.id_prestamo, p.id_usuario, p.fecha_prestamo, p.fecha_vencimiento, 
           l.titulo AS titulo_libro, u.nombre AS nombre_usuario, u.tipo_usuario
    FROM prestamos p
    JOIN libros l ON p.id_libro = l.id_libro
    JOIN usuarios u ON p.id_usuario = u.id_usuario
    WHERE p.estado = 'pendiente'
";

if (isset($_GET['buscar']) && !empty(trim($_GET['buscar']))) {
    $search_query = trim($_GET['buscar']);
    $search_param = "%" . $search_query . "%";
    
    $sql_prestamos_pendientes .= " AND (l.titulo LIKE ? OR u.nombre LIKE ?)";
    $stmt_search = $conn->prepare($sql_prestamos_pendientes);
    
    if ($stmt_search === false) {
        $mensaje .= " Error al preparar la consulta de búsqueda: " . $conn->error;
    } else {
        $stmt_search->bind_param("ss", $search_param, $search_param);
        $stmt_search->execute();
        $result_prestamos = $stmt_search->get_result();
        $stmt_search->close();
    }
} else {
    $result_prestamos = $conn->query($sql_prestamos_pendientes);
    if ($result_prestamos === false) {
        $mensaje .= " Error al obtener préstamos: " . $conn->error;
    }
}

$prestamos_pendientes = [];
if ($result_prestamos && $result_prestamos->num_rows > 0) {
    while($row = $result_prestamos->fetch_assoc()) {
        $prestamos_pendientes[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Préstamos - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Estilos generales del modal, tabla y formularios existentes */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .form-grid .form-group {
            margin: 0;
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
        
        .return-btn {
            background-color: #008CBA;
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        .loan-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .loan-table th, .loan-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .loan-table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: bold;
        }

        .loan-table tr:hover {
            background-color: #f5f5f5;
        }

        .loan-table .actions {
            white-space: nowrap;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            padding-top: 60px;
            overflow-y: auto;
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 90%;
            max-width: 550px;
            border-radius: 10px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.25);
            animation: modal-open 0.4s ease-out;
        }
        @keyframes modal-open {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .close-button {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            transition: color 0.3s;
        }
        .close-button:hover,
        .close-button:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
        }

        .search-form .btn {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        /* ========================================
        ESTILOS REDISEÑADOS PARA EL MODAL DE CALIFICACIÓN
        ======================================== */
        .modal-body-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .form-group.calificacion-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .form-group.observaciones-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .checkbox-label-container {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px; /* Reducido para acercar el checkbox al texto */
            margin-top: 5px;
            font-size: 0.9em;
        }

        .modal-body-grid .btn {
            width: 100%;
            margin-top: 10px;
        }
        
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Gestión de Préstamos</h1>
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
        <?php if (!empty($mensaje)): ?>
            <p class="message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <h2>Registrar Nuevo Préstamo</h2>
        <form action="prestamos.php" method="POST">
            <div class="form-grid two-columns">
                <div class="form-group grid-item">
                    <label for="id_libro">Seleccionar Libro:</label>
                    <select id="id_libro" name="id_libro" required>
                        <option value="">Buscar libro...</option>
                        <?php foreach ($libros_disponibles as $libro): ?>
                            <option value="<?php echo htmlspecialchars($libro['id_libro']); ?>"><?php echo htmlspecialchars($libro['titulo']); ?> (Copias: <?php echo htmlspecialchars($libro['cantidad_copias']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group grid-item">
                    <label for="id_usuario">Seleccionar Usuario:</label>
                    <select id="id_usuario" name="id_usuario" required>
                        <option value="">Buscar usuario...</option>
                        <?php foreach ($usuarios_prestamo as $usuario): ?>
                            <option value="<?php echo htmlspecialchars($usuario['id_usuario']); ?>"><?php echo htmlspecialchars($usuario['nombre']) . ' (' . htmlspecialchars($usuario['tipo_usuario']) . ')'; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group grid-item">
                    <label for="fecha_prestamo">Fecha de Préstamo:</label>
                    <input type="date" id="fecha_prestamo" name="fecha_prestamo" required>
                </div>
                <div class="form-group grid-item">
                    <label for="fecha_vencimiento">Fecha de Vencimiento:</label>
                    <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="registrar_prestamo" class="btn">Registrar</button>
            </div>
        </form>

        <h2>Préstamos Pendientes</h2>
        <form action="prestamos.php" method="GET" class="search-form">
            <input type="text" name="buscar" placeholder="Buscar por libro o usuario..." value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit" class="btn">Buscar</button>
        </form>

        <table class="loan-table">
            <thead>
                <tr>
                    <th>Libro</th>
                    <th>Usuario</th>
                    <th>Tipo</th>
                    <th>Fecha de Préstamo</th>
                    <th>Fecha de Vencimiento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prestamos_pendientes as $prestamo): ?>
                    <tr class="<?php echo ($prestamo['tipo_usuario'] == 'docente') ? 'docente-row' : ''; ?>">
                        <td><?php echo htmlspecialchars($prestamo['titulo_libro']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['nombre_usuario']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['tipo_usuario']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['fecha_prestamo']); ?></td>
                        <td><?php echo htmlspecialchars($prestamo['fecha_vencimiento']); ?></td>
                        <td>
                            <button class="action-btn return-btn" data-id-prestamo="<?php echo $prestamo['id_prestamo']; ?>">Devolver</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($prestamos_pendientes)): ?>
                    <tr><td colspan="6">No se encontraron préstamos pendientes.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div id="calificarModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Calificar Devolución</h2>
            <form id="calificarForm" method="POST" action="prestamos.php">
                <input type="hidden" id="id_prestamo_modal" name="id_prestamo">
                
                <div class="modal-body-grid">
                    <div class="form-group calificacion-container">
                        <label for="calificacion">Calificación:</label>
                        <select id="calificacion" name="calificacion" required>
                            <option value="Excelente">Excelente</option>
                            <option value="Bueno">Bueno</option>
                            <option value="Regular">Regular</option>
                            <option value="Malo">Malo</option>
                        </select>
                    </div>
                    <div class="form-group observaciones-container">
                        <label for="observaciones">Observaciones:</label>
                        <textarea id="observaciones" name="observaciones" rows="4"></textarea>
                        <div class="checkbox-label-container">
                            <label for="no_observaciones">No hay observaciones</label>
                            <input type="checkbox" id="no_observaciones">
                        </div>
                    </div>
                    <button type="submit" name="calificar_devolucion" class="btn">Confirmar Devolución</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar Select2 en los selectores de libro y usuario
            $('#id_libro').select2({
                placeholder: "Buscar libro...",
                allowClear: true
            });
            $('#id_usuario').select2({
                placeholder: "Buscar usuario...",
                allowClear: true
            });

            const calificarModal = document.getElementById('calificarModal');
            const closeButton = calificarModal.querySelector('.close-button');
            const devolucionButtons = document.querySelectorAll('.return-btn');
            const idPrestamoInput = document.getElementById('id_prestamo_modal');
            const calificacionSelect = document.getElementById('calificacion');
            const observacionesTextarea = document.getElementById('observaciones');
            const noObservacionesCheckbox = document.getElementById('no_observaciones');

            // Función para limpiar y resetear el modal
            function resetModalForm() {
                calificacionSelect.value = 'Excelente';
                observacionesTextarea.value = '';
                noObservacionesCheckbox.checked = false;
            }

            devolucionButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const idPrestamo = button.getAttribute('data-id-prestamo');
                    idPrestamoInput.value = idPrestamo;
                    resetModalForm();
                    calificarModal.style.display = 'block';
                });
            });

            closeButton.addEventListener('click', () => {
                calificarModal.style.display = 'none';
                resetModalForm();
            });

            window.addEventListener('click', (e) => {
                if (e.target === calificarModal) {
                    calificarModal.style.display = 'none';
                    resetModalForm();
                }
            });

            noObservacionesCheckbox.addEventListener('change', () => {
                if (noObservacionesCheckbox.checked) {
                    observacionesTextarea.value = '';
                    observacionesTextarea.placeholder = 'Ninguna observación';
                    calificacionSelect.value = 'Excelente';
                    observacionesTextarea.disabled = true;
                } else {
                    observacionesTextarea.placeholder = '';
                    observacionesTextarea.disabled = false;
                }
            });

            // Lógica para que el texto de observaciones no se borre si el usuario lo ingresa
            // pero el checkbox se desmarca.
            observacionesTextarea.addEventListener('input', () => {
                if (observacionesTextarea.value.trim() !== '') {
                    noObservacionesCheckbox.checked = false;
                }
            });
            
            // Lógica para sincronizar la calificación con el checkbox
            calificacionSelect.addEventListener('change', () => {
                if (calificacionSelect.value === 'Excelente') {
                    noObservacionesCheckbox.checked = true;
                    observacionesTextarea.disabled = true;
                    observacionesTextarea.value = '';
                    observacionesTextarea.placeholder = 'Ninguna observación';
                } else {
                    noObservacionesCheckbox.checked = false;
                    observacionesTextarea.disabled = false;
                    observacionesTextarea.placeholder = '';
                }
            });

            // Sincronizar al cargar la modal
            if(calificacionSelect.value === 'Excelente') {
                noObservacionesCheckbox.checked = true;
                observacionesTextarea.disabled = true;
                observacionesTextarea.placeholder = 'Ninguna observación';
            }
        });
    </script>
</body>
</html>