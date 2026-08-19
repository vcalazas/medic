<?php

require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/Response.php';
require_once dirname(__DIR__) . '/src/Auth.php';
require_once dirname(__DIR__) . '/src/Router.php';
require_once dirname(__DIR__) . '/src/Controllers/AuthController.php';
require_once dirname(__DIR__) . '/src/Controllers/MeController.php';
require_once dirname(__DIR__) . '/src/Controllers/ProviderController.php';
require_once dirname(__DIR__) . '/src/Controllers/AppointmentController.php';
require_once dirname(__DIR__) . '/src/Controllers/HealthRecordController.php';
require_once dirname(__DIR__) . '/src/Controllers/ClientController.php';
require_once dirname(__DIR__) . '/src/Controllers/PaymentController.php';
require_once dirname(__DIR__) . '/src/Controllers/ReminderController.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

Database::pdo();

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = '/index.php';
if (str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base)) ?: '/';
}

$router = new Router();
$router->add('POST', '/api/auth/register', fn () => AuthController::register());
$router->add('POST', '/api/auth/login', fn () => AuthController::login());
$router->add('GET', '/api/me', fn () => MeController::show());
$router->add('PATCH', '/api/me', fn () => MeController::update());
$router->add('GET', '/api/providers', fn () => ProviderController::index());
$router->add('GET', '/api/providers/{id}', fn ($p) => ProviderController::show($p));
$router->add('GET', '/api/providers/{id}/slots', fn ($p) => ProviderController::slots($p));
$router->add('GET', '/api/provider/availability', fn () => ProviderController::availabilityGet());
$router->add('PUT', '/api/provider/availability', fn () => ProviderController::availabilitySave());
$router->add('GET', '/api/appointments', fn () => AppointmentController::index());
$router->add('POST', '/api/appointments', fn () => AppointmentController::create());
$router->add('PATCH', '/api/appointments/{id}', fn ($p) => AppointmentController::update($p));
$router->add('GET', '/api/health-records', fn () => HealthRecordController::index());
$router->add('POST', '/api/health-records', fn () => HealthRecordController::create());
$router->add('DELETE', '/api/health-records/{id}', fn ($p) => HealthRecordController::delete($p));
$router->add('GET', '/api/clients', fn () => ClientController::index());
$router->add('PATCH', '/api/clients/{id}', fn ($p) => ClientController::update($p));
$router->add('GET', '/api/payments', fn () => PaymentController::index());
$router->add('POST', '/api/payments/charge', fn () => PaymentController::charge());
$router->add('GET', '/api/reminders/settings', fn () => ReminderController::settingsGet());
$router->add('PUT', '/api/reminders/settings', fn () => ReminderController::settingsSave());
$router->add('GET', '/api/reminders', fn () => ReminderController::inbox());
$router->add('POST', '/api/reminders/dispatch', fn () => ReminderController::dispatch());

$router->dispatch($_SERVER['REQUEST_METHOD'], $uri);
