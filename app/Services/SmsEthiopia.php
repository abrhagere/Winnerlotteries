<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Sends one SMS through SMS Ethiopia.
 *
 * @see https://smsethiopia.com/developer-docs.txt
 */
final class SmsEthiopia
{
    /**
     * True when SMS Ethiopia accepted the message. A string is the error to show.
     */
    public function send(string $msisdn, string $text): bool|string
    {
        $key = trim((string) env('SMS_ETHIOPIA_KEY', ''));

        if ($key === '') {
            return 'SMS is not set up yet. Add the SMS Ethiopia API key.';
        }

        $status = 0;

        try {
            $context = stream_context_create([
                'http' => [
                    'method'        => 'POST',
                    'header'        => "KEY: {$key}\r\nAccept: application/json\r\nContent-Type: application/json\r\n",
                    'content'       => json_encode(['msisdn' => $msisdn, 'text' => $text], JSON_THROW_ON_ERROR),
                    'timeout'       => 15,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = file_get_contents('https://smsethiopia.com/api/sms/send', false, $context);

            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match) === 1) {
                $status = (int) $match[1];
            }
        } catch (Throwable $e) {
            log_message('error', 'SMS Ethiopia request failed: {message}', ['message' => $e->getMessage()]);

            return 'The code could not be sent. Try again.';
        }

        if ($raw === false) {
            log_message('error', 'SMS Ethiopia request failed before a response.');

            return 'The code could not be sent. Try again.';
        }

        $body = json_decode($raw, true);
        $sent = $status === 200 && is_array($body) && ! empty($body['sent']);

        if ($sent) {
            return true;
        }

        log_message('error', 'SMS Ethiopia rejected a message: HTTP {status}', [
            'status' => (string) $status,
        ]);

        return 'The code could not be sent. Try again.';
    }
}
