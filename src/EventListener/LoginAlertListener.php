<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Twig\Environment;

class LoginAlertListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly RequestStack $requestStack
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            InteractiveLoginEvent::class => 'onInteractiveLogin',
        ];
    }

    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();

        // Ne pas envoyer d'email si l'utilisateur n'est pas une instance de User
        if (!$user instanceof \App\Entity\User) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $ipAddress = $request?->getClientIp() ?? 'Inconnue';
        $userAgent = $request?->headers->get('User-Agent') ?? 'Inconnu';
        $loginTime = new \DateTime('now', new \DateTimeZone('Europe/Paris'));

        try {
            $email = (new Email())
                ->from('abdelhadi.mou@gmail.com')
                ->to($user->getEmail())
                ->subject('Alerte de connexion - abdelhadi Blog')
                ->html($this->twig->render('emails/login_alert.html.twig', [
                    'user' => $user,
                    'ipAddress' => $ipAddress,
                    'userAgent' => $userAgent,
                    'loginTime' => $loginTime,
                ]));

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Logger l'erreur mais ne pas bloquer la connexion
            error_log('Erreur envoi email d\'alerte de connexion: ' . $e->getMessage());
        }
    }
}
