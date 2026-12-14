<?php
declare(strict_types=1);

function isolatedTestDatabase(): PDO
{
    $settings = [];
    foreach (['HOST', 'PORT', 'NAME', 'USER', 'PASSWORD'] as $key) {
        $value = getenv('DNB_TEST_DB_' . $key);
        if ($value === false || $value === '') {
            throw new RuntimeException('Refusing database tests: configure all DNB_TEST_DB_* settings for an isolated PostgreSQL service.');
        }
        $settings[$key] = $value;
    }
    if (getenv('DNB_TEST_ISOLATED') !== '1'
        || !preg_match('/\Adnb_test_[a-z0-9_]+\z/', $settings['NAME'])
        || !preg_match('/\Adnb_test_[a-z0-9_]+\z/', $settings['USER'])
        || !preg_match('/\A[a-zA-Z0-9._-]+\z/', $settings['HOST'])
        || !ctype_digit($settings['PORT'])
        || (int) $settings['PORT'] < 1 || (int) $settings['PORT'] > 65535) {
        throw new RuntimeException('Refusing database tests: explicit isolation and dedicated test database/user are required.');
    }
    $db = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s', $settings['HOST'], $settings['PORT'], $settings['NAME']),
        $settings['USER'],
        $settings['PASSWORD'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 5]
    );
    $db->exec('BEGIN READ ONLY');
    $identity = $db->query('SELECT current_database() AS database, current_user AS username')->fetch();
    if ($identity['database'] !== $settings['NAME'] || $identity['username'] !== $settings['USER']) {
        $db->rollBack();
        throw new RuntimeException('Refusing database tests: connection identity does not match the isolated configuration.');
    }
    return $db;
}
