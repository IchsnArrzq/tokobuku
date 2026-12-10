<?php

declare(strict_types=1);

// Versi Docker dari config/config.local.php. Nilainya dari environment
// container (docker-compose.yml + .env di server), tidak ditulis di berkas ini.
return [
    'host' => (string) getenv('DB_HOST'),
    'db' => (string) getenv('DB_DATABASE'),
    'user' => (string) getenv('DB_USERNAME'),
    'pass' => (string) getenv('DB_PASSWORD'),
    'base_url' => (string) getenv('APP_URL'),
];
