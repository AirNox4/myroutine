<?php

namespace App\Mailer;

use App\Entity\EarlyAccessSignup;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

final class EarlyAccessMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'MAILER_FROM')]
        private readonly string $from,
    ) {
    }

    /**
     * Returns false when the email could not be sent. The signup is already saved at this point,
     * so a mail server problem must not turn into an error page for the visitor.
     */
    public function sendConfirmation(EarlyAccessSignup $signup, int $position): bool
    {
        $email = (new TemplatedEmail())
            ->from(Address::create($this->from))
            ->to(new Address($signup->getEmail(), $signup->getFirstName()))
            ->subject('Ta place pour la bêta MyRoutine est réservée')
            ->htmlTemplate('emails/early_access_confirmation.html.twig')
            ->textTemplate('emails/early_access_confirmation.txt.twig')
            ->context([
                'first_name' => $signup->getFirstName(),
                'platform' => $signup->getPlatform()->label(),
                'position' => $position,
            ]);

        try {
            $this->mailer->send($email);

            return true;
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Early access confirmation email not sent.', [
                'signup_id' => $signup->getId(),
                'exception' => $e,
            ]);

            return false;
        }
    }
}
