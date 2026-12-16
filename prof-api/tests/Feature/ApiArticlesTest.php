<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiArticlesTest extends TestCase
{
    public function test_articles_index_returns_successful_response(): void
    {
        Article::create([
            'title' => 'Тестовая статья',
            'short_text' => 'Короткий текст',
            'full_text' => 'Полный текст статьи',
            'image_url' => 'https://example.com/image.jpg',
        ]);

        $response = $this->getJson('/api/articles');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'links',
                'current_page',
                'total',
            ]);
    }

    public function test_articles_store_requires_authentication(): void
    {
        $response = $this->postJson('/api/articles', []);

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_store_article(): void
    {
        $user = User::create([
            'surname' => 'Иванов',
            'name' => 'Иван',
            'phone' => '+79990000001',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/articles', [
            'title' => 'Новая статья',
            'short_text' => 'Краткое описание',
            'full_text' => 'Текст статьи',
            'image_url' => 'https://example.com/article.jpg',
        ]);

        $response->assertStatus(201)
            ->assertJson([ 'status' => 'success' ]);

        $this->assertDatabaseHas('articles', [
            'title' => 'Новая статья',
        ]);
    }

    public function test_authenticated_user_can_update_article(): void
    {
        $user = User::create([
            'surname' => 'Петров',
            'name' => 'Пётр',
            'phone' => '+79990000002',
            'password' => Hash::make('password'),
        ]);

        $article = Article::create([
            'title' => 'Старая статья',
            'short_text' => 'Короткая',
            'full_text' => 'Старый текст',
            'image_url' => 'https://example.com/old.jpg',
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/articles/{$article->id}", [
            'title' => 'Обновлённая статья',
            'short_text' => 'Новый короткий текст',
            'full_text' => 'Новый полный текст',
            'image_url' => 'https://example.com/new.jpg',
        ]);

        $response->assertStatus(200)
            ->assertJson([ 'message' => 'Новость успешно обновлена!' ]);

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Обновлённая статья',
        ]);
    }

    public function test_authenticated_user_can_delete_article(): void
    {
        $user = User::create([
            'surname' => 'Сидоров',
            'name' => 'Сидор',
            'phone' => '+79990000003',
            'password' => Hash::make('password'),
        ]);

        $article = Article::create([
            'title' => 'Удаляемая статья',
            'short_text' => 'Короткий текст',
            'full_text' => 'Удаляемый текст',
            'image_url' => 'https://example.com/delete.jpg',
        ]);

        $response = $this->actingAs($user, 'sanctum')->deleteJson("/api/articles/{$article->id}");

        $response->assertStatus(200)
            ->assertJson([ 'message' => 'Новость успешно удалена!' ]);

        $this->assertDatabaseMissing('articles', [
            'id' => $article->id,
        ]);
    }
}
