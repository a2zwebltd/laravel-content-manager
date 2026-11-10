<?php

use A2ZWeb\ContentManager\Support\SafeHtml;

/*
 * Content can be written over /mcp/content with a content key, and the Nova
 * panel shows it on the host app's origin. These are the renderers its
 * resources use, so stored markup never runs as script there.
 */
it('renders markdown without raw HTML or unsafe links, keeping ordinary formatting', function () {
    $html = SafeHtml::markdown("## Heading\n\nText <img src=x onerror=\"alert(1)\"> **bold** [ok](https://example.com) [bad](javascript:alert(2))");

    expect($html)->toContain('<h2>Heading</h2>')
        ->toContain('<strong>bold</strong>')
        ->toContain('href="https://example.com"')
        ->not->toContain('<img')
        ->not->toContain('onerror')
        ->not->toContain('javascript:');
});

it('keeps only the allowed tags of an FAQ answer, without attributes, and a safe link', function () {
    $html = SafeHtml::faqAnswer('<p onclick="x()">Yes <strong>really</strong><img src=x onerror="alert(1)"><script>alert(2)</script> <a href="javascript:alert(3)">bad</a> <a href="https://example.com" onmouseover="x()">ok</a></p>');

    expect($html)->toBe('<p>Yes <strong>really</strong>alert(2) <a>bad</a> <a href="https://example.com" rel="nofollow noopener">ok</a></p>');
});
