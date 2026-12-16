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

namespace Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers;

use MikoPBX\PBXCoreREST\Lib\PBXApiResult;
use Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions\{
    DeleteRecordAction,
    GetDefaultAction,
    GetListAction,
    GetRecordAction,
    SaveRecordAction
};
use Phalcon\Di\Injectable;

/**
 * Routes a REST action name to its Action class.
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers
 */
class Processor extends Injectable
{
    /**
     * @param array<string, mixed> $request ['action' => ..., 'data' => [...]]
     */
    public static function callBack(array $request): PBXApiResult
    {
        $action = $request['action'] ?? '';
        $data   = $request['data'] ?? [];

        switch ($action) {
            case 'getList':
                $res = GetListAction::main($data);
                break;
            case 'getRecord':
                $res = GetRecordAction::main($data);
                break;
            case 'create':
            case 'update':
            case 'patch':
                // One save action for all three verbs: one security pipeline to audit.
                $res = SaveRecordAction::main($data);
                break;
            case 'delete':
                $res = DeleteRecordAction::main($data);
                break;
            case 'getDefault':
                $res = GetDefaultAction::main($data);
                break;
            default:
                $res = new PBXApiResult();
                $res->processor = __METHOD__;
                $res->messages['error'][] = "Unknown action - $action in " . __CLASS__;
                $res->httpCode = 400;
        }

        $res->function = $action;
        return $res;
    }
}
