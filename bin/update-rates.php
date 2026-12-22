<?php
// Cron:  */30 * * * * php /path/to/eb-store/bin/update-rates.php
require __DIR__ . '/../app/bootstrap.php';
$r = App\Services\Currency::refresh();
echo ($r['ok'] ? "OK ({$r['source']}, {$r['updated']} rows)" : 'FAILED: ' . implode(' | ', $r['errors'])) . PHP_EOL;
exit($r['ok'] ? 0 : 1);
