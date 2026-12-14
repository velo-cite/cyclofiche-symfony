<?php

namespace App\Controller\Admin;

use App\Model\Admin\IssueFilter;
use App\Repository\IssueRepository;
use App\Service\IssueStatistics;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/')]
final class HomeAdminController extends AbstractController
{
    private const QUEUE_SIZE = 8;

    #[Route(name: 'app_admin_index', methods: ['GET'])]
    public function index(IssueStatistics $statistics, IssueRepository $issueRepository): Response
    {
        // « À traiter en priorité » : les plus anciennes d'abord — à modérer pour Vélo-Cité, transmises pour la collectivité
        $queueState = $this->isGranted('ROLE_MODERATOR') ? 'pending' : 'transmitted';
        $queue = array_slice($issueRepository->findForAdmin(new IssueFilter(state: $queueState, direction: 'asc')), 0, self::QUEUE_SIZE);

        return $this->render('admin/index.html.twig', [
            'stats' => $statistics->compute(),
            'lateResponseDays' => IssueStatistics::LATE_RESPONSE_DAYS,
            'queue' => $queue,
            'queueState' => $queueState,
        ]);
    }
}
