<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::loadEnv();
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '5432';
            $name = getenv('DB_NAME') ?: 'agenda_saude';
            $user = getenv('DB_USER') ?: 'agenda';
            $pass = getenv('DB_PASSWORD') ?: 'agenda';
            $p = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $name);
            try {
                self::$pdo = new PDO(
                    $p,
                    $user,
                    $pass
                );
            } catch (PDOException $e) {
                echo $p;
                echo $e->getMessage();
                Response::error(
                    'Não foi possível conectar ao PostgreSQL. Confira o .env e se o banco está no ar. ' . $e->getMessage(),
                    503
                );
            }

            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::migrate();
        }
        return self::$pdo;
    }

    public static function insertId(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql . ' RETURNING id');
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function loadEnv(): void
    {
        $path = dirname(__DIR__) . '/.env';
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\"'");
            if (getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }

    private static function migrate(): void
    {
        $sql = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        foreach (preg_split('/;\s*/', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                self::$pdo->exec($statement);
            }
        }

        $count = (int) self::$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count === 0) {
            self::seed();
        }
    }

    private static function seed(): void
    {
        $hash = password_hash('senha123', PASSWORD_DEFAULT);
        $pdo = self::$pdo;

        $insertUser = $pdo->prepare(
            'INSERT INTO users (email, password_hash, name, phone, role) VALUES (?, ?, ?, ?, ?) RETURNING id'
        );
        $insertProvider = $pdo->prepare(
            'INSERT INTO providers (user_id, kind, specialty, bio, city, hourly_rate, duration_minutes, accent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING id'
        );
        $insertAvail = $pdo->prepare(
            'INSERT INTO availability (provider_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)'
        );
        $insertSettings = $pdo->prepare(
            'INSERT INTO reminder_settings (user_id, email_enabled, sms_enabled, push_enabled, hours_before)
             VALUES (?, 1, 1, 1, 24)'
        );

        $insertUser->execute(['1@mail.com', $hash, 'Ana Paciente', '11988880001', 'patient']);
        $patientId = (int) $insertUser->fetchColumn();
        $insertSettings->execute([$patientId]);

        $pdo->prepare(
            'INSERT INTO health_records (patient_id, title, category, content, record_date)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $patientId,
            'Check-up anual',
            'exame',
            'Pressão 12/8, exames de sangue dentro da normalidade. Próxima revisão em 12 meses.',
            '2026-03-12',
        ]);

        $providers = [
            [
                'email' => '1@mail.com',
                'name' => 'Dra. Marina Costa',
                'phone' => '11988880010',
                'kind' => 'health',
                'specialty' => 'Clínica geral',
                'bio' => 'Atendimento humanizado com foco em prevenção e acompanhamento contínuo.',
                'city' => 'São Paulo',
                'rate' => 28000,
                'duration' => 30,
                'accent' => '#0f766e',
            ],
            [
                'email' => '2@mail.com',
                'name' => 'Dr. Rafael Nunes',
                'phone' => '11988880011',
                'kind' => 'health',
                'specialty' => 'Psicologia',
                'bio' => 'Terapia cognitivo-comportamental para adultos e adolescentes.',
                'city' => 'São Paulo',
                'rate' => 22000,
                'duration' => 50,
                'accent' => '#1d4ed8',
            ],
            [
                'email' => '3@mail.com',
                'name' => 'Nut. Camila Reis',
                'phone' => '11988880012',
                'kind' => 'health',
                'specialty' => 'Nutrição',
                'bio' => 'Planos alimentares para desempenho, emagrecimento e saúde metabólica.',
                'city' => 'Campinas',
                'rate' => 18000,
                'duration' => 45,
                'accent' => '#047857',
            ],
            [
                'email' => '4@mail.com',
                'name' => 'Helena Prado',
                'phone' => '11988880020',
                'kind' => 'business',
                'specialty' => 'Consultoria financeira',
                'bio' => 'Estruturação de caixa, precificação e planejamento para clínicas e consultórios.',
                'city' => 'São Paulo',
                'rate' => 45000,
                'duration' => 60,
                'accent' => '#7c3aed',
            ],
            [
                'email' => '4@mail.com',
                'name' => 'Lucas Ferreira',
                'phone' => '11988880021',
                'kind' => 'business',
                'specialty' => 'Coach de negócios',
                'bio' => 'Mentoria para profissionais autônomos que querem crescer a agenda com previsibilidade.',
                'city' => 'Curitiba',
                'rate' => 32000,
                'duration' => 45,
                'accent' => '#b45309',
            ],
        ];

        foreach ($providers as $p) {
            $insertUser->execute([$p['email'], $hash, $p['name'], $p['phone'], 'provider']);
            $userId = (int) $insertUser->fetchColumn();
            $insertSettings->execute([$userId]);
            $insertProvider->execute([
                $userId, $p['kind'], $p['specialty'], $p['bio'], $p['city'],
                $p['rate'], $p['duration'], $p['accent'],
            ]);
            $providerId = (int) $insertProvider->fetchColumn();
            foreach ([1, 2, 3, 4, 5] as $weekday) {
                $insertAvail->execute([$providerId, $weekday, '09:00', '12:00']);
                $insertAvail->execute([$providerId, $weekday, '14:00', '18:00']);
            }
        }
    }
}
