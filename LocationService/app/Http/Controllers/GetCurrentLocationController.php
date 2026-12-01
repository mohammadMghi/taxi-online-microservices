<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class GetCurrentLocationController extends Controller
{
    private const AVAILABLE_DRIVERS_KEY = 'drivers:available:locations';
    
    public function index(Request $request)
    {
        $driverId = $request->headers->get('X-User-ID');

        $location = Redis::command('GEOPOS', [
            self::AVAILABLE_DRIVERS_KEY,
            "driver:{$driverId}"
        ]);

        if ($location[0] === null) {
            return response()->json([
                'message' => 'Driver location not found',
            ], 404);
        }

        return response()->json([
            'userId' => $driverId,
            'longitude' => (float) $location[0][0],
            'latitude' => (float) $location[0][1],
        ]);
    }
}