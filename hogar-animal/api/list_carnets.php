<?php
// ===============================================
// api/listar_mascotas.php (ejemplo de endpoint API)
// Devuelve un listado paginado y filtrado de mascotas en formato JSON.
// ===============================================

// ---------- CABECERAS Y CONFIGURACIÓN DE ERRORES ----------
header('Content-Type: application/json; charset=UTF-8'); // Las respuestas serán JSON UTF-8

error_reporting(E_ALL);            // Reportar todos los errores (útil en desarrollo)
ini_set('display_errors', '0');    // No mostrar errores en pantalla (seguridad)
ini_set('log_errors', '1');        // Registrar errores en archivo de log
ini_set('error_log', __DIR__ . '/php-error.log'); // Ubicación del archivo de log (en el mismo directorio)

// ---------- CONEXIÓN A LA BASE DE DATOS ----------
require_once __DIR__ . '/conexion.php';  // Importa conexión PDO ($pdo)

// ---------- BLOQUE PRINCIPAL ----------
try {
    // Parámetros recibidos por GET
    $q      = $_GET['q'] ?? '';               // Texto de búsqueda (opcional)
    $limit  = max(1, (int)($_GET['limit'] ?? 10));   // Cantidad de registros por página (mínimo 1)
    $offset = max(0, (int)($_GET['offset'] ?? 0));   // Desde qué registro comenzar (para paginación)

    // ---------- FILTRO DE BÚSQUEDA ----------
    $where  = '';     // Por defecto no se aplica filtro
    $params = [];     // Parámetros para consulta preparada

    if ($q !== '') {
        // Si hay texto de búsqueda, se genera cláusula WHERE para varias columnas
        $where  = "WHERE nombre_mascota LIKE ? OR propietario LIKE ? OR microchip LIKE ?";
        $like   = "%$q%"; // patrón para coincidencia parcial
        $params = [$like, $like, $like]; // se aplicará a las tres columnas
    }

    // ---------- CONSULTA PRINCIPAL ----------
    $sql = "SELECT
              id, propietario, nombre_mascota, especie, sexo, raza, nacimiento,
              microchip, v1, v2, v3, vr, foto_url, creado_en
            FROM carnet_mascotas
            $where
            ORDER BY id DESC
            LIMIT ? OFFSET ?";

    // Preparar consulta con parámetros
    $st = $pdo->prepare($sql);

    // ---------- ASIGNACIÓN DE PARÁMETROS ----------
    $i = 1;
    foreach ($params as $v) { 
        $st->bindValue($i++, $v, PDO::PARAM_STR);  // Vincular cada valor de búsqueda
    }
    $st->bindValue($i++, $limit,  PDO::PARAM_INT);   // Límite de registros
    $st->bindValue($i++, $offset, PDO::PARAM_INT);   // Desplazamiento
    $st->execute();

    // Obtener todos los resultados como arreglo asociativo
    $items = $st->fetchAll(PDO::FETCH_ASSOC);

    // ---------- TOTAL DE REGISTROS ----------
    if ($where) {
        // Si hay búsqueda, contar solo los que coinciden
        $c = $pdo->prepare("SELECT COUNT(*) FROM carnets $where");
        $i = 1; 
        foreach ($params as $v) { 
            $c->bindValue($i++, $v, PDO::PARAM_STR); 
        }
        $c->execute();
        $total = (int)$c->fetchColumn();  // total filtrado
    } else {
        // Si no hay filtro, contar todos los registros
        $total = (int)$pdo->query("SELECT COUNT(*) FROM carnets")->fetchColumn();
    }

    // ---------- RESPUESTA JSON ----------
    echo json_encode([
        'ok'    => true,
        'total' => $total,
        'items' => $items
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    // ---------- MANEJO DE EXCEPCIONES ----------
    http_response_code(500); // Error interno del servidor
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage() // Devuelve mensaje del error (útil para depurar)
    ]);
}