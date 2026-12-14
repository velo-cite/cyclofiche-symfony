<?php

namespace App\Controller\Admin;

use App\Entity\Organisation;
use App\Form\OrganisationType;
use App\Model\Admin\OrganisationCreated;
use App\Repository\OrganisationRepository;
use App\Repository\OrganisationUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/organisation')]
final class OrganisationController extends AbstractController
{
    #[Route(name: 'app_admin_organisation_index', methods: ['GET'])]
    public function index(OrganisationRepository $organisationRepository): Response
    {
        return $this->render('admin/organisation/index.html.twig', [
            'organisations' => $organisationRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_admin_organisation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(OrganisationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $organisationCreated = $form->getData();
            $organisation = Organisation::create($organisationCreated);
            $entityManager->persist($organisation);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_organisation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/organisation/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_organisation_show', methods: ['GET'])]
    public function show(Organisation $organisation, OrganisationUserRepository $organisationUserRepository): Response
    {
        return $this->render('admin/organisation/show.html.twig', [
            'organisation' => $organisation,
            'organisation_users' => $organisationUserRepository->findBy([
                'organisation' => $organisation,
            ]),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_organisation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Organisation $organisation, EntityManagerInterface $entityManager): Response
    {
        $organisationUpdated = new OrganisationCreated($organisation->getLibelle());
        $form = $this->createForm(OrganisationType::class, $organisationUpdated);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $organisation->update($organisationUpdated);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_organisation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/organisation/edit.html.twig', [
            'organisation' => $organisation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_organisation_delete', methods: ['POST'])]
    public function delete(Request $request, Organisation $organisation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$organisation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($organisation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_admin_organisation_index', [], Response::HTTP_SEE_OTHER);
    }
}
