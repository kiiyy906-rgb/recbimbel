<?php
/**
 * Model program belajar.
 */

function program_list(string $q = '', int $limit = 20, int $offset = 0): array
{
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = 'WHERE nama_program LIKE :q';
        $params[':q'] = '%' . $q . '%';
    }

    $stmt = db()->prepare("SELECT COUNT(*) FROM program $where");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT * FROM program $where
         ORDER BY aktif DESC, nama_program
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

function program_all(bool $hanyaAktif = false): array
{
    $sql = 'SELECT * FROM program' . ($hanyaAktif ? ' WHERE aktif = 1' : '') . ' ORDER BY nama_program';
    return db()->query($sql)->fetchAll();
}

function program_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM program WHERE id_program = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function program_simpan(?int $id, array $d): int
{
    if ($id === null) {
        $stmt = db()->prepare(
            'INSERT INTO program (nama_program, deskripsi, aktif) VALUES (:nama, :deskripsi, :aktif)'
        );
        $stmt->execute([
            ':nama'      => $d['nama_program'],
            ':deskripsi' => $d['deskripsi'] ?: null,
            ':aktif'     => !empty($d['aktif']) ? 1 : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    $stmt = db()->prepare(
        'UPDATE program SET nama_program = :nama, deskripsi = :deskripsi, aktif = :aktif WHERE id_program = :id'
    );
    $stmt->execute([
        ':nama'      => $d['nama_program'],
        ':deskripsi' => $d['deskripsi'] ?: null,
        ':aktif'     => !empty($d['aktif']) ? 1 : 0,
        ':id'        => $id,
    ]);
    return $id;
}

function program_set_aktif(int $id, bool $aktif): void
{
    $stmt = db()->prepare('UPDATE program SET aktif = :aktif WHERE id_program = :id');
    $stmt->execute([':aktif' => $aktif ? 1 : 0, ':id' => $id]);
}

function program_hapus(int $id): void
{
    $stmt = db()->prepare('DELETE FROM program WHERE id_program = :id');
    $stmt->execute([':id' => $id]);
}
