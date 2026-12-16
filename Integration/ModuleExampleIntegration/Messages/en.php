<?php

declare(strict_types=1);

return [
    'repModuleExampleIntegration'          => 'Call events integration example - %represent%',
    'BreadcrumbModuleExampleIntegration'   => 'Call events integration example',
    'SubHeaderModuleExampleIntegration'    => 'An AMI worker sends call.started / call.ended to a file and a webhook',

    'module_integration_WebhookEnabled'    => 'Deliver events over HTTP',
    'module_integration_WebhookUrl'        => 'Webhook URL',
    'module_integration_WebhookUrlInfo'    => 'http:// or https:// only. Empty is valid: HTTP is skipped and events go to the file only.',
    'module_integration_WebhookToken'      => 'Bearer token',
    'module_integration_SinkPath'          => 'Local sink file',
    'module_integration_SinkPathInfo'      => 'Absolute path to a .jsonl file. One JSON object per line is appended.',
    'module_integration_SendTestEvent'     => 'Send a test event',
    'module_integration_SinkLeg'           => 'File',
    'module_integration_HttpLeg'           => 'HTTP',
    'module_integration_TestRequestFailed' => 'Request failed. Check that the module is enabled and the settings are saved.',
    'module_integration_ValidateUrl'       => 'The URL must start with http:// or https://',
    'module_integration_ValidateSinkPath'  => 'Enter an absolute path to a .jsonl file',
];
