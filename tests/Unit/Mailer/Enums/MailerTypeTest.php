<?php

namespace Quantum\Tests\Unit\Mailer\Enums;

use Quantum\Mailer\Enums\MailerType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class MailerTypeTest extends TestCase
{
    public function testMailerTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(MailerType::class));
        $this->assertTrue(is_subclass_of(MailerType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'SMTP' => 'smtp',
            'MAILGUN' => 'mailgun',
            'MANDRILL' => 'mandrill',
            'SENDGRID' => 'sendgrid',
            'SENDINBLUE' => 'sendinblue',
            'RESEND' => 'resend',
        ], array_column(MailerType::cases(), 'value', 'name'));
    }
}
