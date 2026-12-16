<?php

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReviewService
{   
    public function createReview(User $user, array $data): Review
    {   
        return Review::create(array_merge($data, [
            'author_id' => $user->id,
            'status' => 'hidden',
        ]));
    }

    public function listPublishedReviews(int $perPage = 10): LengthAwarePaginator
    {   
        return Review::where('status', 'published')
            ->with(['author', 'executor'])
            ->latest()
            ->paginate($perPage);
    }
}
