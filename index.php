<?php 
require 'config.php'; 
// Asegura que el usuario esté logueado
verificar_autenticacion(); 

// Variables globales cargadas desde la sesión en config.php
global $USUARIO_ACTUAL_ROL, $EXPORTADOR_ASOCIADO_ID;

// --- 1. Lógica para filtrar por rol ---
$where_clause = "1"; // Condición por defecto para Administrador y MAG_Agrocalidad

if ($USUARIO_ACTUAL_ROL == 'Exportador') {
    // Si es Exportador, solo ve sus propios envíos
    $where_clause = "e.exportador_id = " . $EXPORTADOR_ASOCIADO_ID;
}

// --- 2. Consulta de Exportaciones (READ) ---
$sql = "SELECT 
            e.*, 
            exp.razon_social AS exportador_nombre, 
            p.nombre_finca AS productor_nombre
        FROM 
            Exportaciones e
        JOIN 
            Exportadores exp ON e.exportador_id = exp.exportador_id
        JOIN 
            Productores p ON e.productor_id = p.productor_id
        WHERE 
            $where_clause
        ORDER BY 
            e.fecha_embarque DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Operandiz - Listado de Exportaciones</title>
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
        
        /* Layout Grid para Sidebar */
        .contenedor {
            display: grid;
            grid-template-columns: 200px 1fr; /* 200px para sidebar, el resto para contenido */
            min-height: 100vh;
        }

        /* Sidebar Estilos */
        .sidebar {
            background-color: rgba(37, 133, 146, 1); /* Verde Banano */
            color: white;
            padding: 20px;
        }
        .sidebar h2 { color: white; border-bottom: 2px solid #b1ced3ff; padding-bottom: 10px; margin-top: 0; }
        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 10px 0;
            margin-bottom: 5px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .sidebar a:hover {
            background-color: #006400;
            padding-left: 5px;
        }
        .sidebar .logout {
            margin-top: 20px;
            background-color: #dc3545;
            padding: 10px;
            text-align: center;
        }
        .sidebar .logout:hover {
            background-color: #c82333;
        }
        
        /* Contenido Principal */
        .contenido-principal {
            padding: 25px;
        }
        h1 { color: #008000; margin-top: 0; }
        .rol-simulado { background: #ffe0b2; padding: 10px; border: 1px solid #ffb74d; margin-bottom: 20px; border-radius: 5px; font-weight: bold; }
        
        /* Tabla y Botones */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); background-color: white; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; font-size: 14px; }
        th { background-color: #e8f5e9; color: #008000; }
        .btn { padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; margin-right: 5px; }
        .btn-create { background-color: #008000; color: white; margin-bottom: 20px; }
        .btn-edit { background-color: #007bff; color: white; }
        .btn-control { background-color: #ffc107; color: black; }
        .estado-Aprobada { background-color: #d4edda; color: #155724; padding: 3px 6px; border-radius: 3px; }
        .estado-Rechazada, .estado-Anulada { background-color: #f8d7da; color: #721c24; padding: 3px 6px; border-radius: 3px; }
        .estado-Borrador, .estado-Enviada { background-color: #e2e3e5; color: #383d41; padding: 3px 6px; border-radius: 3px; }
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
                
                <hr style="border-color: #5cb85c;">
                <div style="font-size: 0.8em; opacity: 0.8; margin-top: 15px;">
                    Usuario: **<?php echo htmlspecialchars($_SESSION['usuario']['usuario']); ?>**<br>
                    Rol: **<?php echo $USUARIO_ACTUAL_ROL; ?>** </div>
            </div>
            <a href="logout.php" class="logout"> Cerrar Sesión</a>
        </div>

        <div class="contenido-principal">
            <h1>Trazabilidad de Exportaciones</h1>

            <div class="rol-simulado">
                Perfil Activo: **<?php echo $USUARIO_ACTUAL_ROL; ?>** <?php if ($USUARIO_ACTUAL_ROL == 'Exportador') echo "(Asociado a Exportador ID: " . $EXPORTADOR_ASOCIADO_ID . ")"; ?>
            </div>
            
            <?php if ($USUARIO_ACTUAL_ROL == 'Administrador' || $USUARIO_ACTUAL_ROL == 'Exportador'): ?>
                <a href="create.php" class="btn btn-create">➕ Registrar Nueva Exportación (CREATE)</a>
            <?php endif; ?>

            <h2>Listado de Envíos (Filtrado por Rol)</h2>

            <table>
                <thead>
                    <tr>
                        <th>DAE No.</th>
                        <th>Exportador</th>
                        <th>Productor</th>
                        <th>Destino</th>
                        <th>Cajas</th>
                        <th>F. Embarque</th>
                        <th>Cert. Agrocalidad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['dae_numero']); ?></td>
                                <td><?php echo htmlspecialchars($row['exportador_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($row['productor_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($row['pais_destino']); ?></td>
                                <td><?php echo number_format($row['total_cajas']); ?></td>
                                <td><?php echo htmlspecialchars($row['fecha_embarque']); ?></td>
                                <td><?php echo htmlspecialchars($row['certificado_agrocalidad'] ?? 'PENDIENTE'); ?></td>
                                <td><span class="estado-<?php echo $row['estado']; ?>">**<?php echo htmlspecialchars($row['estado']); ?>**</span></td>
                                <td>
                                    <?php if ($USUARIO_ACTUAL_ROL == 'Administrador' || ($USUARIO_ACTUAL_ROL == 'Exportador' && $row['estado'] == 'Borrador')): ?>
                                        <a href="edit.php?id=<?php echo $row['exportacion_id']; ?>" class="btn btn-edit">📝 Editar</a>
                                    <?php endif; ?>
                                    
                                    <?php if ($USUARIO_ACTUAL_ROL == 'Administrador' || $USUARIO_ACTUAL_ROL == 'MAG_Agrocalidad'): ?>
                                        <a href="control.php?id=<?php echo $row['exportacion_id']; ?>" class="btn btn-control">🛡️ Control</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No hay registros de exportación que coincidan con su perfil.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
<?php $conn->close(); ?>