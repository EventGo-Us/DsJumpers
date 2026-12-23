<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


function enviarEmail($config, $destinatario, $asunto, $mensaje, $adjuntos = [], $contenidoBinario = null, $nombreArchivo = "",$copiaCorreo = "") {
    
    $mail = new PHPMailer(true);
    

    try {
        // --- Configuración del Servidor ---
        $mail->isSMTP();
        $mail->Host       = $config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['username'];
        $mail->Password   = $config['password'];
        //$mail->SMTPSecure = $config['encryption']; // 'tls' o 'ssl'
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = $config['port'];
        $mail->CharSet    = 'UTF-8';

        // --- Remitente y Destinatario ---
        $mail->setFrom($config['username'], $config['nombre_remitente']);
        $mail->addAddress($destinatario);
        if ($copiaCorreo != "") {
            $mail->addCC($copiaCorreo);
        }

        // --- Adjuntos ---
        if (!empty($adjuntos)) {
            foreach ($adjuntos as $ruta) {
                if (file_exists($ruta)) {
                    $mail->addAttachment($ruta);
                }
            }
        }
        if ($nombreArchivo != "")
            $mail->addStringAttachment($contenidoBinario, $nombreArchivo);

        // --- Contenido ---
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $mensaje;
        $mail->AltBody = strip_tags($mensaje); // Versión en texto plano

        $mail->send();
        return ["status" => true, "message" => "Correo enviado con éxito."];

    } catch (Exception $e) {
        return ["status" => false, "message" => "Error al enviar: {$mail->ErrorInfo}"];
    }
}

function generarHtmlCotizacion($html, $datos) {
    $busqueda = array_map(function($key) {
        return '*' . $key . '*';
    }, array_keys($datos));
    $sustitucion = array_values($datos);
    return str_replace($busqueda, $sustitucion, $html);
}

function dividirNombreCompleto($nombreCompleto) {
    // Limpiamos espacios extras
    $nombreCompleto = trim($nombreCompleto);
    $partes = explode(' ', $nombreCompleto);
    $numPartes = count($partes);

    $resultado = [
        'nombres' => '',
        'apellido_paterno' => '',
        'apellido_materno' => ''
    ];

    switch ($numPartes) {
        case 1:
            $resultado['nombres'] = $partes[0];
            break;
        case 2:
            $resultado['nombres'] = $partes[0];
            $resultado['apellido_paterno'] = $partes[1];
            break;
        case 3:
            $resultado['nombres'] = $partes[0];
            $resultado['apellido_paterno'] = $partes[1];
            $resultado['apellido_materno'] = $partes[2];
            break;
        default:
            // Para 4 o más partes, asumimos que los dos últimos son apellidos
            // y todo lo anterior son nombres.
            $resultado['apellido_materno'] = array_pop($partes);
            $resultado['apellido_paterno'] = array_pop($partes);
            $resultado['nombres'] = implode(' ', $partes);
            break;
    }

    return $resultado;
}



// ─── Carga imagen según MIME real ────────────────────────────────────────────
function cargarImagen(string $ruta): \GdImage|false {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
    return match ($mime) {
        'image/jpeg' => imagecreatefromjpeg($ruta),
        'image/png'  => imagecreatefrompng($ruta),
        'image/webp' => imagecreatefromwebp($ruta),
        'image/avif' => imagecreatefromavif($ruta),
        default      => false
    };
}

// ─── Calcula dimensiones proporcionales ──────────────────────────────────────
function calcularDimensiones(\GdImage $img, int $anchoDestino): array {
    $anchoOrig = imagesx($img);
    $altoOrig  = imagesy($img);
    if ($anchoDestino >= $anchoOrig) {
        $anchoDestino = $anchoOrig;
    }
    $altoDestino = (int) round(($anchoDestino / $anchoOrig) * $altoOrig);
    return [$anchoOrig, $altoOrig, $anchoDestino, $altoDestino];
}

// ─── 1. Thumbnail AVIF pequeño y liviano ─────────────────────────────────────
function generarThumbnailAVIF(\GdImage $original, string $destino, int $ancho = 150): bool {
    [$anchoOrig, $altoOrig, $anchoFinal, $altoFinal] = calcularDimensiones($original, $ancho);

    $lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);
    imagealphablending($lienzo, false);
    imagesavealpha($lienzo, true);
    imagecopyresampled($lienzo, $original, 0, 0, 0, 0, $anchoFinal, $altoFinal, $anchoOrig, $altoOrig);

    $ok = imageavif($lienzo, $destino, 45);
    imagedestroy($lienzo);
    return $ok;
}

// ─── 2. Imagen normal AVIF buena calidad ─────────────────────────────────────
function generarNormalAVIF(\GdImage $original, string $destino, int $ancho = 1200): bool {
    [$anchoOrig, $altoOrig, $anchoFinal, $altoFinal] = calcularDimensiones($original, $ancho);

    $lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);
    imagealphablending($lienzo, false);
    imagesavealpha($lienzo, true);
    imagecopyresampled($lienzo, $original, 0, 0, 0, 0, $anchoFinal, $altoFinal, $anchoOrig, $altoOrig);

    $ok = imageavif($lienzo, $destino, 82);
    imagedestroy($lienzo);
    return $ok;
}

