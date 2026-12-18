<?php

declare(strict_types=1);

use A2ZWeb\ContentManager\Mcp\ContentServer;
use A2ZWeb\ContentManager\Mcp\Tools\CreatePost;
use A2ZWeb\ContentManager\Mcp\Tools\GetPost;
use A2ZWeb\ContentManager\Mcp\Tools\UpdatePost;
use A2ZWeb\ContentManager\Models\BlogPost;
use Illuminate\Support\Facades\DB;

it('keeps only complete sources with a web address and stores an empty list as null', function (): void {
    $post = BlogPost::factory()->create(['sources' => [
        ['title' => ' Code of Civil Procedure ', 'url' => 'https://example.gov/code', 'note' => ' art. 233 '],
        ['title' => 'No address'],
        ['title' => 'Script', 'url' => 'javascript:alert(1)'],
        ['title' => '', 'url' => 'https://example.gov/untitled'],
        'not an entry',
    ]]);

    expect($post->fresh()->sources)->toBe([
        ['title' => 'Code of Civil Procedure', 'url' => 'https://example.gov/code', 'note' => 'art. 233'],
    ]);

    $post->update(['sources' => [], 'questions' => [['question' => 'Half an entry', 'answer' => ' ']]]);

    expect(DB::table('blog_posts')->where('id', $post->id)->value('sources'))->toBeNull()
        ->and(DB::table('blog_posts')->where('id', $post->id)->value('questions'))->toBeNull()
        ->and($post->fresh()->sources)->toBe([])
        ->and($post->fresh()->questions)->toBe([]);
});

it('creates a post with sources and questions over MCP', function (): void {
    ContentServer::tool(CreatePost::class, [
        'title' => 'Evidence from messages',
        'content' => 'Body',
        'sources' => [['title' => 'Code of Civil Procedure', 'url' => 'https://example.gov/code']],
        'questions' => [['question' => 'Is a screenshot enough?', 'answer' => 'Rarely on its own.']],
    ])->assertOk()->assertSee('Is a screenshot enough?');

    $post = BlogPost::query()->firstOrFail();

    expect($post->sources)->toBe([['title' => 'Code of Civil Procedure', 'url' => 'https://example.gov/code']])
        ->and($post->questions)->toBe([['question' => 'Is a screenshot enough?', 'answer' => 'Rarely on its own.']]);

    ContentServer::tool(GetPost::class, ['slug' => $post->slug])
        ->assertOk()
        ->assertSee('https://example.gov/code');
});

it('refuses a source whose address is not http or https', function (): void {
    ContentServer::tool(CreatePost::class, [
        'title' => 'A post',
        'content' => 'Body',
        'sources' => [['title' => 'Bad', 'url' => 'javascript:alert(1)']],
    ])->assertHasErrors();

    expect(BlogPost::query()->count())->toBe(0);
});

it('replaces the lists on update, clears one given as empty and leaves an absent one alone', function (): void {
    $post = BlogPost::factory()->published()->create([
        'sources' => [['title' => 'Old source', 'url' => 'https://example.gov/old']],
        'questions' => [['question' => 'Old question?', 'answer' => 'Old answer.']],
    ]);

    ContentServer::tool(UpdatePost::class, [
        'slug' => $post->slug,
        'sources' => [['title' => 'New source', 'url' => 'https://example.gov/new', 'note' => '§ 286']],
    ])->assertOk();

    $post->refresh();

    expect($post->sources)->toBe([['title' => 'New source', 'url' => 'https://example.gov/new', 'note' => '§ 286']])
        ->and($post->questions)->toHaveCount(1);

    ContentServer::tool(UpdatePost::class, ['slug' => $post->slug, 'questions' => []])->assertOk();

    expect($post->refresh()->questions)->toBe([])
        ->and($post->sources)->toHaveCount(1);
});

it('shows sources and questions on the default post page and in its structured data', function (): void {
    $post = BlogPost::factory()->published()->create([
        'sources' => [['title' => 'Code of Civil Procedure', 'url' => 'https://example.gov/code', 'note' => 'art. 233']],
        'questions' => [['question' => 'Is a screenshot enough?', 'answer' => 'Rarely <b>on its own</b>.']],
    ]);

    $html = $this->get(route('blog.show', $post->slug))
        ->assertOk()
        ->assertSee('<a href="https://example.gov/code" rel="noopener" target="_blank">Code of Civil Procedure</a>, art. 233', false)
        ->assertSee('Rarely &lt;b&gt;on its own&lt;/b&gt;.', false)
        ->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
    $data = array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $blocks[1]);

    expect($data[0]['citation'])->toBe([['@type' => 'CreativeWork', 'name' => 'Code of Civil Procedure', 'url' => 'https://example.gov/code']])
        ->and($data[1]['@type'])->toBe('FAQPage')
        ->and($data[1]['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Rarely <b>on its own</b>.');
});

it('leaves both blocks out of a post that has neither', function (): void {
    $post = BlogPost::factory()->published()->create();

    $this->get(route('blog.show', $post->slug))
        ->assertOk()
        ->assertDontSee('cm-sources', false)
        ->assertDontSee('FAQPage', false);
});
