<?php

// Run on a dedicated, migrated and seeded MySQL-compatible test database.
use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
    || ! str_ends_with(DB::connection()->getDatabaseName(), '_race_test')
    || config('mail.default') !== 'array') {
    throw new RuntimeException('Requires APP_ENV=testing, MAIL_MAILER=array and a dedicated *_race_test MySQL database.');
}
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});
$venue = Venue::where('slug', 'gosport-arena-cau-giay')->firstOrFail();
$court = $venue->courts()->orderBy('id')->firstOrFail();
$date = today()->addDays((int) (getenv('RACE_DAYS_AHEAD') ?: 2))->toDateString();
if (isset($argv[1])) {
    [, $channel, $barrier] = $argv;
    $desk = $channel === 'desk';
    Auth::login(User::where('email', $desk ? 'manager@gosport.vn' : 'customer@gosport.vn')->firstOrFail());
    $data = ['venue_id' => $venue->id, 'booking_date' => $date];
    $slot = ['court_id' => $court->id, 'start_time' => '10:00', 'end_time' => '11:00'];
    $data += $desk ? $slot + ['customer_name' => 'Test', 'customer_phone' => '0900000000']
        : ['slots' => [$slot], 'payment_method' => 'cash', 'payment_mode' => 'full'];
    $request = Request::create(route($desk ? 'staff.bookings.walk-in' : 'booking.submit'), 'POST', $data);
    touch($barrier.'.'.$channel);
    $deadline = microtime(true) + 15;
    while (! file_exists($barrier.'.go') && microtime(true) < $deadline) {
        usleep(1000);
    }
    if (! file_exists($barrier.'.go')) {
        throw new RuntimeException('Barrier timeout');
    }
    $response = $app->make(HttpKernel::class)->handle($request);
    if ($response->isRedirect() && session()->has('success')) {
        echo 'accepted';
        exit;
    }
    if ($response->isRedirect() && str_contains((string) session('error'), 'không khả dụng')) {
        echo 'conflict';
        exit;
    }
    throw new RuntimeException('Unexpected booking response '.$response->getStatusCode().' '.session('error'));
}
$barrier = tempnam(sys_get_temp_dir(), 'gsrace');
$orders = fn () => Booking::whereDate('booking_date', $date)->whereHas('items', fn ($q) => $q->where('court_id', $court->id)->where('start_time', '10:00:00'));
if ($orders()->exists()) {
    throw new RuntimeException('Use a freshly seeded race database.');
}
try {
    $workers = [];
    foreach (['online', 'desk'] as $channel) {
        $worker = new Process([PHP_BINARY, __FILE__, $channel, $barrier]);
        $worker->start();
        $workers[] = $worker;
    }
    $deadline = microtime(true) + 15;
    while ((! file_exists($barrier.'.online') || ! file_exists($barrier.'.desk')) && microtime(true) < $deadline) {
        usleep(1000);
    }
    if (! file_exists($barrier.'.online') || ! file_exists($barrier.'.desk')) {
        throw new RuntimeException('Both HTTP workers must reach the barrier before starting.');
    }
    touch($barrier.'.go');
    $results = [];
    foreach ($workers as $worker) {
        if ($worker->wait() !== 0) {
            throw new RuntimeException($worker->getErrorOutput().$worker->getOutput());
        }
        $results[] = trim($worker->getOutput());
    }
    sort($results);
    if ($results !== ['accepted', 'conflict'] || $orders()->count() !== 1) {
        throw new RuntimeException(json_encode($results));
    }
    echo DB::selectOne('select version() as v')->v." online/desk: one accepted, one conflict, one persisted booking\n";
} finally {
    foreach ([$barrier, $barrier.'.online', $barrier.'.desk', $barrier.'.go'] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}
