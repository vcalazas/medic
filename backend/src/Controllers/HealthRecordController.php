<?php

class HealthRecordController
{
    public static function index(): void
    {
        $user = Auth::requireRole('patient');
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM health_records WHERE patient_id = ? ORDER BY record_date DESC, id DESC'
        );
        $stmt->execute([$user['id']]);
        Response::json($stmt->fetchAll());
    }

    public static function create(): void
    {
        $user = Auth::requireRole('patient');
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $title = trim($body['title'] ?? '');
        $category = trim($body['category'] ?? 'geral');
        $content = trim($body['content'] ?? '');
        $date = $body['record_date'] ?? date('Y-m-d');
        if ($title === '') {
            Response::error('Informe um título para o registro');
        }
        $stmt = Database::pdo()->prepare(
            'INSERT INTO health_records (patient_id, title, category, content, record_date)
             VALUES (?, ?, ?, ?, ?) RETURNING *'
        );
        $stmt->execute([$user['id'], $title, $category, $content, $date]);
        Response::json($stmt->fetch(), 201);
    }

    public static function delete(array $params): void
    {
        $user = Auth::requireRole('patient');
        Database::pdo()->prepare('DELETE FROM health_records WHERE id = ? AND patient_id = ?')
            ->execute([(int) $params['id'], $user['id']]);
        Response::json(['ok' => true]);
    }
}
