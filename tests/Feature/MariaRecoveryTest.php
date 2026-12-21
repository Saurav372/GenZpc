<?php

namespace Tests\Feature;

use App\Challenges;
use App\DispatchOutbox;
use App\OutboxStore;
use App\SettingVersionStore;
use App\StaffAccounts;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MariaRecoveryTest extends TestCase
{
    use DatabaseMigrations;

    private function child(string $code): Process
    {
        $boot = <<<'PHP'
 require 'vendor/autoload.php';
 $app=require 'bootstrap/app.php';
 $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
 if(DB::connection()->getDatabaseName()!=='genz_c1_test'){exit(89);}
 PHP;

        return new Process([PHP_BINARY, '-r', $boot.$code], base_path(), ['APP_ENV' => 'testing', 'DB_QUEUE_RETRY_AFTER' => '2', 'QUEUE_CONNECTION' => 'database', 'CACHE_STORE' => 'array']);
    }

    public function test_only_one_concurrent_proof_and_setting_revision_succeed(): void
    {
        if (DB::getDriverName() !== 'mariadb') {
            $this->markTestSkipped('MariaDB concurrency test');
        }
        $this->seed();
        $owner = app(StaffAccounts::class)->create('admin@example.test', 'Test', Str::random(20));
        app(SettingVersionStore::class)->append($owner->id, 'global', 'idle_minutes', 0, 30, now());
        $id = (string) Str::uuid();
        $code = (string) random_int(100000, 999999);
        DB::table('verification_challenges')->insert(['id' => $id, 'purpose' => 'reset', 'context_digest' => Challenges::digest('reset', 'example', 'case'), 'proof_digest' => Challenges::digest($id, $code), 'expires_at' => now()->addMinutes(5)]);
        $work = <<<'PHP'
 try{
 app(App\Challenges::class)->consume(getenv('TEST_ID'),getenv('TEST_PROOF'),'reset','example','case');
 echo 'accepted ';
 }catch(Symfony\Component\HttpKernel\Exception\HttpException $e){echo 'rejected ';}
 try{
 app(App\SettingVersionStore::class)->append((int)getenv('TEST_ACTOR'),'global','idle_minutes',1,25,now());
 echo 'appended';
 }catch(LogicException $e){echo 'conflict';}
 PHP;
        $workers = [$this->child($work), $this->child($work)];
        DB::beginTransaction();
        DB::table('verification_challenges')->lockForUpdate()->first();
        try {
            foreach ($workers as $worker) {
                $worker->start(null, ['TEST_ID' => $id, 'TEST_PROOF' => $code, 'TEST_ACTOR' => (string) $owner->id]);
            }usleep(500000);
        } finally {
            DB::commit();
        }
        $outcomes = [];
        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            array_push($outcomes, ...explode(' ', trim($worker->getOutput())));
        }
        sort($outcomes);
        $this->assertSame(['accepted', 'appended', 'conflict', 'rejected'], $outcomes);
        $this->assertDatabaseCount('setting_versions', 2);
        $this->assertSame(2, DB::table('audit_events')->where('action', 'setting.versioned')->count());
    }

    public function test_concurrent_claim_and_interrupted_database_worker(): void
    {
        if (DB::getDriverName() !== 'mariadb' || DB::connection()->getDatabaseName() !== 'genz_c1_test') {
            $this->markTestSkipped('Requires an isolated genz_c1_test MariaDB database.');
        }
        $this->assertStringContainsString('MariaDB', DB::selectOne('select version() as v')->v);
        DB::transaction(fn () => app(OutboxStore::class)->enqueue('race', 'probe', 'one', [], now()));
        $claim = 'echo app(App\OutboxStore::class)->claim(now(),15)?"won":"lost";';
        DB::beginTransaction();
        DB::table('outbox_events')->lockForUpdate()->first();
        $workers = [$this->child($claim), $this->child($claim)];
        try {
            foreach ($workers as $worker) {
                $worker->start();
            }usleep(500000);
        } finally {
            DB::commit();
        }
        $results = [];
        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            $results[] = trim($worker->getOutput());
        }
        sort($results);
        $this->assertSame(['lost', 'won'], $results);
        DB::table('outbox_events')->update(['lease_until' => now()->subSecond()]);
        config(['queue.default' => 'database']);
        config(['foundation.execution_mode' => 'worker']);
        app(DispatchOutbox::class)->run();
        $this->assertDatabaseCount('jobs', 1);
        $command = <<<'PHP'
 config(['foundation.consumers'=>['probe'=>['class'=>App\EventConsumer::class]]]);
 $app->instance(App\EventConsumer::class,new class implements App\EventConsumer {
 public function deliver(string $eventKey,string $subject,array $references):void{
 if(getenv('INTERRUPT')==='yes'){exit(77);}
 DB::table('cache')->insert(['key'=>$eventKey,'value'=>'delivered','expiration'=>time()+60]);
 }
 });
 exit(Artisan::call('queue:work',['connection'=>'database','--once'=>true,'--tries'=>3,'--sleep'=>0]));
 PHP;
        $first = $this->child($command);
        $this->assertSame(77, $first->run(null, ['INTERRUPT' => 'yes']), $first->getErrorOutput().$first->getOutput());
        $this->assertDatabaseHas('jobs', ['attempts' => 1]);
        $this->assertDatabaseCount('cache', 0);
        sleep(3);
        $second = $this->child($command);
        $this->assertSame(0, $second->run(), $second->getErrorOutput().$second->getOutput());
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('outbox_events', ['state' => 'sent']);
        $this->assertDatabaseHas('cache', ['key' => 'race', 'value' => 'delivered']);
    }
}
