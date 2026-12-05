<?php

namespace App\Controller\Admin;

use App\Entity\Admin;
use App\Entity\EarlyAccessSignup;
use App\Enum\Platform;
use App\Repository\EarlyAccessSignupRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/inscrits')]
#[IsGranted('ROLE_ADMIN')]
class SignupController extends AbstractController
{
    private const PER_PAGE = 25;

    /** Values of the "status" query parameter. */
    private const STATUSES = ['a-inviter' => false, 'invites' => true];

    #[Route('', name: 'admin_signups', methods: ['GET'])]
    public function index(
        EarlyAccessSignupRepository $signups,
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] ?string $platform = null,
        #[MapQueryParameter] ?string $status = null,
        #[MapQueryParameter] int $page = 1,
    ): Response {
        $platformFilter = Platform::tryFrom((string) $platform);
        $status = \array_key_exists((string) $status, self::STATUSES) ? $status : null;
        $page = max(1, $page);
        $results = $signups->search($q, $platformFilter, self::STATUSES[(string) $status] ?? null, $page, self::PER_PAGE);
        $total = \count($results);

        return $this->render('admin/signups.html.twig', [
            'signups' => $results,
            'total_filtered' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'q' => $q,
            'platform' => $platformFilter,
            'status' => $status,
            'platforms' => Platform::cases(),
            'by_platform' => $signups->countByPlatform(),
            'total' => $signups->count([]),
            'invited' => $signups->countInvited(),
            'last_7_days' => $signups->countSince(new \DateTimeImmutable('-7 days')),
        ]);
    }

    #[Route('/export.csv', name: 'admin_signups_export', methods: ['GET'])]
    public function export(
        EarlyAccessSignupRepository $signups,
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] ?string $platform = null,
        #[MapQueryParameter] ?string $status = null,
    ): StreamedResponse {
        $rows = $signups->findForExport($q, Platform::tryFrom((string) $platform), self::STATUSES[(string) $status] ?? null);

        $response = new StreamedResponse(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM and ";" separator so that Excel (French locale) opens the file correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['N°', 'Prénom', 'E-mail', 'Appareil', 'Profil', 'Attentes', 'Inscrit le', 'Invité le', 'Invité par'], ';', escape: '');
            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->getId(),
                    $s->getFirstName(),
                    $s->getEmail(),
                    $s->getPlatform()->label(),
                    $s->getProfile()?->label() ?? '',
                    $s->getMotivation() ?? '',
                    $s->getCreatedAt()->format('d/m/Y H:i'),
                    $s->getInvitedAt()?->format('d/m/Y H:i') ?? '',
                    $s->getInvitedBy()?->getEmail() ?? '',
                ], ';', escape: '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="inscrits-myroutine-'.date('Y-m-d').'.csv"');

        return $response;
    }

    #[Route('/{id}/invitation', name: 'admin_signups_invite', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleInvitation(
        EarlyAccessSignup $signup,
        Request $request,
        EntityManagerInterface $em,
        #[CurrentUser] Admin $admin,
    ): Response {
        if (!$this->isCsrfTokenValid('invite-signup-'.$signup->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($signup->isInvited()) {
            $signup->cancelInvitation();
            $message = 'L’invitation de %s a été annulée.';
        } else {
            $signup->markInvited($admin);
            $message = '%s est marqué·e comme invité·e.';
        }
        $em->flush();

        $this->addFlash('success', \sprintf($message, $signup->getEmail()));

        return $this->backToList($request);
    }

    #[Route('/{id}/supprimer', name: 'admin_signups_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(EarlyAccessSignup $signup, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-signup-'.$signup->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $email = $signup->getEmail();
        $em->remove($signup);
        $em->flush();

        $this->addFlash('success', \sprintf('L’inscription de %s a été supprimée.', $email));

        return $this->backToList($request);
    }

    /**
     * Keeps the search, filters and page of the list. Only the query string is taken from the
     * form, never a full URL, so that the redirect cannot leave the site.
     */
    private function backToList(Request $request): RedirectResponse
    {
        parse_str($request->getPayload()->getString('_back'), $params);
        $params = array_intersect_key($params, array_flip(['q', 'platform', 'status', 'page']));

        return $this->redirectToRoute('admin_signups', array_filter($params, 'is_string'), Response::HTTP_SEE_OTHER);
    }
}
