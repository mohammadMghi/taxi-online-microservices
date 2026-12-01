<?php

namespace App\Http\Controllers;

use App\Models\OutboxMessage;
use App\Models\Ride; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Junges\Kafka\Facades\Kafka;

class RideRequestController extends Controller
{
    public function handle(Request $request)
    {
        $validatedData = $request->validate([
            'pickup_location' => 'required|string',
            'dropoff_location' => 'required|string',
            'dropoff_lat' => 'required|integer',
            'dropoff_lng' => 'required|integer',
            'pickup_lat' => 'required|integer',
            'pickup_lng' => 'required|integer',
            'idempotency_id' => 'required|integer'
        ]);

        $user_id = $request->header('X-User-ID');
        $request_id = $request->header('X-Request-ID');

        if (!ctype_digit((string) $user_id)) {
            return response()->json([
                'message' => 'Invalid X-User-ID'
            ], 400);
        }

        $user_id = (int) $user_id;

        if (Ride::where('idempotency_id', $request->idempotency_id)->exists()) {
            return response()->json([
                'message' => 'Ride already sent.',
                'data' => $validatedData,
            ]);
        }

        $ride = DB::transaction(function () use (
            $user_id,
            $request_id,
            $request,
        ) {
            $ride = Ride::create([
                'user_id' => $user_id,
                'status' => 'pending',
                'cost' => 10000,
                'idempotency_id' => $request->input('idempotency_id'),
                'request_id' => $request_id,
            ]);

            $message = [
                'rideId' => $ride->id,
                'idempotency_id' => $ride->idempotency_id,
                'userId' => $user_id,
                'cost' => $ride->cost,
                'pickup_location' => $request->input('pickup_location'),
                'dropoff_location' => $request->input('dropoff_location'),
                'dropoff_lat' => $request->input('dropoff_lat'),
                'dropoff_lng' => $request->input('dropoff_lng'),
                'pickup_lat' => $request->input('pickup_lat'),
                'pickup_lng' => $request->input('pickup_lng'),
                'request_id' => $request_id,
            ];

            OutboxMessage::create([
                'topic' => 'ride-requested',
                'message' => $message,
            ]);

            return $ride;
        });

        return response()->json([
            'message' => 'Ride request received successfully.',
            'data' => $ride,
        ]);
    }
}