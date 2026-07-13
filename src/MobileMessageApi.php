<?php

namespace AylesSoftware\MobileMessage;

use Throwable;
use RuntimeException;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Http;
use Illuminate\Contracts\Debug\ExceptionHandler;

class MobileMessageApi
{
    protected string $url = 'https://api.mobilemessage.com.au/v1/messages';

    public function sendSms(string $message, string $to, string $from)
    {
        if (strlen($message) > 1530) {
            throw new RuntimeException('Notification was not sent. Content length may not be greater than 670 characters.');
        }

        try {
            $response = Http::asJson()
                ->withBasicAuth(config('services.mobile_message.key'), config('services.mobile_message.secret'))
                ->post($this->url, [
                    'messages' => [
                        [
                            'to' => $to,
                            'message' => $message,
                            'sender' => $from,
                            'unicode' => true,
                        ],
                    ],
                ]);

            return (object) [
                'success' => true,
                'message' => $message,
                'to' => $to,
                'from' => $from,
                'id' => $response->json('results.0.message_id'),
                'response' => $response->json(),
                'errorMessage' => '',
            ];
        } catch (Throwable $e) {
            Container::getInstance()->make(ExceptionHandler::class)->report($e);

            return (object) [
                'success' => false,
                'message' => $message,
                'to' => $to,
                'from' => $from,
                'response' => [],
                'errorMessage' => $e->getMessage(),
            ];
        }
    }
}
