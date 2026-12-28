<?php

namespace App\Contracts;

/**
 * Abstraction over an SMS provider. The platform ships with a log driver;
 * a Bangladeshi aggregator (e.g. via HTTP API) can be added by implementing
 * this interface and binding it in AppServiceProvider.
 */
interface SmsGateway
{
    public function send(string $to, string $message): void;
}
