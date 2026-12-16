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

use MikoPBX\PBXCoreREST\Lib\Common\AbstractSaveRecordAction;
use MikoPBX\PBXCoreREST\Lib\PBXApiResult;
use Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\DataStructure;
use Modules\ModuleExampleDataTable\Models\BlockedCallers;

/**
 * SaveRecordAction - POST (create), PUT (replace), PATCH (partial update).
 *
 * The canonical 7-phase save pattern, the same as in ModuleExampleRestAPIv3
 * and the core ApiKeys / DialplanApplications actions:
 *   1. SANITIZE          never trust raw input
 *   2. VALIDATE REQUIRED fail fast on missing / malformed mandatory fields
 *   3. DETERMINE OP      CREATE (no id) vs UPDATE/PATCH (existing id)
 *   4. APPLY DEFAULTS    CREATE ONLY - on PATCH they would clobber data
 *   5. SCHEMA VALIDATE   whole dataset after defaults + business rules
 *   6. SAVE              in a transaction, only the fields that were sent
 *   7. RESPONSE          201 on create, 200 on update
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers\Actions
 */
class SaveRecordAction extends AbstractSaveRecordAction
{
    /**
     * @param array<string, mixed> $data Request body + 'id' from the path + 'httpMethod'
     */
    public static function main(array $data): PBXApiResult
    {
        $res = self::createApiResult(__METHOD__);
        $httpMethod = $data['httpMethod'] ?? 'POST';

        // ============ PHASE 1: SANITIZATION ============
        // Rules come from DataStructure (Single Source of Truth). `comment` is
        // free text, so it also gets the dangerous-content check.
        try {
            $clean = self::sanitizeInputData($data, DataStructure::getSanitizationRules(), ['comment']);
        } catch (\Exception $e) {
            $res->messages['error'][] = $e->getMessage();
            $res->httpCode = 422;
            return $res;
        }

        // ============ PHASE 2: REQUIRED VALIDATION ============
        // `number` is required for POST and PUT; PATCH may omit it.
        $numberSent = array_key_exists('number', $data);
        if ($httpMethod !== 'PATCH' && !$numberSent) {
            $res->messages['error'][] = 'Field number is required';
            $res->httpCode = 422;
            return $res;
        }
        // TRAP: the core sanitizer does NOT reject a value that fails the
        // `pattern` regex - it strips every non-digit instead, so
        // "+7 (495) 123" would be silently saved as "7495123". Check the RAW
        // value against the same pattern and reject it with 422.
        if ($numberSent && !preg_match('/' . DataStructure::NUMBER_PATTERN . '/', (string)$data['number'])) {
            $res->messages['error'][] = 'Field number must be an optional "+" followed by 3-20 digits';
            $res->httpCode = 422;
            return $res;
        }

        // ============ PHASE 3: DETERMINE OPERATION ============
        $recordId = $data['id'] ?? null;
        $isNewRecord = empty($recordId);
        if ($isNewRecord) {
            $record = new BlockedCallers();
        } else {
            $record = RecordFinder::byId($recordId);
            if ($record === null) {
                // PUT/PATCH on a missing id -> 404. POST with an id -> create.
                $error = self::validateRecordExistence($httpMethod, 'Blocked caller');
                if ($error !== null) {
                    $res->messages['error'][] = $error['message'];
                    $res->httpCode = $error['code'];
                    return $res;
                }
                $record = new BlockedCallers();
                $isNewRecord = true;
            }
        }

        // ============ PHASE 4: APPLY DEFAULTS (CREATE ONLY) ============
        if ($isNewRecord) {
            $clean = DataStructure::applyDefaults($clean);
        }

        // ============ PHASE 5: SCHEMA + BUSINESS VALIDATION ============
        $schemaErrors = DataStructure::validateInputData($clean);
        if (!empty($schemaErrors)) {
            $res->messages['error'] = $schemaErrors;
            $res->httpCode = 422;
            return $res;
        }
        // A number can be blocked only once.
        if (array_key_exists('number', $clean)) {
            $duplicate = BlockedCallers::findFirst([
                'conditions' => '[number] = :number: AND [id] <> :id:',
                'bind'       => ['number' => $clean['number'], 'id' => (int)($record->id ?? 0)],
            ]);
            if ($duplicate !== null) {
                $res->messages['error'][] = "Number {$clean['number']} is already blocked";
                $res->httpCode = 409;
                return $res;
            }
        }

        // ============ PHASE 6: SAVE ============
        // Only fields present in the request are written, so PATCH never
        // blanks out a column it did not mention.
        try {
            $saved = self::executeInTransaction(function () use ($record, $clean, $isNewRecord) {
                if ($isNewRecord) {
                    $record->created_at = date('Y-m-d H:i:s');
                }
                foreach (['number', 'comment'] as $field) {
                    if (array_key_exists($field, $clean)) {
                        $record->$field = (string)$clean[$field];
                    }
                }
                if (!$record->save()) {
                    throw new \Exception(implode(', ', $record->getMessages()));
                }
                return $record;
            });
        } catch (\Exception $e) {
            return self::handleError($e, $res);
        }

        // ============ PHASE 7: RESPONSE ============
        $res->data     = DataStructure::fromRow($saved->toArray());
        $res->success  = true;
        $res->httpCode = $isNewRecord ? 201 : 200;
        return $res;
    }
}
