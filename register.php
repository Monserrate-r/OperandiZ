<?php 
require 'config.php'; 

$registro_exitoso = false;
$error_registro = '';
$nombre_usuario_guardado = '';
$rol_guardado = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Datos del formulario
    $rol = $_POST['rol'] ?? ''; 
    $razon_social = $_POST['razon_social'] ?? '';
    $ruc = $_POST['ruc'] ?? '';
    $email_empresa = $_POST['email_empresa'] ?? '';
    $nombre_usuario = $_POST['nombre_usuario'];
    $contrasena = $_POST['contrasena'];

    $nombre_usuario_guardado = $nombre_usuario;
    $rol_guardado = $rol;

    $exportador_id = null; 

    // 2. VALIDACIÓN y LÓGICA DE REGISTRO
    if ($rol == 'Exportador') {
        // Validación estricta solo para el rol Exportador
        if (empty($razon_social) || empty($ruc) || empty($email_empresa)) {
            $error_registro = "Error: La Razón Social, RUC y Email de la empresa son obligatorios para el rol 'Exportador'.";
        }

        if (empty($error_registro)) {
            try {
                // INICIO DE TRANSACCIÓN: Para crear Empresa y Usuario en una sola operación.
                $conn->begin_transaction();

                // 2A. CREAR LA NUEVA EXPORTADORA
                $stmt_empresa = $conn->prepare("INSERT INTO Exportadores (razon_social, ruc_exportador, email, estado_registro) VALUES (?, ?, ?, 'Activo')");
                $stmt_empresa->bind_param("sss", $razon_social, $ruc, $email_empresa);
                
                if (!$stmt_empresa->execute()) {
                    throw new Exception("Error al crear la Exportadora: " . $stmt_empresa->error);
                }
                $exportador_id = $conn->insert_id; 
                $stmt_empresa->close();

                // 2B. CREAR EL USUARIO ASOCIADO A LA EMPRESA
                $stmt_user = $conn->prepare("INSERT INTO Usuarios (nombre_usuario, contrasena, rol, exportador_id) VALUES (?, ?, ?, ?)");
                $stmt_user->bind_param("sssi", $nombre_usuario, $contrasena, $rol, $exportador_id);
                
                if (!$stmt_user->execute()) {
                    throw new Exception("Error al crear el Usuario: " . $stmt_user->error);
                }
                $stmt_user->close();

                $conn->commit();
                $registro_exitoso = true;

            } catch (Exception $e) {
                $conn->rollback();
                if ($conn->errno == 1062) { 
                    $error_registro = "Error: El RUC o el Nombre de Usuario ya existen. Por favor verifique.";
                } else {
                    $error_registro = "Error de Registro: " . $e->getMessage();
                }
            }
        }
    } else {
        // LÓGICA PARA ADMINISTRADOR o MAG_AGROCALIDAD (Solo crea el usuario sin asociar a empresa)
        try {
            $stmt_user = $conn->prepare("INSERT INTO Usuarios (nombre_usuario, contrasena, rol, exportador_id) VALUES (?, ?, ?, NULL)");
            $stmt_user->bind_param("sss", $nombre_usuario, $contrasena, $rol);
            
            if ($stmt_user->execute()) {
                $registro_exitoso = true;
            } else {
                 $error_registro = "Error al crear el Usuario: " . $stmt_user->error;
            }
            $stmt_user->close();

        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error_registro = "Error: El Nombre de Usuario ya existe.";
            } else {
                 $error_registro = "Error al registrar: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Operandiz - Registro de Usuario</title>
    <style>
        /* INICIO: ESTILOS DE FONDO DE IMAGEN */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            /* Se ha reemplazado background-color: #f4f4f9; con la imagen de fondo */
            background-image: url('img/back2.jpg'); /* ¡REEMPLAZA ESTO! */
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
        
        .register-card { 
            background: white; 
            padding: 40px; 
            border-radius: 10px; 
            /* Sombra para que destaque sobre el fondo */
            box-shadow: 0 8px 20px rgba(0,0,0,0.4); 
            max-width: 500px; 
            width: 100%; 
        }
        h1 { color: #008000; text-align: center; margin-bottom: 20px; }
        h2 { color: #5cb85c; text-align: center; margin-top: 20px; font-size: 1.1em; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        input[type="text"], input[type="password"], input[type="email"], select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        .btn-register { width: 100%; padding: 12px; background-color: #008000; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; transition: background-color 0.3s; }
        .btn-register:hover { background-color: #006400; }
        .error { color: #dc3545; background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .success { color: #155724; background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
    </style>
    <script>
        // JS para controlar la visibilidad y el requerimiento de los campos de la empresa
        function toggleEmpresaFields() {
            var rol = document.getElementById('rol').value;
            var empresaFields = document.getElementById('empresa_fields');

            // Campos a controlar
            var razonSocial = document.getElementById('razon_social');
            var ruc = document.getElementById('ruc');
            var emailEmpresa = document.getElementById('email_empresa');

            if (rol === 'Exportador') {
                empresaFields.style.display = 'block';
                // Hacer los campos obligatorios para el rol Exportador
                razonSocial.required = true;
                ruc.required = true;
                emailEmpresa.required = true;
            } else {
                empresaFields.style.display = 'none';
                // Remover el requerimiento para otros roles
                razonSocial.required = false;
                ruc.required = false;
                emailEmpresa.required = false;
            }
        }
        document.addEventListener('DOMContentLoaded', toggleEmpresaFields);
    </script>
</head>
<body>
    <div class="register-card">
        <h1>Registro de Nueva Exportadora / Usuario</h1>

        <?php if ($registro_exitoso): ?>
            <div class="success">
                <h2>✅ ¡Registro Completo!</h2>
                <p>El usuario **<?php echo htmlspecialchars($nombre_usuario_guardado); ?>** fue creado con el rol **<?php echo htmlspecialchars($rol_guardado); ?>**. Ahora puede <a href="login.php" style="color: #008000;">iniciar sesión</a>.</p>
            </div>
        <?php else: ?>
            <?php if ($error_registro): ?>
                <div class="error"><?php echo $error_registro; ?></div>
            <?php endif; ?>

            <form method="POST">
                
                <h2 style="color: #008000; font-size: 1.2em; margin-top: 0;">Asignación de Rol</h2>
                <div class="form-group">
                    <label for="rol">Seleccione su Rol:</label>
                    <select id="rol" name="rol" onchange="toggleEmpresaFields()" required>
                        <option value="">-- Seleccione Rol --</option>
                        <option value="Exportador" <?php if ($rol_guardado == 'Exportador') echo 'selected'; ?>>Exportador</option>
                        <option value="MAG_Agrocalidad" <?php if ($rol_guardado == 'MAG_Agrocalidad') echo 'selected'; ?>>MAG / Agrocalidad</option>
                        <option value="Administrador" <?php if ($rol_guardado == 'Administrador') echo 'selected'; ?>>Administrador</option>
                    </select>
                </div>

                <div id="empresa_fields">
                    <h2 style="color: #5cb85c;">Datos de la Empresa Exportadora</h2>
                    <div class="form-group">
                        <label for="razon_social">Razón Social:</label>
                        <input type="text" id="razon_social" name="razon_social" value="<?php echo htmlspecialchars($_POST['razon_social'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="ruc">RUC:</label>
                        <input type="text" id="ruc" name="ruc" maxlength="13" value="<?php echo htmlspecialchars($_POST['ruc'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="email_empresa">Email:</label>
                        <input type="email" id="email_empresa" name="email_empresa" value="<?php echo htmlspecialchars($_POST['email_empresa'] ?? ''); ?>">
                    </div>
                </div>

                <h2 style="color: #5cb85c;">Creación de Usuario (Acceso)</h2>
                <div class="form-group">
                    <label for="nombre_usuario">Nombre de Usuario:</label>
                    <input type="text" name="nombre_usuario" required value="<?php echo htmlspecialchars($nombre_usuario_guardado); ?>">
                </div>
                <div class="form-group">
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" name="contrasena" required>
                </div>
                
                <button type="submit" class="btn-register">Completar Registro</button>
            </form>
        <?php endif; ?>

        <p style="text-align: center; margin-top: 20px; font-size: 0.9em;"><a href="login.php">Volver al Login</a></p>
    </div>
</body>
</html>
<?php $conn->close(); ?>