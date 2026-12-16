<?php

namespace App\Http\Controllers;

use App\Http\Requests\Article\CreateArticleRequest;
use Illuminate\Http\JsonResponse;
use App\Models\Article ;
use App\Http\Requests\Article\UpdateArticleRequest;

class ArticleController extends Controller
{
    public function store(CreateArticleRequest $request): JsonResponse 
    {
        $article = $request->validated();

        Article::create($article);

        return response()->json([
            'status'  => 'success',
            'message' => 'Новость отправлена на модерацию'
        ], 201);
    }

    public function index()
    {
        $articles = Article::where('is_published', true)->orderBy('published_at', 'desc')->paginate(15);
        return response()->json($articles, 200);
    }

    public function update(UpdateArticleRequest $request, Article $article)
    {
        $articles = $request->validated();

        $article->update($articles);

        return response()->json([
            'message' => 'Новость успешно обновлена!',
            'data' => $article
        ], 200);
    }

    public function destroy(Article $article)
    {
        $article->delete();

        return response()->json([
            'message' => 'Новость успешно удалена!'
        ], 200);
    }
}