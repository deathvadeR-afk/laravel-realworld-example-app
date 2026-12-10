<?php

namespace Tests\Feature;

use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    private function createStandardTags(): void
    {
        foreach (['php', 'Laravel', 'phpunit', 'api'] as $name) {
            Tag::factory()->create(['name' => $name]);
        }
    }

    public function testIndexReturnsAllTagsSortedAToZIgnoringCase()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags');

        $response->assertOk();
        $this->assertSame(
            ['tags' => ['api', 'Laravel', 'php', 'phpunit']],
            $response->json()
        );
    }

    public function testIndexKeepsDatabaseOrderForNamesEqualIgnoringCase()
    {
        Tag::factory()->create(['name' => 'Php']);
        Tag::factory()->create(['name' => 'php']);

        $response = $this->getJson('/api/tags');

        $response->assertOk();
        $this->assertSame(
            ['tags' => ['Php', 'php']],
            $response->json()
        );
    }

    public function testIndexFiltersTagsByPrefix()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix=ph');

        $response->assertOk();
        $this->assertSame(
            ['tags' => ['php', 'phpunit']],
            $response->json()
        );
    }

    public function testIndexMatchesPrefixIgnoringCase()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix=LA');

        $response->assertOk();
        $this->assertSame(
            ['tags' => ['Laravel']],
            $response->json()
        );
    }

    public function testIndexReturnsEmptyListWhenNoTagStartsWithPrefix()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix=zzz');

        $response->assertOk();
        $this->assertSame(
            ['tags' => []],
            $response->json()
        );
    }

    public function testIndexTreatsPercentInPrefixAsLiteralCharacter()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix=%25');

        $response->assertOk();
        $this->assertSame(
            ['tags' => []],
            $response->json()
        );
    }

    public function testIndexTreatsUnderscoreInPrefixAsLiteralCharacter()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix=_');

        $response->assertOk();
        $this->assertSame(
            ['tags' => []],
            $response->json()
        );
    }

    public function testIndexTreatsEmptyPrefixAsNotGiven()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix=');

        $response->assertOk();
        $this->assertSame(
            ['tags' => ['api', 'Laravel', 'php', 'phpunit']],
            $response->json()
        );
    }

    public function testIndexRejectsPrefixSentAsArrayWithValidationError()
    {
        $this->createStandardTags();

        $response = $this->getJson('/api/tags?prefix[]=a');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['prefix']);
    }
}
