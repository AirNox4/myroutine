<?php

namespace App\Controller;

use App\Entity\EarlyAccessSignup;
use App\Form\EarlyAccessType;
use App\Mailer\EarlyAccessMailer;
use App\Repository\EarlyAccessSignupRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/early-access')]
class EarlyAccessController extends AbstractController
{
    private const SESSION_KEY = 'early_access_signup';

    #[Route('', name: 'early_access', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        EarlyAccessSignupRepository $signups,
        EarlyAccessMailer $mailer,
    ): Response
    {
        $signup = new EarlyAccessSignup();
        $form = $this->createForm(EarlyAccessType::class, $signup);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($signup);
            $em->flush();

            $emailSent = $mailer->sendConfirmation($signup, $signups->positionOf($signup->getId()));

            $request->getSession()->set(self::SESSION_KEY, [
                'id' => $signup->getId(),
                'firstName' => $signup->getFirstName(),
                'platform' => $signup->getPlatform()->label(),
                'email' => $signup->getEmail(),
                'emailSent' => $emailSent,
            ]);

            return $this->redirectToRoute('early_access_thanks', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('early_access/index.html.twig', ['form' => $form]);
    }

    #[Route('/merci', name: 'early_access_thanks', methods: ['GET'])]
    public function thanks(Request $request, EarlyAccessSignupRepository $signups): Response
    {
        $signup = $request->getSession()->get(self::SESSION_KEY);
        if (null === $signup) {
            return $this->redirectToRoute('early_access');
        }

        return $this->render('early_access/thanks.html.twig', [
            'signup' => $signup,
            'position' => $signups->positionOf($signup['id']),
        ]);
    }
}
