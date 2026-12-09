<?php
declare(strict_types=1);
namespace App\Controller\Notifications;
use App\Service\Notifications\LiensEmailsNotifications;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Point d'entrée de consultation seulement. Les contrôleurs cibles gardent leurs contrôles. */
final class ConsulterNotificationController extends AbstractController
{
    #[Route('/notifications/consulter/{code}', name:'app_notification_consulter', methods:['GET'])]
    public function consulter(string $code): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        $route = LiensEmailsNotifications::DESTINATIONS[$code] ?? null;
        if ($route === null) throw $this->createNotFoundException('Rubrique inconnue.');
        // Choix de la liste selon les droits du compte connecté, jamais selon l'e-mail.
        if (str_starts_with($code, 'DA_')) {
            if ($this->isGranted('ROLE_DG')) $route = 'da_direction';
            elseif ($this->isGranted('ROLE_PDR')) $route = 'da_magasin';
            else $route = 'da_mes_demandes';
        }
        if (str_starts_with($code, 'BS_')) {
            if ($this->isGranted('ROLE_DG')) $route = $code === 'BS_CREATION' ? 'app_bons_a_signer' : 'app_bons_signes';
            elseif ($this->isGranted('ROLE_PDR')) $route = 'app_magasin_bons_valides';
            else throw $this->createAccessDeniedException('Accès aux bons PDR non autorisé.');
        }
        if ($code === 'DG_JOURNAL') $this->denyAccessUnlessGranted('ROLE_DG');
        if (str_starts_with($code, 'REU_')) $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $response = $this->redirectToRoute($route);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        return $response;
    }
}
