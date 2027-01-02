<?php

declare(strict_types=1);

namespace Tests\Unit\Adapters;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Sendportal\Base\Adapters\MailKiteMailAdapter;
use Sendportal\Base\Services\Messages\MessageTrackingOptions;
use Tests\TestCase;

class MailKiteMailAdapterTest extends TestCase
{
    #[Test]
    public function it_sends_an_email_through_mailkite_and_returns_the_message_id(): void
    {
        // given
        Http::fake([
            MailKiteMailAdapter::ENDPOINT => Http::response(['id' => 'msg_123', 'status' => 'queued'], 200),
        ]);

        $adapter = new MailKiteMailAdapter(['key' => 'mk_test_secret']);

        // when
        $messageId = $adapter->send(
            'sender@example.org',
            'SendPortal',
            'recipient@example.org',
            'Hello from SendPortal',
            new MessageTrackingOptions(),
            '<p>Hello!</p>'
        );

        // then
        self::assertSame('msg_123', $messageId);

        Http::assertSent(function (Request $request) {
            return $request->url() === MailKiteMailAdapter::ENDPOINT
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer mk_test_secret')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['from'] === 'SendPortal <sender@example.org>'
                && $request['to'] === 'recipient@example.org'
                && $request['subject'] === 'Hello from SendPortal'
                && $request['html'] === '<p>Hello!</p>';
        });
    }

    #[Test]
    public function it_uses_the_email_address_as_the_sender_when_the_from_name_is_empty(): void
    {
        // given
        Http::fake([
            MailKiteMailAdapter::ENDPOINT => Http::response(['id' => 'msg_456', 'status' => 'queued'], 200),
        ]);

        $adapter = new MailKiteMailAdapter(['key' => 'mk_test_secret']);

        // when
        $adapter->send(
            'sender@example.org',
            '',
            'recipient@example.org',
            'Hello',
            new MessageTrackingOptions(),
            '<p>Hello!</p>'
        );

        // then
        Http::assertSent(function (Request $request) {
            return $request['from'] === 'sender@example.org';
        });
    }

    #[Test]
    public function it_throws_when_the_api_key_is_missing(): void
    {
        // given
        Http::fake();

        $adapter = new MailKiteMailAdapter([]);

        // then
        try {
            $adapter->send(
                'sender@example.org',
                'SendPortal',
                'recipient@example.org',
                'Hello',
                new MessageTrackingOptions(),
                '<p>Hello!</p>'
            );

            self::fail('Expected a RuntimeException to be thrown.');
        } catch (RuntimeException $exception) {
            self::assertSame('MailKite API key is not configured.', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    #[Test]
    public function it_throws_a_meaningful_exception_when_mailkite_returns_an_error(): void
    {
        // given
        Http::fake([
            MailKiteMailAdapter::ENDPOINT => Http::response([
                'error' => ['message' => 'Sending domain is not verified.'],
            ], 422),
        ]);

        $adapter = new MailKiteMailAdapter(['key' => 'mk_test_secret']);

        // then
        try {
            $adapter->send(
                'sender@example.org',
                'SendPortal',
                'recipient@example.org',
                'Hello',
                new MessageTrackingOptions(),
                '<p>Hello!</p>'
            );

            self::fail('Expected a RuntimeException to be thrown.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('HTTP 422', $exception->getMessage());
            self::assertStringContainsString('Sending domain is not verified.', $exception->getMessage());
            self::assertStringNotContainsString('mk_test_secret', $exception->getMessage());
        }
    }

    #[Test]
    public function it_falls_back_to_a_generic_error_message_when_the_error_response_is_not_json(): void
    {
        // given
        Http::fake([
            MailKiteMailAdapter::ENDPOINT => Http::response('Internal Server Error', 500),
        ]);

        $adapter = new MailKiteMailAdapter(['key' => 'mk_test_secret']);

        // then
        try {
            $adapter->send(
                'sender@example.org',
                'SendPortal',
                'recipient@example.org',
                'Hello',
                new MessageTrackingOptions(),
                '<p>Hello!</p>'
            );

            self::fail('Expected a RuntimeException to be thrown.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('HTTP 500', $exception->getMessage());
            self::assertStringContainsString('Unexpected response from MailKite.', $exception->getMessage());
            self::assertStringNotContainsString('mk_test_secret', $exception->getMessage());
        }
    }

    #[Test]
    public function it_throws_when_the_mailkite_response_has_no_message_id(): void
    {
        // given
        Http::fake([
            MailKiteMailAdapter::ENDPOINT => Http::response(['status' => 'queued'], 200),
        ]);

        $adapter = new MailKiteMailAdapter(['key' => 'mk_test_secret']);

        // then
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MailKite response did not include a message id.');

        // when
        $adapter->send(
            'sender@example.org',
            'SendPortal',
            'recipient@example.org',
            'Hello',
            new MessageTrackingOptions(),
            '<p>Hello!</p>'
        );
    }
}
