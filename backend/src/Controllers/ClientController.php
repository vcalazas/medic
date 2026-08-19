<?php

class ClientController
{
    public static function index(): void
    {
        $user = Auth::requireRole('provider');
        $provider = Auth::providerForUser((int) $user['id']);
        $stmt = Database::pdo()->prepare(
            'SELECT u.id, u.name, u.email, u.phone,
                    COALESCE(c.notes, "") AS notes,
                    COALESCE(c.tags, "") AS tags,
                    COUNT(a.id) AS visits,
                    MAX(a.starts_at) AS last_visit
             FROM appointments a
             JOIN users u ON u.id = a.patient_id
             LEFT JOIN client_notes c ON c.provider_id = a.provider_id AND c.patient_id = a.patient_id
             WHERE a.provider_id = ?
             GROUP BY u.id
             ORDER BY last_visit DESC'
        );
        $stmt->execute([$provider['id']]);
        Response::json($stmt->fetchAll());
    }

    public static function update(array $params): void
    {
        $user = Auth::requireRole('provider');
        $provider = Auth::providerForUser((int) $user['id']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        Database::pdo()->prepare(
            'INSERT INTO client_notes (provider_id, patient_id, notes, tags)
             VALUES (?, ?, ?, ?)
             ON CONFLICT (provider_id, patient_id) DO UPDATE SET notes = EXCLUDED.notes, tags = EXCLUDED.tags'
        )->execute([
            $provider['id'],
            (int) $params['id'],
            trim($body['notes'] ?? ''),
            trim($body['tags'] ?? ''),
        ]);
        Response::json(['ok' => true]);
    }
}
