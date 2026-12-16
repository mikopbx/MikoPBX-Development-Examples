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
use Modules\ModuleExampleDataTable\Models\BlockedCallers;

/**
 * GetListAction - ONE PAGE of blocked callers for the server-side grid.
 *
 * Request (query string, see Controller::getList()):
 *   limit    page size, 1..100 (default 20)       <- DataTables `length`
 *   offset   index of the first row (default 0)   <- DataTables `start`
 *   search   substring of number or comment       <- the search box
 *   order    id | number | comment | created_at   <- clicked column
 *   orderWay ASC | DESC                           <- sort direction
 *
 * Response: PBXApiResult with
 *   data       = the rows of this page only
 *   pagination = {total, limit, offset, hasMore}
 * `pagination.total` is the count AFTER the search filter: DataTables needs it
 * to draw the pager ("Showing 11 to 20 of 32").
 *
 * TRAPS SHOWN HERE:
 * - Never interpolate `order` into SQL as is: whitelist it.
 * - Column names in PHQL conditions go in [brackets]. A column named like a
 *   PHQL keyword or with a keyword prefix (not_, or_, in_, order_ ...) breaks
 *   an unbracketed condition.
 * - Count with the SAME conditions as the page query, but WITHOUT limit/offset.
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions
 */
class GetListAction
{
    /** Columns the grid may sort by. Anything else falls back to the default. */
    private const array SORTABLE = ['id', 'number', 'comment', 'created_at'];

    /**
     * @param array<string, mixed> $data Query parameters
     */
    public static function main(array $data): PBXApiResult
    {
        $result = new PBXApiResult();
        $result->processor = __METHOD__;

        // 1. Pagination, clamped to the limits declared in CommonDataStructure.
        $limit  = max(1, min(100, (int)($data['limit'] ?? 20)));
        $offset = max(0, (int)($data['offset'] ?? 0));

        // 2. Ordering: whitelist the column, normalise the direction.
        $order = in_array($data['order'] ?? '', self::SORTABLE, true) ? $data['order'] : 'id';
        $orderWay = strtoupper((string)($data['orderWay'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        // 3. Search: bound parameter, never string concatenation.
        $parameters = [];
        $search = trim((string)($data['search'] ?? ''));
        if ($search !== '') {
            $parameters['conditions'] = '[number] LIKE :search: OR [comment] LIKE :search:';
            $parameters['bind']       = ['search' => '%' . $search . '%'];
        }

        // 4. Total of the FILTERED set, before limit/offset.
        $total = BlockedCallers::count($parameters);

        // 5. The page itself. The secondary key [id] keeps the order stable
        //    when many rows share the same value of the sorted column; without
        //    it a row may appear on two pages or on none.
        $parameters['order']  = "[{$order}] {$orderWay}, [id] {$orderWay}";
        $parameters['limit']  = $limit;
        $parameters['offset'] = $offset;

        $rows = BlockedCallers::find($parameters)->toArray();

        $result->data = array_map([DataStructure::class, 'fromRow'], $rows);
        $result->pagination = [
            'total'   => $total,
            'limit'   => $limit,
            'offset'  => $offset,
            'hasMore' => ($offset + $limit) < $total,
        ];
        $result->success = true;

        return $result;
    }
}
