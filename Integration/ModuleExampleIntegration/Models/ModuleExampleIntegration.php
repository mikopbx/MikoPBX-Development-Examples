<?php

declare(strict_types=1);

/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2025 Alexey Portnov and Nikolay Beketov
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

namespace Modules\ModuleExampleIntegration\Models;

use MikoPBX\Modules\Models\ModulesModelsBase;

/**
 * Settings of the call-events integration (one row, table m_ModuleExampleIntegration).
 *
 * TYPING RULES THAT BITE — every one of them looks harmless and is not:
 *
 *  1. The primary key is UNTYPED: `public $id;`.
 *     Phalcon assigns the auto-increment value only after INSERT. A typed
 *     `int $id` without a default is "uninitialized" until then, and the first
 *     read of a new record's id — the form renders `$entity->id` into a hidden
 *     input — throws "must not be accessed before initialization".
 *
 *  2. Every other column is `?string` with a default, even integer flags.
 *     SQLite returns everything as strings, and the posted form data are strings
 *     too. A `bool`/`int` property throws a TypeError under strict_types the
 *     moment Phalcon hydrates '1' into it. `?` is needed because a column added
 *     in a later version is NULL in rows created by an older one.
 *     Compare flags as strings: `$settings->webhook_enabled === '1'`.
 *
 *  3. The default value (`= ''`, `= '0'`) is the value of a NEW record. It is not
 *     written into existing rows on upgrade — Setup/PbxExtensionSetup.php seeds
 *     the first row explicitly.
 *
 * The table itself is created from these annotations by
 * PbxExtensionSetupBase::createSettingsTableByModelsAnnotations(), so the
 * `@Column` type is what ends up in SQLite.
 */
class ModuleExampleIntegration extends ModulesModelsBase
{
    /**
     * @Primary
     * @Identity
     * @Column(type="integer", nullable=false)
     */
    public $id;

    /**
     * Master switch for the HTTP leg: '1' — POST every event to webhook_url.
     *
     * @Column(type="integer", default="0", nullable=true)
     */
    public ?string $webhook_enabled = '0';

    /**
     * Target URL, http:// or https:// only. Empty is valid: HTTP is then skipped.
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $webhook_url = '';

    /**
     * Sent as "Authorization: Bearer <token>". Never written to any log.
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $webhook_token = '';

    /**
     * Absolute path of the local JSON-lines sink. Empty disables the file leg.
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $sink_path = '';

    public function initialize(): void
    {
        $this->setSource('m_ModuleExampleIntegration');
        parent::initialize();
    }
}
