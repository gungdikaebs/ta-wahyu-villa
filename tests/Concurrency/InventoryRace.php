<?php

// Standalone MySQL probe. The caller provisions a disposable database and an isolated socket.
use App\Models\Reservation;
use App\Models\RoomBlock;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function verifyRace(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$socket = getenv('DB_SOCKET');
verifyRace($app->environment('testing') && config('database.default') === 'mysql'
    && config('database.connections.mysql.database') === 'villa_concurrency_test'
    && ! config('database.connections.mysql.url') && $socket && is_string($socket)
    && is_file(dirname($socket).'/mysql.pid') && realpath(dirname($socket)) === dirname($socket)
    && str_starts_with($socket, '/private/tmp/villa-overlap.')
    && DB::selectOne('select @@socket as sock')->sock === $socket
    && config('session.driver') === 'array', 'Use an isolated MySQL instance and array sessions.');

$dir = dirname($socket);
if (isset($argv[1])) {
    [$role, $userId, $method, $url, $form, $run] = array_slice($argv, 1);
    $id = DB::selectOne('select connection_id() as id')->id;
    $request = Request::create($url, $method, json_decode($form, true, 512, JSON_THROW_ON_ERROR), [], [], ['HTTP_ACCEPT' => 'application/json']);
    $app->instance('request', $request);
    auth()->guard('web')->setUser(User::findOrFail($userId));
    file_put_contents("$dir/$run-$role", $id);
    if ($role === 'A') {
        DB::listen(function (QueryExecuted $query) use ($run, $dir): void {
            if (str_contains($query->sql, 'villa_units') && str_contains(strtolower($query->sql), 'for update') && ! file_exists("$dir/$run-locked")) {
                touch("$dir/$run-locked");
                $deadline = microtime(true) + 12;
                while (! file_exists("$dir/$run-release")) {
                    verifyRace(microtime(true) < $deadline, 'No release signal');
                    usleep(10000);
                }
            }
        });
    }
    $kernel = $app->make(HttpKernel::class);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    $errors = $request->session()->get('errors');
    $bag = $errors instanceof ViewErrorBag ? $errors->getBag('maintenance')->keys() : array_keys((array) $errors);
    echo json_encode(['code' => $response->getStatusCode(), 'errors' => $bag ?: array_keys(json_decode($response->getContent(), true)['errors'] ?? []), 'db' => $id]);

    exit;
}

function waitForVillaLock(Closure $ready, Process $worker): void
{
    $deadline = microtime(true) + 9;
    while (! $ready()) {
        verifyRace($worker->isRunning() && microtime(true) < $deadline, 'Lock barrier failed: '.$worker->getOutput().$worker->getErrorOutput());
        usleep(10000);
    }
}

$adminA = User::factory()->admin()->create();
$adminB = User::factory()->admin()->create();
$owner = User::factory()->owner()->create();
$start = today(config('app.villa_timezone'))->addDays(14);
$from = $start->toDateString();
$to = $start->copy()->addDays(2)->toDateString();
$cases = [
    ['block', 'block', 'room_id'],
    ['block', 'create', 'unit_ids'],
    ['create', 'block', 'room_id'],
    ['block', 'edit', 'unit_ids'],
    ['edit', 'block', 'room_id'],
    ['edit', 'edit', 'version'],
    ['edit', 'cancel', 'version'],
    ['cancel', 'edit', 'version'],
    ['edit', 'move', 'unit_ids'],
    ['block', 'adjacent', null],
];
foreach ($cases as [$first,$second,$error]) {
    $run = bin2hex(random_bytes(6));
    [$room,$old,$other] = VillaUnit::factory()->count(3)->create()->all();
    $makeStay = fn ($unit) => Reservation::factory()->hasAttached($unit, [], 'units')->create(['guest_name' => 'Original', 'check_in' => $from, 'check_out' => $to, 'created_by' => $adminA->id]);
    $one = $makeStay($old);
    $two = $makeStay($other);
    $before = $owner->notifications()->count();
    $payload = ['unit_ids' => [$room->id], 'check_in' => $from, 'check_out' => $to];
    $offline = '/admin/reservasi-offline';
    $job = fn ($op, $role) => match ($op) {
        'block' => ['POST', '/admin/blok-kamar', ['room_id' => $room->id, 'starts_on' => $from, 'ends_on' => $to, 'reason' => 'Repair '.$role]],
        'create' => ['POST', $offline, ['guest_name' => 'Booking '.$role] + $payload],
        'adjacent' => ['POST', $offline, ['guest_name' => 'Adjacent', 'check_in' => $to, 'check_out' => $start->copy()->addDays(4)->toDateString()] + $payload],
        'edit','move' => ['PATCH', $offline.'/'.($op === 'move' ? $two : $one)->id, ['guest_name' => 'Edit '.$role, 'version' => 1] + $payload],
        'cancel' => ['POST', $offline.'/'.$one->id.'/batalkan', ['version' => 1, 'confirm' => 1]],
    };
    $launch = function ($role, $admin, $action) use ($run, $job) {
        [$method,$url,$form] = $job($action, $role);
        $proc = new Process([PHP_BINARY, __FILE__, $role, $admin->id, $method, $url, json_encode($form, JSON_THROW_ON_ERROR), $run], base_path());
        $proc->start();

        return $proc;
    };
    $a = $launch('A', $adminA, $first);
    waitForVillaLock(fn () => file_exists("$dir/$run-locked"), $a);
    $b = $launch('B', $adminB, $second);
    try {
        waitForVillaLock(fn () => file_exists("$dir/$run-B") && filesize("$dir/$run-B") > 0, $b);
        $aId = (int) file_get_contents("$dir/$run-A");
        $bId = (int) file_get_contents("$dir/$run-B");
        verifyRace($aId !== $bId, 'DB connection must be distinct');
        waitForVillaLock(fn () => DB::selectOne('SELECT 1 AS waiting FROM performance_schema.data_lock_waits w JOIN performance_schema.threads r ON r.THREAD_ID=w.REQUESTING_THREAD_ID JOIN performance_schema.threads b ON b.THREAD_ID=w.BLOCKING_THREAD_ID WHERE r.PROCESSLIST_ID=? AND b.PROCESSLIST_ID=? LIMIT 1', [$bId, $aId]) !== null, $b);
    } finally {
        touch("$dir/$run-release");
        $a->wait();
        $b->wait();
    }
    verifyRace($a->isSuccessful() && $b->isSuccessful(), $a->getErrorOutput().$b->getErrorOutput().$b->getOutput());
    $ar = json_decode($a->getOutput(), true);
    $br = json_decode($b->getOutput(), true);
    echo "$first vs $second: A=$aId B=$bId WAIT confirmed ".$a->getOutput().' '.$b->getOutput().PHP_EOL;
    verifyRace(($ar['code'] ?? 0) === 302 && ($br['code'] ?? 0) === (($error === null || $error === 'room_id') ? 302 : 422) && ($br['errors'] ?? null) === ($error ? [$error] : []), 'Unexpected response');
    $stays = Reservation::query()->blocksInventory()->whereHas('units', fn ($q) => $q->where('villa_units.id', $room->id));
    $blocks = RoomBlock::overlapping($from, $to)->where('room_id', $room->id)->count();
    verifyRace($blocks === ($first === 'block' ? 1 : 0) && (clone $stays)->overlapping($from, $to)->count() === (int) in_array($first, ['edit', 'create'], true), 'Conflicting inventory');
    verifyRace($stays->count() === (int) in_array($first, ['edit', 'create'], true) + (int) ($second === 'adjacent'), 'Unexpected room assignments');
    if ($first === 'block') {
        verifyRace(RoomBlock::where('room_id', $room->id)->sole()->created_by === $adminA->id, 'Wrong admin won block');
    }
    $one->refresh();
    verifyRace($one->schedule_version === (in_array($first, ['edit', 'cancel']) ? 2 : 1) && $one->guest_name === ($first === 'edit' ? 'Edit A' : 'Original') && $one->units->modelKeys() === [$first === 'edit' ? $room->id : $old->id] && $one->status->value === ($first === 'cancel' ? 'cancelled' : 'confirmed'), 'Wrong first reservation');
    verifyRace($two->refresh()->schedule_version === 1 && $two->units->modelKeys() === [$other->id], 'Losing reservation was modified');
    verifyRace($owner->notifications()->count() - $before === (int) ($first !== 'block') + (int) ($second === 'adjacent'), 'Duplicate or missing owner notification');
}
echo 'PASS '.count($cases).' concurrent scenarios'.PHP_EOL;
