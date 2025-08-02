<?php

class AmoCrmTokenStorageDb {
    protected $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function saveTokens(string $domain, array $tokens) {
        $sql = "INSERT INTO amocrm_tokens (domain, access_token, refresh_token, token_type, expires_in)
                VALUES (:domain, :access_token, :refresh_token, :token_type, :expires_in)
                ON DUPLICATE KEY UPDATE 
                access_token = VALUES(access_token),
                refresh_token = VALUES(refresh_token),
                token_type = VALUES(token_type),
                expires_in = VALUES(expires_in),
                updated_at = CURRENT_TIMESTAMP";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':domain' => $domain,
            ':access_token' => $tokens['access_token'],
            ':refresh_token' => $tokens['refresh_token'],
            ':token_type' => $tokens['token_type'],
            ':expires_in' => $tokens['expires_in'],
        ]);
    }

    public function loadTokens(string $domain): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM amocrm_tokens WHERE domain = :domain");
        $stmt->execute([':domain' => $domain]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
}