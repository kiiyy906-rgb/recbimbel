<?php
/**
 * Model pengaturan aplikasi (tabel pengaturan, key-value).
 */

function pengaturan_all(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $cache = [];
    $rows = db()->query('SELECT kunci, nilai FROM pengaturan')->fetchAll();
    foreach ($rows as $row) {
        $cache[$row['kunci']] = $row['nilai'];
    }
    return $cache;
}

function pengaturan_get(string $kunci, string $default = ''): string
{
    $all = pengaturan_all();
    $nilai = $all[$kunci] ?? null;
    return ($nilai === null || $nilai === '') ? $default : (string) $nilai;
}

function pengaturan_set(string $kunci, ?string $nilai): void
{
    $stmt = db()->prepare(
        'INSERT INTO pengaturan (kunci, nilai) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
    );
    $stmt->execute([':k' => $kunci, ':v' => $nilai]);
    pengaturan_all(true);
}

/**
 * @param array<string, string|null> $data
 */
function pengaturan_set_many(array $data): void
{
    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO pengaturan (kunci, nilai) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
    );
    $pdo->beginTransaction();
    try {
        foreach ($data as $kunci => $nilai) {
            $stmt->execute([':k' => $kunci, ':v' => $nilai]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    pengaturan_all(true);
}
