<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Carousel;
use Illuminate\Support\Facades\Log;

class BannerController extends Controller
{
    public function get_banners()
    {
        $banners = Carousel::active()->where('carousel_for', 'app')->orderBy('display_order')->get();
        
        try {
            return response()->json(['banners' => $banners], 200);
        } catch (\Exception $e) {
            Log::error('Exception occurred while fetching banners', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to get banners',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}