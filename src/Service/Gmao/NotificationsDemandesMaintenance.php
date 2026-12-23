<?php
namespace App\Service\Gmao;

use App\Entity\Gmao\Dossier;
use App\Entity\Notification\AlerteInterne;
use App\Entity\User;
use App\Service\Notifications\{LiensEmailsNotifications,ProgrammationNotifications};
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use App\Service\Chat\NotificationPush;

/**
 * Notifications des demandes d'intervention.
 * - le demandeur reçoit un e-mail et une alerte interne à chaque étape ;
 * - les responsables de la maintenance et les responsables du service concerné
 *   sont destinataires des créations et des changements d'état.
 * Une notification ne doit jamais faire échouer l'opération métier.
 */
final class NotificationsDemandesMaintenance
{
    public const CODE = 'GM_DEMANDE_MAINTENANCE';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProgrammationNotifications $mails,
        private readonly LoggerInterface $logger,
        private readonly NotificationPush $push,
    ) {}

    public function notifier(Dossier $d, string $etape, string $titre, string $detail = ''): void
    {
        try {
            $destinataires = $this->destinataires($d);
            if (!$destinataires) {
                return;
            }

            $reference = $d->getReference();
            $evenement = $reference.'|'.$etape.'|'.bin2hex(random_bytes(6));
            $lien = LiensEmailsNotifications::url(self::CODE);
            $contenu = "Bonjour,\n\n".$titre."\n\n"
                ."Demande : ".$reference."\n"
                ."Sujet : ".$d->getSujet()."\n"
                ."Statut : ".$d->getStatutLabel()."\n"
                ."Demandeur : ".$d->getDemandeur()."\n"
                ."Service : ".($d->getService() !== '' ? $d->getService() : 'Non renseigné')."\n"
                .($detail !== '' ? "Détail : ".$detail."\n" : '')
                ."\nSuivi : ".$lien."\n\n"
                ."CITRAC GMAO";

            $emails = [];
            foreach ($destinataires as $row) {
                $emails[$row['email']] = $row['email'];
            }
            $this->mails->programmerAux(
                self::CODE,
                $evenement,
                array_values($emails),
                'CITRAC GMAO — '.$titre.' — '.$reference,
                $contenu
            );

            $cle = self::CODE.'|'.hash('sha256', $evenement);
            $db = $this->em->getConnection();
            foreach ($destinataires as $row) {
                $user = $row['user'];
                if (!$user->getId()) {
                    continue;
                }
                if ($db->fetchOne('SELECT id FROM public.citrac_alerte_interne WHERE cle=? AND user_id=?', [$cle, (string) $user->getId()])) {
                    continue;
                }
                $this->em->persist(new AlerteInterne(
                    self::CODE,
                    $evenement,
                    $user->getId(),
                    'Demande '.$reference.' · '.$titre,
                    (string) $d->getId()
                ));
            }
            $this->em->flush();
            $users=array_map(static fn(array $row)=>$row['user'],$destinataires);
            $this->push->envoyer($users,'CITRAC GMAO — '.$titre,'Demande '.$reference.' · '.$titre,['type'=>'gmao','demande_id'=>(string)$d->getId(),'reference'=>(string)$reference,'titre'=>'CITRAC GMAO — '.$titre,'corps'=>'Demande '.$reference.' · '.$titre]);
        } catch (\Throwable $e) {
            $this->logger->warning('Notification demande maintenance non enregistrée : '.$e->getMessage(), ['demande' => $d->getReference()]);
        }
    }

    /** @return list<array{user:User,email:string}> */
    private function destinataires(Dossier $d): array
    {
        $service = mb_strtolower(trim($d->getService()));
        $demandeur = mb_strtolower(trim($d->getDemandeur()));
        $out = [];
        foreach ($this->em->getRepository(User::class)->findAll() as $u) {
            if (!$u->getId() || !$u->isActive() || $u->isBloque()) {
                continue;
            }
            $email = strtolower(trim((string) $u->getEmail()));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $roles = $u->getRoles();
            $estDemandeur = $email === $demandeur;
            $estResponsableMaintenance = in_array('ROLE_RESPONSABLE_MAINTENANCE', $roles, true) || in_array('ROLE_ADMIN', $roles, true);
            $estResponsableService = false;
            $libelleService = $u->getCodeService()?->getLibelle();
            if ($service !== '' && $libelleService && mb_strtolower(trim((string) $libelleService)) === $service) {
                foreach ($roles as $role) {
                    if (str_contains($role, 'RESPONSABLE') || str_contains($role, 'DIRECTEUR') || str_contains($role, 'CHEF')) {
                        $estResponsableService = true;
                        break;
                    }
                }
            }
            if ($estDemandeur || $estResponsableMaintenance || $estResponsableService) {
                $out[] = ['user' => $u, 'email' => $email];
            }
        }
        return $out;
    }
}
