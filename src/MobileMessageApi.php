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

            $body = $response->json() ?? [];
            $result = $body['results'][0] ?? [];

            // The provider answers with a per-message status of success, blocked or error.
            // Anything other than a success with a message_id means the SMS was not sent.
            if ($response->failed() || ($result['status'] ?? null) !== 'success' || empty($result['message_id'])) {
                return $this->failure($message, $to, $from, $body, $this->errorMessageFrom($response->status(), $body, $result));
            }

            return (object) [
                'success' => true,
                'message' => $message,
                'to' => $to,
                'from' => $from,
                'id' => $result['message_id'],
                'cost' => $result['cost'] ?? null,
                'encoding' => $result['encoding'] ?? null,
                'response' => $body,
                'errorMessage' => '',
            ];
        } catch (Throwable $e) {
            Container::getInstance()->make(ExceptionHandler::class)->report($e);

            return $this->failure($message, $to, $from, [], $e->getMessage());
        }
    }

    protected function failure(string $message, string $to, string $from, array $response, string $errorMessage): object
    {
        return (object) [
            'success' => false,
            'message' => $message,
            'to' => $to,
            'from' => $from,
            'id' => null,
            'cost' => null,
            'encoding' => null,
            'response' => $response,
            'errorMessage' => $errorMessage,
        ];
    }

    protected function errorMessageFrom(int $status, array $body, array $result): string
    {
        if (! empty($result['error'])) {
            return $result['error'];
        }

        if (($result['status'] ?? null) === 'blocked') {
            return 'Recipient is blocked or unsubscribed';
        }

        if (! empty($body['message'])) {
            return $body['message'];
        }

        if (! empty($body['error'])) {
            return is_string($body['error']) ? $body['error'] : json_encode($body['error']);
        }

        return "MobileMessage did not accept the message (HTTP {$status})";
    }
}
