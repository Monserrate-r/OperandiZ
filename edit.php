<?php 
require 'config.php'; 
verificar_autenticacion(); // Control de acceso

global $USUARIO_ACTUAL_ROL, $EXPORTADOR_ASOCIADO_ID;

$exportacion_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// --- 1. Obtener Datos Actuales y Verificar Acceso ---
if ($exportacion_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM Exportaciones WHERE exportacion_id = ?");
    $stmt->bind_param("i", $exportacion_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exportacion = $result->fetch_assoc();
    $stmt->close();

    if (!$exportacion) {
        mensaje_y_redirigir("Error: Exportación no encontrada.", 'index.php');
    }

    $puede_editar = ($exportacion['estado'] == 'Borrador');
    $es_administrador = ($USUARIO_ACTUAL_ROL == 'Administrador');

    if (!$es_administrador && !$puede_editar) {
        mensaje_y_redirigir("Acceso denegado: Solo se puede editar un envío en estado 'Borrador'.", 'index.php');
    }

    if ($USUARIO_ACTUAL_ROL == 'Exportador' && $exportacion['exportador_id'] != $EXPORTADOR_ASOCIADO_ID) {
        mensaje_y_redirigir("Acceso denegado: Solo puede editar sus propias exportaciones.", 'index.php');
    }

} else {
    mensaje_y_redirigir("ID de exportación no válido.", 'index.php');
}


// --- 2. Lógica de Manejo del Formulario (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!$es_administrador && $exportacion['estado'] != 'Borrador') {
        mensaje_y_redirigir("Error: El estado ya ha cambiado. No se puede modificar.", 'index.php');
    }

    $exportador_id = $_POST['exportador_id'];
    $productor_id = $_POST['productor_id'];
    $dae_numero = $_POST['dae_numero'];
    $marca = $_POST['marca'];
    $pais_destino = $_POST['pais_destino'];
    $total_cajas = (int)$_POST['total_cajas'];
    $fecha_embarque = $_POST['fecha_embarque'];
    
    // Al guardar, el estado se actualiza a 'Enviada' 
    $nuevo_estado = 'Enviada';

    $stmt = $conn->prepare("UPDATE Exportaciones SET 
        exportador_id = ?, productor_id = ?, dae_numero = ?, marca = ?, 
        pais_destino = ?, total_cajas = ?, fecha_embarque = ?, estado = ?
        WHERE exportacion_id = ?");
    
    $stmt->bind_param("iississis", 
        $exportador_id, $productor_id, $dae_numero, $marca, $pais_destino, 
        $total_cajas, $fecha_embarque, $nuevo_estado, $exportacion_id);

    if ($stmt->execute()) {
        mensaje_y_redirigir("✅ Exportación #{$exportacion_id} actualizada. Estado cambiado a **Enviada**.", 'index.php');
    } else {
        mensaje_y_redirigir("❌ Error al actualizar: " . $stmt->error, "edit.php?id=$exportacion_id");
    }
    $stmt->close();
}

