<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Jembatan data AgroTrace → SIPAGU.
 *
 * Dipakai saat surat AgroTrace mencapai status "Selesai": pengajuan SIPAGU
 * yang tertaut (surat.sipagu_pengajuan_id) ditandai "dicairkan" beserta
 * catatan riwayatnya. Penerimaan pengajuan (SIPAGU → AgroTrace) kini
 * ditangani langsung oleh SIPAGU melalui src/portal.php.
 */
class Sipagu_bridge
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function pdo()
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $config = [];
        include APPPATH . 'config/integration.php';
        $db = $config['sipagu_db'];
        $dsn = 'mysql:host=' . $db['hostname'] . ';port=' . $db['port']
            . ';dbname=' . $db['database'] . ';charset=' . $db['charset'];
        self::$pdo = new PDO($dsn, $db['username'], $db['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
        return self::$pdo;
    }

    /** Waktu sekarang dalam format SIPAGU (Asia/Jakarta, mikrodetik). */
    public static function now_sipagu()
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s.u');
    }

    /**
     * Tandai pengajuan SIPAGU sebagai dicairkan (hanya jika masih "diajukan").
     */
    public static function mark_dicairkan($pengajuanId, $note = 'Dana sudah dicairkan oleh PUMK.')
    {
        if (!$pengajuanId) {
            return false;
        }
        try {
            $pdo = self::pdo();
            $stmt = $pdo->prepare('SELECT id, status FROM pengajuan WHERE id = ? LIMIT 1');
            $stmt->execute([(string) $pengajuanId]);
            $row = $stmt->fetch();
            if (!$row || $row['status'] !== 'diajukan') {
                return false;
            }
            $now = self::now_sipagu();
            $pdo->beginTransaction();
            $upd = $pdo->prepare("UPDATE pengajuan SET status = 'dicairkan', updated_at = ? WHERE id = ? AND status = 'diajukan'");
            $upd->execute([$now, (string) $pengajuanId]);
            $riw = $pdo->prepare('INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES (?, ?, ?, ?)');
            $riw->execute([(string) $pengajuanId, 'dicairkan', mb_substr((string) $note, 0, 255), $now]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AgroTrace→SIPAGU] mark_dicairkan: ' . $e->getMessage());
            return false;
        }
    }
}
