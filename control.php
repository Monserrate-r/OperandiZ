<?php 
require 'config.php'; 
verificar_autenticacion(); // Control de acceso

global $USUARIO_ACTUAL_ROL;

$exportacion_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// --- 1. Restricción de Acceso (Solo Admin y MAG_Agrocalidad) ---
if ($USUARIO_ACTUAL_ROL != 'Administrador' && $USUARIO_ACTUAL_ROL != 'MAG_Agrocalidad') {
    mensaje_y_redirigir("Acceso denegado: Su rol no tiene permisos de control.", 'index.php');
}

// --- 2. Obtener Datos Actuales ---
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
} else {
    mensaje_y_redirigir("ID de exportación no válido.", 'index.php');
}


// --- 3. Lógica de Manejo del Formulario (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST['accion'];
    $nuevo_estado = '';
    $motivo = null;
    $certificado = null;

    if ($accion == 'aprobar') {
        $nuevo_estado = 'Aprobada';
        $certificado = $_POST['certificado_agrocalidad'];
        if (empty($certificado)) {
            mensaje_y_redirigir("Debe ingresar un número de certificado para aprobar.", "control.php?id=$exportacion_id");
        }
    } elseif ($accion == 'rechazar') {
        $nuevo_estado = 'Rechazada';
        $motivo = $_POST['motivo_control'];
        if (empty($motivo)) {
            mensaje_y_redirigir("Debe especificar el motivo del rechazo.", "control.php?id=$exportacion_id");
        }
    } elseif ($accion == 'anular') { // DELETE LÓGICO
        $nuevo_estado = 'Anulada';
        $motivo = $_POST['motivo_control'];
        if (empty($motivo)) {
            mensaje_y_redirigir("Debe especificar el motivo de anulación (Ej: Contaminación).", "control.php?id=$exportacion_id");
        }
    }

    // Ejecutar el UPDATE
    $stmt = $conn->prepare("UPDATE Exportaciones SET 
        estado = ?, 
        certificado_agrocalidad = ?, 
        motivo_anulacion = ? 
        WHERE exportacion_id = ?");
    
    $stmt->bind_param("sssi", $nuevo_estado, $certificado, $motivo, $exportacion_id);

    if ($stmt->execute()) {
        mensaje_y_redirigir("✅ Control de Exportación #{$exportacion_id} completado. Nuevo Estado: **{$nuevo_estado}**.");
    } else {
        mensaje_y_redirigir("❌ Error al actualizar el control: " . $stmt->error, "control.php?id=$exportacion_id");
    }
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Operandiz - Control y Certificación</title>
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
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; background-color: #000000ff; }
        .contenedor { display: grid; grid-template-columns: 200px 1fr; min-height: 100vh; }
        .sidebar { background-color: #6eb480ff; color: white; padding: 20px; }
        .sidebar h2 { color: white; border-bottom: 2px solid #5cb85c; padding-bottom: 10px; margin-top: 0; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 10px 0; margin-bottom: 5px; border-radius: 5px; transition: background-color 0.3s; }
        .sidebar a:hover { background-color: #006400; padding-left: 5px; }
        .sidebar .logout { margin-top: 20px; background-color: #dc3545; padding: 10px; text-align: center; }
        .sidebar .logout:hover { background-color: #c82333; }
        .contenido-principal { padding: 25px; }
        h1 { color: #008000; margin-top: 0; }
        .current-status { padding: 15px; border: 1px solid #ccc; background-color: #f0f0f0; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .control-form { max-width: 700px; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .control-form div { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"], textarea { width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn { padding: 10px 15px; border: none; cursor: pointer; color: white; border-radius: 5px; margin-right: 10px; font-size: 14px; transition: opacity 0.3s; }
        .btn:hover { opacity: 0.8; }
        .btn-approve { background-color: #28a745; }
        .btn-reject { background-color: #ffc107; color: black; }
        .btn-annul { background-color: #dc3545; }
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
            <h1>🛡️ Control y Certificación (Agrocalidad / SENAE)</h1>

            <div class="current-status">
                **DAE No.:** <?php echo htmlspecialchars($exportacion['dae_numero']); ?> | 
                **Destino:** <?php echo htmlspecialchars($exportacion['pais_destino']); ?> | 
                **Cajas:** <?php echo number_format($exportacion['total_cajas']); ?> | 
                **Estado Actual:** **<?php echo htmlspecialchars($exportacion['estado']); ?>**
            </div>

            <div class="control-form">
                <form method="POST">
                    <div>
                        <label for="certificado_agrocalidad">Número de Certificación Fitosanitaria (Agrocalidad):</label>
                        <input type="text" name="certificado_agrocalidad" placeholder="Ej: FITO-2025-00123" value="<?php echo htmlspecialchars($exportacion['certificado_agrocalidad']); ?>">
                        <small>Requerido para el botón 'Aprobar'.</small>
                    </div>

                    <button type="submit" name="accion" value="aprobar" class="btn btn-approve">✅ Aprobar y Certificar</button>

                    <hr>
                    
                    <div>
                        <label for="motivo_control">Motivo para Rechazo o Anulación (Requerido para Control y Sanción):</label>
                        <textarea name="motivo_control" rows="4" placeholder="Ej: Rechazo por detección de plagas cuarentenarias / Anulación por hallazgo de sustancia controlada."></textarea>
                    </div>
                    
                    <button type="submit" name="accion" value="rechazar" class="btn btn-reject">⚠️ Rechazar Cargamento (Calidad)</button>
                    <button type="submit" name="accion" value="anular" class="btn btn-annul">🛑 Anular Exportación (Control Narcóticos/Auditoría)</button>
                </form>
            </div>

            <p style="margin-top: 20px;"><a href="index.php">Volver al Listado</a></p>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>