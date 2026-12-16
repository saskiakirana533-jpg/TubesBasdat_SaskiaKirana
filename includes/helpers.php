<?php
/**
 * Fungsi bantu umum untuk tampilan, format, paginasi, dan berkas PDF.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function formatDateId(?string $date): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $ts = strtotime($date);
    if (!$ts) {
        return e($date);
    }
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function statusBadge(string $status): string
{
    $map = [
        'Terverifikasi'   => 'badge-success',
        'Memenuhi'        => 'badge-success',
        'Selesai'         => 'badge-success',
        'Dosen Tetap PNS' => 'badge-info',
        'Lebih'           => 'badge-primary',
        'Menunggu'        => 'badge-warning',
        'Bimbingan'       => 'badge-warning',
        'Seminar'         => 'badge-info',
        'Sidang'          => 'badge-primary',
        'Pengajuan'       => 'badge-neutral',
        'Perlu Perbaikan' => 'badge-danger',
        'Tidak Memenuhi'  => 'badge-danger',
    ];
    $cls = $map[$status] ?? 'badge-neutral';
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}

function paginateQuery(PDO $pdo, string $countSql, string $dataSql, array $params, int $page, int $perPage = 10): array
{
    $page = max(1, $page);
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRows = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmtData = $pdo->prepare($dataSql . " LIMIT $perPage OFFSET $offset");
    $stmtData->execute($params);
    $rows = $stmtData->fetchAll();

    return [
        'rows'       => $rows,
        'totalRows'  => $totalRows,
        'totalPages' => $totalPages,
        'page'       => $page,
        'perPage'    => $perPage,
        'startRow'   => $totalRows > 0 ? $offset + 1 : 0,
        'endRow'     => min($totalRows, $offset + $perPage),
    ];
}

function renderPagination(array $pg, array $queryParams = []): string
{
    if ($pg['totalPages'] <= 1 && $pg['totalRows'] <= $pg['perPage']) {
        return '<div class="pagination-bar"><span class="pagination-info">Menampilkan ' . $pg['startRow'] . '-' . $pg['endRow'] . ' dari ' . $pg['totalRows'] . ' data</span></div>';
    }

    $buildUrl = function (int $p) use ($queryParams): string {
        $params = array_merge($queryParams, ['hal' => $p]);
        return 'index.php?' . http_build_query($params);
    };

    $html = '<div class="pagination-bar">';
    $html .= '<span class="pagination-info">Menampilkan ' . $pg['startRow'] . '-' . $pg['endRow'] . ' dari ' . $pg['totalRows'] . ' data</span>';
    $html .= '<div class="pagination-controls">';

    if ($pg['page'] > 1) {
        $html .= '<a class="page-btn" href="' . e($buildUrl($pg['page'] - 1)) . '">&laquo;</a>';
    } else {
        $html .= '<span class="page-btn disabled">&laquo;</span>';
    }

    $start = max(1, $pg['page'] - 2);
    $end = min($pg['totalPages'], $pg['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pg['page'] ? ' active' : '';
        $html .= '<a class="page-btn' . $active . '" href="' . e($buildUrl($i)) . '">' . $i . '</a>';
    }

    if ($pg['page'] < $pg['totalPages']) {
        $html .= '<a class="page-btn" href="' . e($buildUrl($pg['page'] + 1)) . '">&raquo;</a>';
    } else {
        $html .= '<span class="page-btn disabled">&raquo;</span>';
    }

    $html .= '</div></div>';
    return $html;
}

function getDosenExternalIds(string $nidn): array
{
    $data = [
        '0015087901' => [
            'sinta_id'   => '5975668',
            'scopus_id'  => '55243551900',
            'scholar_id' => 'VeS0wqQAAAAJ',
            'orcid'      => '0000-0002-5324-8208',
            'fokus'      => 'AI, Machine Learning, Big Data Analysis',
        ],
        '0025036601' => [
            'sinta_id'   => '5974517',
            'scopus_id'  => '56891476200',
            'scholar_id' => 'aUezWxYAAAAJ',
            'orcid'      => '-',
            'fokus'      => 'ICT for Education, Multimedia',
        ],
        '0012077602' => [
            'sinta_id'   => '260167',
            'scopus_id'  => '56466035300',
            'scholar_id' => 'gdiW3PgAAAAJ',
            'orcid'      => '-',
            'fokus'      => 'Natural Language Processing, Computational Linguistics',
        ],
        '0014056501' => [
            'sinta_id'   => '6038107',
            'scopus_id'  => '57192690574',
            'scholar_id' => 'QyEaS8wAAAAJ',
            'orcid'      => '-',
            'fokus'      => 'Education, Education Technology',
        ],
        '0018096701' => [
            'sinta_id'   => '6141098',
            'scopus_id'  => '57208560608',
            'scholar_id' => 'nUDzKL4AAAAJ',
            'orcid'      => '-',
            'fokus'      => 'Education IS Management, E-learning',
        ],
        '0009117401' => [
            'sinta_id'   => '5979725',
            'scopus_id'  => '57203080467',
            'scholar_id' => 'rrTDqQ4AAAAJ',
            'orcid'      => '0000-0002-0750-1292',
            'fokus'      => 'IT of Education, Multimedia',
        ],
        '0022048201' => [
            'sinta_id'   => '6111743',
            'scopus_id'  => '57190064976',
            'scholar_id' => '0En8fLEAAAAJ',
            'orcid'      => '-',
            'fokus'      => 'Information System, Multimedia & E-Business',
        ],
    ];
    return $data[$nidn] ?? [
        'sinta_id'   => '-',
        'scopus_id'  => '-',
        'scholar_id' => '-',
        'orcid'      => '-',
        'fokus'      => '-',
    ];
}

function getInitials(string $name): string
{
    $clean = preg_replace('/\b(Prof|Drs|Dr|H|Ir|M\.T|M\.IT|M\.Kom|Ph\.D|S\.Pd|S\.T)\b\.?/iu', '', $name);
    $words = array_values(array_filter(preg_split('/[\s,]+/', trim($clean))));
    if (count($words) === 0) {
        return 'SU';
    }
    if (count($words) === 1) {
        return strtoupper(substr($words[0], 0, 2));
    }
    return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
}

function createMinimalPdf(string $filepath, string $title, array $lines): bool
{
    $esc = function (string $s): string {
        $s = preg_replace('/[^\x20-\x7E]/', ' ', $s);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    };

    $stream = "BT\n";
    $stream .= "/F1 15 Tf\n50 760 Td\n(" . $esc('SIMPATI UPI - DOKUMEN BUKTI AKREDITASI') . ") Tj\n";
    $stream .= "/F1 12 Tf\n0 -28 Td\n(" . $esc($title) . ") Tj\n";
    $stream .= "/F1 10 Tf\n0 -24 Td\n";
    foreach ($lines as $line) {
        $stream .= "(" . $esc($line) . ") Tj\n0 -18 Td\n";
    }
    $stream .= "ET";

    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $objects[] = "5 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefPos = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

    return file_put_contents($filepath, $pdf) !== false;
}
