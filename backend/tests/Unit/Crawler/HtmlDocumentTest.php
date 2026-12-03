<?php

declare(strict_types=1);

use App\Modules\Crawler\Parsing\HtmlDocument;

it('reads text and attributes with css selectors', function (): void {
    $document = HtmlDocument::fromString(
        '<html><body><h1> Hello </h1><a class="link" href="/next">Next</a><p></p></body></html>',
    );

    expect($document->text('h1'))->toBe('Hello')
        ->and($document->attribute('a.link', 'href'))->toBe('/next')
        ->and($document->filter('a.link')->count())->toBe(1);
});

it('returns null for missing or empty nodes', function (): void {
    $document = HtmlDocument::fromString('<html><body><p></p></body></html>');

    expect($document->text('h2'))->toBeNull()
        ->and($document->text('p'))->toBeNull()
        ->and($document->attribute('a', 'href'))->toBeNull();
});
