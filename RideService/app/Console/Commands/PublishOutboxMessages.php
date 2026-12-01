<?php

namespace App\Console\Commands;

use App\Models\OutboxMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Junges\Kafka\Facades\Kafka;

#[Signature('app:publish-outbox-messages')]
#[Description('Publish pending outbox messages to Kafka')]
class PublishOutboxMessages extends Command
{
    public function handle(): int
    {
        $this->info('Outbox Worker started...');

        while (true) {

            $messages = OutboxMessage::whereNull('published_at')
                ->orderBy('id')
                ->limit(100)
                ->get();

            if ($messages->isEmpty()) {
                sleep(2);
                continue;
            }

            foreach ($messages as $message) {
                try {

                    $producer = Kafka::publish()
                        ->onTopic($message->topic);

                    foreach ($message->message as $key => $value) {
                        $producer->withBodyKey($key, $value);
                    }

                    $producer->send();

                    $message->update([
                        'published_at' => now(),
                    ]);

                } catch (\Throwable $e) {

                    Log::error('Outbox publishing failed', [
                        'message_id' => $message->id,
                        'error' => $e->getMessage(),
                    ]);

                    sleep(2);
                }
            }
        }

        return self::SUCCESS;
    }
}