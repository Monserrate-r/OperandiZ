<?php
require 'config.php';
verificar_autenticacion(); // Control de acceso

global $USUARIO_ACTUAL_ROL;

// --- 1. Restricción de Acceso (Solo Administrador) ---
if ($USUARIO_ACTUAL_ROL != 'Administrador') {
    mensaje_y_redirigir("Acceso denegado. Solo los Administradores pueden gestionar catálogos.", 'index.php');
}

// --- 2. Determinar la Tabla a Gestionar ---
$tabla_param = isset($_GET['tabla']) ? $_GET['tabla'] : 'Exportadores'; 
$es_exportador = ($tabla_param == 'Exportadores');

if ($es_exportador) {
    $nombre_tabla = 'Exportadores';
    $pk_campo = 'exportador_id';
    $nombre_principal = 'razon_social';
    $campo_secundario = 'ruc_exportador';
    $titulo = 'Gestión de Exportadores (Empresas)';
} else {
    $nombre_tabla = 'Productores';
    $pk_campo = 'productor_id';
    $nombre_principal = 'nombre_finca';
    $campo_secundario = 'ruc_productor';
    $titulo = 'Gestión de Productores (Fincas)';
}

// --- 3. Lógica de Manejo del Formulario (CREATE / UPDATE) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nombre = $_POST[$nombre_principal];
    $ruc = $_POST[$campo_secundario];
    $email = $_POST['email'];
    $estado_registro = $_POST['estado_registro']; // Nuevo campo
    $codigo_mag = $es_exportador ? null : $_POST['codigo_mag'];

    // Lógica CREATE/UPDATE
    if ($id > 0) {
        // UPDATE: Incluimos el nuevo campo estado_registro
        $sql = "UPDATE $nombre_tabla SET $nombre_principal = ?, $campo_secundario = ?, email = ?, estado_registro = ?";
        if (!$es_exportador) {
            $sql .= ", codigo_mag = ?";
        }
        $sql .= " WHERE $pk_campo = ?";
        
        $stmt = $conn->prepare($sql);
        if ($es_exportador) {
             $stmt->bind_param("sssi", $nombre, $ruc, $email, $estado_registro, $id);
        } else {
             $stmt->bind_param("sssssi", $nombre, $ruc, $email, $estado_registro, $codigo_mag, $id);
        }
        $msg_exito = "✅ Registro actualizado con éxito.";
    } else {
        // CREATE: Incluimos el nuevo campo estado_registro
        $campos_sql = "($nombre_principal, $campo_secundario, email, estado_registro" . (!$es_exportador ? ", codigo_mag" : "") . ")";
        $valores_sql = "(?, ?, ?, ?" . (!$es_exportador ? ", ?" : "") . ")";
        $sql = "INSERT INTO $nombre_tabla $campos_sql VALUES $valores_sql";
        
        $stmt = $conn->prepare($sql);
        if ($es_exportador) {
            $stmt->bind_param("ssss", $nombre, $ruc, $email, $estado_registro);
        } else {
            $stmt->bind_param("sssss", $nombre, $ruc, $email, $estado_registro, $codigo_mag);
        }
        $msg_exito = "✅ Nuevo registro creado con éxito.";
    }

    if ($stmt->execute()) {
        mensaje_y_redirigir($msg_exito, "admin_gestion.php?tabla=$tabla_param");
    } else {
        $error_msg = ($conn->errno == 1062) ? "Error: El RUC ya existe." : "Error al guardar: " . $stmt->error;
        mensaje_y_redirigir("❌ $error_msg", "admin_gestion.php?tabla=$tabla_param");
    }
    $stmt->close();
}

// --- 4. Lógica de Cambio de Estado (INACTIVAR/ACTIVAR) ---
if (isset($_GET['cambiar_estado_id'])) {
    $cambiar_estado_id = (int)$_GET['cambiar_estado_id'];
    $estado_actual = $_GET['estado_actual'];
    
    // Determina el nuevo estado
    $nuevo_estado = ($estado_actual == 'Activo') ? 'Inactivo' : 'Activo';
    
    $stmt = $conn->prepare("UPDATE $nombre_tabla SET estado_registro = ? WHERE $pk_campo = ?");
    $stmt->bind_param("si", $nuevo_estado, $cambiar_estado_id);
    
    if ($stmt->execute()) {
        mensaje_y_redirigir("🔄 Estado cambiado a **$nuevo_estado** con éxito.", "admin_gestion.php?tabla=$tabla_param");
    } else {
        mensaje_y_redirigir("❌ Error al cambiar el estado: " . $stmt->error, "admin_gestion.php?tabla=$tabla_param");
    }
    $stmt->close();
}


