<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Core\Database;
use App\Helpers\Logger;
use Throwable;

final class AuditPurgeService
{
    public function __construct(
        private Database $db,
        private Logger $logger,
        private string $markerFile
    ) {
    }

    public function purgeIfDue(): void
    {
        $fp = fopen($this->markerFile, 'c+');
        if ($fp === false || !flock($fp, LOCK_EX | LOCK_NB)) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            return;
        }
        try {
            $lastRun = (int) trim((string) stream_get_contents($fp));
            if ($lastRun > 0 && (time() - $lastRun) < 86400) {
                return;
            }
            $this->executePurge();
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string) time());
            fflush($fp);
        } catch (Throwable $e) {
            $this->logger->error('Audit purge failed: ' . $e->getMessage());
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public function executePurge(): void
    {
        $this->db->connection()->exec('CALL purge_old_audit_logs()');
    }

    public function blockerMessage(): ?string
    {
        try {
            $stmt = $this->db->connection()->prepare(
                "SELECT COUNT(*) FROM information_schema.routines "
                . "WHERE routine_schema = DATABASE() AND routine_name = 'purge_old_audit_logs'"
            );
            $stmt->execute();
            if ((int) $stmt->fetchColumn() === 0) {
                return 'Prosedur purge_old_audit_logs belum terpasang (jalankan mysql_upgrade pada MariaDB lalu pasang ulang prosedur retensi).';
            }
        } catch (Throwable) {
            return 'Status prosedur retensi audit tidak dapat diperiksa.';
        }
        return null;
    }
}
