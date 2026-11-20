<?php

require_once "koneksi.php";

date_default_timezone_set('Asia/Makassar');

ini_set('display_errors', '0');
error_reporting(E_ALL);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ==========================
// CONFIG
// ==========================

// Disarankan: simpan di environment variable / file config terpisah.
$apiKey  = getenv('WA_API_KEY')  ?: "09b3e08979d1474cb81c55c040744ca9";
$groupId = getenv('WA_GROUP_ID') ?: "120363425240446101@g.us";

/*
 * 0  = setiap data alarm langsung kirim WA.
 * 60 = device yang sama hanya boleh kirim 1 kali per jam.
 */
$cooldownMinutes = 0;

// Threshold fallback (hanya dipakai jika perangkat TIDAK mengirim status_*)
const THRESHOLD_TEMP     = 140;
const THRESHOLD_PRESSURE = 32;

// ==========================
// HELPER
// ==========================

/**
 * Kirim respons JSON dengan kode HTTP.
 * Respons sukses: HTTP 200 + body berisi "success" (sesuai STCG).
 * Respons error : HTTP 4xx/5xx dan body tidak memuat kata "success".
 */
function respond($code, array $body)
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function respondError($code, $message)
{
    respond($code, [
        "status"  => "error",
        "message" => $message
    ]);
}

function normalizeStatus($value)
{
    return (int)$value === 1 ? 1 : 0;
}

function sendWhatsapp($message, $apiKey, $groupId)
{
    $payload = json_encode([
        "apiKey"   => $apiKey,
        "id_group" => $groupId,
        "message"  => $message
    ], JSON_UNESCAPED_UNICODE);

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_URL            => "http://103.82.92.181/api/sendMessageGroup",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Content-Length: " . strlen($payload)
        ],
    ]);

    $response  = curl_exec($curl);
    $httpCode  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);

    curl_close($curl);

    return [
        "response" => $response === false ? "" : $response,
        "httpcode" => $httpCode,
        "error"    => $curlError
    ];
}

/**
 * Tampilkan nilai sensor; null => "N/A (sensor fault)".
 */
function fmtValue($value, $suffix)
{
    if ($value === null) {
        return "N/A (sensor fault)";
    }
    return number_format((float)$value, 2, '.', '') . " " . $suffix;
}

/**
 * Bentuk status_overall sesuai format STCG:
 * token digabung dengan "&", contoh: sensor_fault_t1&overpress
 */
function createStatusOverall(
    $faultT1, $faultT2, $faultPressure,
    $statusTemp1, $statusTemp2, $statusPressure
) {
    $tokens = [];

    if ($faultT1 === 1)       $tokens[] = "sensor_fault_t1";
    if ($faultT2 === 1)       $tokens[] = "sensor_fault_t2";
    if ($faultPressure === 1) $tokens[] = "sensor_fault_press";
    if ($statusTemp1 === 1)   $tokens[] = "overtemp1";
    if ($statusTemp2 === 1)   $tokens[] = "overtemp2";
    if ($statusPressure === 1) $tokens[] = "overpress";

    return empty($tokens) ? "normal" : implode("&", $tokens);
}

/**
 * Teks yang ramah dibaca untuk WA / dashboard.
 */
function prettyOverall($statusOverall)
{
    return strtoupper(
        str_replace(["_", "-", "&"], [" ", " ", " & "], $statusOverall)
    );
}

/**
 * Susun daftar status teks (untuk WA dan GET).
 */
function buildStatusList(
    $faultT1, $faultT2, $faultPressure,
    $statusTemp1, $statusTemp2, $statusPressure
) {
    $list = [];

    if ($faultT1 === 1)        $list[] = "SENSOR FAULT T1";
    if ($faultT2 === 1)        $list[] = "SENSOR FAULT T2";
    if ($faultPressure === 1)  $list[] = "SENSOR FAULT PRESS";
    if ($statusTemp1 === 1)    $list[] = "OVERHEAT T1";
    if ($statusTemp2 === 1)    $list[] = "OVERHEAT T2";
    if ($statusPressure === 1) $list[] = "OVER PRESS";

    return $list;
}

