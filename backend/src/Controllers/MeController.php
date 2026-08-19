<?php

class MeController
{
    public static function show(): void
    {
        $user = Auth::requireUser();
        Response::json(AuthController::enrich($user));
    }

    public static function update(): void
    {
        $user = Auth::requireUser();
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($body['name'] ?? $user['name']);
        $phone = trim($body['phone'] ?? $user['phone']);
        Database::pdo()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')
            ->execute([$name, $phone, $user['id']]);

        if ($user['role'] === 'provider') {
            $provider = Auth::providerForUser((int) $user['id']);
            if ($provider) {
                Database::pdo()->prepare(
                    'UPDATE providers SET specialty = ?, bio = ?, city = ?, hourly_rate = ?, duration_minutes = ?
                     WHERE id = ?'
                )->execute([
                    trim($body['specialty'] ?? $provider['specialty']),
                    trim($body['bio'] ?? $provider['bio']),
                    trim($body['city'] ?? $provider['city']),
                    (int) ($body['hourly_rate'] ?? $provider['hourly_rate']),
                    (int) ($body['duration_minutes'] ?? $provider['duration_minutes']),
                    $provider['id'],
                ]);
            }
        }

        $fresh = Database::pdo()->prepare('SELECT id, email, name, phone, role FROM users WHERE id = ?');
        $fresh->execute([$user['id']]);
        Response::json(AuthController::enrich($fresh->fetch()));
    }
}
