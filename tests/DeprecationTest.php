<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use SharpAPI\ContentDetectEmails\ContentDetectEmailsService;
use SharpAPI\Core\Client\SharpApiClient;

it('warns that the endpoint stops working on 2027-06-16', function () {
    config()->set('sharpapi-content-detect-emails.api_key', 'test-key');

    $service = new ContentDetectEmailsService;
    (new ReflectionClass(SharpApiClient::class))->getProperty('client')->setValue($service, new Client([
        'handler' => HandlerStack::create(new MockHandler([
            new Response(202, [], json_encode(['status_url' => 'https://sharpapi.com/api/v1/job/status/abc'])),
        ])),
    ]));

    $deprecations = [];
    set_error_handler(function (int $level, string $message) use (&$deprecations) {
        $deprecations[] = $message;

        return true;
    }, E_USER_DEPRECATED);

    try {
        $statusUrl = $service->detectEmails('Sample text');
    } finally {
        restore_error_handler();
    }

    expect($statusUrl)->toBe('https://sharpapi.com/api/v1/job/status/abc')
        ->and($deprecations)->toHaveCount(1)
        ->and($deprecations[0])->toContain('2027-06-16');
});
