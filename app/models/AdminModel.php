<?php
/**
 * Model admin (akun pengelola).
 */

function admin_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM admin')->fetchColumn();
}

function admin_by_username(string $username): ?array
{
    $stmt = db()->prepare('SELECT * FROM admin WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function admin_create(string $nama, string $username, string $password): int
{
    $stmt = db()->prepare(
        'INSERT INTO admin (nama, username, password_hash, aktif)
         VALUES (:nama, :username, :hash, 1)'
    );
    $stmt->execute([
        ':nama'     => $nama,
        ':username' => $username,
        ':hash'     => admin_password_hash($password),
    ]);
    return (int) db()->lastInsertId();
}
