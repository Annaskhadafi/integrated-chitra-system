<?php
// Urutan tahapan per job_type. Ejaan harus sama dengan isi kolom job.job di database.
const JOB_STEPS = array(
    'REPAIR' => array(
        'Skiving', 'Buffing', 'Dimensi Luka', 'Cementing', 'Buffing InnerLinner',
        'Install Patch', 'Built Up', 'Curing', 'Finishing', 'Painting'
    ),
    'RETREAD' => array(
        'Peeling', 'Buffing', 'Cementing (First Coating)', 'Cementing (Second Coating)',
        'Fillinng', 'Building', 'Curing', 'Grooving', 'Buffing InnerLinner',
        'Cementing Patch', 'Install Patch', 'Curing Patch', 'Finishing', 'Painting'
    )
);

function jobcard_steps($jobType)
{
    $type = strtoupper(trim((string) $jobType));
    return JOB_STEPS[$type] ?? JOB_STEPS['REPAIR'];
}

// Prepared statement bersama untuk halaman web dan PDF.
function jobcard_query($koneksi, $sql, array $params)
{
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        error_log('Jobcard prepare gagal: ' . mysqli_error($koneksi));
        http_response_code(500);
        exit('Gagal mengambil data jobcard.');
    }
    if ($params) {
        mysqli_stmt_bind_param($stmt, str_repeat('s', count($params)), ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Jobcard execute gagal: ' . mysqli_stmt_error($stmt));
        http_response_code(500);
        exit('Gagal mengambil data jobcard.');
    }
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    return $rows;
}

// Satu baris tabel = satu sesi kerja (job, tanggal, durasi, orang, catatan).
// Beberapa material dalam satu sesi digabung ke baris yang sama.
function jobcard_data($koneksi, $idwo)
{
    $wo = jobcard_query($koneksi, 'SELECT job_type FROM work_order WHERE id_wo = ? LIMIT 1', array($idwo));
    $steps = jobcard_steps($wo[0]['job_type'] ?? '');
    $marks = implode(',', array_fill(0, count($steps), '?'));
    // Job yang tidak terdaftar ditaruh paling bawah
    $order = "FIELD(TRIM(a.job), $marks) = 0, FIELD(TRIM(a.job), $marks)";

    $rows = jobcard_query($koneksi,
        "SELECT a.proseske, a.job, DATE(a.date) AS tanggal, a.time, a.person, a.note, a.qty,
                b.material_name, b.smu
         FROM job a
         LEFT JOIN material_stock b ON a.material = b.id_matstock
         WHERE a.wo = ?
         ORDER BY a.proseske, $order, a.date",
        array_merge(array($idwo), $steps, $steps)
    );

    $processes = array();
    $summary = array();

    foreach ($rows as $row) {
        $no = $row['proseske'];
        $key = json_encode(array($row['job'], $row['tanggal'], $row['time'], $row['person'], $row['note']));

        if (!isset($processes[$no][$key])) {
            $processes[$no][$key] = $row + array('materials' => array());
        }

        $name = trim((string) $row['material_name']);
        if ($name === '') {
            continue;
        }
        $uom = trim((string) $row['smu']);
        $qty = is_numeric($row['qty']) ? (float) $row['qty'] : 0;
        $matKey = strtolower($name . '|' . $uom);

        if (!isset($processes[$no][$key]['materials'][$matKey])) {
            $processes[$no][$key]['materials'][$matKey] = array('material' => $name, 'qty' => 0, 'uom' => $uom);
        }
        $processes[$no][$key]['materials'][$matKey]['qty'] += $qty;

        if (!isset($summary[$matKey])) {
            $summary[$matKey] = array('material' => $name, 'qty' => 0, 'uom' => $uom);
        }
        $summary[$matKey]['qty'] += $qty;
    }

    // Nama material dan qty ditulis dengan urutan yang sama, satuan tidak dicampur.
    foreach ($processes as &$jobs) {
        foreach ($jobs as &$job) {
            $names = array_column($job['materials'], 'material');
            $qtys = array_map(function ($m) {
                return trim($m['qty'] . ' ' . $m['uom']);
            }, array_values($job['materials']));
            $job['material_text'] = $names ? implode(', ', $names) : '-';
            $job['qty_text'] = $qtys ? implode(', ', $qtys) : '0';
        }
        unset($job);
    }
    unset($jobs);

    $dates = jobcard_query($koneksi,
        "SELECT DATE(MIN(CASE WHEN job = ? THEN date END)) AS progress,
                DATE(MAX(CASE WHEN job = 'Painting' THEN date END)) AS finish
         FROM job WHERE wo = ?",
        array($steps[0], $idwo)
    );

    return array(
        'processes' => $processes,
        'summary' => $summary,
        'progress_date' => $dates[0]['progress'] ?? '',
        'finish_date' => $dates[0]['finish'] ?? ''
    );
}
