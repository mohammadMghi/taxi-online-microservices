<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;
use RuntimeException;

class RideAcceptanceIntegrationTest extends TestCase
{  

    public function test_accepting_ride_removes_notifications_for_other_drivers(): void
    {
        $password = 'password123';

        $uniqueId = Uuid::uuid4();

        $passengerEmail = "passenger-{$uniqueId}@test.com";
        $driver1Email = "driver1-{$uniqueId}@test.com";
        $driver2Email = "driver2-{$uniqueId}@test.com";

        $this->createUser($passengerEmail, $password, 'passenger');
        $this->createUser($driver1Email, $password, 'driver');
        $this->createUser($driver2Email, $password, 'driver');

        $passenger = $this->login($passengerEmail, $password);
        $driver1 = $this->login($driver1Email, $password);
        $driver2 = $this->login($driver2Email, $password);

        // Set driver locations
        $this->setDriverLocation($driver1, 35, 51);
        $this->setDriverLocation($driver2, 35, 51);

        // Passenger requests a ride
        $ride = $this->requestRide($passenger);

        // Wait for both notifications
        $this->waitForNotification($driver1, $ride);
        $this->waitForNotification($driver2, $ride);

        // Driver 1 accepts the ride
        $this->acceptRide($driver1, $ride);

        // Wait until driver 2 notification is removed
        $this->waitUntilNotificationRemoved($driver2, $ride);

        // Assertions
        $this->assertTrue(
            $this->hasNotification($driver1, $ride),
            'Driver 1 should still have the notification.'
        );

        $this->assertFalse(
            $this->hasNotification($driver2, $ride),
            'Driver 2 notification should be removed.'
        );
    }

    private function createUser(
        string $email,
        string $password,
        string $role
    ): void {
        Http::baseUrl(config('services.taxi.gateway'))
            ->post('/api/v1/auth/signup', [
                'name' => 'example',
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
                'role' => $role,
            ])
            ->throw();
    }

    private function login(string $email, string $password): array
    {
        $response = Http::baseUrl(config('services.taxi.gateway'))
            ->post('/api/v1/auth/signin', [
                'email' => $email,
                'password' => $password,
            ]);

        $response->throw();
        
        return [
            'token' => $response->json('access_token'),
            'email' => $email,
        ];
    }

    private function setDriverLocation(
        array $driver,
        float $latitude,
        float $longitude
    ): void {
        Http::baseUrl(config('services.taxi.gateway'))
            ->withToken($driver['token'])
            ->post('/api/v1/locations/driver_current', [
                'lat' => $latitude,
                'long' => $longitude,
            ])
            ->throw();
    }

    private function requestRide(array $passenger): array
    {
        $response = Http::baseUrl(config('services.taxi.gateway'))
            ->withToken($passenger['token'])
            ->post('/api/v1/rides/take', [
                'pickup_location' => 'Tehran',
                'dropoff_location' => 'Tehran/example',

                'pickup_lat' => 35,
                'pickup_lng' => 51,

                'dropoff_lat' => 35,
                'dropoff_lng' => 51,

                'idempotency_id' => random_int(100000000, 999999999),
            ]);

        $response->throw();
 

        return $response->json('data');
    }

    private function acceptRide(array $driver, array $ride): void
    {
        Http::baseUrl(config('services.taxi.gateway'))
            ->withToken($driver['token'])
            ->post("/api/v1/rides/{$ride['id']}/accept")
            ->throw();
    }

    private function notifications(array $driver): array
    {
        $response = Http::baseUrl(config('services.taxi.gateway'))
            ->withToken($driver['token'])
            ->get('/api/v1/notifications');

        $response->throw();

        return $response->json();
    }


    private function hasNotification(
        array $driver,
        array $ride
    ): bool {

        return collect($this->notifications($driver))
            ->contains(function ($notification) use ($ride) {
                return (int) $notification['ride_request_id']
                    === (int) $ride['id'];
            });
    }

    private function waitForNotification(
        array $driver,
        array $ride
    ): void {
        $this->waitUntil(
            fn () => $this->hasNotification($driver, $ride),
            "Notification was not received by {$driver['email']}"
        );
    }

    private function waitUntilNotificationRemoved(
        array $driver,
        array $ride
    ): void {
        $this->waitUntil(
            fn () => ! $this->hasNotification($driver, $ride),
            "Notification was not removed for {$driver['email']}"
        );
    }

    private function waitUntil(
        callable $condition,
        string $failureMessage,
        int $timeout = 20
    ): void {
        $start = microtime(true);

        while (microtime(true) - $start < $timeout) {
            if ($condition()) {
                return;
            }

            usleep(250_000);
        }

        throw new RuntimeException($failureMessage);
    }
}