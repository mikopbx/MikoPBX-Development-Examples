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

namespace Modules\ModuleExampleLangPack\Models;

use MikoPBX\Modules\Models\ModulesModelsBase;

/**
 * Module settings: a single row with one text field.
 *
 * The model exists only so the form has something to save. The translation
 * patterns live in Messages/, the controller and the view.
 */
class ModuleExampleLangPack extends ModulesModelsBase
{
    /**
     * @Primary
     * @Identity
     * @Column(type="integer", nullable=false)
     */
    public $id;

    /**
     * Free text entered on the module page. Required: an empty value is
     * rejected with a translated message (JS rule and server check).
     *
     * @Column(type="string", nullable=true)
     */
    public $display_name;

    public function initialize(): void
    {
        $this->setSource('m_ModuleExampleLangPack');
        parent::initialize();
    }
}