// --- 3. Obtener datos para Dropdowns ---
$exportadores = $conn->query("SELECT exportador_id, razon_social FROM Exportadores");
$productores = $conn->query("SELECT productor_id, nombre_finca FROM Productores");

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Operandiz - Editar Exportación</title>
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
        .sidebar { background-color: #3bcfbcff; color: white; padding: 20px; }
        .sidebar h2 { color: white; border-bottom: 2px solid #5cb85c; padding-bottom: 10px; margin-top: 0; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 10px 0; margin-bottom: 5px; border-radius: 5px; transition: background-color 0.3s; }
        .sidebar a:hover { background-color: #006400; padding-left: 5px; }
        .sidebar .logout { margin-top: 20px; background-color: #dc3545; padding: 10px; text-align: center; }
        .sidebar .logout:hover { background-color: #c82333; }
        .contenido-principal { padding: 25px; }
        h1 { color: #008000; margin-top: 0; }
        form { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; max-width: 800px; margin-top: 20px; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        label { font-weight: bold; margin-bottom: 5px; display: block; }
        input, select { width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .full-width { grid-column: 1 / 3; }
        .btn-submit { background-color: #007bff; color: white; padding: 12px; cursor: pointer; border: none; border-radius: 4px; font-size: 16px; transition: background-color 0.3s; }
        .btn-submit:hover { background-color: #0056b3; }
        .alert { background: #fff3cd; border: 1px solid #ffeeba; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #856404; font-weight: bold; }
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
                <?php if ($USUARIO_ACTUAL_ROL == 'Administrador' || $USUARIO_ACTUAL_ROL == 'Exportador'): ?>
                    <a href="create.php"> Registrar Exportación</a>
                <?php endif; ?>
                <?php if ($USUARIO_ACTUAL_ROL == 'Administrador'): ?>
                    <hr style="border-color: #5cb85c;">
                    <a href="admin_gestion.php?tabla=Exportadores"> Gestión Exportadores</a>
                    <a href="admin_gestion.php?tabla=Productores"> Gestión Productores</a>
                <?php endif; ?>
            </div>
            <a href="logout.php" class="logout"> Cerrar Sesión</a>
        </div>
        
        <div class="contenido-principal">
            <h1>Editar Declaración de Exportación (DAE No. <?php echo htmlspecialchars($exportacion['dae_numero']); ?>)</h1>
            
            <?php if ($exportacion['estado'] != 'Borrador' && !$es_administrador): ?>
                <div class="alert">
                    **ATENCIÓN:** Esta exportación ya está en estado **<?php echo $exportacion['estado']; ?>**. Solo un administrador puede forzar la edición.
                </div>
            <?php endif; ?>

            <form method="POST">
                <div>
                    <label for="exportador_id">Exportador (RUC):</label>
                    <select name="exportador_id" required <?php if (!$puede_editar && !$es_administrador) echo 'disabled'; ?>>
                        <?php while($row = $exportadores->fetch_assoc()): ?>
                            <option value="<?php echo $row['exportador_id']; ?>" 
                                    <?php if ($row['exportador_id'] == $exportacion['exportador_id']) echo 'selected'; ?>
                                    <?php if ($USUARIO_ACTUAL_ROL == 'Exportador' && $row['exportador_id'] != $EXPORTADOR_ASOCIADO_ID && !$es_administrador) echo 'disabled'; ?>
                            >
                                <?php echo htmlspecialchars($row['razon_social']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label for="productor_id">Productor (Finca):</label>
                    <select name="productor_id" required <?php if (!$puede_editar && !$es_administrador) echo 'disabled'; ?>>
                        <?php while($row = $productores->fetch_assoc()): ?>
                            <option value="<?php echo $row['productor_id']; ?>" <?php if ($row['productor_id'] == $exportacion['productor_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($row['nombre_finca']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div>
                    <label for="dae_numero">Número DAE (Ecuapass):</label>
                    <input type="text" name="dae_numero" required value="<?php echo htmlspecialchars($exportacion['dae_numero']); ?>" <?php if (!$puede_editar && !$es_administrador) echo 'readonly'; ?>>
                </div>
                <div>
                    <label for="marca">Marca Comercial:</label>
                    <input type="text" name="marca" required value="<?php echo htmlspecialchars($exportacion['marca']); ?>" <?php if (!$puede_editar && !$es_administrador) echo 'readonly'; ?>>
                </div>

                <div>
                    <label for="pais_destino">País Destino:</label>
                    <input type="text" name="pais_destino" required value="<?php echo htmlspecialchars($exportacion['pais_destino']); ?>" <?php if (!$puede_editar && !$es_administrador) echo 'readonly'; ?>>
                </div>
                <div>
                    <label for="total_cajas">Total de Cajas:</label>
                    <input type="number" name="total_cajas" required min="100" value="<?php echo htmlspecialchars($exportacion['total_cajas']); ?>" <?php if (!$puede_editar && !$es_administrador) echo 'readonly'; ?>>
                </div>
                
                <div class="full-width">
                    <label for="fecha_embarque">Fecha Estimada de Embarque:</label>
                    <input type="date" name="fecha_embarque" required value="<?php echo htmlspecialchars($exportacion['fecha_embarque']); ?>" <?php if (!$puede_editar && !$es_administrador) echo 'readonly'; ?>>
                </div>

                <?php if ($puede_editar || $es_administrador): ?>
                    <div class="full-width">
                        <button type="submit" class="btn-submit">Guardar y Enviar a Revisión</button>
                    </div>
                <?php endif; ?>
            </form>
            <p><a href="index.php">Volver al Listado</a></p>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>