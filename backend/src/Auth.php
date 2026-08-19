<?php

class Auth
{
    private const SECRET = 'agenda-saude-dev-secret-change-me';

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function token(array $user): string
    {
        $payload = json_encode([
            'id' => (int) $user['id'],
            'exp' => time() + 60 * 60 * 24 * 7,
        ]);
        $body = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $body, self::SECRET);
        return $body . '.' . $sig;
    }

    public static function userFromHeader(): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/Bearer\s+(.+)/', $header, $m)) {
            return null;
        }
        $parts = explode('.', $m[1]);
        if (count($parts) !== 2) {
            return null;
        }
        [$body, $sig] = $parts;
        $expected = hash_hmac('sha256', $body, self::SECRET);
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $json = base64_decode(strtr($body, '-_', '+/'));
        $data = json_decode($json, true);
        if (!$data || ($data['exp'] ?? 0) < time()) {
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT id, email, name, phone, role FROM users WHERE id = ?');
        $stmt->execute([(int) $data['id']]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function requireUser(): array
    {
        $user = self::userFromHeader();
        if (!$user) {
            Response::error('Não autenticado', 401);
        }
        return $user;
    }

    public static function requireRole(string $role): array
    {
        $user = self::requireUser();
        if ($user['role'] !== $role) {
            Response::error('Acesso negado', 403);
        }
        return $user;
    }

    public static function providerForUser(int $userId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM providers WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
