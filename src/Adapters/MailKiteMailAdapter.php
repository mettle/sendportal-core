<?php

declare(strict_types=1);

namespace Sendportal\Base\Adapters;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sendportal\Base\Services\Messages\MessageTrackingOptions;

class MailKiteMailAdapter extends BaseMailAdapter
{
    public const ENDPOINT = 'https://api.mailkite.dev/v1/send';

    /**
     * @throws RuntimeException
     */
    public function send(string $fromEmail, string $fromName, string $toEmail, string $subject, MessageTrackingOptions $trackingOptions, string $content): string
    {
        $apiKey = trim((string) Arr::get($this->config, 'key'));

        if ($apiKey === '') {
            throw new RuntimeException('MailKite API key is not configured.');
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->asJson()
            ->post(self::ENDPOINT, [
                'from' => $this->formatFrom($fromEmail, $fromName),
                'to' => $toEmail,
                'subject' => $subject,
                'html' => $content,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(sprintf(
                'MailKite request failed with HTTP %d: %s',
                $response->status(),
                $this->resolveErrorMessage($response)
            ));
        }

        return $this->resolveMessageId($response);
    }

    protected function formatFrom(string $fromEmail, string $fromName): string
    {
        $fromName = trim($fromName);

        if ($fromName === '') {
            return $fromEmail;
        }

        return "{$fromName} <{$fromEmail}>";
    }

    protected function resolveErrorMessage(Response $response): string
    {
        foreach (['error.message', 'message', 'error'] as $key) {
            $error = $response->json($key);

            if (is_string($error) && trim($error) !== '') {
                return trim($error);
            }
        }

        return 'Unexpected response from MailKite.';
    }

    protected function resolveMessageId(Response $response): string
    {
        $messageId = $response->json('id');

        if (! is_string($messageId) && ! is_int($messageId)) {
            throw new RuntimeException('MailKite response did not include a message id.');
        }

        $messageId = trim((string) $messageId);

        if ($messageId === '') {
            throw new RuntimeException('MailKite response did not include a message id.');
        }

        return $messageId;
    }
}
