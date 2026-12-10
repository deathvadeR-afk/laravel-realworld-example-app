<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    public function testShowArticle()
    {
        $article = Article::factory()->create();

        $response = $this->get('api/articles/' . $article->slug)
            ->assertExactJson([
                'article' => [
                    'slug' => $article->slug,
                    'title' => $article->title,
                    'body' => $article->body,
                    'description' => $article->description,
                    'tagList' => [],
                    'createdAt' => $article->created_at,
                    'updatedAt' => $article->updated_at,
                    'favorited' => false,
                    'favoritesCount' => 0,
                    'author' => [
                        'username' => $article->user->username,
                        'bio' => $article->user->bio,
                        'image' => $article->user->image,
                        'following' => false
                    ]
                ]
            ]);
    }

    public function testIndexReturnsAtMostLimitWhenOnlyLimitIsSent()
    {
        Article::factory()->count(5)->create();

        $this->get('api/articles?limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'articles')
            ->assertJsonPath('articlesCount', 2);
    }

    public function testIndexDoesNotErrorWhenOffsetIsSentWithoutLimit()
    {
        $articles = Article::factory()->count(5)->create();

        $this->get('api/articles?offset=3')
            ->assertOk()
            ->assertJsonCount(2, 'articles')
            ->assertJsonPath('articlesCount', 2)
            ->assertJsonPath('articles.0.slug', $articles[3]->slug)
            ->assertJsonPath('articles.1.slug', $articles[4]->slug);
    }

    public function testIndexUsesDefaultLimitOf20WhenOffsetIsSentWithoutLimit()
    {
        Article::factory()->count(25)->create();

        $this->get('api/articles?offset=3')
            ->assertOk()
            ->assertJsonCount(20, 'articles')
            ->assertJsonPath('articlesCount', 20);
    }

    public function testIndexReturnsRequestedWindowWhenLimitAndOffsetAreSent()
    {
        $articles = Article::factory()->count(5)->create();

        $this->get('api/articles?limit=2&offset=1')
            ->assertOk()
            ->assertJsonCount(2, 'articles')
            ->assertJsonPath('articlesCount', 2)
            ->assertJsonPath('articles.0.slug', $articles[1]->slug)
            ->assertJsonPath('articles.1.slug', $articles[2]->slug);
    }

    public function testIndexReturnsEveryArticleWhenNeitherLimitNorOffsetIsSent()
    {
        Article::factory()->count(5)->create();

        $this->get('api/articles')
            ->assertOk()
            ->assertJsonCount(5, 'articles')
            ->assertJsonPath('articlesCount', 5);
    }

    public function testFeedAppliesLimit()
    {
        $this->actingAs(User::factory()->create());
        Article::factory()->count(5)->create();

        $this->get('api/articles/feed?limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'articles')
            ->assertJsonPath('articlesCount', 2);
    }

    public function testFeedDoesNotErrorWhenOffsetIsSentWithoutLimit()
    {
        $this->actingAs(User::factory()->create());
        $articles = Article::factory()->count(5)->create();

        $this->get('api/articles/feed?offset=3')
            ->assertOk()
            ->assertJsonCount(2, 'articles')
            ->assertJsonPath('articlesCount', 2)
            ->assertJsonPath('articles.0.slug', $articles[3]->slug)
            ->assertJsonPath('articles.1.slug', $articles[4]->slug);
    }
}
