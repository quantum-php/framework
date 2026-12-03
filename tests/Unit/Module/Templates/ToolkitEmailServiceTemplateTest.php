<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Modules\Toolkit\Services\EmailService;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Mailer\MailTrap;
use Quantum\Di\Di;

class ToolkitEmailServiceTemplateTest extends AppTestCase
{
    private string $emailId = 'toolkit.template-test';

    /**
     * @var array<int, string>
     */
    private array $emailFiles = [];

    public function setUp(): void
    {
        parent::setUp();

        require_once dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Services/EmailService.php.tpl';

        $this->saveEmail($this->emailId, 'Toolkit template test');
    }

    public function tearDown(): void
    {
        foreach ($this->emailFiles as $emailFile) {
            unlink($emailFile);
        }

        parent::tearDown();
    }

    public function testGetEmailsWorksWithoutARegisteredMailTrap(): void
    {
        $this->assertFalse(Di::isRegistered(MailTrap::class));

        $emails = array_column((new EmailService())->getEmails(10, 1)->data(), 'subject', 'id');

        $this->assertSame('Toolkit template test', $emails[$this->emailId] ?? null);
    }

    public function testGetEmailsListsAMessageWithoutMessageIdByItsFileName(): void
    {
        $this->saveEmail('toolkitNoMessageId', 'No message ID', false);

        $emails = array_column((new EmailService())->getEmails(10, 1)->data(), 'subject', 'id');

        $this->assertSame('Toolkit template test', $emails[$this->emailId] ?? null);
        $this->assertSame('No message ID', $emails['toolkitNoMessageId'] ?? null);
    }

    public function testGetEmailsReturnsAnEmptyListWithoutTheEmailsDirectory(): void
    {
        $emailService = new EmailService();

        $directory = new \ReflectionProperty($emailService, 'emailsDirectory');
        $directory->setValue($emailService, base_dir() . DS . 'shared' . DS . 'missing-emails');

        $errors = [];

        set_error_handler(function (int $level, string $message) use (&$errors): bool {
            $errors[] = $message;

            return true;
        });

        try {
            $emails = $emailService->getEmails(10, 1)->data();
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $emails);
        $this->assertSame([], $errors);
    }

    public function testGetEmailsSortsAMessageWithoutDateWithoutDeprecations(): void
    {
        $this->saveEmail('toolkitNoDate', 'No date', true, false);

        $deprecations = [];

        set_error_handler(function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_DEPRECATED);

        try {
            $emails = array_column((new EmailService())->getEmails(10, 1)->data(), 'subject', 'id');
        } finally {
            restore_error_handler();
        }

        $this->assertSame('No date', $emails['toolkitNoDate'] ?? null);
        $this->assertSame([], $deprecations);
    }

    public function testEmailListEncodesTheIdInTheLinks(): void
    {
        $item = (string) file_get_contents(dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Views/partials/email-item.php.tpl');

        $this->assertSame(2, substr_count($item, 'rawurlencode($email["id"])'));
        $this->assertStringContainsString("mb_decode_mimeheader(\$email['subject'] ?? '')", $item);
    }

    public function testEmailListEscapesTheValuesItPrints(): void
    {
        $email = [
            'id' => 'a"b',
            'subject' => '<b>subject</b>',
            'recipient' => '<b>recipient</b>',
            'timestamp' => '<b>date</b>',
        ];

        ob_start();

        include dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Views/partials/email-item.php.tpl';

        $html = (string) ob_get_clean();

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;b&gt;subject&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;recipient&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;date&lt;/b&gt;', $html);
        $this->assertStringContainsString('data-id="a&quot;b"', $html);
    }

    public function testGetEmailWorksWithoutARegisteredMailTrap(): void
    {
        $this->assertFalse(Di::isRegistered(MailTrap::class));

        $email = (new EmailService())->getEmail($this->emailId);

        $this->assertSame('Toolkit template test', $email->getParsedSubject());
    }

    public function testGetEmailReturnsAnEmailThatALaterCallDoesNotChange(): void
    {
        $this->saveEmail('toolkitSecondEmail', 'Second email');

        $emailService = new EmailService();

        $first = $emailService->getEmail($this->emailId);
        $emailService->getEmail('toolkitSecondEmail');

        $this->assertSame('Toolkit template test', $first->getParsedSubject());
    }

    private function saveEmail(string $id, string $subject, bool $withMessageId = true, bool $withDate = true): void
    {
        $emailFile = base_dir() . DS . 'shared' . DS . 'emails' . DS . $id . '.eml';

        file_put_contents($emailFile, ($withDate ? "Date: Wed, 5 Apr 2023 19:15:37 +0300\r\n" : '')
            . "To: Jane Doe <jane@example.com>\r\n"
            . "From: John Doe <john@example.com>\r\n"
            . 'Subject: ' . $subject . "\r\n"
            . ($withMessageId ? 'Message-ID: <' . $id . "@localhost>\r\n" : '')
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=us-ascii\r\n"
            . "\r\n"
            . "Hello\r\n");

        $this->emailFiles[] = $emailFile;
    }
}
