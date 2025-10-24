<?php 
require 'config.php'; 

// Si ya está logueado, redirigir al index
if ($USUARIO_ACTUAL_ROL != 'Invitado') {
    header('Location: index.php');
    exit();
}

// --- Lógica de Procesamiento de Login ---
$error_login = '';
$tipo_login = isset($_GET['accion']) ? $_GET['accion'] : (isset($_POST['accion']) ? $_POST['accion'] : 'form');

if ($tipo_login == 'login') {
    $nombre_usuario = $_POST['nombre_usuario'];
    $contrasena = $_POST['contrasena'];

    // Consulta la DB
    $stmt = $conn->prepare("SELECT u.usuario_id, u.nombre_usuario, u.rol, u.exportador_id 
                             FROM Usuarios u WHERE u.nombre_usuario = ? AND u.contrasena = ?");
    $stmt->bind_param("ss", $nombre_usuario, $contrasena); // Nota: Usamos texto plano por la limitación del tiempo
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
        // Éxito: Crear sesión
        $_SESSION['usuario'] = [
            'id' => $user['usuario_id'],
            'usuario' => $user['nombre_usuario'],
            'rol' => $user['rol'],
            'exportador_id' => $user['exportador_id'] ?? 0 
        ];
        header('Location: index.php');
        exit();
    } else {
        $error_login = 'Nombre de usuario o contraseña incorrectos.';
    }
} 
// --- Lógica de Acceso Rápido (DEMO) ---
elseif ($tipo_login == 'demo') {
    $rol_demo = $_GET['rol'];

    // Para el demo, hacemos una consulta rápida para obtener un usuario de ese rol.
    $stmt = $conn->prepare("SELECT usuario_id, nombre_usuario, rol, exportador_id FROM Usuarios WHERE rol = ? LIMIT 1");
    $stmt->bind_param("s", $rol_demo);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
         $_SESSION['usuario'] = [
             'id' => $user['usuario_id'],
             'usuario' => $user['nombre_usuario'],
             'rol' => $user['rol'],
             'exportador_id' => $user['exportador_id'] ?? 0
         ];
        header('Location: index.php');
        exit();
    } else {
        $error_login = "No se encontró un usuario demo para el rol $rol_demo.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Operandiz - Iniciar Sesión</title>
    <style>
        /* INICIO: ESTILOS DE FONDO DE IMAGEN */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            /* Se ha reemplazado background-color: #f4f4f9; con la imagen de fondo */
            background-image: url('img/back.jpg'); /* ¡REEMPLAZA ESTO! */
            background-size: cover; /* Asegura que la imagen cubra todo el fondo */
            background-position: center; /* Centra la imagen */
            background-repeat: no-repeat; /* Evita que la imagen se repita */
            background-attachment: fixed; /* Mantiene la imagen fija al hacer scroll */
            
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0; 
        }
        /* FIN: ESTILOS DE FONDO DE IMAGEN */
        
        .login-card { 
            background: white; 
            padding: 40px; 
            border-radius: 10px; 
            /* Sombra para que destaque sobre el fondo */
            box-shadow: 0 8px 20px rgba(0,0,0,0.4); 
            max-width: 400px; 
            width: 100%; 
            position: relative; 
        }
        h1 { color: #008000; text-align: center; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        input[type="text"], input[type="password"] { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        .btn-login { width: 100%; padding: 12px; background-color: #008000; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; transition: background-color 0.3s; }
        .btn-login:hover { background-color: #006400; }
        .error { color: #dc3545; background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center; }

        /* Estilos para el Sidebar simulado en la esquina */
        .sidebar-demo { 
            position: absolute; 
            top: 0; left: 0; 
            background: rgba(0, 128, 0, 0.9); /* Usé RGBA para dar un ligero toque de transparencia */
            padding: 10px; 
            border-radius: 10px 0 10px 0; 
            z-index: 10;
        }
        .sidebar-demo a {
            color: white;
            text-decoration: none;
            padding: 5px 10px;
            margin: 0 5px;
            background: #006400;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
        }
        .sidebar-demo span { color: white; margin-right: 10px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="sidebar-demo">
            <span>Acceso Rápido:</span>
            <a href="login.php?accion=demo&rol=Administrador">Admin</a>
            <a href="login.php?accion=demo&rol=Exportador">Exportador</a>
            <a href="login.php?accion=demo&rol=MAG_Agrocalidad">MAG</a>
        </div>
        
        <h1>Operandiz - Ingreso</h1>

        <?php if ($error_login): ?>
            <div class="error"><?php echo $error_login; ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php?accion=login">
            <div class="form-group">
                <label for="nombre_usuario">Usuario:</label>
                <input type="text" id="nombre_usuario" name="nombre_usuario" required>
            </div>
            <div class="form-group">
                <label for="contrasena">Contraseña:</label>
                <input type="password" id="contrasena" name="contrasena" required>
            </div>
            <button type="submit" class="btn-login">Iniciar Sesión</button>
        </form>

        <p style="text-align: center; margin-top: 20px; font-size: 0.9em;">
            ¿Eres una nueva exportadora? <a href="register.php" style="color: #008000; text-decoration: none;">Regístrate aquí</a>.
        </p>
    </div>
</body>
</html>
<?php $conn->close(); ?>