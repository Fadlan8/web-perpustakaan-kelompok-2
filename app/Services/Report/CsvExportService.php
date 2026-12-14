<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;
use App\Models\LoanQuery;

final class CsvExportService
{
    public function buildLoansCsv(array $rows): string
    {
        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, [
            'Kode Transaksi', 'NIM', 'Nama Peminjam', 'Judul Buku', 'Kategori',
            'Status', 'Diajukan (WIB)', 'Dipinjam (WIB)', 'Jatuh Tempo (WIB)', 'Ditutup (WIB)', 'Total Denda (Rp)',
        ]);
        $nowUtc = DateTimeHelper::nowUtc();
        foreach ($rows as $row) {
            $eff = LoanQuery::effectiveStatus($row, $nowUtc);
            fputcsv($fp, [
                FormatHelper::csvCell((string) $row['loan_code']),
                FormatHelper::csvCell((string) $row['nim']),
                FormatHelper::csvCell((string) $row['member_name']),
                FormatHelper::csvCell((string) $row['book_title']),
                FormatHelper::csvCell((string) $row['category_name']),
                FormatHelper::csvCell(FormatHelper::statusLabel($eff)),
                FormatHelper::csvCell(DateTimeHelper::toWib($row['requested_at'])),
                FormatHelper::csvCell(DateTimeHelper::toWib($row['borrowed_at'])),
                FormatHelper::csvCell(DateTimeHelper::toWib($row['due_at'])),
                FormatHelper::csvCell(DateTimeHelper::toWib($row['closed_at'])),
                (string) ((int) ($row['fine_total'] ?? 0)),
            ]);
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }
}
