<?php
/**
 * Model periode (tahun ajaran + semester).
 */

function periode_all(): array
{
    return db()->query(
        "SELECT p.*,
                (SELECT COUNT(*) FROM kelas k WHERE k.id_periode = p.id_periode) AS jumlah_kelas,
                (SELECT COUNT(*) FROM pendaftaran d WHERE d.id_periode = p.id_periode) AS jumlah_pendaftaran
         FROM periode p
         ORDER BY p.tahun_ajaran DESC, FIELD(p.semester, 'Ganjil', 'Genap')"
    )->fetchAll();
}

function periode_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM periode WHERE id_periode = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function periode_aktif(): ?array
{
    $row = db()->query('SELECT * FROM periode WHERE aktif = 1 ORDER BY id_periode DESC LIMIT 1')->fetch();
    return $row === false ? null : $row;
}

function periode_simpan(?int $id, array $data): int
{
    if ($id === null) {
        $stmt = db()->prepare(
            'INSERT INTO periode (tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, aktif)
             VALUES (:tahun, :semester, :mulai, :selesai, :aktif)'
        );
        $stmt->execute([
            ':tahun'    => $data['tahun_ajaran'],
            ':semester' => $data['semester'],
            ':mulai'    => $data['tanggal_mulai'] ?: null,
            ':selesai'  => $data['tanggal_selesai'] ?: null,
            ':aktif'    => !empty($data['aktif']) ? 1 : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    $stmt = db()->prepare(
        'UPDATE periode
         SET tahun_ajaran = :tahun, semester = :semester,
             tanggal_mulai = :mulai, tanggal_selesai = :selesai
         WHERE id_periode = :id'
    );
    $stmt->execute([
        ':tahun'    => $data['tahun_ajaran'],
        ':semester' => $data['semester'],
        ':mulai'    => $data['tanggal_mulai'] ?: null,
        ':selesai'  => $data['tanggal_selesai'] ?: null,
        ':id'       => $id,
    ]);
    return $id;
}

/**
 * Menjadikan satu periode aktif; periode lain otomatis nonaktif.
 */
function periode_set_aktif(int $id): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('UPDATE periode SET aktif = 0');
        $stmt = $pdo->prepare('UPDATE periode SET aktif = 1 WHERE id_periode = :id');
        $stmt->execute([':id' => $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function periode_hapus(int $id): void
{
    $stmt = db()->prepare('DELETE FROM periode WHERE id_periode = :id');
    $stmt->execute([':id' => $id]);
}

/**
 * Tahun ajaran untuk dropdown laporan, diambil dari data yang ada.
 */
function periode_tahun_ajaran_list(): array
{
    return db()->query('SELECT DISTINCT tahun_ajaran FROM periode ORDER BY tahun_ajaran DESC')->fetchAll(PDO::FETCH_COLUMN);
}
