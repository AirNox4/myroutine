<?php

namespace App\Controller;

use App\Repository\EarlyAccessSignupRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PageController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(EarlyAccessSignupRepository $signups): Response
    {
        return $this->render('page/home.html.twig', [
            'signup_count' => $signups->count([]),
        ]);
    }

    #[Route('/fonctionnalites', name: 'features', methods: ['GET'])]
    public function features(): Response
    {
        return $this->render('page/features.html.twig');
    }

    #[Route('/confidentialite', name: 'privacy', methods: ['GET'])]
    public function privacy(): Response
    {
        return $this->render('page/privacy.html.twig');
    }
}
