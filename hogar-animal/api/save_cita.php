<?php
// ======================================================
// api/save_cita.php
// Guarda una cita en la tabla `citas` validando:
//  - Campos obligatorios
//  - Horario (08:00–20:30)
//  - Máximo 2 citas por día
// Devuelve JSON con enlace directo a WhatsApp.
// ======================================================

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';  // Crea la conexión $mysqli (MySQLi)

// --- Configurar modo estricto para errores MySQLi ---
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  // ---------------------------------------------------
  // 1) Captura de campos (POST)
  // ---------------------------------------------------
  $nombre   = trim($_POST['nombre']   ?? '');
  $telefono = trim($_POST['telefono'] ?? '');
  $mascota  = trim($_POST['mascota']  ?? '');
  $servicio = trim($_POST['servicio'] ?? '');
  $fecha    = trim($_POST['fecha']    ?? '');  // Formato esperado: YYYY-MM-DD
  $hora     = trim($_POST['hora']     ?? '');  // Formato esperado: HH:MM o HH:MM:SS

  // ---------------------------------------------------
  // 2) Validación mínima (no vacíos)
  // ---------------------------------------------------
  if ($nombre==='' || $telefono==='' || $mascota==='' || $servicio==='' || $fecha==='' || $hora==='') {
    http_response_code(400);
    echo json_encode(["ok"=>false, "error"=>"Faltan datos obligatorios."]);
    exit;
  }

  // ---------------------------------------------------
  // 3) Normalizar formatos de fecha y hora
  // ---------------------------------------------------
  // Aceptar "dd/mm/yyyy" y convertirlo a "yyyy-mm-dd"
  if (strpos($fecha, '/') !== false) {
    [$d,$m,$y] = array_pad(explode('/', $fecha), 3, null);
    if ($d && $m && $y) {
      $fecha = sprintf('%04d-%02d-%02d', $y, $m, $d);
    }
  }

  // Asegurar formato con segundos (HH:MM -> HH:MM:SS)
  if (strlen($hora) === 5) {
    $hora .= ':00';
  }

  // ---------------------------------------------------
  // 4) Validar horario (08:00:00 a 20:30:00)
  // ---------------------------------------------------
  if (!($hora >= "08:00:00" && $hora <= "20:30:00")) {
    http_response_code(400);
    echo json_encode(["ok"=>false, "error"=>"Horario fuera de atención (08:00 a 20:30)."]);
    exit;
  }

  // (Opcional) evitar fechas pasadas:
  // if (strtotime($fecha) < strtotime(date('Y-m-d'))) {
  //   http_response_code(400);
  //   echo json_encode(["ok"=>false, "error"=>"No se permiten fechas pasadas."]);
  //   exit;
  // }

  // ---------------------------------------------------
  // 5) Límite: máximo 2 citas por día
  // ---------------------------------------------------
  $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM citas WHERE fecha=?");
  $stmt->bind_param("s", $fecha);
  $stmt->execute();
  $c = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);

  if ($c >= 2) {
    http_response_code(409);  // Conflicto
    echo json_encode(["ok"=>false, "error"=>"Cupo lleno para esa fecha (máx. 2 citas por día)."]);
    exit;
  }

  // ---------------------------------------------------
  // 6) Insertar la cita
  // ---------------------------------------------------
  $stmt = $mysqli->prepare("
    INSERT INTO citas (nombre, telefono, mascota, servicio, fecha, hora)
    VALUES (?, ?, ?, ?, ?, ?)
  ");
  $horaHM = substr($hora, 0, 5); // Guardar hora en formato HH:MM
  $stmt->bind_param("ssssss", $nombre, $telefono, $mascota, $servicio, $fecha, $horaHM);
  $stmt->execute();
  $id = $stmt->insert_id;

  // ---------------------------------------------------
  // 7) Construir enlace de WhatsApp
  // ---------------------------------------------------
  $num = "+59171666392";  // Número del negocio
  $msg =
    "Nueva cita Hogar Animal:%0A" .
    "ID:%20".$id."%0A" .
    "Nombre:%20".rawurlencode($nombre)."%0A" .
    "Tel:%20".rawurlencode($telefono)."%0A" .
    "Mascota:%20".rawurlencode($mascota)."%0A" .
    "Servicio:%20".rawurlencode($servicio)."%0A" .
    "Fecha:%20".$fecha."%0A" .
    "Hora:%20".$horaHM;

  $wa = "https://api.whatsapp.com/send?phone=".rawurlencode($num)."&text=".$msg;

  // ---------------------------------------------------
  // 8) Respuesta JSON de éxito
  // ---------------------------------------------------
  echo json_encode([
    "ok"  => true,
    "id"  => $id,
    "wa"  => $wa
  ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  // ---------------------------------------------------
  // 9) Manejo de errores global
  // ---------------------------------------------------
  http_response_code(500);
  echo json_encode([
    "ok"    => false,
    "error" => "Servidor: " . $e->getMessage()
  ]);
}