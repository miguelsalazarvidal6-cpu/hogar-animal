<?php
// =======================================================
// api/insertar_carnet.php
// Inserta un nuevo registro de mascota en la tabla carnet_mascotas
// =======================================================

// ---------- CABECERA Y CONFIGURACIÓN DE ERRORES ----------
header('Content-Type: application/json; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', '0');                                // No mostrar errores en el navegador
ini_set('log_errors', '1');                                    // Registrar errores
ini_set('error_log', __DIR__ . '/php-error.log');               // Archivo de log de errores

require_once __DIR__ . '/conexion.php'; // Debe definir $pdo (instancia PDO con ERRMODE_EXCEPTION)

try {

  // ---------- FUNCIONES HELPER ----------
  // Limpia cadenas y fechas (si no hay valor, devuelve null)
  $str   = fn($k) => isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  $dateN = fn($k) => (isset($_POST[$k]) && $_POST[$k] !== '') ? $_POST[$k] : null;

  // ---------- DATOS PRINCIPALES ----------
  $propietario = $str('propietario');
  $nombre      = $str('nombre');
  $especie     = $str('especie');
  $sexo        = $str('sexo');
  $raza        = $str('raza');
  $nacimiento  = $dateN('nacimiento');
  $microchip   = $str('microchip');

  // ---------- VACUNAS ----------
  $v1 = $dateN('v1');
  $v2 = $dateN('v2');
  $v3 = $dateN('v3');  // puede ser NULL si es gato
  $vr = $dateN('vr');

  // ---------- FOTO OPCIONAL ----------
  $fotoRel = null;
  if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {

    // Verifica extensión
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($ext, $permitidas, true)) {
      // Crea carpeta /uploads si no existe
      $uploadDirFs = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads';
      if (!is_dir($uploadDirFs)) {
        @mkdir($uploadDirFs, 0775, true);
      }

      // Genera nombre único
      $nombreFile = 'pet_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
      $dest = $uploadDirFs . DIRECTORY_SEPARATOR . $nombreFile;

      // Mueve el archivo subido
      if (move_uploaded_file($_FILES['foto']['tmp_name'], $dest)) {
        $fotoRel = 'uploads/' . $nombreFile; // Ruta relativa para guardar en BD
      }
    }
  }

  // ---------- INSERCIÓN ----------
  $sql = "INSERT INTO carnet_mascotas
            (propietario, nombre_mascota, especie, sexo, raza, nacimiento, microchip,
             v1, v2, v3, vr, foto_url, creado_en)
          VALUES
            (:propietario, :nombre, :especie, :sexo, :raza, :nacimiento, :microchip,
             :v1, :v2, :v3, :vr, :foto_url, NOW())";

  $st = $pdo->prepare($sql);

  // Asigna parámetros
  $st->bindValue(':propietario', $propietario);
  $st->bindValue(':nombre',      $nombre);
  $st->bindValue(':especie',     $especie);
  $st->bindValue(':sexo',        $sexo);
  $st->bindValue(':raza',        $raza);
  $nacimiento ? $st->bindValue(':nacimiento', $nacimiento) : $st->bindValue(':nacimiento', null, PDO::PARAM_NULL);
  $st->bindValue(':microchip',   $microchip);

  // Fechas de vacunas (NULL si no existe)
  $v1 ? $st->bindValue(':v1', $v1) : $st->bindValue(':v1', null, PDO::PARAM_NULL);
  $v2 ? $st->bindValue(':v2', $v2) : $st->bindValue(':v2', null, PDO::PARAM_NULL);
  $v3 ? $st->bindValue(':v3', $v3) : $st->bindValue(':v3', null, PDO::PARAM_NULL);
  $vr ? $st->bindValue(':vr', $vr) : $st->bindValue(':vr', null, PDO::PARAM_NULL);

  $st->bindValue(':foto_url', $fotoRel);

  $st->execute();
  $id = (int)$pdo->lastInsertId(); // obtiene ID del nuevo registro

  // ---------- RESPUESTA JSON ----------
  echo json_encode(['ok' => true, 'id' => $id], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  // Manejo de error general
  http_response_code(500);
  echo json_encode([
    'ok'    => false,
    'error' => $e->getMessage()
  ]);
}