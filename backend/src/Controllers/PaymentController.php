<?php

class PaymentController
{
    public static function index(): void
    {
        $user = Auth::requireUser();
        if ($user['role'] === 'provider') {
            $provider = Auth::providerForUser((int) $user['id']);
            $stmt = Database::pdo()->prepare(
                'SELECT pay.*, a.starts_at, u.name AS patient_name
                 FROM payments pay
                 JOIN appointments a ON a.id = pay.appointment_id
                 JOIN users u ON u.id = pay.patient_id
                 WHERE pay.provider_id = ?
                 ORDER BY pay.created_at DESC'
            );
            $stmt->execute([$provider['id']]);
        } else {
            $stmt = Database::pdo()->prepare(
                'SELECT pay.*, a.starts_at, pr.name AS provider_name
                 FROM payments pay
                 JOIN appointments a ON a.id = pay.appointment_id
                 JOIN providers p ON p.id = pay.provider_id
                 JOIN users pr ON pr.id = p.user_id
                 WHERE pay.patient_id = ?
                 ORDER BY pay.created_at DESC'
            );
            $stmt->execute([$user['id']]);
        }
        Response::json($stmt->fetchAll());
    }

    public static function charge(): void
    {
        $user = Auth::requireRole('patient');
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $appointmentId = (int) ($body['appointment_id'] ?? 0);
        $stmt = Database::pdo()->prepare('SELECT * FROM payments WHERE appointment_id = ? AND patient_id = ?');
        $stmt->execute([$appointmentId, $user['id']]);
        $payment = $stmt->fetch();
        if (!$payment) {
            Response::error('Pagamento não encontrado', 404);
        }
        if ($payment['status'] === 'paid') {
            Response::json($payment);
        }
        $card = preg_replace('/\s+/', '', $body['card_number'] ?? '');
        if (strlen($card) < 13) {
            Response::error('Cartão inválido');
        }
        $fail = str_ends_with($card, '0000');
        $status = $fail ? 'failed' : 'paid';
        Database::pdo()->prepare(
            'UPDATE payments SET status = ?, method = ?, paid_at = ? WHERE id = ?'
        )->execute([
            $status,
            $body['method'] ?? 'card',
            $fail ? null : date('Y-m-d H:i:s'),
            $payment['id'],
        ]);
        $fresh = Database::pdo()->prepare('SELECT * FROM payments WHERE id = ?');
        $fresh->execute([$payment['id']]);
        Response::json($fresh->fetch(), $fail ? 402 : 200);
    }
}
