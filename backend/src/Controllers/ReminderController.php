<?php

class ReminderController
{
    public static function settingsGet(): void
    {
        $user = Auth::requireUser();
        $stmt = Database::pdo()->prepare('SELECT * FROM reminder_settings WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch() ?: [
            'user_id' => $user['id'],
            'email_enabled' => 1,
            'sms_enabled' => 0,
            'push_enabled' => 1,
            'hours_before' => 24,
        ];
        Response::json($row);
    }

    public static function settingsSave(): void
    {
        $user = Auth::requireUser();
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        Database::pdo()->prepare(
            'INSERT INTO reminder_settings (user_id, email_enabled, sms_enabled, push_enabled, hours_before)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (user_id) DO UPDATE SET
               email_enabled = EXCLUDED.email_enabled,
               sms_enabled = EXCLUDED.sms_enabled,
               push_enabled = EXCLUDED.push_enabled,
               hours_before = EXCLUDED.hours_before'
        )->execute([
            $user['id'],
            !empty($body['email_enabled']) ? 1 : 0,
            !empty($body['sms_enabled']) ? 1 : 0,
            !empty($body['push_enabled']) ? 1 : 0,
            max(1, (int) ($body['hours_before'] ?? 24)),
        ]);
        self::settingsGet();
    }

    public static function inbox(): void
    {
        $user = Auth::requireUser();
        $stmt = Database::pdo()->prepare(
            'SELECT r.*, a.starts_at FROM reminders r
             JOIN appointments a ON a.id = r.appointment_id
             WHERE r.user_id = ?
             ORDER BY r.scheduled_for DESC
             LIMIT 50'
        );
        $stmt->execute([$user['id']]);
        Response::json($stmt->fetchAll());
    }

    public static function scheduleForAppointment(int $appointmentId, int $userId, string $startsAt): void
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM reminder_settings WHERE user_id = ?');
        $stmt->execute([$userId]);
        $settings = $stmt->fetch() ?: [
            'email_enabled' => 1, 'sms_enabled' => 0, 'push_enabled' => 1, 'hours_before' => 24,
        ];
        $when = date('Y-m-d H:i:s', strtotime($startsAt) - ((int) $settings['hours_before']) * 3600);
        $channels = [];
        if (!empty($settings['email_enabled'])) {
            $channels[] = 'email';
        }
        if (!empty($settings['sms_enabled'])) {
            $channels[] = 'sms';
        }
        if (!empty($settings['push_enabled'])) {
            $channels[] = 'push';
        }
        $ins = Database::pdo()->prepare(
            'INSERT INTO reminders (appointment_id, user_id, channel, scheduled_for, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($channels as $channel) {
            $ins->execute([$appointmentId, $userId, $channel, $when, 'queued']);
        }
    }

    public static function dispatch(): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->query(
            "SELECT r.*, u.email, u.phone, u.name, a.starts_at
             FROM reminders r
             JOIN users u ON u.id = r.user_id
             JOIN appointments a ON a.id = r.appointment_id
             WHERE r.status = 'queued' AND r.scheduled_for <= NOW()
               AND a.status IN ('pending','confirmed')"
        );
        $sent = [];
        $update = $pdo->prepare("UPDATE reminders SET status = 'sent', sent_at = NOW(), payload = ? WHERE id = ?");
        foreach ($stmt->fetchAll() as $row) {
            $message = sprintf(
                'Olá %s, lembrete da sua consulta em %s via %s.',
                $row['name'],
                date('d/m/Y H:i', strtotime($row['starts_at'])),
                $row['channel']
            );
            $update->execute([$message, $row['id']]);
            $sent[] = ['id' => $row['id'], 'channel' => $row['channel'], 'to' => $row['email'], 'message' => $message];
        }
        Response::json(['sent' => $sent, 'count' => count($sent)]);
    }
}
