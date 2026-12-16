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

use MikoPBX\PBXCoreREST\Lib\Common\AbstractDataStructure;
use MikoPBX\PBXCoreREST\Lib\Common\OpenApiSchemaProvider;

/**
 * Single Source of Truth for the BlockedCallers fields.
 *
 * The same definitions feed three consumers:
 * - OpenAPI schemas (getListItemSchema / getDetailSchema);
 * - sanitization rules (AbstractDataStructure::getSanitizationRules());
 * - defaults and schema validation in SaveRecordAction (applyDefaults /
 *   validateInputData).
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers
 */
class DataStructure extends AbstractDataStructure implements OpenApiSchemaProvider
{
    /**
     * Allowed number format: optional "+", then 3-20 digits.
     * Shared with SaveRecordAction, which checks the RAW input against it.
     */
    public const string NUMBER_PATTERN = '^\+?[0-9]{3,20}$';

    public static function getListItemSchema(): array
    {
        $definitions = self::getParameterDefinitions();
        return [
            'type'       => 'object',
            'properties' => array_merge($definitions['request'], $definitions['response']),
        ];
    }

    public static function getDetailSchema(): array
    {
        return self::getListItemSchema();
    }

    /**
     * Converts a model row to the API representation used by every action,
     * so list and detail responses always have the same shape.
     *
     * @param array<string, mixed> $row BlockedCallers::toArray() output
     * @return array<string, mixed>
     */
    public static function fromRow(array $row): array
    {
        return [
            'id'         => (int)$row['id'],
            'number'     => (string)$row['number'],
            'comment'    => (string)($row['comment'] ?? ''),
            'created_at' => (string)($row['created_at'] ?? ''),
        ];
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function getParameterDefinitions(): array
    {
        return [
            // Writable fields: POST / PUT / PATCH body.
            'request' => [
                'number' => [
                    'type'        => 'string',
                    'description' => 'rest_param_blocked_callers_number',
                    'pattern'     => self::NUMBER_PATTERN,
                    'maxLength'   => 21,
                    'required'    => true,
                    'example'     => '+74951234567',
                ],
                'comment' => [
                    'type'        => 'string',
                    'description' => 'rest_param_blocked_callers_comment',
                    'maxLength'   => 255,
                    'default'     => '',
                    'example'     => 'Robocall, reported by reception',
                ],
            ],
            // Read-only fields: only in responses.
            'response' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'rest_schema_blocked_callers_id',
                    'readOnly'    => true,
                    'example'     => 42,
                ],
                'created_at' => [
                    'type'        => 'string',
                    'description' => 'rest_schema_blocked_callers_created_at',
                    'readOnly'    => true,
                    'example'     => '2026-12-16 10:30:00',
                ],
            ],
        ];
    }
}
