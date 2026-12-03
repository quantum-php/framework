<?php

namespace Quantum\Tests\Unit\Mailer;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Mailer\MailTrap;
use Quantum\Di\Di;

class MailTrapTest extends AppTestCase
{
    private MailTrap $mailTrap;

    private string $filename;

    private string $content;

    private string $path;

    public function setUp(): void
    {
        parent::setUp();

        if (!Di::isRegistered(MailTrap::class)) {
            Di::register(MailTrap::class);
        }

        $this->mailTrap = Di::get(MailTrap::class);

        $this->filename = '2YILSA4zZk61tDdYEfGMw7lNznlhAQakjwNGr0QCq44';

        $this->path = base_dir() . DS . 'shared' . DS . 'emails';

        $this->content = 'Date: Wed, 5 Apr 2023 19:15:37 +0300
To: Jane Due <jane@gmail.com>
From: John Doe <john@hotmail.com>
Cc: Kevin <kevin@gmail.com>, Bill <bill@outlook.com>
Bcc: Dan <dan@hotmail.com>
Reply-To: Sam <sam@gmail.com>
Subject: Lorem
Message-ID: <2YILSA4zZk61tDdYEfGMw7lNznlhAQakjwNGr0QCq44@WIN-PO1MOI973IP>
X-Mailer: PHPMailer 6.8.0 (https://github.com/PHPMailer/PHPMailer)
MIME-Version: 1.0
Content-Type: multipart/mixed;
 boundary="b1=_2YILSA4zZk61tDdYEfGMw7lNznlhAQakjwNGr0QCq44"
Content-Transfer-Encoding: 8bit

--b1=_2YILSA4zZk61tDdYEfGMw7lNznlhAQakjwNGr0QCq44
Content-Type: text/plain; charset=us-ascii

Lorem ipsum dolor sit amet, consectetur adipiscing elit. 
Vestibulum lobortis leo velit, et facilisis justo sollicitudin ultricies. 
Praesent quis commodo diam. Duis lacinia ut quam ut finibus.

--b1=_2YILSA4zZk61tDdYEfGMw7lNznlhAQakjwNGr0QCq44
Content-Type: text/plain; name=document.txt
Content-Transfer-Encoding: base64
Content-Disposition: attachment; filename=document.txt

Y29udGVudCBvZiB0aGUgZG9jdW1lbnQ=

--b1=_2YILSA4zZk61tDdYEfGMw7lNznlhAQakjwNGr0QCq44--';

        $this->mailTrap->saveMessage($this->filename, $this->content);

    }

    public function tearDown(): void
    {
        $this->fs->remove($this->path . DS . $this->filename . '.eml');

        parent::tearDown();
    }

    public function testMailTrapInstance(): void
    {
        $this->assertInstanceOf(MailTrap::class, $this->mailTrap);
    }

    public function testMailTrapSaveMessage(): void
    {
        $filename = bin2hex(random_bytes(16));

        $this->assertFalse($this->fs->exists($this->path . DS . $filename . '.eml'));

        $this->mailTrap->saveMessage($filename, $this->content);

        $this->assertTrue($this->fs->exists($this->path . DS . $filename . '.eml'));

        $this->fs->remove($this->path . DS . $filename . '.eml');
    }

    public function testMailTrapGetParsedMessageId(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedMessagedId = $message->getParsedMessageId();

        $this->assertIsString($parsedMessagedId);

        $this->assertStringContainsString($this->filename, $parsedMessagedId);
    }

    public function testMailTrapGetParsedXMailer(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedXMailer = $message->getParsedXMailer();

        $this->assertIsString($parsedXMailer);

        $this->assertStringContainsStringIgnoringCase('PHPMailer 6.8.0', $parsedXMailer);
    }

    public function testMailTrapGetParsedMimeVersion(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedMimeVersion = $message->getParsedMimeVersion();

        $this->assertIsString($parsedMimeVersion);

        $this->assertEquals('1.0', $parsedMimeVersion);
    }

    public function testMailTrapGetParsedContentType(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedContentType = $message->getParsedContentType();

        $this->assertIsString($parsedContentType);

        $this->assertEquals('multipart/mixed', $parsedContentType);
    }

    public function testMailTrapGetParsedDate(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedDate = $message->getParsedDate();

        $this->assertIsString($parsedDate);

        $this->assertEquals('Wed, 5 Apr 2023 19:15:37 +0300', $parsedDate);
    }

    public function testMailTrapGetParsedFromAddress(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedFromAddress = $message->getParsedFromAddress();

        $this->assertIsString($parsedFromAddress);

        $this->assertEquals('John Doe <john@hotmail.com>', $parsedFromAddress);
    }

    public function testMailTrapGetParsedToAddresses(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedToAddresses = $message->getParsedToAddresses();

        $this->assertIsArray($parsedToAddresses);

        $this->assertEquals('Jane Due <jane@gmail.com>', $parsedToAddresses[0]);
    }

    public function testMailTrapGetParsedCcAddresses(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedCcAddress = $message->getParsedCcAddresses();

        $this->assertIsArray($parsedCcAddress);

        $this->assertEquals('Kevin <kevin@gmail.com>', $parsedCcAddress[0]);

        $this->assertEquals('Bill <bill@outlook.com>', $parsedCcAddress[1]);
    }

    public function testMailTrapGetParsedBccAddresses(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedBccAddress = $message->getParsedBccAddresses();

        $this->assertIsArray($parsedBccAddress);

        $this->assertEquals('Dan <dan@hotmail.com>', $parsedBccAddress[0]);
    }

    public function testMailTrapGetParsedReplyToAddresses(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedReplyToAddress = $message->getParsedReplyToAddresses();

        $this->assertIsArray($parsedReplyToAddress);

        $this->assertEquals('Sam <sam@gmail.com>', $parsedReplyToAddress[0]);
    }

    public function testMailTrapGetParsedAddressesWithoutTheHeaders(): void
    {
        $filename = 'mailTrapNoAddresses';

        $this->mailTrap->saveMessage($filename, "From: John Doe <john@hotmail.com>\r\n"
            . "Subject: No recipients\r\n"
            . "Message-ID: <mailTrapNoAddresses@localhost>\r\n"
            . "\r\n"
            . "Hello\r\n");

        try {
            $message = $this->mailTrap->parseMessage($filename);

            $this->assertSame([], $message->getParsedToAddresses());
            $this->assertSame([], $message->getParsedCcAddresses());
            $this->assertSame([], $message->getParsedBccAddresses());
            $this->assertSame([], $message->getParsedReplyToAddresses());
        } finally {
            $this->fs->remove($this->path . DS . $filename . '.eml');
        }
    }

    public function testMailTrapGetParsedSubject(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedSubject = $message->getParsedSubject();

        $this->assertIsString($parsedSubject);

        $this->assertEquals('Lorem', $parsedSubject);
    }

    public function testMailTrapGetParsedBody(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $parsedBody = $message->getParsedBody();

        $this->assertIsString($parsedBody);

        $this->assertStringContainsString('Lorem ipsum dolor sit amet', $parsedBody);
    }

    public function testMailTrapGetParsedAttachments(): void
    {
        $message = $this->mailTrap->parseMessage($this->filename);

        $attachments = $message->getParsedAttachments();

        $this->assertIsArray($attachments);

        $firstAttachment = $attachments[0];

        $this->assertIsArray($firstAttachment);

        $this->assertArrayHasKey('filename', $firstAttachment);

        $this->assertArrayHasKey('content-type', $firstAttachment);

        $this->assertArrayHasKey('content', $firstAttachment);

        $this->assertEquals('document.txt', $firstAttachment['filename']);

        $this->assertEquals('text/plain', $firstAttachment['content-type']);

        $this->assertStringContainsString('content of the document', base64_decode($firstAttachment['content']));
    }
}
