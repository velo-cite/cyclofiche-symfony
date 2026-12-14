<?php

namespace App\Controller;

use App\Entity\User;
use App\Model\User\PasswordChanged;
use App\Model\User\ProfileUpdated;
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
