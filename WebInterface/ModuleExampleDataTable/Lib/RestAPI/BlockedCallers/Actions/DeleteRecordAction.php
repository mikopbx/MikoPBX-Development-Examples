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

/**
 * DELETE /blocked-callers/{id} - the trash button in the grid.
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions
 */
class DeleteRecordAction
{
    /**
     * @param array<string, mixed> $data ['id' => path segment]
     */
    public static function main(array $data): PBXApiResult
    {
        $result = new PBXApiResult();
        $result->processor = __METHOD__;

        $record = RecordFinder::byId($data['id'] ?? '');
        if ($record === null) {
            $result->messages['error'][] = 'Blocked caller not found';
            $result->httpCode = 404;
            return $result;
        }

        // delete() returns false and fills getMessages() on failure.
        if (!$record->delete()) {
            foreach ($record->getMessages() as $message) {
                $result->messages['error'][] = (string)$message;
            }
            $result->httpCode = 500;
            return $result;
        }

        $result->data    = ['id' => (int)$data['id'], 'deleted' => true];
        $result->success = true;
        return $result;
    }
}
