<?php

namespace App\Http\Controllers;

use App\Models\PriceList;
use Illuminate\Http\JsonResponse;

class PriceListController extends Controller
{
    public function index(): JsonResponse
    {
        $prices = PriceList::with('modeTransport')->get();

        return response()->json([
            'status' => 'success',
            'data' => $prices
        ], 200);
    }
}
