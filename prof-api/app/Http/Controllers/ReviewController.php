<?php

namespace App\Http\Controllers;

use App\Http\Requests\Review\CreateReviewRequest;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{   
    public function __construct(protected ReviewService $reviewService)
    {  
    }

    public function store(CreateReviewRequest $request): JsonResponse
    {   
        $review = $this->reviewService->createReview(auth()->user(), $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Отзыв успешно опубликован',
            'data' => $review,
        ], 201);
    }

    public function index(): JsonResponse
    {   
        $publishedReviews = $this->reviewService->listPublishedReviews();

        return response()->json($publishedReviews, 200);
    }
}
