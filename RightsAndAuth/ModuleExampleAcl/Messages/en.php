<?php

declare(strict_types=1);

// Prefix convention: module_example_acl_*. 'Breadcrumb<ControllerName>' and
// 'SubHeader<ControllerName>' are read by the core for the page header.
return [
    'repModuleExampleAcl'                       => 'ACL example - %represent%',
    'BreadcrumbModuleExampleAcl'                => 'ACL example',
    'SubHeaderModuleExampleAcl'                 => 'Page and row access for ModuleUsersUI roles',
    'BreadcrumbSecretPage'                      => 'ACL example: secret page',
    'SubHeaderSecretPage'                       => 'Administrators only',

    'module_example_acl_CurrentRole'            => 'Your role',
    'module_example_acl_ColumnNote'             => 'Note',
    'module_example_acl_ColumnOwner'            => 'Owner',
    'module_example_acl_OwnerPublic'            => 'Everybody',
    'module_example_acl_OwnerAdmins'            => 'Administrators only',
    'module_example_acl_OwnerGroup'             => 'Access group',
    'module_example_acl_NoNotes'                => 'No notes available',
    'module_example_acl_OpenSecretPage'         => 'Secret page',

    'module_example_acl_SecretPageWarning'      => 'Only an administrator sees this page. A limited role gets 401 even on a direct link.',
    'module_example_acl_LimitedGroupIdLabel'    => 'ModuleUsersUI access group ID',
    'module_example_acl_LimitedGroupIdHint'     => 'The role of this group (UsersUIRoleID + ID) gets the notes page. Empty means administrators only.',
    'module_example_acl_ValidateGroupId'        => 'Access group ID must be a positive integer or empty',
];
