<?php

/**
 * Smoke test: proxy statis model -> QueryBuilder (fitur sejak v1.7.0).
 * Jalankan: php tests/static-proxy.php   (butuh koneksi DB sesuai app/config/database.php)
 * Exit 0 = semua lulus. Test membuat & menghapus tabelnya sendiri.
 */
require dirname(__DIR__) . '/vendor/autoload.php';

use MiniMvc\Cores\Database;
use MiniMvc\Cores\Model;

final class TestRow extends Model {
    protected static string $table = 'qb_proxy_test';
}

$db = Database::getInstance();
$db->exec('DROP TABLE IF EXISTS qb_proxy_test');
$db->exec('CREATE TABLE qb_proxy_test (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    published TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

$failures = 0;
function check(string $name, bool $ok): void {
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    if (!$ok) $failures++;
}

// 1) where + get (proxy statis)
$rows = TestRow::where('published', '=', 1)->get();
check('where()->get() mengembalikan array', is_array($rows) && count($rows) === 0);

// 2) count via proxy
check('count() === 0', TestRow::count() === 0);

// 3) create via helper + baca via proxy chain
$id = TestRow::create(['name' => 'alpha', 'published' => 1]);
TestRow::create(['name' => 'beta', 'published' => 0]);
check('create() menghasilkan id', $id > 0);

$found = TestRow::where('name', '=', 'alpha')->first();
check('where(...)->first() menemukan baris', $found !== null && $found['name'] === 'alpha');

// 4) orderBy + limit
$rows = TestRow::orderBy('name', 'ASC')->limit(1)->get();
check('orderBy()->limit()->get()', count($rows) === 1 && $rows[0]['name'] === 'alpha');

// 5) orWhere chain: published = 0 ATAU name = alpha -> beta, alpha
$rows = TestRow::where('published', '=', 0)->orWhere('name', '=', 'alpha')->orderBy('name', 'ASC')->get();
check('orWhere chain', count($rows) === 2 && $rows[0]['name'] === 'alpha' && $rows[1]['name'] === 'beta');

// 6) whereIn
$rows = TestRow::whereIn('name', ['alpha', 'beta', 'gamma'])->get();
check('whereIn()', count($rows) === 2);
$rows = TestRow::whereIn('name', [])->get();
check('whereIn([]) tidak mengembalikan apa pun', count($rows) === 0);

// 7) count sesuai kondisi
check('count sesuai where', TestRow::where('published', '=', 1)->count() === 1);

// 8) offset paging
$rows = TestRow::orderBy('id', 'ASC')->limit(1)->offset(1)->get();
check('limit()->offset()->get()', count($rows) === 1 && $rows[0]['name'] === 'beta');

// 9) update via proxy query
TestRow::where('name', '=', 'beta')->update(['published' => 1]);
check('update via proxy query', TestRow::where('name', '=', 'beta')->first()['published'] == 1);

// 10) delete via proxy query
TestRow::where('name', '=', 'beta')->delete();
check('delete via proxy query', TestRow::where('name', '=', 'beta')->count() === 0);

// 11) method tak dikenal -> exception
try {
    TestRow::methodNgawur();
    check('method tidak dikenal melempar exception', false);
} catch (\BadMethodCallException $e) {
    check('method tidak dikenal melempar exception', true);
}

$db->exec('DROP TABLE IF EXISTS qb_proxy_test');

echo $failures === 0 ? "\nSEMUA LULUS\n" : "\n$failures TEST GAGAL\n";
exit($failures === 0 ? 0 : 1);
