<?php

namespace App\Console\Commands;

use App\Models\Notification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\ConsumedMessage;

#[Signature('kafka:ride-accepted-consumer')]
#[Description('Command description')]
class RideAcceptedConsumer extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Ride accepted comsumer started ...');

        Kafka::consumer(['ride-accepted'])
            ->withConsumerGroupId('notification-service-group')
            ->withHandler(function (ConsumedMessage $message) {
                $this->info('MESSAGE RECEIVED');
                $rideId = $message->getBody()['rideId'];
                $driverId = $message->getBody()['driverId'];


                Notification::where('ride_request_id' , $rideId)
                    ->where('driver_id' , '!=' , $driverId)->delete();
            })
        ->build()
        ->consume();
    }
}
