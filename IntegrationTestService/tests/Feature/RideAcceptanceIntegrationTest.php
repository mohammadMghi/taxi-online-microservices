<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class RideAcceptanceIntegrationTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $passenger = $this->createPassenger();
        $driver1 = $this->createDriver();
        $driver2 = $this->createDriver();

        $ride = $this->requestRide($passenger);

        $this->waitForNotification($driver1, $ride);
        $this->waitForNotification($driver2, $ride);
    
        $this->acceptRide($driver1, $ride);

        $this->waitUntilNotificationRemoved($driver2, $ride);

        $this->assertTrue(
            $this->hasNotification($driver1, $ride)
        );

        $this->assertFalse(
            $this->hasNotification($driver2, $ride);
        );
    }

    private function createPassenger()
    {
        return $this->createUser('Passenger');
    }

    private function createUser();
}
