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

declare(strict_types=1);

namespace Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions;

use Modules\ModuleExampleDataTable\Models\BlockedCallers;

/**
 * Shared lookup of one record by the {id} path segment.
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions
 */
final class RecordFinder
{
    public static function byId(mixed $id): ?BlockedCallers
    {
        if (!ctype_digit((string)$id)) {
            return null;
        }
        return BlockedCallers::findFirst([
            'conditions' => '[id] = :id:',
            'bind'       => ['id' => (int)$id],
        ]);
    }
}
