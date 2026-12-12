<?php
declare(strict_types=1);

use CloudVault\JsonStore;

require_once dirname(__DIR__) . '/bootstrap.php';

// 1. Atomic write and read
JsonStore::write('test_store', ['version' => 1, 'items' => ['a', 'b']]);
$read = JsonStore::read('test_store');
assertEquals(['version' => 1, 'items' => ['a', 'b']], $read, 'JsonStore read matches written data');

// 2. Update under lock
$updated = JsonStore::update('test_store', static function (array $data): array {
    $data['items'][] = 'c';
    return $data;
});
assertEquals(['a', 'b', 'c'], $updated['items'], 'JsonStore update appends item');

// 3. Corruption recovery from .bak
JsonStore::write('test_store', ['version' => 2, 'items' => ['x']]);
$path = JsonStore::filePath('test_store');
file_put_contents($path, '{corrupt json!!!');
$recovered = JsonStore::read('test_store');
assertEquals(1, $recovered['version'], 'JsonStore recovers from .bak when main file is corrupt');

// 4. Multi-lock canonical ordering
$result = JsonStore::withLocks(['rate-limits/ip1', 'users', 'metadata/u1'], static function (): string {
    return 'ok';
});
assertEquals('ok', $result, 'JsonStore withLocks executes callback');

// 5. Invalid key rejection
$threw = false;
try {
    JsonStore::sanitizeKey('../etc/passwd');
} catch (InvalidArgumentException) {
    $threw = true;
}
assertTrue($threw, 'JsonStore rejects traversal keys');

echo "JsonStoreTest passed.\n";