/**
 * Tentukan status fault: pakai fault_* jika ada, selain itu
 * turunkan dari *_ok = 0.
 */
function resolveFault(array $data, $faultKey, $okKey)
{
    if (array_key_exists($faultKey, $data)) {
        return normalizeStatus($data[$faultKey]);
    }

    if (array_key_exists($okKey, $data)) {
        return ((int)$data[$okKey] === 0) ? 1 : 0;
    }

    return 0;
}

/**
 * Tentukan status over-limit: pakai status_* dari perangkat jika ada,
 * jika tidak ada hitung dari threshold (hanya bila nilai valid).
 */
function resolveOver(array $data, $statusKey, $value, $threshold, $fault)
{
    if (array_key_exists($statusKey, $data)) {
        return normalizeStatus($data[$statusKey]);
    }

    if ($fault === 1 || $value === null) {
        return 0;
    }

    return $value >= $threshold ? 1 : 0;
}

// ==========================
// MODE POST
// ==========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respondError(400, "No input data / JSON tidak valid");
    }

    $temperature1 = $data['temperature1'] ?? $data['temperature'] ?? null;
    $temperature2 = $data['temperature2'] ?? null;
    $pressure     = $data['pressure'] ?? null;
    $unit         = $data['unit'] ?? 'PPA-BIB';
    $device_id    = $data['device_id'] ?? null;

    $timestampValid = ($data['timestamp_valid'] ?? 1) == 1;

    $timestamp = (
        isset($data['timestamp']) &&
        !empty($data['timestamp']) &&
        $timestampValid
    )
        ? $data['timestamp']
        : date("Y-m-d H:i:s");

    // ==========================
    // VALIDASI
    // ==========================
    if (!$device_id) {
        respondError(400, "Device ID tidak boleh kosong");
    }

    if ($temperature1 !== null && !is_numeric($temperature1)) {
        respondError(400, "Temperature 1 harus berupa angka atau null");
    }

    if ($temperature2 !== null && !is_numeric($temperature2)) {
        respondError(400, "Temperature 2 harus berupa angka atau null");
    }

    if ($pressure !== null && !is_numeric($pressure)) {
        respondError(400, "Pressure harus berupa angka atau null");
    }

    $temperature1 = $temperature1 !== null ? (float)$temperature1 : null;
    $temperature2 = $temperature2 !== null ? (float)$temperature2 : null;
    $pressure     = $pressure !== null ? (float)$pressure : null;

    // ==========================
    // FAULT SENSOR
    // ==========================
    $faultT1       = resolveFault($data, 'fault_temp1', 'temperature_ok');
    $faultT2       = resolveFault($data, 'fault_temp2', 'temperature2_ok');
    $faultPressure = resolveFault($data, 'fault_pressure', 'pressure_ok');

    // Nilai null pasti dianggap fault bila perangkat tidak menyatakannya.
    if ($temperature1 === null && !array_key_exists('fault_temp1', $data) && !array_key_exists('temperature_ok', $data)) {
        $faultT1 = 1;
    }
    if ($temperature2 === null && !array_key_exists('fault_temp2', $data) && !array_key_exists('temperature2_ok', $data)) {
        $faultT2 = 1;
    }
    if ($pressure === null && !array_key_exists('fault_pressure', $data) && !array_key_exists('pressure_ok', $data)) {
        $faultPressure = 1;
    }

    // ==========================
    // STATUS OVER-LIMIT
    // ==========================
    $statusTemp1    = resolveOver($data, 'status_temp1', $temperature1, THRESHOLD_TEMP, $faultT1);
    $statusTemp2    = resolveOver($data, 'status_temp2', $temperature2, THRESHOLD_TEMP, $faultT2);
    $statusPressure = resolveOver($data, 'status_pressure', $pressure, THRESHOLD_PRESSURE, $faultPressure);

    // ==========================
    // STATUS ALARM
    // ==========================
    $anyProblem = (
        $faultT1 === 1 || $faultT2 === 1 || $faultPressure === 1 ||
        $statusTemp1 === 1 || $statusTemp2 === 1 || $statusPressure === 1
    );

    if (array_key_exists('status_alarm', $data)) {
        $statusAlarm = normalizeStatus($data['status_alarm']);
    } elseif (array_key_exists('alarm_status', $data)) {
        $statusAlarm = normalizeStatus($data['alarm_status']);
    } else {
        $statusAlarm = $anyProblem ? 1 : 0;
    }

    // Jika ada fault/over-limit, alarm tidak boleh 0.
    if ($anyProblem) {
        $statusAlarm = 1;
    }

    // ==========================
    // STATUS OVERALL
    // ==========================
    if (
        isset($data['status_overall']) &&
        trim((string)$data['status_overall']) !== ""
    ) {
        $statusOverall = trim((string)$data['status_overall']);
    } else {
        $statusOverall = createStatusOverall(
            $faultT1, $faultT2, $faultPressure,
            $statusTemp1, $statusTemp2, $statusPressure
        );
    }

    $statusOverall = substr($statusOverall, 0, 100);

    // ==========================
    // STATUS UNTUK WA
    // ==========================
    $status = buildStatusList(
        $faultT1, $faultT2, $faultPressure,
        $statusTemp1, $statusTemp2, $statusPressure
    );

    $isCritical = !empty($status);

    if ($statusAlarm === 1 && empty($status)) {
        $status[] = "ALARM ACTIVE";
        $isCritical = true;
    }

    // ==========================
    // INSERT DATABASE
    // ==========================
    $stmt = $koneksi->prepare("
        INSERT INTO sensor_data
        (
            temperature1,
            temperature2,
            pressure,
            unit,
            device_id,
            timestamp,
            is_notified,
            alarm_status,
            status_pressure,
            status_overall,
            status_temp1,
            status_temp2,
            fault_temp1,
            fault_temp2,
            fault_pressure
        )
        VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        respondError(500, "Prepare insert gagal: " . $koneksi->error);
    }

    $stmt->bind_param(
        "dddsssiisiiiii",
        $temperature1,
        $temperature2,
        $pressure,
        $unit,
        $device_id,
        $timestamp,
        $statusAlarm,
        $statusPressure,
        $statusOverall,
        $statusTemp1,
        $statusTemp2,
        $faultT1,
        $faultT2,
        $faultPressure
    );

    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        respondError(500, "Insert gagal: " . $err);
    }

    $lastId = $stmt->insert_id;
    $stmt->close();

    // Nilai awal hasil proses WhatsApp
    $waAttempted     = false;
    $waSent          = false;
    $waStatus        = "not_attempted";
    $waHttpCode      = null;
    $waError         = "";
    $waResponse      = "";
    $waSkippedReason = "";

    // ==========================
    // PROSES WHATSAPP
    // ==========================
    if ($isCritical) {

        $allowSend = true;

        if ($cooldownMinutes > 0) {

            $checkStmt = $koneksi->prepare("
                SELECT timestamp
                FROM sensor_data
                WHERE device_id = ?
                AND is_notified = 1
                ORDER BY id DESC
                LIMIT 1
            ");

            if ($checkStmt) {
                $checkStmt->bind_param("s", $device_id);
                $checkStmt->execute();
                $resultCheck = $checkStmt->get_result();

                if ($rowCheck = $resultCheck->fetch_assoc()) {
                    $lastNotifTime = strtotime($rowCheck['timestamp']);
                    $diffMinutes   = (time() - $lastNotifTime) / 60;

                    if ($diffMinutes < $cooldownMinutes) {
                        $allowSend       = false;
                        $waStatus        = "skipped";
                        $waSkippedReason = "Device masih dalam cooldown notifikasi";
                    }
                }

                $checkStmt->close();
            }
        }

        if ($allowSend) {

            $waAttempted = true;
            $waStatus    = "processing";

            $statusText = implode(" & ", $status);

            $msg  = "🚨 *MONITORING ALARM SENSOR*\n";
            $msg .= "Status : *" . $statusText . "*\n\n";
            $msg .= "⚠️ *ALARM INDUSTRIAL SENSOR*\n";
            $msg .= "Device ID : " . $device_id . "\n";
            $msg .= "Unit      : " . $unit . "\n";
            $msg .= "Temp 1    : " . fmtValue($temperature1, "°C") . "\n";
            $msg .= "Temp 2    : " . fmtValue($temperature2, "°C") . "\n";
            $msg .= "Pressure  : " . fmtValue($pressure, "psi") . "\n";
            $msg .= "Overall   : " . prettyOverall($statusOverall) . "\n";
            $msg .= "Time      : " . $timestamp;

            $wa = sendWhatsapp($msg, $apiKey, $groupId);

            $waHttpCode = $wa['httpcode'];
            $waError    = $wa['error'];
            $waResponse = $wa['response'];

            file_put_contents(
                __DIR__ . "/log_wa.txt",
                date("Y-m-d H:i:s")
                    . " | ID: " . $lastId
                    . " | DEVICE: " . $device_id
                    . " | HTTP: " . $waHttpCode
                    . " | ERROR: " . $waError
                    . " | RESPONSE: " . $waResponse
                    . PHP_EOL,
                FILE_APPEND
            );

            if (empty($waError) && $waHttpCode >= 200 && $waHttpCode < 300) {

                $waSent   = true;
                $waStatus = "success";

                $updateStmt = $koneksi->prepare(
                    "UPDATE sensor_data SET is_notified = 1 WHERE id = ?"
                );

                if ($updateStmt) {
                    $updateStmt->bind_param("i", $lastId);
                    $updateStmt->execute();
                    $updateStmt->close();
                }

            } else {
                $waStatus = "failed";
            }
        }

    } else {
        $waStatus        = "not_required";
        $waSkippedReason = "Data sensor tidak dalam kondisi alarm";
    }

    // ==========================
    // RESPONSE POST (HTTP 200 + "success")
    // ==========================
    $koneksi->close();

    respond(200, [
        "status"          => "success",
        "message"         => "Data tersimpan",
        "alarm_triggered" => $isCritical,

        "whatsapp" => [
            "attempted"      => $waAttempted,
            "sent"           => $waSent,
            "status"         => $waStatus,
            "http_code"      => $waHttpCode,
            "error"          => $waError,
            "response"       => $waResponse,
            "skipped_reason" => $waSkippedReason
        ],

        "data" => [
            "id"              => $lastId,
            "device_id"       => $device_id,
            "unit"            => $unit,
            "temperature"     => $temperature1,
            "temperature1"    => $temperature1,
            "temperature2"    => $temperature2,
            "pressure"        => $pressure,
            "fault_temp1"     => $faultT1,
            "fault_temp2"     => $faultT2,
            "fault_pressure"  => $faultPressure,
            "status_pressure" => $statusPressure,
            "status_temp1"    => $statusTemp1,
            "status_temp2"    => $statusTemp2,
            "status_alarm"    => $statusAlarm,
            "alarm_status"    => $statusAlarm,
            "status_overall"  => $statusOverall,
            "timestamp"       => $timestamp
        ]
    ]);
}

