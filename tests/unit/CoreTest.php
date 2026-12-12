<?php
declare(strict_types=1);

use CloudVault\Security;
use CloudVault\Validator;
use CloudVault\Environment;

require_once dirname(__DIR__) . '/bootstrap.php';

assertTrue(Validator::username('aksh_120'), 'Valid username accepted');
assertTrue(!Validator::username('a'), 'Short username rejected');
assertTrue(!Validator::username('bad/user'), 'Slash username rejected');

assertTrue(Validator::email('admin@example.com'), 'Valid email accepted');
assertTrue(!Validator::email('not-an-email'), 'Invalid email rejected');

assertTrue(Validator::folderName('My Documents') === null, 'Valid folder name accepted');
assertTrue(Validator::folderName('../secret') !== null, 'Traversal folder name rejected');

$hash = Security::hashPassword('SuperSecret123!');
assertTrue(Security::verifyPassword('SuperSecret123!', $hash), 'Password hash verifies');
assertTrue(!Security::verifyPassword('WrongPass', $hash), 'Wrong password fails');

assertEquals('file.txt', Security::sanitizeFilename('../../file.txt'), 'Sanitize strips path traversal');
assertEquals('500.00 MiB', Environment::formatBytes(524288000), 'Format bytes 500 MiB');

echo "CoreTest passed.\n";
