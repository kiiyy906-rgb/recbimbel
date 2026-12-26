<?php
/**
 * Model pengajar.
 */

function pengajar_list(string $q = '', int $limit = 20, int $offset = 0): array
{
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = 'WHERE nama_pengajar LIKE :q1 OR pendidikan_terakhir LIKE :q2';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
    }

    $stmt = db()->prepare("SELECT COUNT(*) FROM pengajar $where");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT * FROM pengajar $where
         ORDER BY aktif DESC, nama_pengajar
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['rows' => $stmt->fetchAll(), 'total' => $total];
}

function pengajar_all_aktif(): array
{
    return db()->query('SELECT * FROM pengajar WHERE aktif = 1 ORDER BY nama_pengajar')->fetchAll();
}

function pengajar_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM pengajar WHERE id_pengajar = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function pengajar_simpan(?int $id, array $d): int
{
    if ($id === null) {
        $stmt = db()->prepare(
            'INSERT INTO pengajar (nama_pengajar, bidang, pendidikan_terakhir, no_hp, aktif)
             VALUES (:nama, :bidang, :pendidikan, :hp, :aktif)'
        );
        $stmt->execute([
            ':nama'       => $d['nama_pengajar'],
            ':bidang'     => $d['bidang'],
            ':pendidikan' => $d['pendidikan_terakhir'] ?: null,
            ':hp'         => $d['no_hp'] ?: null,
            ':aktif'      => !empty($d['aktif']) ? 1 : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    $stmt = db()->prepare(
        'UPDATE pengajar
         SET nama_pengajar = :nama, bidang = :bidang, pendidikan_terakhir = :pendidikan,
             no_hp = :hp, aktif = :aktif
         WHERE id_pengajar = :id'
    );
    $stmt->execute([
        ':nama'       => $d['nama_pengajar'],
        ':bidang'     => $d['bidang'],
        ':pendidikan' => $d['pendidikan_terakhir'] ?: null,
        ':hp'         => $d['no_hp'] ?: null,
        ':aktif'      => !empty($d['aktif']) ? 1 : 0,
        ':id'         => $id,
    ]);
    return $id;
}

function pengajar_set_aktif(int $id, bool $aktif): void
{
    $stmt = db()->prepare('UPDATE pengajar SET aktif = :aktif WHERE id_pengajar = :id');
    $stmt->execute([':aktif' => $aktif ? 1 : 0, ':id' => $id]);
}

function pengajar_hapus(int $id): void
{
    $stmt = db()->prepare('DELETE FROM pengajar WHERE id_pengajar = :id');
    $stmt->execute([':id' => $id]);
}
