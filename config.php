<?php
// config.php - Configuración del sistema SoporteNow

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', '6921');
define('DB_USER', '6921');
define('DB_PASS', 'rata.cedro.dados');

// Configuración de la aplicación
define('APP_NAME', 'SoporteNow');
define('APP_URL', 'http://localhost/soportenow');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Configuración de sesión
ini_set('session.cookie_httponly', 1);
session_start();

// Zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Función de conexión a la base de datos
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }
}

// Verificar si el usuario está autenticado
function estaAutenticado() {
    return isset($_SESSION['usuario_id']);
}

// Verificar rol de usuario
function tieneRol($roles) {
    if (!estaAutenticado()) {
        return false;
    }
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    return in_array($_SESSION['usuario_rol'], $roles);
}

// Redirigir si no está autenticado
function requiereAutenticacion() {
    if (!estaAutenticado()) {
        header('Location: login.php');
        exit;
    }
}

// Función para sanitizar datos
function limpiar($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Crear directorio de uploads si no existe
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
?>