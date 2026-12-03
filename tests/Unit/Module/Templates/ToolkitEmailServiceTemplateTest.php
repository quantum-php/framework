<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Modules\Toolkit\Services\EmailService;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Mailer\MailTrap;
use Quantum\Di\Di;

class ToolkitEmailServiceTemplateTest extends AppTestCase
{
    private string $emailId = 'toolkitTemplateTestEmail';

    private string $emailFile;

    public function setUp(): void
    {
        parent::setUp();

        require_once dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Services/EmailService.php.tpl';

        $this->emailFile = base_dir() . DS . 'shared' . DS . 'emails' . DS . $this->emailId . '.eml';

        file_put_contents($this->emailFile, "Date: Wed, 5 Apr 2023 19:15:37 +0300\r\n"
            . "To: Jane Doe <jane@example.com>\r\n"
            . "From: John Doe <john@example.com>\r\n"
            . "Subject: Toolkit template test\r\n"
            . 'Message-ID: <' . $this->emailId . "@localhost>\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=us-ascii\r\n"
            . "\r\n"
            . "Hello\r\n");
    }

    public function tearDown(): void
    {
        unlink($this->emailFile);

        parent::tearDown();
    }

    public function testGetEmailsWorksWithoutARegisteredMailTrap(): void
    {
        $this->assertFalse(Di::isRegistered(MailTrap::class));

        $emails = (new EmailService())->getEmails(10, 1)->data();

        $this->assertCount(1, $emails);
        $this->assertSame($this->emailId, $emails[0]['id']);
        $this->assertSame('Toolkit template test', $emails[0]['subject']);
    }

    public function testGetEmailWorksWithoutARegisteredMailTrap(): void
    {
        $this->assertFalse(Di::isRegistered(MailTrap::class));

        $email = (new EmailService())->getEmail($this->emailId);

        $this->assertSame('Toolkit template test', $email->getParsedSubject());
    }
}
