<?php

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
[, $courtId, $customerId, $date, $start] = $argv;
$request = Request::create('/bookings', 'POST', [
    'court_id' => $courtId,
    'date' => $date,
    'start_time' => $start,
    'duration' => 2,
], server: ['HTTP_ACCEPT' => 'application/json']);
$app->instance('request', $request);
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

if (! $app->environment('testing') || DB::scalar('SELECT current_database()') !== 'icon_futsal_test') {
    throw new RuntimeException('Booking clients require the isolated test database.');
}

DB::selectOne("SELECT set_config('application_name', ?, false)", ["booking-race-$courtId"]);
auth()->setUser(User::findOrFail($customerId));
$response = $kernel->handle($request);
$kernel->terminate($request, $response);
echo $response->getStatusCode();
