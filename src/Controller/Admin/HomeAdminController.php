<?php

namespace App\Controller\Admin;

use App\Service\IssueStatistics;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/')]
final class HomeAdminController extends AbstractController
{
    #[Route(name: 'app_admin_index', methods: ['GET'])]
    public function index(IssueStatistics $statistics): Response
    {
        return $this->render('admin/index.html.twig', [
            'stats' => $statistics->compute(),
            'lateResponseDays' => IssueStatistics::LATE_RESPONSE_DAYS,
        ]);
    }
}
