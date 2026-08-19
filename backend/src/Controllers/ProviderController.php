<?php

class ProviderController
{
    public static function index(): void
    {
        $kind = $_GET['kind'] ?? '';
        $q = trim($_GET['q'] ?? '');
        $sql = 'SELECT p.*, u.name, u.email FROM providers p JOIN users u ON u.id = p.user_id WHERE 1=1';
        $params = [];
        if (in_array($kind, ['health', 'business'], true)) {
            $sql .= ' AND p.kind = ?';
            $params[] = $kind;
        }
        if ($q !== '') {
            $sql .= ' AND (u.name LIKE ? OR p.specialty LIKE ? OR p.city LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY u.name';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        Response::json($stmt->fetchAll());
    }

    public static function show(array $params): void
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.*, u.name, u.email, u.phone FROM providers p JOIN users u ON u.id = p.user_id WHERE p.id = ?'
        );
        $stmt->execute([(int) $params['id']]);
        $provider = $stmt->fetch();
        if (!$provider) {
            Response::error('Profissional não encontrado', 404);
        }
        $avail = Database::pdo()->prepare('SELECT weekday, start_time, end_time FROM availability WHERE provider_id = ? ORDER BY weekday, start_time');
        $avail->execute([$provider['id']]);
        $provider['availability'] = $avail->fetchAll();
        Response::json($provider);
    }

    public static function slots(array $params): void
    {
        $date = $_GET['date'] ?? '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            Response::error('Informe a data no formato YYYY-MM-DD');
        }
        $provider = Database::pdo()->prepare('SELECT * FROM providers WHERE id = ?');
        $provider->execute([(int) $params['id']]);
        $p = $provider->fetch();
        if (!$p) {
            Response::error('Profissional não encontrado', 404);
        }

        $weekday = (int) date('w', strtotime($date . ' 12:00:00'));
        $avail = Database::pdo()->prepare('SELECT start_time, end_time FROM availability WHERE provider_id = ? AND weekday = ?');
        $avail->execute([$p['id'], $weekday]);
        $blocks = $avail->fetchAll();

        $busy = Database::pdo()->prepare(
            "SELECT starts_at, ends_at FROM appointments
             WHERE provider_id = ? AND status IN ('pending','confirmed') AND starts_at::date = ?::date"
        );
        $busy->execute([$p['id'], $date]);
        $taken = $busy->fetchAll();

        $duration = (int) $p['duration_minutes'];
        $slots = [];
        foreach ($blocks as $block) {
            $start = strtotime($date . ' ' . $block['start_time']);
            $end = strtotime($date . ' ' . $block['end_time']);
            for ($t = $start; $t + $duration * 60 <= $end; $t += $duration * 60) {
                $iso = date('Y-m-d\TH:i:s', $t);
                $isoEnd = date('Y-m-d\TH:i:s', $t + $duration * 60);
                $free = true;
                foreach ($taken as $apt) {
                    if (strtotime($iso) < strtotime($apt['ends_at']) && strtotime($isoEnd) > strtotime($apt['starts_at'])) {
                        $free = false;
                        break;
                    }
                }
                if ($free && $t > time()) {
                    $slots[] = ['starts_at' => $iso, 'ends_at' => $isoEnd];
                }
            }
        }
        Response::json($slots);
    }

    public static function availabilityGet(): void
    {
        $user = Auth::requireRole('provider');
        $provider = Auth::providerForUser((int) $user['id']);
        $stmt = Database::pdo()->prepare('SELECT id, weekday, start_time, end_time FROM availability WHERE provider_id = ? ORDER BY weekday, start_time');
        $stmt->execute([$provider['id']]);
        Response::json($stmt->fetchAll());
    }

    public static function availabilitySave(): void
    {
        $user = Auth::requireRole('provider');
        $provider = Auth::providerForUser((int) $user['id']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $items = $body['items'] ?? [];
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM availability WHERE provider_id = ?')->execute([$provider['id']]);
        $ins = $pdo->prepare('INSERT INTO availability (provider_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)');
        foreach ($items as $item) {
            $ins->execute([
                $provider['id'],
                (int) $item['weekday'],
                $item['start_time'],
                $item['end_time'],
            ]);
        }
        $pdo->commit();
        self::availabilityGet();
    }
}
