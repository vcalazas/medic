<?php

class AuthController
{
    public static function register(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($body['name'] ?? '');
        $email = strtolower(trim($body['email'] ?? ''));
        $password = $body['password'] ?? '';
        $phone = trim($body['phone'] ?? '');
        $role = $body['role'] ?? 'patient';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            Response::error('Informe nome, e-mail válido e senha com pelo menos 6 caracteres');
        }
        if (!in_array($role, ['patient', 'provider'], true)) {
            Response::error('Perfil inválido');
        }

        $pdo = Database::pdo();
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            Response::error('E-mail já cadastrado', 409);
        }

        $pdo->beginTransaction();
        $userId = Database::insertId(
            'INSERT INTO users (email, password_hash, name, phone, role) VALUES (?, ?, ?, ?, ?)',
            [$email, Auth::hashPassword($password), $name, $phone, $role]
        );
        $pdo->prepare(
            'INSERT INTO reminder_settings (user_id, email_enabled, sms_enabled, push_enabled, hours_before)
             VALUES (?, 1, 0, 1, 24)'
        )->execute([$userId]);

        if ($role === 'provider') {
            $kind = ($body['kind'] ?? 'health') === 'business' ? 'business' : 'health';
            $specialty = trim($body['specialty'] ?? 'Atendimento');
            $city = trim($body['city'] ?? '');
            $rate = (int) ($body['hourly_rate'] ?? 15000);
            $duration = (int) ($body['duration_minutes'] ?? 30);
            $providerId = Database::insertId(
                'INSERT INTO providers (user_id, kind, specialty, bio, city, hourly_rate, duration_minutes, accent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, $kind, $specialty, trim($body['bio'] ?? ''), $city, $rate, $duration, '#0f766e']
            );
            $avail = $pdo->prepare('INSERT INTO availability (provider_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)');
            foreach ([1, 2, 3, 4, 5] as $weekday) {
                $avail->execute([$providerId, $weekday, '09:00', '12:00']);
                $avail->execute([$providerId, $weekday, '14:00', '18:00']);
            }
        }
        $pdo->commit();

        $user = ['id' => $userId, 'email' => $email, 'name' => $name, 'phone' => $phone, 'role' => $role];
        Response::json(['token' => Auth::token($user), 'user' => self::enrich($user)], 201);
    }

    public static function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $email = strtolower(trim($body['email'] ?? ''));
        $password = $body['password'] ?? '';
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Credenciais inválidas', 401);
        }
        unset($user['password_hash']);
        Response::json(['token' => Auth::token($user), 'user' => self::enrich($user)]);
    }

    public static function enrich(array $user): array
    {
        if ($user['role'] === 'provider') {
            $user['provider'] = Auth::providerForUser((int) $user['id']);
        }
        return $user;
    }
}
