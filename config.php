<?php


return [
    'amocrm' => [
        'client_id'     => 'ff2b250c-8bcf-4241-8b9f-c4d899317b17',
        'client_secret' => 'HcoQSoDXPAv01KSl0vy27zDqLVL1jJV0716akVpxUtFcaO175plTXEY9wjvS0OLJ',
        'redirect_uri'  => 'https://803c5aa38b00.ngrok-free.app/token.php',
        'subdomain'     => 'wsgbkmz',      // без .amocrm.ru
        'user_agent'    => 'MyIntegration/1.0',
        'timeout'       => 30,
        'max_retries'   => 3,
        'retry_delay'   => 1,
        'log_requests'  => false,            // true => пишет все в amocrm_request_log
    ],
    'database' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'AmoCrm_db',
        'username' => 'root',
        'password' => 'password',
        'charset'  => 'utf8mb4',
        'options'  => [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ],
    ],
    'security' => [
        'encrypt_tokens' => false,           // AES-256-CBC, если нужно
        'encryption_key' => '32-bytes-secret-key..............',
    ],
];
