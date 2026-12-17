<?php
declare(strict_types=1);

$password = getenv('ROYYAN_MANAGE_PASSWORD');

return [
    'password' => $password !== false && $password !== ''
        ? $password
        : 'GANTI_PASSWORD_ADMIN',
];
