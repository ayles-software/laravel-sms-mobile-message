<?php

namespace AylesSoftware\MobileMessage;

use Exception;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Context;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Events\NotificationFailed;

class MobileMessageChannel
{
    public function __construct(public MobileMessageApi $client, public Dispatcher $events)
    {
    }

    public function send($notifiable, Notification $notification)
    {
        if (! method_exists($notification, 'toMobileMessage')) {
            throw new Exception('Please implement toMobileMessage() to send an SMS');
        }

        $message = $notification->toMobileMessage($notifiable);

        $result = $this->client->sendSms(
            $message->message,
            $message->to ?: $notifiable->routeNotificationForMobileMessage(),
            $message->from ?: config('services.mobile_message.from'),
        );

        if (! $result->success) {
            Context::add('MobileMessageSMS to', $message->to);
            Context::add('MobileMessageSMS response', $result->response);

            $this->events->dispatch(
                new NotificationFailed(
                    $notifiable,
                    $notification,
                    MobileMessageChannel::class,
                    ['response' => $result->response, 'error' => $result->errorMessage],
                )
            );

            throw new Exception('Notification failed');
        }

        return $result;
    }
}
