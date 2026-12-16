<?php
/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2026 Alexey Portnov and Nikolay Beketov
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * Seeds demo rows so the grid has more than one page.
 *
 * Usage, on the PBX (SSH or `docker exec`):
 *   php -f /storage/usbdisk1/mikopbx/custom_modules/ModuleExampleDataTable/bin/seed-demo-data.php [count]
 *   php -f .../seed-demo-data.php --purge      # delete ALL rows of the table
 *
 * Default count is 32: with the page size of 10 that is 4 pages.
 * Seeded numbers start with +7999000 so they are easy to find and to search
 * for. Re-running skips numbers that already exist.
 */

declare(strict_types=1);

require_once 'Globals.php';

use Modules\ModuleExampleDataTable\Models\BlockedCallers;

$arg = $argv[1] ?? '32';

if ($arg === '--purge') {
    $deleted = 0;
    foreach (BlockedCallers::find() as $record) {
        $deleted += $record->delete() ? 1 : 0;
    }
    echo "Deleted {$deleted} rows" . PHP_EOL;
    exit(0);
}

if (!ctype_digit($arg) || (int)$arg < 1 || (int)$arg > 1000) {
    fwrite(STDERR, "Usage: php -f seed-demo-data.php [count 1..1000 | --purge]" . PHP_EOL);
    exit(1);
}

$count    = (int)$arg;
$reasons  = ['Robocall', 'Spam survey', 'Debt collector', 'Wrong number, repeated', 'Prank calls'];
$created  = 0;
$baseTime = time();

for ($i = 1; $i <= $count; $i++) {
    $number = sprintf('+7999000%04d', $i);
    $exists = BlockedCallers::findFirst([
        'conditions' => '[number] = :number:',
        'bind'       => ['number' => $number],
    ]);
    if ($exists !== null) {
        continue;
    }
    $record = new BlockedCallers();
    $record->number  = $number;
    $record->comment = $reasons[$i % count($reasons)] . " #{$i}";
    // One hour apart, so sorting by "Added" gives a visible, stable order.
    $record->created_at = date('Y-m-d H:i:s', $baseTime - ($count - $i) * 3600);
    if (!$record->save()) {
        fwrite(STDERR, "Failed to save {$number}: " . implode(', ', $record->getMessages()) . PHP_EOL);
        exit(1);
    }
    $created++;
}

echo "Created {$created} rows, total " . BlockedCallers::count() . PHP_EOL;
