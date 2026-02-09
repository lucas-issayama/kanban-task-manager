<?php

namespace App\Controller;

use App\Repository\BoardRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function index(BoardRepository $boardRepository): Response
    {
        $boards = $boardRepository->findByOwner($this->getUser());

        return $this->render('dashboard/index.html.twig', [
            'boards' => $boards,
        ]);
    }
}
