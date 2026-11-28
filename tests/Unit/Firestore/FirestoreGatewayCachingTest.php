<?php

declare(strict_types=1);

namespace Tests\Unit\Firestore;

use App\Services\Firestore\FirestoreClientFactory;
use App\Services\Firestore\FirestoreUserGateway;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class FirestoreGatewayCachingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FirestoreUserGateway::flushRequestCache();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        FirestoreUserGateway::flushRequestCache();
        Mockery::close();
        parent::tearDown();
    }

    private function createFakeClient(array $documents): object
    {
        $query = new class($documents) {
            public function __construct(private readonly array $docs) {}
            public function where(string $f, string $op, mixed $v): self { return $this; }
            public function orderBy(string $f, string $d = 'ASC'): self { return $this; }
            public function documents(): array { return $this->docs; }
        };

        $collection = new class($query) {
            public function __construct(private readonly object $query) {}
            public function where(string $f, string $op, mixed $v): object { return $this->query; }
            public function orderBy(string $f, string $d = 'ASC'): object { return $this->query; }
            public function documents(): array { return $this->query->documents(); }
        };

        return new class($collection) {
            public function __construct(private readonly object $collection) {}
            public function collection(string $name): object { return $this->collection; }
        };
    }

    public function test_it_memoizes_and_caches_users_without_duplicate_firestore_calls(): void
    {
        $doc1 = new class {
            public function id(): string { return 'u1'; }
            public function data(): array {
                return ['uid' => 'u1', 'email' => 'u1@test.com', 'displayName' => 'User 1'];
            }
        };

        $fakeClient = $this->createFakeClient([$doc1]);

        $factory = Mockery::mock(FirestoreClientFactory::class);
        // factory->make() MUST be called exactly ONCE even though all() is called 3 times!
        $factory->shouldReceive('make')->once()->andReturn($fakeClient);

        $gateway = new FirestoreUserGateway($factory);

        // Call 1: Fetches from Firestore and saves to memory & cache
        $res1 = $gateway->all();
        $this->assertTrue($res1->isSuccess());
        $this->assertCount(1, $res1->data());
        $this->assertSame('u1', $res1->data()[0]['uid']);

        // Call 2: Returns from request-level memory cache (zero Firestore calls)
        $res2 = $gateway->all();
        $this->assertTrue($res2->isSuccess());
        $this->assertSame($res1->data(), $res2->data());

        // Clear request memory to simulate a subsequent HTTP request
        FirestoreUserGateway::flushRequestCache();

        // Call 3: Returns from Laravel Cache (zero Firestore calls)
        $res3 = $gateway->all();
        $this->assertTrue($res3->isSuccess());
        $this->assertSame($res1->data(), $res3->data());
    }

    public function test_clear_cache_forces_fresh_fetch_on_demand(): void
    {
        $doc1 = new class {
            public function id(): string { return 'u1'; }
            public function data(): array {
                return ['uid' => 'u1', 'email' => 'u1@test.com'];
            }
        };

        $fakeClient = $this->createFakeClient([$doc1]);

        $factory = Mockery::mock(FirestoreClientFactory::class);
        // factory->make() called twice because clearCache() invalidated it
        $factory->shouldReceive('make')->twice()->andReturn($fakeClient);

        $gateway = new FirestoreUserGateway($factory);

        $res1 = $gateway->all();
        $this->assertTrue($res1->isSuccess());

        $gateway->clearCache();

        $res2 = $gateway->all();
        $this->assertTrue($res2->isSuccess());
    }
}
