<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Mailer\Enums;

/**
 * Enum MailerType
 * @package Quantum\Mailer
 */
enum MailerType: string
{
    case SMTP = 'smtp';

    case MAILGUN = 'mailgun';

    case MANDRILL = 'mandrill';

    case SENDGRID = 'sendgrid';

    case SENDINBLUE = 'sendinblue';

    case RESEND = 'resend';
}
