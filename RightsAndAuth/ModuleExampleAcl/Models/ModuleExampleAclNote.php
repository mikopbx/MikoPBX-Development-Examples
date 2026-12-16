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

namespace Modules\ModuleExampleAcl\Models;

use MikoPBX\Modules\Models\ModulesModelsBase;

/**
 * A note with an owner — the data behind the row-level half of the example.
 *
 * The ACL answers "may this role open this page"; it knows nothing about rows.
 * Which notes a role sees is decided by a query (see
 * ModuleExampleAclController::findVisibleNotes()) using access_group_id:
 *
 *   ''                    public: every role that can open the page sees it
 *   '<access group id>'   visible to that ModuleUsersUI group and to admins
 *   '-1'                  administrators only (no access group has id -1)
 *
 * NAMING TRAP (DevelopementDocs#12): the column is called note_text on purpose.
 * PHQL tokenizes the leading "not" of an unbracketed note_text as the NOT
 * keyword and then fails on "e_text". Every condition in this module therefore
 * writes the column as [note_text]. The same applies to columns starting with
 * or_, and_, in_, is_, like_ … — bracket every column name in PHQL conditions.
 *
 * @package Modules\ModuleExampleAcl\Models
 */
class ModuleExampleAclNote extends ModulesModelsBase
{
    /** Owner value for notes visible to every role that can open the page. */
    public const string OWNER_PUBLIC = '';

    /** Owner value for notes visible to administrators only. */
    public const string OWNER_ADMINS_ONLY = '-1';

    /**
     * @Primary
     * @Identity
     * @Column(type="integer", nullable=false)
     */
    public $id;

    /**
     * Note text. Demo notes start with a stable marker such as [demo-public].
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $note_text = '';

    /**
     * Owning ModuleUsersUI access group id, '' (public) or '-1' (admins only).
     *
     * @Column(type="string", nullable=true)
     */
    public ?string $access_group_id = '';

    public function initialize(): void
    {
        $this->setSource('m_ModuleExampleAclNote');
        parent::initialize();
    }
}
