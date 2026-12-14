<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

class EmailVerifier
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * Email de confirmation d'adresse (inscription, ou nouvel envoi depuis « Mon compte »).
     */
    public function sendAccountConfirmation(User $user): void
    {
        $this->sendEmailConfirmation('app-verify-email', $user,
            (new TemplatedEmail())
                ->from(new Address('no-reply@velo-cite.org', 'No Reply Velo-Cité'))
                ->to((string) $user->getEmail())
                ->subject('Please Confirm your Email')
                ->htmlTemplate('registration/confirmation_email.html.twig')
        );
    }

    public function sendEmailConfirmation(string $verifyEmailRouteName, User $user, TemplatedEmail $email): void
    {
        $signatureComponents = $this->verifyEmailHelper->generateSignature(
            $verifyEmailRouteName,
            (string) $user->getId(),
            (string) $user->getEmail(),
            ['id' => $user->getId()]
        );

        $context = $email->getContext();
        $context['signedUrl'] = $signatureComponents->getSignedUrl();
        $context['expiresAtMessageKey'] = $signatureComponents->getExpirationMessageKey();
        $context['expiresAtMessageData'] = $signatureComponents->getExpirationMessageData();

        $email->context($context);

        $this->mailer->send($email);
    }

    /**
     * Le lien signé envoyé par email pointe vers la page front ($verifyEmailRouteName), qui transmet
     * ensuite la query string à l'API. La signature doit donc être vérifiée sur l'URL de la page front,
     * et non sur celle de l'appel API.
     *
     * @throws VerifyEmailExceptionInterface
     */
    public function handleEmailConfirmation(Request $request, User $user, string $verifyEmailRouteName = 'app-verify-email'): void
    {
        $signedUrl = $this->urlGenerator->generate($verifyEmailRouteName, $request->query->all(), UrlGeneratorInterface::ABSOLUTE_URL);
        $signedRequest = Request::create($signedUrl, server: $request->server->all());

        $this->verifyEmailHelper->validateEmailConfirmationFromRequest($signedRequest, (string) $user->getId(), (string) $user->getEmail());

        $user->confirmeAccount();

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }
}