// ==========================
// MODE GET
// ==========================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $query = "
        SELECT sd.*
        FROM sensor_data sd
        INNER JOIN
        (
            SELECT device_id, MAX(id) AS max_id
            FROM sensor_data
            GROUP BY device_id
        ) latest
        ON sd.device_id = latest.device_id
        AND sd.id = latest.max_id
        ORDER BY sd.id DESC
    ";

    $result = $koneksi->query($query);

    if (!$result) {
        respondError(500, "Query gagal: " . $koneksi->error);
    }

    $data = [];

    while ($row = $result->fetch_assoc()) {

        // Nilai tetap null jika null (jangan diubah jadi 0).
        $t1 = $row['temperature1'] !== null ? (float)$row['temperature1'] : null;
        $t2 = $row['temperature2'] !== null ? (float)$row['temperature2'] : null;
        $pr = $row['pressure']     !== null ? (float)$row['pressure']     : null;

        // Fault: dari DB; jika kolom kosong (data lama), turunkan dari null.
        $faultT1 = isset($row['fault_temp1'])    ? (int)$row['fault_temp1']    : ($t1 === null ? 1 : 0);
        $faultT2 = isset($row['fault_temp2'])    ? (int)$row['fault_temp2']    : ($t2 === null ? 1 : 0);
        $faultPr = isset($row['fault_pressure']) ? (int)$row['fault_pressure'] : ($pr === null ? 1 : 0);

        // Status over-limit: ikuti perangkat. Fallback threshold hanya
        // untuk data lama yang kolom status-nya NULL.
        $statusTemp1 = isset($row['status_temp1'])
            ? (int)$row['status_temp1']
            : (($t1 !== null && $t1 >= THRESHOLD_TEMP) ? 1 : 0);

        $statusTemp2 = isset($row['status_temp2'])
            ? (int)$row['status_temp2']
            : (($t2 !== null && $t2 >= THRESHOLD_TEMP) ? 1 : 0);

        $statusPressure = isset($row['status_pressure'])
            ? (int)$row['status_pressure']
            : (($pr !== null && $pr >= THRESHOLD_PRESSURE) ? 1 : 0);

        $anyProblem = (
            $faultT1 === 1 || $faultT2 === 1 || $faultPr === 1 ||
            $statusTemp1 === 1 || $statusTemp2 === 1 || $statusPressure === 1
        );

        $alarmStatus = isset($row['alarm_status']) ? (int)$row['alarm_status'] : 0;
        if ($anyProblem) {
            $alarmStatus = 1;
        }

        $statusArr = buildStatusList(
            $faultT1, $faultT2, $faultPr,
            $statusTemp1, $statusTemp2, $statusPressure
        );

        $statusText = empty($statusArr) ? "NORMAL" : implode(" & ", $statusArr);

        $statusOverall = isset($row['status_overall']) ? trim($row['status_overall']) : "";

        if ($statusOverall === "") {
            $statusOverall = createStatusOverall(
                $faultT1, $faultT2, $faultPr,
                $statusTemp1, $statusTemp2, $statusPressure
            );
        }

        $data[] = [
            "device_id"       => $row['device_id'],
            "unit"            => $row['unit'],
            "temperature1"    => $t1,
            "temperature"     => $t1,
            "temperature2"    => $t2,
            "pressure"        => $pr,
            "temperature_ok"  => $faultT1 === 1 || $t1 === null ? 0 : 1,
            "temperature2_ok" => $faultT2 === 1 || $t2 === null ? 0 : 1,
            "pressure_ok"     => $faultPr === 1 || $pr === null ? 0 : 1,
            "fault_temp1"     => $faultT1,
            "fault_temp2"     => $faultT2,
            "fault_pressure"  => $faultPr,
            "status_pressure" => $statusPressure,
            "status_temp1"    => $statusTemp1,
            "status_temp2"    => $statusTemp2,
            "status_text"     => $statusText,
            "alarm_status"    => $alarmStatus,
            "status_alarm"    => $alarmStatus,
            "status_overall"  => $statusOverall,
            "timestamp"       => $row['timestamp']
        ];
    }

    $koneksi->close();

    respond(200, [
        "status"       => "success",
        "total_device" => count($data),
        "data"         => $data
    ]);
}

// ==========================
// INVALID METHOD
// ==========================
$koneksi->close();
respondError(405, "Invalid method");