// --- 5. Lógica de Lectura (READ) y Precarga para Edición ---
$registros = $conn->query("SELECT * FROM $nombre_tabla ORDER BY estado_registro DESC, $nombre_principal ASC");

$registro_edicion = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM $nombre_tabla WHERE $pk_campo = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $registro_edicion = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Operandiz - <?php echo $titulo; ?></title>
    <style>
        /* Si el estilo original del texto "Operandiz" aplicaba un alto, 
   podrías usar una altura relativa al contenedor, o una fija.
*/

.logo-img {
    display: block; /* Asegura que la imagen ocupe su propio espacio */
    max-width: 100%; /* Evita que la imagen se desborde del sidebar */
    height: auto; /* Mantiene la proporción de la imagen */
    
    /* Opcional: Define una altura máxima si es necesario */
    max-height: 400px; 
    
    /* Opcional: Centrar la imagen dentro del contenedor .logo */
    margin: 10px auto; 
}

/* Opcional: Si el logo original tenía colores o padding que interfieren, 
   podrías necesitar limpiar o ajustar el contenedor padre si es necesario.
*/
.logo {
    padding: 5px 0; /* Ajusta el espaciado alrededor de la imagen */
    text-align: center;
}
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; background-color: #f4f4f9; }
        .contenedor { display: grid; grid-template-columns: 200px 1fr; min-height: 100vh; }
        .sidebar { background-color: #14a586ff; color: white; padding: 20px; }
        .sidebar h2 { color: white; border-bottom: 2px solid #5cb85c; padding-bottom: 10px; margin-top: 0; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 10px 0; margin-bottom: 5px; border-radius: 5px; transition: background-color 0.3s; }
        .sidebar a:hover { background-color: #006400; padding-left: 5px; }
        .sidebar .logout { margin-top: 20px; background-color: #dc3545; padding: 10px; text-align: center; }
        .sidebar .logout:hover { background-color: #c82333; }
        .contenido-principal { padding: 25px; }
        h1 { color: #800080; margin-top: 0; }
        form { background: #f9f9f9; padding: 25px; border: 1px solid #ddd; margin-bottom: 20px; max-width: 600px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type="text"], input[type="email"], select { width: 100%; padding: 10px; box-sizing: border-box; margin-top: 5px; border: 1px solid #ccc; border-radius: 4px; }
        .btn-submit { background-color: #800080; color: white; padding: 10px; cursor: pointer; border: none; margin-top: 15px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background-color: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; font-size: 14px; }
        th { background-color: #f2e7f2; color: #800080; }
        .btn-edit { background-color: #ffc107; color: black; padding: 5px 10px; text-decoration: none; border-radius: 3px; margin-right: 5px; font-size: 12px; }
        .btn-toggle { background-color: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; margin-right: 5px; font-size: 12px; }
        .estado-Activo { background-color: #d4edda; color: #155724; padding: 3px 6px; border-radius: 3px; font-weight: bold; }
        .estado-Inactivo { background-color: #f8d7da; color: #721c24; padding: 3px 6px; border-radius: 3px; font-weight: bold; }
    </style>
</head>
<body>

    <div class="contenedor">
        <div class="sidebar">
            <div class="logo">
    <img src="img/logo-operandiz.png" alt="Logo Operandiz" class="logo-img">
</div>
            <div class="menu">
                <a href="index.php"> Listado de Envíos</a>
                <a href="create.php"> Registrar Exportación</a>
                <hr style="border-color: #5cb85c;">
                <a href="admin_gestion.php?tabla=Exportadores" style="<?php if($es_exportador) echo 'background-color: #006400;'; ?>"> Gestión Exportadores</a>
                <a href="admin_gestion.php?tabla=Productores" style="<?php if(!$es_exportador) echo 'background-color: #006400;'; ?>"> Gestión Productores</a>
            </div>
            <a href="logout.php" class="logout"> Cerrar Sesión</a>
        </div>
        
        <div class="contenido-principal">
            <h1><?php echo $titulo; ?></h1>

            <h2><?php echo ($registro_edicion ? 'Modificar' : 'Crear Nuevo'); ?> Registro</h2>
            <form method="POST">
                <input type="hidden" name="id" value="<?php echo $registro_edicion ? $registro_edicion[$pk_campo] : 0; ?>">

                <label for="<?php echo $nombre_principal; ?>"><?php echo $es_exportador ? 'Razón Social' : 'Nombre de la Finca'; ?>:</label>
                <input type="text" name="<?php echo $nombre_principal; ?>" required 
                    value="<?php echo $registro_edicion ? htmlspecialchars($registro_edicion[$nombre_principal]) : ''; ?>">

                <label for="<?php echo $campo_secundario; ?>">RUC:</label>
                <input type="text" name="<?php echo $campo_secundario; ?>" required 
                    value="<?php echo $registro_edicion ? htmlspecialchars($registro_edicion[$campo_secundario]) : ''; ?>" maxlength="13">
                    
                <?php if (!$es_exportador): ?>
                    <label for="codigo_mag">Código MAG:</label>
                    <input type="text" name="codigo_mag" 
                        value="<?php echo $registro_edicion ? htmlspecialchars($registro_edicion['codigo_mag']) : ''; ?>">
                <?php endif; ?>

                <label for="email">Email de Contacto:</label>
                <input type="email" name="email" required 
                    value="<?php echo $registro_edicion ? htmlspecialchars($registro_edicion['email']) : ''; ?>">
                    
                <label for="estado_registro">Estado:</label>
                <select name="estado_registro" required>
                    <option value="Activo" <?php if ($registro_edicion && $registro_edicion['estado_registro'] == 'Activo') echo 'selected'; ?>>Activo</option>
                    <option value="Inactivo" <?php if ($registro_edicion && $registro_edicion['estado_registro'] == 'Inactivo') echo 'selected'; ?>>Inactivo</option>
                </select>

                <button type="submit" class="btn-submit"><?php echo $registro_edicion ? 'Guardar Cambios' : 'Registrar'; ?></button>
                <?php if ($registro_edicion): ?>
                    <a href="admin_gestion.php?tabla=<?php echo $tabla_param; ?>" style="margin-left: 10px;">Cancelar Edición</a>
                <?php endif; ?>
            </form>


            <h2>Lista de Registros</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Estado</th>
                        <th><?php echo $es_exportador ? 'Razón Social' : 'Finca / Nombre'; ?></th>
                        <th>RUC</th>
                        <?php if (!$es_exportador): ?>
                            <th>Código MAG</th>
                        <?php endif; ?>
                        <th>Email</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($registros->num_rows > 0): ?>
                        <?php while($row = $registros->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row[$pk_campo]; ?></td>
                                <td><span class="estado-<?php echo $row['estado_registro']; ?>"><?php echo htmlspecialchars($row['estado_registro']); ?></span></td>
                                <td><?php echo htmlspecialchars($row[$nombre_principal]); ?></td>
                                <td><?php echo htmlspecialchars($row[$campo_secundario]); ?></td>
                                <?php if (!$es_exportador): ?>
                                    <td><?php echo htmlspecialchars($row['codigo_mag'] ?? 'N/A'); ?></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td>
                                    <a href="admin_gestion.php?tabla=<?php echo $tabla_param; ?>&edit_id=<?php echo $row[$pk_campo]; ?>" class="btn-edit">Editar</a>
                                    
                                    <?php 
                                    $nuevo_estado = ($row['estado_registro'] == 'Activo') ? 'Inactivo' : 'Activo';
                                    $texto_btn = ($row['estado_registro'] == 'Activo') ? 'Inactivar' : 'Activar';
                                    $confirm_msg = ($row['estado_registro'] == 'Activo') ? 
                                        '¿Está seguro de INACTIVAR este registro? No podrá usarse en nuevas exportaciones.' :
                                        '¿Desea ACTIVAR este registro nuevamente?';
                                    ?>
                                    <a href="admin_gestion.php?tabla=<?php echo $tabla_param; ?>&cambiar_estado_id=<?php echo $row[$pk_campo]; ?>&estado_actual=<?php echo $row['estado_registro']; ?>" 
                                    onclick="return confirm('<?php echo $confirm_msg; ?>');" 
                                    class="btn-toggle"><?php echo $texto_btn; ?></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $es_exportador ? 6 : 7; ?>">No hay registros en esta tabla.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>