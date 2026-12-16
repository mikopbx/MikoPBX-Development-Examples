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

use MikoPBX\PBXCoreREST\Lib\PBXApiResult;
use Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\DataStructure;

/**
 * GET /blocked-callers:getDefault - an empty record built from the schema
 * defaults, for "add new" forms.
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions
 */
class GetDefaultAction
{
    /**
     * @param array<string, mixed> $data unused
     */
    public static function main(array $data): PBXApiResult
    {
        $result = new PBXApiResult();
        $result->processor = __METHOD__;
        $result->data      = DataStructure::applyDefaults(['number' => '']);
        $result->success   = true;
        return $result;
    }
}
