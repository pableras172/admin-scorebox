<?php

declare(strict_types=1);

namespace App\Services\Firestore;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class FirestoreUserGateway
{
    private const COLLECTION_NAME = 'users';

    private const MAX_LIST_LIMIT = 100;

    private const CACHE_TTL_COUNTS = 1800; // 30 minutes

    private const CACHE_TTL_LIST = 1800; // 30 minutes

    private const CACHE_TTL_DOC = 900; // 15 minutes

    private static array $requestCache = [];

    public function __construct(
        private readonly FirestoreClientFactory $factory,
    ) {}

    public static function flushRequestCache(): void
    {
        self::$requestCache = [];
    }

    private function getCached(string $cacheKey, bool $fresh): ?FirestoreResult
    {
        if ($fresh) {
            unset(self::$requestCache[$cacheKey]);

            return null;
        }

        if (array_key_exists($cacheKey, self::$requestCache)) {
            return self::$requestCache[$cacheKey];
        }

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['success'])) {
                $result = FirestoreResult::fromArray($cached);
                self::$requestCache[$cacheKey] = $result;

                return $result;
            }
            if ($cached instanceof FirestoreResult && $cached->isSuccess()) {
                self::$requestCache[$cacheKey] = $cached;

                return $cached;
            }
        }

        return null;
    }

    private function putCached(string $cacheKey, FirestoreResult $result, int $seconds): void
    {
        self::$requestCache[$cacheKey] = $result;

        if ($result->isSuccess()) {
            Cache::put($cacheKey, $result->toArray(), now()->addSeconds($seconds));
        }
    }

    public function getById(string $uid, bool $fresh = false): FirestoreResult
    {
        $cacheKey = 'firestore:users:doc:'.$uid;

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            $client = $this->factory->make();

            $snapshot = $client
                ->collection(self::COLLECTION_NAME)
                ->document($uid)
                ->snapshot();

            if ($snapshot === null || ! method_exists($snapshot, 'data')) {
                return FirestoreResult::failure('NOT_FOUND', 'The requested Firestore user was not found.', [
                    'uid' => $uid,
                ]);
            }

            $data = $snapshot->data();
            if ((! array_key_exists('uid', $data) || ! is_string($data['uid']) || trim($data['uid']) === '') && method_exists($snapshot, 'id')) {
                $data['uid'] = $snapshot->id();
            }

            $normalized = FirestoreUserValidator::validate($data);

            $result = FirestoreResult::success(
                ScoreBoxUser::fromArray($normalized)->toArray(),
                ['uid' => $uid, 'collection' => self::COLLECTION_NAME],
            );

            $this->putCached($cacheKey, $result, self::CACHE_TTL_DOC);

            return $result;
        } catch (InvalidArgumentException $exception) {
            Log::warning('Firestore user validation failed.', [
                'uid' => $uid,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('INVALID_DOCUMENT', $exception->getMessage(), [
                'uid' => $uid,
            ]);
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore user lookup failed.', [
                'uid' => $uid,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to read the Firestore user at this time.', [
                'uid' => $uid,
            ]);
        }
    }

    /**
     * Count all users in the collection.
     * Uses native Firestore aggregation count query (cost: 1 read per 1,000 index entries)
     * and caches successful results for 30 minutes.
     */
    public function countAll(bool $fresh = false): FirestoreResult
    {
        $cacheKey = 'firestore:users:count_all';

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            $client = $this->factory->make();
            $collection = $client->collection(self::COLLECTION_NAME);

            if (method_exists($collection, 'count')) {
                $total = (int) $collection->count();
            } else {
                $total = 0;
                foreach ($collection->documents() as $document) {
                    if ($document !== null) {
                        $total++;
                    }
                }
            }

            $result = FirestoreResult::success($total, [
                'collection' => self::COLLECTION_NAME,
                'count' => $total,
            ]);

            $this->putCached($cacheKey, $result, self::CACHE_TTL_COUNTS);

            return $result;
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore user count failed.', [
                'collection' => self::COLLECTION_NAME,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to count Firestore users at this time.', [
                'collection' => self::COLLECTION_NAME,
            ]);
        }
    }

    /**
     * Count users by premium status.
     * Uses native Firestore aggregation count queries and caches successful results for 30 minutes.
     */
    public function countByPremiumStatus(bool $fresh = false): FirestoreResult
    {
        $cacheKey = 'firestore:users:count_by_premium';

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            $client = $this->factory->make();
            $collection = $client->collection(self::COLLECTION_NAME);

            $premiumQuery = $collection->where('isPremium', '==', true);
            $freeQuery = $collection->where('isPremium', '==', false);

            if (method_exists($premiumQuery, 'count')) {
                $premiumCount = (int) $premiumQuery->count();
                $freeCount = (int) $freeQuery->count();
            } else {
                $premiumCount = 0;
                foreach ($premiumQuery->documents() as $document) {
                    if ($document !== null) {
                        $premiumCount++;
                    }
                }

                $freeCount = 0;
                foreach ($freeQuery->documents() as $document) {
                    if ($document !== null) {
                        $freeCount++;
                    }
                }
            }

            $result = FirestoreResult::success([
                'premium' => $premiumCount,
                'free' => $freeCount,
            ], [
                'collection' => self::COLLECTION_NAME,
                'premium_count' => $premiumCount,
                'free_count' => $freeCount,
            ]);

            $this->putCached($cacheKey, $result, self::CACHE_TTL_COUNTS);

            return $result;
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore premium/free user count failed.', [
                'collection' => self::COLLECTION_NAME,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to count Firestore users by premium status.', [
                'collection' => self::COLLECTION_NAME,
            ]);
        }
    }

    /**
     * Count users by platform (android vs ios).
     * Uses native Firestore aggregation count queries and caches successful results for 30 minutes.
     */
    public function countByPlatform(bool $fresh = false): FirestoreResult
    {
        $cacheKey = 'firestore:users:count_by_platform';

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            $client = $this->factory->make();
            $collection = $client->collection(self::COLLECTION_NAME);

            $androidQuery = $collection->where('platform', '==', 'android');
            $iosQuery = $collection->where('platform', '==', 'ios');

            if (method_exists($androidQuery, 'count')) {
                $androidCount = (int) $androidQuery->count();
                $iosCount = (int) $iosQuery->count();
            } else {
                $androidCount = 0;
                foreach ($androidQuery->documents() as $document) {
                    if ($document !== null) {
                        $androidCount++;
                    }
                }

                $iosCount = 0;
                foreach ($iosQuery->documents() as $document) {
                    if ($document !== null) {
                        $iosCount++;
                    }
                }
            }

            $result = FirestoreResult::success([
                'android' => $androidCount,
                'ios' => $iosCount,
            ], [
                'collection' => self::COLLECTION_NAME,
                'android_count' => $androidCount,
                'ios_count' => $iosCount,
            ]);

            $this->putCached($cacheKey, $result, self::CACHE_TTL_COUNTS);

            return $result;
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore platform user count failed.', [
                'collection' => self::COLLECTION_NAME,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to count Firestore users by platform.', [
                'collection' => self::COLLECTION_NAME,
            ]);
        }
    }

    /**
     * Count users by cloud backup provider (google_drive, icloud_drive, none/other).
     */
    public function countByCloudProvider(bool $fresh = false): FirestoreResult
    {
        $cacheKey = 'firestore:users:count_by_cloud_provider';

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            $allResult = $this->all($fresh);
            if (! $allResult->isSuccess()) {
                return $allResult;
            }

            $users = (array) ($allResult->data() ?? []);
            $drive = 0;
            $icloud = 0;
            $none = 0;

            foreach ($users as $user) {
                $provider = strtolower((string) ($user['cloudProvider'] ?? ''));
                if (str_contains($provider, 'drive') || str_contains($provider, 'google')) {
                    $drive++;
                } elseif (str_contains($provider, 'icloud')) {
                    $icloud++;
                } else {
                    $none++;
                }
            }

            $result = FirestoreResult::success([
                'google_drive' => $drive,
                'icloud_drive' => $icloud,
                'none' => $none,
                'total' => count($users),
            ], [
                'collection' => self::COLLECTION_NAME,
            ]);

            $this->putCached($cacheKey, $result, self::CACHE_TTL_COUNTS);

            return $result;
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore cloud provider count failed: '.$exception->getMessage());

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to count Firestore users by cloud provider.');
        }
    }

    /**
     * Calculate aggregate statistics for Professor Sebastian AI usage and credit balances.
     */
    public function getAiStats(bool $fresh = false): FirestoreResult
    {
        $cacheKey = 'firestore:users:ai_stats';

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            $allResult = $this->all([], $fresh);
            if (! $allResult->isSuccess()) {
                return $allResult;
            }

            $users = (array) ($allResult->data() ?? []);
            $totalPurchasedBalance = 0;
            $usersWithBalance = 0;
            $totalFreeScansUsed = 0;
            $totalProScansMonth = 0;
            $activeAiUsers = 0;

            foreach ($users as $user) {
                $balance = (int) ($user['purchasedAiScansBalance'] ?? 0);
                $free = (int) ($user['freeAiScansUsed'] ?? 0);
                $pro = (int) ($user['proAiScansMonth'] ?? 0);
                $totalUsed = $free + $pro;

                $totalPurchasedBalance += $balance;
                if ($balance > 0) {
                    $usersWithBalance++;
                }

                $totalFreeScansUsed += $free;
                $totalProScansMonth += $pro;

                if ($balance > 0 || $totalUsed > 0) {
                    $activeAiUsers++;
                }
            }

            $result = FirestoreResult::success([
                'total_purchased_balance' => $totalPurchasedBalance,
                'users_with_balance' => $usersWithBalance,
                'total_free_scans_used' => $totalFreeScansUsed,
                'total_pro_scans_month' => $totalProScansMonth,
                'total_scans_used' => $totalFreeScansUsed + $totalProScansMonth,
                'active_ai_users' => $activeAiUsers,
                'total_users' => count($users),
            ], [
                'collection' => self::COLLECTION_NAME,
            ]);

            $this->putCached($cacheKey, $result, self::CACHE_TTL_COUNTS);

            return $result;
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore AI stats calculation failed: '.$exception->getMessage());

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to calculate Firestore AI stats.');
        }
    }

    public function all(array $filters = [], bool $fresh = false): FirestoreResult
    {
        return $this->list($filters, null, 0, $fresh);
    }

    public function list(array $filters = [], ?int $limit = 25, int $offset = 0, bool $fresh = false): FirestoreResult
    {
        if ($limit !== null && $limit < 1) {
            return FirestoreResult::failure('INVALID_LIMIT', 'The Firestore query limit must be at least 1.', [
                'limit' => $limit,
            ]);
        }

        $cacheKey = $limit === null
            ? 'firestore:users:all:'.md5(json_encode($filters))
            : 'firestore:users:list:'.md5(json_encode($filters).':'.$limit.':'.$offset);

        if (($cached = $this->getCached($cacheKey, $fresh)) !== null) {
            return $cached;
        }

        try {
            Log::info('Firestore user list request started.', [
                'collection' => self::COLLECTION_NAME,
                'filters' => $filters,
                'limit' => $limit,
                'offset' => $offset,
            ]);

            $client = $this->factory->make();
            $query = $client->collection(self::COLLECTION_NAME);

            foreach ($filters as $field => $value) {
                $query = $query->where((string) $field, '==', $value);
            }

            // Only apply Firestore orderBy when no filters are present to avoid requiring composite indexes
            if (empty($filters) && method_exists($query, 'orderBy')) {
                $query = $query->orderBy('createdAt', 'DESC');
            }

            if ($offset > 0 && method_exists($query, 'offset')) {
                $query = $query->offset($offset);
            }

            if ($limit !== null && method_exists($query, 'limit')) {
                $query = $query->limit($limit);
            }

            $documents = $query->documents();
            $users = [];

            foreach ($documents as $index => $document) {
                $payload = is_array($document) ? $document : $document->data();

                if (! is_array($document) && (! array_key_exists('uid', $payload) || ! is_string($payload['uid']) || trim($payload['uid']) === '') && method_exists($document, 'id')) {
                    $payload['uid'] = $document->id();
                }

                Log::info('Firestore user document received.', [
                    'index' => $index,
                    'document_keys' => array_keys($payload),
                    'document_preview' => $this->maskSensitiveFields($payload),
                ]);

                $normalized = FirestoreUserValidator::validate($payload);
                $users[] = ScoreBoxUser::fromArray($normalized)->toArray();
            }

            Log::info('Firestore user list request completed.', [
                'collection' => self::COLLECTION_NAME,
                'requested_limit' => $limit,
                'returned_count' => count($users),
                'sample' => array_slice($users, 0, 2),
            ]);

            $result = FirestoreResult::success($users, [
                'limit' => $limit,
                'offset' => $offset,
                'count' => count($users),
                'collection' => self::COLLECTION_NAME,
            ]);

            $this->putCached($cacheKey, $result, self::CACHE_TTL_LIST);

            return $result;
        } catch (InvalidArgumentException $exception) {
            Log::warning('Firestore user list validation failed.', [
                'filters' => $filters,
                'limit' => $limit,
                'offset' => $offset,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('INVALID_DOCUMENT', $exception->getMessage(), [
                'filters' => $filters,
                'limit' => $limit,
                'offset' => $offset,
            ]);
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore user list lookup failed.', [
                'filters' => $filters,
                'limit' => $limit,
                'offset' => $offset,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to list Firestore users at this time: '.$exception->getMessage(), [
                'filters' => $filters,
                'limit' => $limit,
                'offset' => $offset,
            ]);
        }
    }

    public function clearCache(): void
    {
        self::$requestCache = [];
        Cache::forget('firestore:users:count_all');
        Cache::forget('firestore:users:count_by_premium');
        Cache::forget('firestore:users:count_by_platform');
        Cache::forget('firestore:users:count_by_cloud_provider');
        Cache::forget('firestore:users:ai_stats');
        Cache::forget('firestore:users:filter_countries');
        Cache::forget('firestore:users:filter_study_types');
        Cache::forget('firestore:users:all:'.md5(json_encode([])));
        Cache::forget('firestore:users:all:'.md5(json_encode(['isPremium' => true])));
        Cache::forget('firestore:users:all:'.md5(json_encode(['isPremium' => false])));
    }

    private function maskSensitiveFields(array $payload): array
    {
        $masked = $payload;

        foreach (['email', 'photoUrl', 'displayName', 'uid'] as $field) {
            if (array_key_exists($field, $masked) && is_string($masked[$field])) {
                $masked[$field] = str_starts_with($masked[$field], 'http')
                    ? '[url]'
                    : (str_contains($masked[$field], '@') ? '[email]' : '[redacted]');
            }
        }

        return $masked;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function update(string $uid, array $changes): FirestoreResult
    {
        if ($uid === '' || trim($uid) === '') {
            return FirestoreResult::failure('INVALID_DOCUMENT', 'The Firestore user uid cannot be empty.', [
                'uid' => $uid,
            ]);
        }

        if ($changes === []) {
            return FirestoreResult::failure('INVALID_DOCUMENT', 'No Firestore user fields were provided for update.', [
                'uid' => $uid,
            ]);
        }

        try {
            $allowedKeys = ['email', 'displayName', 'photoUrl', 'active', 'profile'];
            $invalidKeys = array_diff(array_keys($changes), $allowedKeys);

            if ($invalidKeys !== []) {
                throw new InvalidArgumentException(sprintf(
                    'The update payload contains unsupported fields: %s.',
                    implode(', ', $invalidKeys)
                ));
            }

            $payload = ['uid' => $uid] + $changes;
            $normalized = FirestoreUserValidator::validate($payload);
            $sanitized = [];

            foreach (['email', 'displayName', 'photoUrl', 'active', 'profile'] as $field) {
                if (array_key_exists($field, $normalized)) {
                    $sanitized[$field] = $normalized[$field];
                }
            }

            $client = $this->factory->make();
            $client
                ->collection(self::COLLECTION_NAME)
                ->document($uid)
                ->set($sanitized);

            return FirestoreResult::success($sanitized, [
                'uid' => $uid,
                'collection' => self::COLLECTION_NAME,
                'operation' => 'update',
            ]);
        } catch (InvalidArgumentException $exception) {
            Log::warning('Firestore user update validation failed.', [
                'uid' => $uid,
                'changes' => $changes,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('INVALID_DOCUMENT', $exception->getMessage(), [
                'uid' => $uid,
                'changes' => $changes,
            ]);
        } catch (RuntimeException|\Throwable $exception) {
            Log::error('Firestore user update failed.', [
                'uid' => $uid,
                'changes' => $changes,
                'error' => $exception->getMessage(),
            ]);

            return FirestoreResult::failure('FIRESTORE_ERROR', 'Unable to update the Firestore user at this time.', [
                'uid' => $uid,
                'changes' => $changes,
            ]);
        }
    }
}
