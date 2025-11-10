<?php
// ===============================================
// api/db.php
// Conexión a la base de datos MySQL mediante MySQLi
// ===============================================

// ---------- PARÁMETROS DE CONEXIÓN ----------
$DB_HOST = '127.0.0.1';       // Dirección del servidor de base de datos (localhost o IP)
$DB_USER = 'root';            // Usuario de MySQL (por defecto en XAMPP)
$DB_PASS = '';                // Contraseña (vacía por defecto en instalaciones locales)
$DB_NAME = 'hogar_animal';    // Nombre de la base de datos a la que se conectará

// ---------- CREACIÓN DE CONEXIÓN ----------
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// ---------- VERIFICACIÓN DE ERRORES ----------
if ($mysqli->connect_errno) {  
  // Si ocurre un error al conectar, se devuelve un estado HTTP 500 (error del servidor)
  http_response_code(500);
  
  // Se detiene la ejecución y se devuelve el error en formato JSON
  die(json_encode([
    "ok" => false,
    "error" => "DB error: " . $mysqli->connect_error  // Mensaje exacto del fallo
  ]));
}

// ---------- CONFIGURACIÓN DE CARACTERES ----------
$mysqli->set_charset('utf8mb4');  
// Asegura compatibilidad con todos los caracteres Unicode (acentos, emojis, etc.)

// ---------- CABECERA GLOBAL ----------
header('Content-Type: application/json; charset=utf-8');
// Define que las respuestas de este archivo o scripts que lo incluyan serán en JSON UTF-8