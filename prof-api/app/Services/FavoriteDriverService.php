<?php

namespace App\Services;

use App\Models\User;

class FavoriteDriverService
{
    public function toggleFavorite(User $user, int $driverId): array
    {
        $result = $user->favoriteDrivers()->toggle($driverId);

        return [
            'attached' => $result['attached'] ?? [],
            'detached' => $result['detached'] ?? [],
        ];
    }

    public function listFavorites(User $user)
    {
        return $user->favoriteDrivers()->get();
    }
}
