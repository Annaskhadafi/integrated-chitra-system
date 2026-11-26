<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(array('error' => 'Session expired. Silakan login terlebih dahulu.'));
    exit;
}

include_once "koneksi.php";
include_once "auth_check.php";

header('Content-Type: application/json; charset=UTF-8');

$user = get_authenticated_user_info($koneksi);
if (!$user) {
    http_response_code(401);
    echo json_encode(array('error' => 'Session expired. Silakan login terlebih dahulu.'));
    exit;
}

$userLevel = (int)($user['level'] ?? 0);
$userSection = (int)($user['section'] ?? 0);
if ($userLevel !== 910 && $userSection !== 3) {
    http_response_code(403);
    echo json_encode(array('error' => 'Akses ditolak.'));
    exit;
}

function repair_wo_stmt_fetch_all($connection, $sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare($connection, $sql);
    if (!$stmt) {
        throw new mysqli_sql_exception(mysqli_error($connection));
    }
    if ($types !== '' && !empty($params)) {
        $refs = array();
        foreach ($params as $key => $value) {
            $refs[$key] = &$params[$key];
        }
        mysqli_stmt_bind_param($stmt, $types, ...$refs);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($result && ($row = mysqli_fetch_assoc($result))) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);

    return $rows;
}

function repair_wo_stmt_fetch_one($connection, $sql, $types = '', $params = array())
{
    $rows = repair_wo_stmt_fetch_all($connection, $sql, $types, $params);
    return !empty($rows) ? $rows[0] : null;
}

function repair_wo_pdf_url($row)
{
    $idWo = (string)($row['id_wo'] ?? '');
    $parts = array(
        $row['wo'] ?? '',
        $row['tire_sn'] ?? '',
        $row['customer'] ?? '',
        $row['site'] ?? ''
    );

    $parts = array_map(function ($value) {
        $value = preg_replace('/\s+/', ' ', trim((string)$value));
        return preg_replace('/[\/\\\\:*?"<>|]/', '', $value);
    }, $parts);

    $parts = array_filter($parts, function ($value) {
        return $value !== '';
    });

    $filename = implode('-', $parts);
    if ($filename === '') {
        $filename = 'Repair Jobcard';
    }
    $filename .= '.pdf';

    return 'repair_jobcard_pdf.php/' . rawurlencode($filename) . '?id=' . urlencode($idWo);
}

$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;
$length = isset($_GET['length']) ? (int)$_GET['length'] : 10;
if ($length !== -1) {
    $length = max(1, min(1000, $length));
}

$tahunIni = date('Y');
$tahun = trim((string)($_GET['year'] ?? $tahunIni));
if (!preg_match('/^\d{4}$/', $tahun)) {
    $tahun = $tahunIni;
}
$yearLike = $tahun . '%';

$loc = trim((string)($_GET['loc'] ?? ''));
$search = trim((string)($_GET['search']['value'] ?? ''));

