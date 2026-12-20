<?php

declare(strict_types=1);

use A2ZWeb\ContentManager\Mcp\ContentServer;
use A2ZWeb\ContentManager\Mcp\Tools\GetPost;
use A2ZWeb\ContentManager\Models\BlogPost;
use A2ZWeb\ContentManager\Support\ContentIndex;
use A2ZWeb\ContentManager\Support\ContentUrls;

/** A host post that lives under a language prefix, the way a multilingual site routes it. */
class PrefixedLocalePost extends BlogPost
{
    public function publicUrl(): ?string
    {
        return url('/pl/blog/'.$this->slug);
    }
}

beforeEach(fn () => config()->set('content-manager.models.blog_post', PrefixedLocalePost::class));

it('links a post at the address the host model gives it', function (): void {
    $post = PrefixedLocalePost::factory()->published()->create(['slug' => 'po-polsku']);
    $expected = url('/pl/blog/po-polsku');

    expect(ContentUrls::posts()[0]['loc'])->toBe($expected)
        ->and(ContentIndex::posts()[0]['url'])->toBe($expected);

    ContentServer::tool(GetPost::class, ['slug' => $post->slug])
        ->assertOk()
        ->assertSee($expected);
});

it('falls back to the configured show route', function (): void {
    $post = BlogPost::factory()->published()->create(['slug' => 'in-english']);

    expect($post->publicUrl())->toEndWith('/blog/in-english');
});
