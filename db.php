<?php
// db.php
// Coloca este archivo en la raíz del proyecto (ej. htdocs/snapuch/db.php)
// Ajusta $host, $user y $pass según tu entorno XAMPP

$host = '127.0.0.1';
$db   = 'snapuch';
$user = 'root';     // usuario MySQL (XAMPP suele usar 'root')
$pass = '';         // contraseña (XAMPP por defecto no tiene)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lanzar excepciones en errores
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch as associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // usar prepared statements nativos si es posible
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // En entorno de desarrollo mostrar error; en producción loguear y mostrar mensaje genérico
    echo "Error de conexión a la base de datos: " . htmlspecialchars($e->getMessage());
    exit;
}
