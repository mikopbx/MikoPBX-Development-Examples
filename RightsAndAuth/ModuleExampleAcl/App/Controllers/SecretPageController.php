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

namespace Modules\ModuleExampleAcl\App\Controllers;

use MikoPBX\AdminCabinet\Controllers\BaseController;
use MikoPBX\AdminCabinet\Providers\AssetProvider;
use Modules\ModuleExampleAcl\App\Forms\ModuleExampleAclForm;
use Modules\ModuleExampleAcl\Lib\ExampleAclConf;
use Modules\ModuleExampleAcl\Models\ModuleExampleAcl;

/**
 * The "secret" page: /admin-cabinet/module-example-acl/secret-page/index
 *
 * Here the administrator chooses which ModuleUsersUI access group gets the
 * public page. The page itself is granted to nobody (see
 * ExampleAclConf::onAfterACLPrepared()), so only the 'admins' role reaches it.
 *
 * Notice what is NOT here: no role check, no "if admin" branch. A limited role
 * never gets this far — SecurityPlugin rejects the request (the 401 page for
 * a page load, an error JSON for the AJAX save) before the controller is built.
 * Putting the check in one place, the ACL, is the whole point of the pattern.
 *
 * @package Modules\ModuleExampleAcl\App\Controllers
 */
class SecretPageController extends BaseController
{
    private string $moduleUniqueID = 'ModuleExampleAcl';

    public function initialize(): void
    {
        $this->view->logoImagePath = $this->url->get() . 'assets/img/cache/' . $this->moduleUniqueID . '/logo.svg';
        $this->view->submitMode = null;
        parent::initialize();
    }

    /**
     * Settings form: the access group id.
     */
    public function indexAction(): void
    {
        $footerCollectionJS = $this->assets->collection(AssetProvider::FOOTER_JS);
        $footerCollectionJS
            ->addJs('js/pbx/main/form.js', true)
            ->addJs('js/cache/' . $this->moduleUniqueID . '/module-example-acl-secret-page.js', true);

        $settings = ModuleExampleAcl::findFirst() ?? new ModuleExampleAcl();

        $this->view->form = new ModuleExampleAclForm($settings);
        $this->view->pick('Modules/' . $this->moduleUniqueID . '/SecretPage/index');
    }

    /**
     * Saves the access group id (AJAX, called by form.js).
     *
     * After a successful save the cached ACL is dropped right here, in the
     * same request (ExampleAclConf::applySettings()). Without that the new
     * grant would stay invisible for up to 24 hours — see fact 2 in
     * ExampleAclConf for why a model-change hook is not enough.
     */
    public function saveAction(): void
    {
        if (!$this->request->isPost()) {
            return;
        }

        $groupId = trim((string)$this->request->getPost('limited_group_id', 'string', ''));
        if ($groupId !== '' && !ctype_digit($groupId)) {
            // The value becomes part of a role id; accept digits only.
            $this->flash->error($this->translation->_('module_example_acl_ValidateGroupId'));
            $this->view->success = false;
            return;
        }

        $record = ModuleExampleAcl::findFirst() ?? new ModuleExampleAcl();
        $record->limited_group_id = $groupId;

        if ($this->saveEntity($record)) {
            ExampleAclConf::applySettings();
        }
    }
}
