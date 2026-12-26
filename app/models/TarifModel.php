<?php
/**
 * Model tarif (harga per jenis kelas + paket).
 */

function tarif_all(): array
{
    return db()->query(
        "SELECT * FROM tarif ORDER BY FIELD(jenis_kelas, 'reguler', 'privat'), FIELD(paket, 'semester', 'harian')"
    )->fetchAll();
}

function tarif_get(string $jenisKelas, string $paket): ?array
{
    $stmt = db()->prepare('SELECT * FROM tarif WHERE jenis_kelas = :j AND paket = :p LIMIT 1');
    $stmt->execute([':j' => $jenisKelas, ':p' => $paket]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function tarif_harga(string $jenisKelas, string $paket): float
{
    $row = tarif_get($jenisKelas, $paket);
    return $row ? (float) $row['harga'] : 0.0;
}

/**
 * @param array<int, array{harga: float, keterangan: ?string}> $perId
 */
function tarif_update_many(array $perId): void
{
    $pdo = db();
    $stmt = $pdo->prepare('UPDATE tarif SET harga = :harga, keterangan = :ket WHERE id_tarif = :id');
    $pdo->beginTransaction();
    try {
        foreach ($perId as $id => $data) {
            $stmt->execute([
                ':harga' => $data['harga'],
                ':ket'   => $data['keterangan'],
                ':id'    => $id,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
