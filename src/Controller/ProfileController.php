<?php

namespace App\Controller;

use App\Entity\User;
use App\Model\User\PasswordChanged;
use App\Model\User\ProfileUpdated;
use App\Security\EmailVerifier;
use App\Service\AccountDeleter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * « Mon compte » : informations personnelles et mot de passe du cycliste connecté.
 */
#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->profile($user));
    }

    #[Route('/api/me', name: 'api_me_update', methods: ['PATCH'])]
    public function update(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $data = $request->toArray();
        $profile = new ProfileUpdated(
            trim((string) ($data['firstname'] ?? '')),
            trim((string) ($data['lastname'] ?? '')),
            trim((string) ($data['phone'] ?? '')) ?: null,
        );

        $violations = $this->validator->validate($profile);
        if (count($violations) > 0) {
            return $this->errors($violations);
        }

        $user->updateProfile($profile->firstname, $profile->lastname, $profile->phone);
        $this->entityManager->flush();

        return $this->json($this->profile($user));
    }

    /**
     * Nouvel envoi de l'email de confirmation (lien perdu ou expiré).
     */
    #[Route('/api/me/verification-email', name: 'api_me_verification_email', methods: ['POST'])]
    public function resendVerificationEmail(#[CurrentUser] User $user, EmailVerifier $emailVerifier): JsonResponse
    {
        if ($user->isVerified()) {
            return $this->json(['error' => 'Votre adresse email est déjà confirmée.'], 409);
        }

        $emailVerifier->sendAccountConfirmation($user);

        return $this->json(['message' => 'Un nouvel email de confirmation vous a été envoyé.']);
    }

    /**
     * Suppression du compte (RGPD), après saisie du mot de passe.
     */
    #[Route('/api/me', name: 'api_me_delete', methods: ['DELETE'])]
    public function delete(Request $request, #[CurrentUser] User $user, UserPasswordHasherInterface $hasher, AccountDeleter $accountDeleter): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?: [];
        if (!$hasher->isPasswordValid($user, (string) ($data['password'] ?? ''))) {
            return $this->json(['error' => 'Mot de passe incorrect.'], 403);
        }

        $accountDeleter->delete($user);

        return new JsonResponse(null, 204);
    }

    #[Route('/api/me/password', name: 'api_me_password', methods: ['POST'])]
    public function changePassword(Request $request, #[CurrentUser] User $user, UserPasswordHasherInterface $hasher): JsonResponse
    {
        $data = $request->toArray();
        $change = new PasswordChanged((string) ($data['currentPassword'] ?? ''), (string) ($data['newPassword'] ?? ''));

        $violations = $this->validator->validate($change);
        if (count($violations) > 0) {
            return $this->errors($violations);
        }

        $user->definePassword($hasher->hashPassword($user, $change->newPassword));
        $this->entityManager->flush();

        return $this->json(['message' => 'Mot de passe modifié.']);
    }

    /**
     * @return array<string, string|null>
     */
    private function profile(User $user): array
    {
        return [
            'email' => $user->getEmail(),
            'firstname' => $user->getFirstname(),
            'lastname' => $user->getLastname(),
            'phone' => $user->getPhone(),
            'verified' => $user->isVerified(),
        ];
    }

    private function errors(ConstraintViolationListInterface $violations): JsonResponse
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return $this->json(['error' => 'Certaines informations sont invalides.', 'errors' => $errors], 422);
    }
}
