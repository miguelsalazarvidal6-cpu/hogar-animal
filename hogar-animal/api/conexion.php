<?php
// ===============================================
// api/conexion.php
// Archivo de conexión a la base de datos MySQL
// (Guardar en codificación UTF-8 sin BOM y sin espacios antes de <?php)
// ===============================================

// ---------- CONFIGURACIÓN DE CONEXIÓN ----------
$DB_HOST = 'localhost';       // Servidor de la base de datos (normalmente localhost)
$DB_NAME = 'hogar_animal';    // Nombre de la base de datos (cambiar si se usa otro)
$DB_USER = 'root';            // Usuario de MySQL
$DB_PASS = '';                // Contraseña del usuario (vacía por defecto en XAMPP)

// ---------- CREACIÓN DE CONEXIÓN PDO ----------
try {
  // Se crea el DSN (Data Source Name) para MySQL con codificación utf8mb4
  $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

  // Se crea el objeto PDO con opciones seguras y modernas
  $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones en errores SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve resultados como arrays asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa consultas preparadas reales (más seguras)
  ]);

  // Si la conexión se realiza correctamente, $pdo queda disponible para usar en otras APIs

// ---------- MANEJO DE ERRORES ----------
} catch (Throwable $e) {
  // Si algo falla, devolvemos código HTTP 500 (error del servidor)
  http_response_code(500);

  // Respuesta en formato JSON para que el frontend pueda interpretar el error fácilmente
  echo json_encode([
    'ok' => false,
    'error' => 'DB: ' . $e->getMessage()  // Mensaje detallado del error
  ]);

  // Se detiene la ejecución del script
  exit;
}