$orderCol = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 1;
$orderDir = (isset($_GET['order'][0]['dir']) && strtolower((string)$_GET['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';

$orderColumnMap = array(
    1  => null,
    2  => 'a.wo',
    3  => 'a.wo_date',
    4  => 'a.tire_sn',
    5  => 'a.injury',
    6  => 'a.job_type',
    7  => 'a.status',
    8  => 'a.customer',
    9  => 'a.site',
    10 => 'a.received_date',
    11 => 'a.inspect_date',
    12 => 'a.size',
    13 => 'jf.finish_date',
    14 => 'a.invoice',
    15 => 'a.invoice_date',
    16 => 'a.store_loc',
    17 => 'a.createby',
    18 => 'a.type',
);

$needsFinishJoin = ($search !== '' || $orderCol === 13);

$baseWhere = "a.received_date LIKE ?";
$baseTypes = "s";
$baseParams = array($yearLike);

if ($loc !== '') {
    $baseWhere .= " AND a.store_loc = ?";
    $baseTypes .= "s";
    $baseParams[] = $loc;
}

$finishJoinSql = "";
$finishJoinTypes = "";
$finishJoinParams = array();

if ($needsFinishJoin) {
    $subWhere = "w.received_date LIKE ?";
    $finishJoinTypes = "s";
    $finishJoinParams[] = $yearLike;
    if ($loc !== '') {
        $subWhere .= " AND w.store_loc = ?";
        $finishJoinTypes .= "s";
        $finishJoinParams[] = $loc;
    }

    $finishJoinSql = "
        LEFT JOIN (
            SELECT j.wo, MAX(j.date) AS finish_date
            FROM job j
            INNER JOIN work_order w ON w.id_wo = j.wo
            WHERE $subWhere
              AND (j.job = 'Painting' OR j.job = 'painting')
            GROUP BY j.wo
        ) jf ON jf.wo = a.id_wo
    ";
}

$filteredWhere = $baseWhere;
$searchTypes = "";
$searchParams = array();

if ($search !== '') {
    $searchLike = '%' . $search . '%';
    $filteredWhere .= " AND (
        a.wo LIKE ? OR
        a.wo_date LIKE ? OR
        a.tire_sn LIKE ? OR
        a.injury LIKE ? OR
        a.job_type LIKE ? OR
        a.status LIKE ? OR
        a.customer LIKE ? OR
        a.site LIKE ? OR
        a.received_date LIKE ? OR
        a.inspect_date LIKE ? OR
        a.size LIKE ? OR
        COALESCE(jf.finish_date, '') LIKE ? OR
        a.invoice LIKE ? OR
        a.invoice_date LIKE ? OR
        a.store_loc LIKE ? OR
        a.createby LIKE ? OR
        a.type LIKE ?
    )";
    $searchTypes = str_repeat("s", 17);
    $searchParams = array_fill(0, 17, $searchLike);
}

if ($orderCol === 1 || !array_key_exists($orderCol, $orderColumnMap) || $orderColumnMap[$orderCol] === null) {
    $orderSql = "a.received_date $orderDir, a.id_wo $orderDir";
} else {
    $orderSql = $orderColumnMap[$orderCol] . " $orderDir, a.id_wo DESC";
}

try {
    $totalRow = repair_wo_stmt_fetch_one(
        $koneksi3,
        "SELECT COUNT(*) AS total FROM work_order a WHERE $baseWhere",
        $baseTypes,
        $baseParams
    );
    $recordsTotal = (int)($totalRow['total'] ?? 0);

    if ($search === '') {
        $recordsFiltered = $recordsTotal;
    } else {
        $filteredRow = repair_wo_stmt_fetch_one(
            $koneksi3,
            "SELECT COUNT(*) AS total FROM work_order a $finishJoinSql WHERE $filteredWhere",
            $finishJoinTypes . $baseTypes . $searchTypes,
            array_merge($finishJoinParams, $baseParams, $searchParams)
        );
        $recordsFiltered = (int)($filteredRow['total'] ?? 0);
    }

    $selectFinishCol = $needsFinishJoin ? ", jf.finish_date AS finish_date" : "";
    $dataSql = "
        SELECT
            a.id_wo,
            a.wo,
            a.wo_date,
            a.tire_sn,
            a.injury,
            a.job_type,
            a.status,
            a.customer,
            a.site,
            a.received_date,
            a.inspect_date,
            a.size,
            a.invoice,
            a.invoice_date,
            a.store_loc,
            a.createby,
            a.type
            $selectFinishCol
        FROM work_order a
        $finishJoinSql
        WHERE $filteredWhere
        ORDER BY $orderSql
    ";

    $dataTypes = $finishJoinTypes . $baseTypes . $searchTypes;
    $dataParams = array_merge($finishJoinParams, $baseParams, $searchParams);

    if ($length !== -1) {
        $dataSql .= " LIMIT ?, ?";
        $dataTypes .= "ii";
        $dataParams[] = $start;
        $dataParams[] = $length;
    }

    $rows = repair_wo_stmt_fetch_all($koneksi3, $dataSql, $dataTypes, $dataParams);

    $finishMap = array();
    if (!$needsFinishJoin && !empty($rows)) {
        $idWos = array();
        foreach ($rows as $row) {
            $idWo = (string)($row['id_wo'] ?? '');
            if ($idWo !== '') {
                $idWos[$idWo] = $idWo;
            }
        }

        if (!empty($idWos)) {
            foreach (array_chunk(array_values($idWos), 500) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $jobTypes = str_repeat('s', count($chunk));
                $jobSql = "
                    SELECT wo, MAX(date) AS finish_date
                    FROM job
                    WHERE wo IN ($placeholders)
                      AND (job = 'Painting' OR job = 'painting')
                    GROUP BY wo
                ";
                $jobRows = repair_wo_stmt_fetch_all($koneksi3, $jobSql, $jobTypes, $chunk);
                foreach ($jobRows as $jobRow) {
                    $finishMap[(string)$jobRow['wo']] = (string)($jobRow['finish_date'] ?? '');
                }
            }
        }
    }

    $isDescNoOrder = ($orderCol === 1 && $orderDir === 'DESC');
    $data = array();

    foreach ($rows as $index => $row) {
        $idWo = (string)($row['id_wo'] ?? '');
        $status = (string)($row['status'] ?? '');
        $statusClass = trim(strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $status)), '-');

        $detailAction = 'none';
        if ($status === 'Complete') {
            $detailAction = 'complete';
        } elseif ($status === 'Progress') {
            $detailAction = 'progress';
        }

        if ($needsFinishJoin) {
            $finishDate = trim((string)($row['finish_date'] ?? ''));
        } else {
            $finishDate = trim((string)($finishMap[$idWo] ?? ''));
        }

        $rowNumber = $isDescNoOrder
            ? max(1, $recordsFiltered - $start - $index)
            : ($start + $index + 1);

        $data[] = array(
            'no'            => $rowNumber,
            'id_wo'         => $idWo,
            'wo'            => (string)($row['wo'] ?? ''),
            'wo_date'       => (string)($row['wo_date'] ?? ''),
            'tire_sn'       => (string)($row['tire_sn'] ?? ''),
            'injury'        => (string)($row['injury'] ?? ''),
            'job_type'      => (string)($row['job_type'] ?? ''),
            'status'        => $status,
            'statusClass'   => $statusClass,
            'detailAction'  => $detailAction,
            'customer'      => (string)($row['customer'] ?? ''),
            'site'          => (string)($row['site'] ?? ''),
            'received_date' => (string)($row['received_date'] ?? ''),
            'inspect_date'  => (string)($row['inspect_date'] ?? ''),
            'size'          => (string)($row['size'] ?? ''),
            'finish_date'   => $finishDate !== '' ? $finishDate : '-',
            'invoice'       => (string)($row['invoice'] ?? ''),
            'invoice_date'  => (string)($row['invoice_date'] ?? ''),
            'store_loc'     => (string)($row['store_loc'] ?? ''),
            'createby'      => (string)($row['createby'] ?? ''),
            'type'          => (string)($row['type'] ?? ''),
            'pdf_url'       => repair_wo_pdf_url($row),
        );
    }

    echo json_encode(array(
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $data,
    ));
} catch (mysqli_sql_exception $e) {
    error_log("repair_halamanwo_data query failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(array(
        'draw'            => $draw,
        'recordsTotal'    => 0,
        'recordsFiltered' => 0,
        'data'            => array(),
        'error'           => 'Gagal memuat data work order.'
    ));
}
