<?php
// ******************************************************
// ** CONFIGURACIÓN DE BASE DE DATOS Y SESIÓN **
// ******************************************************

// Inicia la sesión para gestionar el estado del usuario
session_start();

// Configuración de la base de datos (AJUSTA ESTOS VALORES)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'operandiz_db');

// Conexión a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
$conn->set_charset("utf8");


// ******************************************************
// ** GESTIÓN DE CONSTANTES GLOBALES Y SEGURIDAD **
// ******************************************************

// Estas constantes ahora se extraen de la sesión para el acceso seguro.
// Si no hay sesión, se usan valores por defecto para evitar errores PHP, 
// pero se debe redirigir al login en los archivos principales.

if (isset($_SESSION['usuario'])) {
    // Usuario autenticado
    $usuario_sesion = $_SESSION['usuario'];
    
    // VARIABLES GLOBALES (Ahora son variables, no CONSTANTES)
    $USUARIO_ACTUAL_ID = $usuario_sesion['id'];
    $USUARIO_ACTUAL_ROL = $usuario_sesion['rol'];
    $EXPORTADOR_ASOCIADO_ID = $usuario_sesion['exportador_id']; // Si aplica
} else {
    // Usuario no autenticado (valores por defecto)
    $USUARIO_ACTUAL_ID = 0;
    $USUARIO_ACTUAL_ROL = 'Invitado';
    $EXPORTADOR_ASOCIADO_ID = 0;
}

/**
 * Función que redirige al inicio y muestra un mensaje
 */
function mensaje_y_redirigir($mensaje, $location = 'index.php') {
    echo "<script>alert('$mensaje'); window.location.href='$location';</script>";
    exit();
}

/**
 * Función para verificar autenticación en archivos CRUD
 */
function verificar_autenticacion() {
    if (!isset($_SESSION['usuario'])) {
        mensaje_y_redirigir("Debe iniciar sesión para acceder al sistema.", 'login.php');
    }
}
?>