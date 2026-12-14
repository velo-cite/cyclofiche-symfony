<?php

namespace App\Controller;

use App\Entity\Admin\Moderator;
use App\Entity\Admin\OrganisationUser;
use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

class ResetPasswordController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        private readonly ResetPasswordHelperInterface $resetPasswordHelper,
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $mailer,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Demande de réinitialisation depuis l'application (front JS).
     */
    #[Route('/api/reset-password/request', name: 'api_reset_password_request', methods: ['POST'])]
    public function request(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = is_array($data) ? trim((string) ($data['email'] ?? '')) : '';

        if ('' === $email) {
            return $this->json(['error' => $this->translator->trans('front.forgotpassword.emailRequired')], 400);
        }

        $this->sendPasswordResetEmail($email);

        // Ne pas révéler si l'email existe
        return $this->json(['message' => $this->translator->trans('front.forgotpassword.sent.sentence')]);
    }

    /**
     * Demande de réinitialisation via formulaire HTML (modérateurs, membres d'organisation, lien des emails).
     */
    #[Route('/reset-password', name: 'app_forgot_password_request', methods: ['GET', 'POST'])]
    public function requestForm(Request $request): Response
    {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $email */
            $email = $form->get('email')->getData();
            $resetToken = $this->sendPasswordResetEmail($email);

            // Toujours afficher la même page pour ne pas révéler si l'email existe
            $this->setTokenObjectInSession($resetToken ?? $this->resetPasswordHelper->generateFakeResetToken());

            return $this->redirectToRoute('app_check_email');
        }

        return $this->render('reset_password/request.html.twig', [
            'requestForm' => $form,
        ]);
    }

    #[Route('/reset-password/check-email', name: 'app_check_email', methods: ['GET'])]
    public function checkEmail(): Response
    {
        // Génère un faux token si l'utilisateur arrive directement sur la page
        $resetToken = $this->getTokenObjectFromSession() ?? $this->resetPasswordHelper->generateFakeResetToken();

        return $this->render('reset_password/check_email.html.twig', [
            'resetToken' => $resetToken,
        ]);
    }

    /**
     * Valide et traite le lien de réinitialisation reçu par email.
     */
    #[Route('/app/reset-password/reset/{token}', name: 'app_reset_password', defaults: ['token' => null], methods: ['GET', 'POST'])]
    public function reset(Request $request, UserPasswordHasherInterface $passwordHasher, ?string $token = null): Response
    {
        if ($token) {
            // On stocke le token en session et on le retire de l'URL pour éviter qu'il ne fuite
            // vers des scripts tiers.
            $this->storeTokenInSession($token);

            return $this->redirectToRoute('app_reset_password');
        }

        $token = $this->getTokenFromSession();
        if (null === $token) {
            throw $this->createNotFoundException('No reset password token found in the URL or in the session.');
        }

        try {
            /** @var User|Moderator|OrganisationUser $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('error', sprintf(
                '%s - %s',
                $this->translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_VALIDATE, [], 'ResetPasswordBundle'),
                $this->translator->trans($e->getReason(), [], 'ResetPasswordBundle')
            ));

            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Un token ne doit servir qu'une seule fois
            $this->resetPasswordHelper->removeResetRequest($token);

            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $user->definePassword($passwordHasher->hashPassword($user, $plainPassword));
            $this->entityManager->flush();

            $this->cleanSessionAfterReset();
            $this->addFlash('success', $this->translator->trans('front.forgotpassword.done'));

            // Les modérateurs et membres d'organisation se connectent sur l'admin
            if ($user instanceof Moderator || $user instanceof OrganisationUser) {
                return $this->redirectToRoute('admin_login');
            }

            return $this->redirectToRoute('app_home');
        }

        return $this->render('reset_password/reset.html.twig', [
            'resetForm' => $form,
        ]);
    }

    private function sendPasswordResetEmail(string $emailAddress): ?ResetPasswordToken
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $emailAddress])
            ?? $this->entityManager->getRepository(Moderator::class)->findOneBy(['email' => $emailAddress])
            ?? $this->entityManager->getRepository(OrganisationUser::class)->findOneBy(['email' => $emailAddress]);

        if (null === $user) {
            return null;
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface) {
            // Ex : trop de demandes rapprochées. On ne le signale pas pour ne pas révéler l'existence du compte.
            return null;
        }

        $this->mailer->send((new TemplatedEmail())
            ->from(new Address('no-reply@velo-cite.org', 'Velo-Cité'))
            ->to((string) $user->getEmail())
            ->subject($this->translator->trans('front.forgotpassword.email.yourPasswordResetRequest'))
            ->htmlTemplate('reset_password/email.html.twig')
            ->context([
                'resetToken' => $resetToken,
            ])
        );

        return $resetToken;
    }
}
