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

namespace Modules\ModuleExampleLangPack\App\Forms;

use MikoPBX\AdminCabinet\Forms\BaseForm;
use Phalcon\Forms\Element\Hidden;
use Phalcon\Forms\Element\Text;

/**
 * The form has one field on purpose: Display name. Leave it empty and press
 * Save to see the validation message in the interface language.
 */
class ModuleExampleLangPackForm extends BaseForm
{
    public function initialize($entity = null, $options = null): void
    {
        // Call the parent first: it fires the ON_BEFORE_FORM_INITIALIZE hook
        // that lets other modules extend this form.
        parent::initialize($entity, $options);

        $this->add(new Hidden('id'));

        // The placeholder is a translation too. Forms get the "translation"
        // service from DI like controllers do.
        $this->add(new Text('display_name', [
            'placeholder' => $this->translation->_('module_example_lang_pack_DisplayNamePlaceholder'),
        ]));
    }
}
