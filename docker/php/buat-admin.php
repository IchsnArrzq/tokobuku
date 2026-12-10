<?php

// Membuat akun Admin pertama. schema.sql dan seed.sql tidak membuat user,
// jadi tanpa ini tidak ada yang bisa login.
//
//   printf '%s' "$PASSWORD" | docker compose exec -T \
//     -e ADMIN_EMAIL=admin@sudutbaca.my.id -e ADMIN_NAMA=Administrator \
//     app php /usr/local/lib/tokobuku/buat-admin.php
//
// Password dibaca dari STDIN, bukan argumen/environment, supaya tidak
// terlihat di daftar proses host. Hanya membuat akun kalau tabel users masih
// kosong; kalau sudah berisi, keluar dengan kode 3 tanpa mengubah apa pun.

declare(strict_types=1);

$email = trim((string) getenv('ADMIN_EMAIL'));
$nama = trim((string) getenv('ADMIN_NAMA'));
$nama = $nama !== '' ? $nama : 'Administrator';
$password = rtrim((string) stream_get_contents(STDIN), "\r\n");

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "ADMIN_EMAIL tidak valid: '$email'\n");
    exit(2);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password (dari STDIN) minimal 8 karakter.\n");
    exit(2);
}

$pdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_DATABASE')),
    (string) getenv('DB_USERNAME'),
    (string) getenv('DB_PASSWORD'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    echo "Tabel users sudah berisi; admin tidak dibuat.\n";
    exit(3);
}

$roleId = $pdo->query("SELECT id FROM roles WHERE nama = 'Admin' LIMIT 1")->fetchColumn();
if ($roleId === false) {
    fwrite(STDERR, "Role 'Admin' tidak ada. database/schema.sql belum terimpor?\n");
    exit(1);
}

$stmt = $pdo->prepare(
    'INSERT INTO users (nama, email, password, role_id) VALUES (:nama, :email, :password, :role_id)'
);
$stmt->execute([
    'nama' => $nama,
    'email' => $email,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'role_id' => (int) $roleId,
]);

echo "Admin $email dibuat.\n";
