<?php

namespace App\Service;

use App\Entity\Lead;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Emails the site owner when a new lead comes in. A mail failure is logged
 * and never loses the lead, which is already saved in the database.
 */
class LeadNotifier
{
    public function __construct(
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urls,
        private LoggerInterface $logger,
        #[Autowire('%env(default::LEAD_NOTIFY_TO)%')] private ?string $notifyTo,
        #[Autowire('%env(default::MAILER_FROM)%')] private ?string $from,
    ) {
    }

    public function notify(Lead $lead): void
    {
        if (!$this->notifyTo || !$this->from) {
            return;
        }

        $link = $this->urls->generate('admin_lead_show', ['id' => $lead->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
        $lines = [
            'New '.strtolower($lead->getIntentLabel()).' request from the website.',
            '',
            'Name:     '.$lead->getName(),
            'Email:    '.$lead->getEmail(),
            'Company:  '.($lead->getCompany() ?: '-'),
            'Size:     '.($lead->getSize() ?: '-'),
            'Area:     '.($lead->getArea() ?: '-'),
            'Source:   '.($lead->getSource() ?: '-'),
            '',
            'Message:',
            $lead->getMessage() ?: '-',
            '',
            'Open in admin: '.$link,
        ];

        $email = (new Email())
            ->from(new Address($this->from, 'Clearwork website'))
            ->to(...array_map('trim', explode(',', $this->notifyTo)))
            ->replyTo(new Address($lead->getEmail(), $lead->getName()))
            ->subject(sprintf('New lead: %s (%s)', $lead->getName(), $lead->getIntentLabel()))
            ->text(implode("\n", $lines));

        try {
            $this->mailer->send($email);
        } catch (\Throwable $e) {
            $this->logger->error('Lead notification email failed: '.$e->getMessage(), ['lead' => $lead->getId()]);
        }
    }
}
