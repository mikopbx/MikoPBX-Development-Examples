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

use MikoPBX\PBXCoreREST\Controllers\BaseRestController;
use MikoPBX\PBXCoreREST\Lib\Common\CommonDataStructure;
use MikoPBX\PBXCoreREST\Attributes\{
    ApiResource,
    ApiOperation,
    ApiParameterRef,
    ApiResponse,
    ApiDataSchema,
    HttpMapping,
    SecurityType,
    ResourceSecurity
};

/**
 * REST API v3 resource /pbxcore/api/v3/module-example-data-table/blocked-callers
 *
 * This is the DATA SOURCE of the grid. The admin page never queries the
 * database itself: every page, search and sort is one GET to this resource.
 *
 * HOW IT IS FOUND: ControllerDiscovery scans Lib/RestAPI/** for *Controller.php
 * with #[ApiResource]; RouterProvider registers the routes. No route code.
 *
 * SECURITY: LOCALHOST (CLI/curl inside the PBX) or BEARER_TOKEN. The browser
 * is not localhost, so the grid must send "Authorization: Bearer <JWT>" - see
 * public/assets/js/src/module-example-data-table-index.js.
 *
 * @package Modules\ModuleExampleDataTable\Lib\RestAPI\BlockedCallers
 */
#[ApiResource(
    path: '/pbxcore/api/v3/module-example-data-table/blocked-callers',
    tags: ['Module Example DataTable - Blocked callers'],
    description: 'Blocked caller numbers shown in the ModuleExampleDataTable grid',
    processor: Processor::class
)]
#[HttpMapping(
    mapping: [
        'GET'    => ['getList', 'getRecord', 'getDefault'],
        'POST'   => ['create'],
        'PUT'    => ['update'],
        'PATCH'  => ['patch'],
        'DELETE' => ['delete']
    ],
    resourceLevelMethods: ['getRecord', 'update', 'patch', 'delete'],
    collectionLevelMethods: ['getList', 'create', 'getDefault'],
    customMethods: ['getDefault'],
    idPattern: '[0-9]+'
)]
#[ResourceSecurity('module-example-data-table-blocked-callers', requirements: [SecurityType::LOCALHOST, SecurityType::BEARER_TOKEN])]
class Controller extends BaseRestController
{
    protected string $processorClass = Processor::class;

    /**
     * One page of blocked callers + pagination metadata.
     *
     * WHY every parameter is declared: the grid sends limit/offset/search/
     * order/orderWay on every draw. Declaring them documents them in OpenAPI
     * and keeps them visible to the action. `order` overrides the shared enum
     * with the columns this resource can actually sort by.
     *
     * @route GET /pbxcore/api/v3/module-example-data-table/blocked-callers
     */
    #[ApiDataSchema(schemaClass: DataStructure::class, type: 'list', isArray: true)]
    #[ApiOperation(
        summary: 'rest_blocked_callers_GetList',
        description: 'rest_blocked_callers_GetListDesc',
        operationId: 'getBlockedCallersList'
    )]
    #[ApiParameterRef('limit', dataStructure: CommonDataStructure::class)]
    #[ApiParameterRef('offset', dataStructure: CommonDataStructure::class)]
    #[ApiParameterRef('search', dataStructure: CommonDataStructure::class, example: '7495')]
    #[ApiParameterRef('order', dataStructure: CommonDataStructure::class, enum: ['id', 'number', 'comment', 'created_at'])]
    #[ApiParameterRef('orderWay', dataStructure: CommonDataStructure::class)]
    #[ApiResponse(200, 'rest_response_200_list')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    #[ApiResponse(500, 'rest_response_500_error')]
    public function getList(): void {}

    /**
     * @route GET /pbxcore/api/v3/module-example-data-table/blocked-callers/{id}
     */
    #[ApiDataSchema(schemaClass: DataStructure::class, type: 'detail')]
    #[ApiOperation(
        summary: 'rest_blocked_callers_GetRecord',
        description: 'rest_blocked_callers_GetRecordDesc',
        operationId: 'getBlockedCallerById'
    )]
    #[ApiResponse(200, 'rest_response_200_get')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    #[ApiResponse(404, 'rest_response_404_not_found')]
    public function getRecord(): void {}

    /**
     * @route POST /pbxcore/api/v3/module-example-data-table/blocked-callers
     */
    #[ApiDataSchema(schemaClass: DataStructure::class, type: 'detail')]
    #[ApiOperation(
        summary: 'rest_blocked_callers_Create',
        description: 'rest_blocked_callers_CreateDesc',
        operationId: 'createBlockedCaller'
    )]
    #[ApiParameterRef('number', required: true)]
    #[ApiParameterRef('comment')]
    #[ApiResponse(201, 'rest_response_201_created')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    #[ApiResponse(409, 'rest_response_409_conflict')]
    #[ApiResponse(422, 'rest_response_422_validation_error')]
    public function create(): void {}

    /**
     * @route PUT /pbxcore/api/v3/module-example-data-table/blocked-callers/{id}
     */
    #[ApiDataSchema(schemaClass: DataStructure::class, type: 'detail')]
    #[ApiOperation(
        summary: 'rest_blocked_callers_Update',
        description: 'rest_blocked_callers_UpdateDesc',
        operationId: 'updateBlockedCaller'
    )]
    #[ApiParameterRef('number', required: true)]
    #[ApiParameterRef('comment')]
    #[ApiResponse(200, 'rest_response_200_get')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    #[ApiResponse(404, 'rest_response_404_not_found')]
    #[ApiResponse(409, 'rest_response_409_conflict')]
    #[ApiResponse(422, 'rest_response_422_validation_error')]
    public function update(): void {}

    /**
     * @route PATCH /pbxcore/api/v3/module-example-data-table/blocked-callers/{id}
     */
    #[ApiDataSchema(schemaClass: DataStructure::class, type: 'detail')]
    #[ApiOperation(
        summary: 'rest_blocked_callers_Patch',
        description: 'rest_blocked_callers_PatchDesc',
        operationId: 'patchBlockedCaller'
    )]
    #[ApiParameterRef('number')]
    #[ApiParameterRef('comment')]
    #[ApiResponse(200, 'rest_response_200_get')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    #[ApiResponse(404, 'rest_response_404_not_found')]
    #[ApiResponse(409, 'rest_response_409_conflict')]
    #[ApiResponse(422, 'rest_response_422_validation_error')]
    public function patch(): void {}

    /**
     * @route DELETE /pbxcore/api/v3/module-example-data-table/blocked-callers/{id}
     */
    #[ApiOperation(
        summary: 'rest_blocked_callers_Delete',
        description: 'rest_blocked_callers_DeleteDesc',
        operationId: 'deleteBlockedCaller'
    )]
    #[ApiResponse(200, 'rest_response_200_deleted')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    #[ApiResponse(404, 'rest_response_404_not_found')]
    public function delete(): void {}

    /**
     * @route GET /pbxcore/api/v3/module-example-data-table/blocked-callers:getDefault
     */
    #[ApiDataSchema(schemaClass: DataStructure::class, type: 'detail')]
    #[ApiOperation(
        summary: 'rest_blocked_callers_GetDefault',
        description: 'rest_blocked_callers_GetDefaultDesc',
        operationId: 'getDefaultBlockedCaller'
    )]
    #[ApiResponse(200, 'rest_response_200_get')]
    #[ApiResponse(401, 'rest_response_401_unauthorized')]
    public function getDefault(): void {}
}
