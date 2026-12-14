<?php

namespace App\Controller\Admin;

use App\Entity\Issue;
use App\Entity\User;
use App\Form\UserType;
use App\Repository\IssueRepository;
use App\Repository\UserRepository;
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
    public function show(User $user, IssueRepository $issueRepository): Response
    {
        $issues = $issueRepository->findForUser($user);

        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
            'issues' => $issues,
            // points de la carte (positions invalides filtrées côté carte, comme sur le front)
            'mapPoints' => array_map(fn (Issue $issue) => [
                'id' => $issue->getId(),
                'title' => $issue->getTitle() ?: $issue->getCategory()?->getLibelle(),
                'location' => $issue->getLocation(),
                'state' => $issue->getState(),
                'stateLabel' => $issue->getStateLabel(),
                'url' => $this->generateUrl('app_admin_issue_show', ['id' => $issue->getId()]),
            ], $issues),
        ]);
    }
}
