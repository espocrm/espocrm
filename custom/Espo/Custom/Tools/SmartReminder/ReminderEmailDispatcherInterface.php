<?php

namespace Espo\Custom\Tools\SmartReminder;

use Espo\Core\Mail\Exceptions\SendingError;

/**
 * Abstraction over CRM email delivery to keep scheduled reminder execution safely testable without SMTP calls.
 */
interface ReminderEmailDispatcherInterface
{
    public function isConfigured(): bool;

    /**
     * @throws SendingError
     */
    public function send(
        string $toEmail,
        string $subject,
        string $bodyHtml,
        ?string $parentType = null,
        ?string $parentId = null,
    ): void;
}
