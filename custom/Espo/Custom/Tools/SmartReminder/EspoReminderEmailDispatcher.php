<?php

namespace Espo\Custom\Tools\SmartReminder;

use Espo\Core\Mail\EmailSender;
use Espo\Core\Utils\Config;
use Espo\Entities\Email;
use Espo\ORM\EntityManager;

/**
 * Dispatches reminder emails through EspoCRM's native EmailSender respecting configured SMTP settings.
 */
class EspoReminderEmailDispatcher implements ReminderEmailDispatcherInterface
{
    public function __construct(
        private Config $config,
        private EmailSender $emailSender,
        private EntityManager $entityManager,
    ) {}

    public function isConfigured(): bool
    {
        if ($this->emailSender->hasSystemSmtp()) {
            return true;
        }

        $fromAddress = $this->config->get('outboundEmailFromAddress');

        return is_string($fromAddress) && trim($fromAddress) !== '' && $this->config->get('smtpServer') !== null;
    }

    public function send(
        string $toEmail,
        string $subject,
        string $bodyHtml,
        ?string $parentType = null,
        ?string $parentId = null,
    ): void {
        /** @var Email $email */
        $email = $this->entityManager->getNewEntity(Email::ENTITY_TYPE);

        $email->addToAddress($toEmail);
        $email->setSubject($subject);
        $email->setBody($bodyHtml);
        $email->setIsHtml(true);

        if ($parentType !== null && $parentId !== null) {
            $email->set('parentType', $parentType);
            $email->set('parentId', $parentId);
        }

        $this->emailSender->send($email);
    }
}
