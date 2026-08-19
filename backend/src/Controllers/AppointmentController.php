<?php

class AppointmentController
{
    public static function index(): void
    {
        $user = Auth::requireUser();
        if ($user['role'] === 'provider') {
            $provider = Auth::providerForUser((int) $user['id']);
            $stmt = Database::pdo()->prepare(
                'SELECT a.*, u.name AS patient_name, u.email AS patient_email, u.phone AS patient_phone,
                        p.specialty, pr.name AS provider_name
                 FROM appointments a
                 JOIN users u ON u.id = a.patient_id
                 JOIN providers p ON p.id = a.provider_id
                 JOIN users pr ON pr.id = p.user_id
                 WHERE a.provider_id = ?
                 ORDER BY a.starts_at DESC'
            );
            $stmt->execute([$provider['id']]);
        } else {
            $stmt = Database::pdo()->prepare(
                'SELECT a.*, p.specialty, p.kind, pr.name AS provider_name, p.hourly_rate, p.accent
                 FROM appointments a
                 JOIN providers p ON p.id = a.provider_id
                 JOIN users pr ON pr.id = p.user_id
                 WHERE a.patient_id = ?
                 ORDER BY a.starts_at DESC'
            );
            $stmt->execute([$user['id']]);
        }
        Response::json($stmt->fetchAll());
    }

    public static function create(): void
    {
        $user = Auth::requireRole('patient');
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $providerId = (int) ($body['provider_id'] ?? 0);
        $startsAt = $body['starts_at'] ?? '';
        $notes = trim($body['notes'] ?? '');

        $p = Database::pdo()->prepare('SELECT * FROM providers WHERE id = ?');
        $p->execute([$providerId]);
        $provider = $p->fetch();
        if (!$provider || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $startsAt)) {
            Response::error('Dados da consulta inválidos');
        }

        $startTs = strtotime($startsAt);
        $endsAt = date('Y-m-d\TH:i:s', $startTs + ((int) $provider['duration_minutes']) * 60);
        $startsAt = date('Y-m-d\TH:i:s', $startTs);

        $overlap = Database::pdo()->prepare(
            "SELECT id FROM appointments
             WHERE provider_id = ? AND status IN ('pending','confirmed')
               AND starts_at < ? AND ends_at > ?"
        );
        $overlap->execute([$providerId, $endsAt, $startsAt]);
        if ($overlap->fetch()) {
            Response::error('Este horário acabou de ser reservado', 409);
        }

        $pdo = Database::pdo();
        $appointmentId = Database::insertId(
            'INSERT INTO appointments (provider_id, patient_id, starts_at, ends_at, status, notes)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$providerId, $user['id'], $startsAt, $endsAt, 'confirmed', $notes]
        );

        $pdo->prepare(
            'INSERT INTO payments (appointment_id, provider_id, patient_id, amount, status)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$appointmentId, $providerId, $user['id'], $provider['hourly_rate'], 'pending']);

        $pdo->prepare(
            'INSERT INTO client_notes (provider_id, patient_id, notes, tags)
             VALUES (?, ?, ?, ?)
             ON CONFLICT (provider_id, patient_id) DO NOTHING'
        )->execute([$providerId, $user['id'], '', 'novo']);

        ReminderController::scheduleForAppointment($appointmentId, (int) $user['id'], $startsAt);

        $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
        $stmt->execute([$appointmentId]);
        Response::json($stmt->fetch(), 201);
    }

    public static function update(array $params): void
    {
        $user = Auth::requireUser();
        $stmt = Database::pdo()->prepare('SELECT * FROM appointments WHERE id = ?');
        $stmt->execute([(int) $params['id']]);
        $apt = $stmt->fetch();
        if (!$apt) {
            Response::error('Consulta não encontrada', 404);
        }

        $provider = $user['role'] === 'provider' ? Auth::providerForUser((int) $user['id']) : null;
        $owns = ((int) $apt['patient_id'] === (int) $user['id'])
            || ($provider && (int) $apt['provider_id'] === (int) $provider['id']);
        if (!$owns) {
            Response::error('Acesso negado', 403);
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $status = $body['status'] ?? $apt['status'];
        if (!in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'], true)) {
            Response::error('Status inválido');
        }
        Database::pdo()->prepare('UPDATE appointments SET status = ?, notes = ? WHERE id = ?')
            ->execute([$status, $body['notes'] ?? $apt['notes'], $apt['id']]);
        if ($status === 'cancelled') {
            Database::pdo()->prepare("UPDATE reminders SET status = 'skipped' WHERE appointment_id = ? AND status = 'queued'")
                ->execute([$apt['id']]);
        }
        $fresh = Database::pdo()->prepare('SELECT * FROM appointments WHERE id = ?');
        $fresh->execute([$apt['id']]);
        Response::json($fresh->fetch());
    }
}