// ─── 3. Thumbnail JPG pequeño y liviano ──────────────────────────────────────
function generarThumbnailJPG(\GdImage $original, string $destino, int $ancho = 150): bool {
    [$anchoOrig, $altoOrig, $anchoFinal, $altoFinal] = calcularDimensiones($original, $ancho);

    $lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);

    // ✅ Fondo blanco ANTES del resampling (JPG no soporta transparencia)
    $fondo = imagecolorallocate($lienzo, 255, 255, 255);
    imagefill($lienzo, 0, 0, $fondo);

    imagecopyresampled($lienzo, $original, 0, 0, 0, 0, $anchoFinal, $altoFinal, $anchoOrig, $altoOrig);

    $ok = imagejpeg($lienzo, $destino, 55);
    imagedestroy($lienzo);
    return $ok;
}


function get_distance($ORG, $DST, $apiKey, $db = null)
{
    $url = 'https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix';
    $normalizeAddress = function ($address) {
        $address = preg_replace('/\s+/', ' ', trim((string) $address));
        return function_exists('mb_strtolower') ? mb_strtolower($address, 'UTF-8') : strtolower($address);
    };
    $cacheKey = hash('sha256', $normalizeAddress($ORG) . '|' . $normalizeAddress($DST) . '|DRIVE|IMPERIAL');

    if ($db instanceof PDO) {
        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS google_route_cache (
                    cache_key CHAR(64) NOT NULL,
                    origin_address TEXT NOT NULL,
                    destination_address TEXT NOT NULL,
                    distance_text VARCHAR(100) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (cache_key),
                    KEY idx_google_route_cache_expiration (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $db->exec("
                CREATE TABLE IF NOT EXISTS google_route_api_calls (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    called_at_utc DATETIME(3) NOT NULL,
                    cache_key CHAR(64) NOT NULL,
                    origin_address TEXT NOT NULL,
                    destination_address TEXT NOT NULL,
                    http_code SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                    google_status VARCHAR(100) DEFAULT NULL,
                    route_condition VARCHAR(32) DEFAULT NULL,
                    duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
                    distance_text VARCHAR(100) DEFAULT NULL,
                    curl_error VARCHAR(1000) DEFAULT NULL,
                    PRIMARY KEY (id),
                    KEY idx_google_route_calls_date (called_at_utc),
                    KEY idx_google_route_calls_cache_key (cache_key)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            $stmtCache = $db->prepare(
                "SELECT distance_text
                   FROM google_route_cache
                  WHERE cache_key = :cache_key
                    AND expires_at > UTC_TIMESTAMP()
                  LIMIT 1"
            );
            $stmtCache->execute([':cache_key' => $cacheKey]);
            $cachedDistance = $stmtCache->fetchColumn();
            if ($cachedDistance !== false) {
                return $cachedDistance;
            }
        } catch (PDOException $e) {
            error_log('Google route cache read error: ' . $e->getMessage());
        }
    }

    $payload = [
        'origins' => [
            [
                'waypoint' => [
                    'address' => (string) $ORG,
                ],
            ],
        ],
        'destinations' => [
            [
                'waypoint' => [
                    'address' => (string) $DST,
                ],
            ],
        ],
        'travelMode' => 'DRIVE',
        'units' => 'IMPERIAL',
    ];

    $headers = [
        'Content-Type: application/json',
        'X-Goog-Api-Key: ' . $apiKey,
        'X-Goog-FieldMask: originIndex,destinationIndex,distanceMeters,duration,localizedValues,status,condition',
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);

    $requestStartedAt = microtime(true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    $durationMs = (int) round((microtime(true) - $requestStartedAt) * 1000);
    $data = is_string($response) ? json_decode($response, true) : null;
    $elemento = is_array($data) ? ($data[0] ?? null) : null;
    $routeCondition = is_array($elemento) ? ($elemento['condition'] ?? null) : null;
    $distanceText = null;

    if ($response === false) {
        $googleStatus = 'CURL_ERROR';
    } elseif ($httpCode >= 400 || !is_array($data)) {
        $googleStatus = is_array($data) ? ($data['error']['status'] ?? ('HTTP_' . $httpCode)) : ('HTTP_' . $httpCode);
    } elseif (!$elemento) {
        $googleStatus = 'EMPTY_RESPONSE';
    } elseif (isset($elemento['status']) && !empty($elemento['status']) && ($elemento['status']['code'] ?? 0) !== 0) {
        $googleStatus = $elemento['status']['message'] ?? 'ELEMENT_ERROR';
    } elseif ($routeCondition === 'ROUTE_EXISTS') {
        $googleStatus = 'OK';
        $distanceText = $elemento['localizedValues']['distance']['text'] ?? null;
        if (!$distanceText && isset($elemento['distanceMeters'])) {
            $miles = $elemento['distanceMeters'] / 1609.344;
            $distanceText = number_format($miles, 1) . ' mi';
        }
    } else {
        $googleStatus = 'NO_ROUTE';
    }

    if ($db instanceof PDO) {
        try {
            $stmtLog = $db->prepare(
                "INSERT INTO google_route_api_calls
                    (called_at_utc, cache_key, origin_address, destination_address, http_code, google_status, route_condition, duration_ms, distance_text, curl_error)
                 VALUES
                    (UTC_TIMESTAMP(3), :cache_key, :origin_address, :destination_address, :http_code, :google_status, :route_condition, :duration_ms, :distance_text, :curl_error)"
            );
            $stmtLog->execute([
                ':cache_key' => $cacheKey,
                ':origin_address' => (string) $ORG,
                ':destination_address' => (string) $DST,
                ':http_code' => max(0, min((int) $httpCode, 65535)),
                ':google_status' => substr((string) $googleStatus, 0, 100),
                ':route_condition' => $routeCondition,
                ':duration_ms' => max(0, $durationMs),
                ':distance_text' => $distanceText,
                ':curl_error' => $curlError !== '' ? substr($curlError, 0, 1000) : null,
            ]);
        } catch (PDOException $e) {
            error_log('Google route call log insert error: ' . $e->getMessage());
        }
    }

    if ($response === false) {
        echo "Estado: CURL_ERROR\n";
        echo "Mensaje: " . $curlError . "\n";
        return 'Error al llamar la API';
    }

    // 1. Verificar errores HTTP o de API Key / configuración
    if ($httpCode >= 400 || !is_array($data)) {
        $status = $data['error']['status'] ?? ('HTTP_' . $httpCode);
        $message = $data['error']['message'] ?? $response;
        echo "Estado: " . $status . "\n";
        echo "Mensaje: " . $message . "\n";
        return 'Error al llamar la API';
    }

    // computeRouteMatrix devuelve un arreglo de elementos
    if (!$elemento) {
        echo "Estado: EMPTY_RESPONSE\n";
        echo "Mensaje: No se recibieron elementos en la respuesta.\n";
        return 'Error al llamar la API';
    }

    // Verificar si el elemento tuvo error propio
    if (isset($elemento['status']) && !empty($elemento['status']) && ($elemento['status']['code'] ?? 0) !== 0) {
        echo "Estado: " . ($elemento['status']['message'] ?? 'ELEMENT_ERROR') . "\n";
        return "Error los códigos postales no existen o no hay ruta terrestre entre ellos.";
    }

    // 2. Verificar si encontró la ruta
    $condition = $elemento['condition'] ?? '';

    if ($condition === 'ROUTE_EXISTS') {
        if ($distanceText && $db instanceof PDO) {
            try {
                $stmtCache = $db->prepare(
                    "INSERT INTO google_route_cache
                        (cache_key, origin_address, destination_address, distance_text, expires_at)
                     VALUES
                        (:cache_key, :origin_address, :destination_address, :distance_text, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY))
                     ON DUPLICATE KEY UPDATE
                        distance_text = VALUES(distance_text),
                        expires_at = VALUES(expires_at)"
                );
                $stmtCache->execute([
                    ':cache_key' => $cacheKey,
                    ':origin_address' => (string) $ORG,
                    ':destination_address' => (string) $DST,
                    ':distance_text' => $distanceText,
                ]);
            } catch (PDOException $e) {
                error_log('Google route cache write error: ' . $e->getMessage());
            }
        }

        return $distanceText ?? 'Error al llamar la API';
    } else {
        return "Error los códigos postales no existen o no hay ruta terrestre entre ellos.";
    }
}


function limpiarJsonDeSaltosDeLinea($jsonString) {
    // 1. Decodificar el JSON a un array asociativo
    $datos = json_decode($jsonString, true);
    
    // Si hay un error de sintaxis en el JSON, devolvemos el original o false
    if (json_last_error() !== JSON_ERROR_NONE) {
        return $jsonString; 
    }

    // 2. Función recursiva para recorrer el array y limpiar los strings
    $limpiarRecursivo = function(&$valor) use (&$limpiarRecursivo) {
        if (is_array($valor)) {
            foreach ($valor as &$item) {
                $limpiarRecursivo($item);
            }
        } elseif (is_string($valor)) {
            // Reemplazamos \r\n, \n y \r por espacios o los eliminamos (aquí los eliminamos con '')
            $valor = str_replace(["\r\n", "\n", "\r"], "", $valor);
        }
    };

    // Aplicar la limpieza
    $limpiarRecursivo($datos);

    // 3. Volver a convertir a JSON (mantiene los caracteres sin escapar si usas JSON_UNESCAPED_UNICODE)
    return json_encode($datos, JSON_UNESCAPED_UNICODE);
}
?>