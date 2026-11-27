<?php
// CONFIG DO GMAIL - Assistech
// NUNCA colocar senha aqui. A senha vem do .env

// Carrega o .env se ainda não foi carregado
if (empty($_ENV['EMAIL_PASS'])) {
    $envPaths = [__DIR__ . '/.env', __DIR__ . '/../.env', dirname(__DIR__, 2) . '/.env'];
    foreach ($envPaths as $envFile) {
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                list($k, $v) = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v, " \t\n\r\0\x0B\"'");
                if (!isset($_ENV[$k])) {
                    $_ENV[$k] = $v;
                }
                if (getenv($k) === false) {
                    putenv("$k=$v");
                }
            }
            break;
        }
    }
}

return [
  'host' => $_ENV['EMAIL_HOST'] ?? 'smtp.gmail.com',
  'port' => (int)($_ENV['EMAIL_PORT'] ?? 587),
  'username' => $_ENV['EMAIL_USER'] ?? 'heltonmachado2017@gmail.com',
  'password' => $_ENV['EMAIL_PASS'] ?? '', // vem do .env, nunca escrever aqui
  'from_email' => $_ENV['EMAIL_FROM'] ?? $_ENV['EMAIL_USER'] ?? 'heltonmachado2017@gmail.com',
  'from_name' => 'Assistech',
  'destino' => $_ENV['EMAIL_USER'] ?? 'heltonmachado2017@gmail.com', // todo pedido de senha vai para seu e-mail
];