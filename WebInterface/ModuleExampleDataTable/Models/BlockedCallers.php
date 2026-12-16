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

namespace Modules\ModuleExampleDataTable\Models;

use MikoPBX\Common\Models\ModelsBase;

/**
 * BlockedCallers - one row of the "Blocked callers" grid.
 *
 * WHY: A grid needs a table with MANY rows. The installer
 * (PbxExtensionSetupBase::createSettingsTableByModelsAnnotations) reads the
 * annotations below and creates m_ModuleExampleDataTable_BlockedCallers.
 *
 * TRAPS SHOWN HERE:
 * - The primary key `$id` stays UNTYPED. A typed `int $id` is uninitialized on
 *   a new record and Phalcon's save() throws "must not be accessed before
 *   initialization" (same rule as every core model).
 * - The column is called `comment`, not `note`/`text`: any name is fine, but
 *   PHQL conditions in this module always wrap column names in [brackets]
 *   (see GetListAction) so a future column such as `order_no` or `not_before`
 *   cannot collide with a PHQL keyword.
 *
 * @package Modules\ModuleExampleDataTable\Models
 */
class BlockedCallers extends ModelsBase
{
    /**
     * Internal auto-increment key. Exposed in the API as `id`.
     *
     * @Primary
     * @Identity
     * @Column(type="integer", nullable=false)
     */
    public $id;

    /**
     * Caller number in E.164-like form: optional leading "+", 3-20 digits.
     *
     * @Column(type="string", nullable=false)
     */
    public ?string $number = '';

    /**
     * Free-text reason why the number is blocked.
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $comment = '';

    /**
     * When the record was created, "Y-m-d H:i:s" in the PBX time zone.
     * Set by SaveRecordAction on CREATE, never changed afterwards.
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $created_at = '';

    public function initialize(): void
    {
        $this->setSource('m_ModuleExampleDataTable_BlockedCallers');
        parent::initialize();
    }
}
