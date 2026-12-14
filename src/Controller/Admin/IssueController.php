<?php

namespace App\Controller\Admin;

use App\Entity\Issue;
use App\Form\Admin\IssueControlType;
use App\Form\Admin\IssueTransitionType;
use App\Model\Admin\IssueControlled;
use App\Model\Admin\IssueFilter;
use App\Model\Issue\IssueStatut;
use App\Model\Issue\IssueTransition;
use App\Repository\IssueCategoryRepository;
use App\Repository\IssueRepository;
use App\Security\Voter\IssueVoter;
use App\Service\IssueCsvExporter;
use App\Service\IssueMapPoints;
use App\Service\NearbyIssueFinder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Workflow\WorkflowInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/issue')]
final class IssueController extends AbstractController
{
    public function __construct(
        private WorkflowInterface $cycloficheStateMachine,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(name: 'app_admin_issue_index', methods: ['GET'])]
    public function index(Request $request, IssueRepository $issueRepository, IssueCategoryRepository $categoryRepository): Response
    {
        $filter = $this->filterFor($request);

        return $this->render('admin/issue/index.html.twig', [
            'issues' => $issueRepository->findForAdmin($filter),
            'filter' => $filter,
            'cities' => $issueRepository->findCities(),
            'categories' => $categoryRepository->findBy([], ['libelle' => 'ASC']),
            'states' => IssueStatut::cases(),
        ]);
    }

    #[Route(path: '/export', name: 'app_admin_issue_export', methods: ['GET'])]
    public function export(Request $request, IssueRepository $issueRepository, IssueCsvExporter $exporter): Response
    {
        $issues = $issueRepository->findForAdmin($this->filterFor($request));

        $response = new Response($exporter->export($issues));
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            sprintf('cyclofiches-%s.csv', date('Y-m-d')),
        ));

        return $response;
    }

    #[Route(path: '/{id}', name: 'app_admin_issue_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Issue $issue, NearbyIssueFinder $nearbyIssueFinder, IssueRepository $issueRepository, IssueMapPoints $mapPoints): Response
    {
        $this->denyAccessUnlessGranted(IssueVoter::VIEW, $issue);

        // fiches du même cycliste, limitées à celles que l'utilisateur du back-office peut consulter
        $reporterIssues = array_values(array_filter(
            $issueRepository->findForReporter($issue->getCreator(), $issue->getEmail()),
            fn (Issue $reporterIssue) => $this->isGranted(IssueVoter::VIEW, $reporterIssue),
        ));

        return $this->render('admin/issue/show.html.twig', [
            'issue' => $issue,
            'nearbyIssues' => $nearbyIssueFinder->findNear((string) $issue->getLocation(), exclude: $issue),
            'reporterIssues' => $reporterIssues,
            'reporterMapPoints' => $mapPoints->build($reporterIssues, $issue),
        ]);
    }

    /**
     * Les agents de la collectivité ne voient que les fiches qui leur ont été transmises.
     */
    private function filterFor(Request $request): IssueFilter
    {
        $filter = IssueFilter::fromRequest($request);

        return $this->isGranted('ROLE_MODERATOR') ? $filter : $filter->forOrganisation();
    }

    #[Route(path: '/{id}/edit', name: 'app_admin_issue_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MODERATOR')]
    public function edit(Request $request, Issue $issue, EntityManagerInterface $entityManager): Response
    {
        $controlled = new IssueControlled($issue->getTitle(), $issue->getCategory());
        $form = $this->createForm(IssueControlType::class, $controlled);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $issue->control($controlled->title, $controlled->category);
            $entityManager->flush();
            $this->addFlash('success', $this->translator->trans('admin.issue.controlled'));

            return $this->redirectToRoute('app_admin_issue_show', ['id' => $issue->getId()]);
        }

        return $this->render('admin/issue/edit.html.twig', [
            'issue' => $issue,
            'form' => $form,
        ]);
    }

    #[Route(path: '/{id}/transition/{transition}', name: 'app_admin_issue_transition', methods: ['GET', 'POST'])]
    public function transition(Request $request, Issue $issue, string $transition, EntityManagerInterface $entityManager): Response
    {
        if (!$this->cycloficheStateMachine->can($issue, $transition)) {
            $this->addFlash('error', $this->translator->trans('admin.issue.transition.forbidden'));

            return $this->redirectToRoute('app_admin_issue_show', ['id' => $issue->getId()]);
        }

        $issueTransition = new IssueTransition($transition);
        $form = $this->createForm(IssueTransitionType::class, $issueTransition);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->cycloficheStateMachine->apply($issue, $transition, ['comment' => $issueTransition->comment]);
            $entityManager->flush();

            $this->addFlash('success', $this->translator->trans('admin.issue.transition.done', ['%state%' => $issue->getStateLabel()]));

            return $this->redirectToRoute('app_admin_issue_show', ['id' => $issue->getId()]);
        }

        return $this->render('admin/issue/transition.html.twig', [
            'issue' => $issue,
            'transition' => $transition,
            'form' => $form,
        ]);
    }
}
