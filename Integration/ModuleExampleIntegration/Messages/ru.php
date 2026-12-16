<?php

declare(strict_types=1);

return [
    'repModuleExampleIntegration'          => 'Пример интеграции по событиям звонков - %represent%',
    'BreadcrumbModuleExampleIntegration'   => 'Пример интеграции по событиям звонков',
    'SubHeaderModuleExampleIntegration'    => 'AMI-воркер отправляет call.started / call.ended в файл и на webhook',

    'module_integration_WebhookEnabled'    => 'Отправлять события по HTTP',
    'module_integration_WebhookUrl'        => 'Адрес webhook',
    'module_integration_WebhookUrlInfo'    => 'Только http:// или https://. Пустое значение допустимо: HTTP пропускается, события пишутся только в файл.',
    'module_integration_WebhookToken'      => 'Bearer-токен',
    'module_integration_SinkPath'          => 'Локальный файл событий',
    'module_integration_SinkPathInfo'      => 'Абсолютный путь к файлу .jsonl. В него дописывается по одному JSON-объекту на строку.',
    'module_integration_SendTestEvent'     => 'Отправить тестовое событие',
    'module_integration_SinkLeg'           => 'Файл',
    'module_integration_HttpLeg'           => 'HTTP',
    'module_integration_TestRequestFailed' => 'Запрос не выполнен. Проверьте, что модуль включён и настройки сохранены.',
    'module_integration_ValidateUrl'       => 'Адрес должен начинаться с http:// или https://',
    'module_integration_ValidateSinkPath'  => 'Укажите абсолютный путь к файлу с расширением .jsonl',
];
