<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\IssueRepository;
use App\Repository\UserRepository;
use App\Service\AccountDeleter;
use App\Service\IssueMapPoints;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/user')]
final class UserController extends AbstractController
{
    #[Route(name: 'app_admin_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_admin_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(UserType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = User::create($form->getData());
            // Mot de passe aléatoire inutilisable : l'utilisateur définit le sien via "mot de passe oublié"
            $user->definePassword($passwordHasher->hashPassword($user, bin2hex(random_bytes(32))));
            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/user/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_user_show', methods: ['GET'])]
    public function show(User $user, IssueRepository $issueRepository, IssueMapPoints $mapPoints): Response
    {
        $issues = $issueRepository->findForUser($user);

        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
            'issues' => $issues,
            'mapPoints' => $mapPoints->build($issues),
        ]);
    }

    /**
     * Suppression d'un compte à la demande de la personne (RGPD) : fiches conservées mais anonymisées.
     */
    #[Route('/{id}/delete', name: 'app_admin_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, AccountDeleter $accountDeleter): Response
    {
        if ($this->isCsrfTokenValid('delete-user'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $accountDeleter->delete($user);
            $this->addFlash('success', 'Compte supprimé : ses cyclofiches sont conservées, sans données personnelles.');
        }

        return $this->redirectToRoute('app_admin_user_index', [], Response::HTTP_SEE_OTHER);
    }
}
