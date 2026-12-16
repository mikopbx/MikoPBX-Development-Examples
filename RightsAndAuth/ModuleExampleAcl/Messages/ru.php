<?php

declare(strict_types=1);

// Prefix convention: module_example_acl_*. 'Breadcrumb<ControllerName>' and
// 'SubHeader<ControllerName>' are read by the core for the page header.
return [
    'repModuleExampleAcl'                       => 'Пример ACL - %represent%',
    'BreadcrumbModuleExampleAcl'                => 'Пример ACL',
    'SubHeaderModuleExampleAcl'                 => 'Права доступа к страницам и строкам для ролей ModuleUsersUI',
    'BreadcrumbSecretPage'                      => 'Пример ACL: секретная страница',
    'SubHeaderSecretPage'                       => 'Доступна только администратору',

    'module_example_acl_CurrentRole'            => 'Ваша роль',
    'module_example_acl_ColumnNote'             => 'Заметка',
    'module_example_acl_ColumnOwner'            => 'Владелец',
    'module_example_acl_OwnerPublic'            => 'Все',
    'module_example_acl_OwnerAdmins'            => 'Только администраторы',
    'module_example_acl_OwnerGroup'             => 'Группа доступа',
    'module_example_acl_NoNotes'                => 'Нет доступных заметок',
    'module_example_acl_OpenSecretPage'         => 'Секретная страница',

    'module_example_acl_SecretPageWarning'      => 'Эту страницу видит только администратор. Ограниченная роль получает 401 даже по прямой ссылке.',
    'module_example_acl_LimitedGroupIdLabel'    => 'ID группы доступа ModuleUsersUI',
    'module_example_acl_LimitedGroupIdHint'     => 'Роль этой группы (UsersUIRoleID + ID) получит доступ к странице заметок. Пустое значение - доступ только у администратора.',
    'module_example_acl_ValidateGroupId'        => 'ID группы доступа - целое положительное число или пустое значение',
];
