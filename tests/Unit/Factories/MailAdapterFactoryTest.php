<?php

declare(strict_types=1);

namespace Tests\Unit\Factories;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Sendportal\Base\Adapters\MailgunMailAdapter;
use Sendportal\Base\Adapters\MailKiteMailAdapter;
use Sendportal\Base\Adapters\PostmarkMailAdapter;
use Sendportal\Base\Adapters\SendgridMailAdapter;
use Sendportal\Base\Adapters\SesMailAdapter;
use Sendportal\Base\Factories\MailAdapterFactory;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;
use Tests\TestCase;

class MailAdapterFactoryTest extends TestCase
{
    #[Test]
    public function can_build_a_mailgun_adapter()
    {
        // given
        $emailService = EmailService::factory()->make(['workspace_id' => null, 'type_id' => EmailServiceType::MAILGUN]);
        $adapterFactory = new MailAdapterFactory();

        // when
        $adapter = $adapterFactory->adapter($emailService);

        // then
        self::assertEquals(MailgunMailAdapter::class, get_class($adapter));
    }

    #[Test]
    public function can_build_a_sendgrid_adapter()
    {
        // given
        $emailService = EmailService::factory()->make(['workspace_id' => null, 'type_id' => EmailServiceType::SENDGRID]);
        $adapterFactory = new MailAdapterFactory();

        // when
        $adapter = $adapterFactory->adapter($emailService);

        // then
        self::assertEquals(SendgridMailAdapter::class, get_class($adapter));
    }

    #[Test]
    public function can_build_a_postmark_adapter()
    {
        // given
        $emailService = EmailService::factory()->make(['workspace_id' => null, 'type_id' => EmailServiceType::POSTMARK]);
        $adapterFactory = new MailAdapterFactory();

        // when
        $adapter = $adapterFactory->adapter($emailService);

        // then
        self::assertEquals(PostmarkMailAdapter::class, get_class($adapter));
    }

    #[Test]
    public function can_build_an_ses_adapter()
    {
        // given
        $emailService = EmailService::factory()->make(['workspace_id' => null, 'type_id' => EmailServiceType::SES]);
        $adapterFactory = new MailAdapterFactory();

        // when
        $adapter = $adapterFactory->adapter($emailService);

        // then
        self::assertEquals(SesMailAdapter::class, get_class($adapter));
    }

    #[Test]
    public function can_build_a_mailkite_adapter()
    {
        // given
        $emailService = EmailService::factory()->make(['workspace_id' => null, 'type_id' => EmailServiceType::MAILKITE]);
        $adapterFactory = new MailAdapterFactory();

        // when
        $adapter = $adapterFactory->adapter($emailService);

        // then
        self::assertEquals(MailKiteMailAdapter::class, get_class($adapter));
    }

    #[Test]
    public function an_exception_is_thrown_when_building_an_unknown_adapater()
    {
        // given
        $emailService = EmailService::factory()->make(['workspace_id' => null, 'type_id' => 100]);
        $adapterFactory = new MailAdapterFactory();

        // then
        $this->expectException(InvalidArgumentException::class);

        // when
        $adapterFactory->adapter($emailService);
    }
}
