<?php
declare(strict_types=1);
namespace App\Service\Notifications;
use App\Entity\Reunion\Reunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Email;
final class PiecesJointesNotifications
{
    public function __construct(private EntityManagerInterface $em,#[Autowire('%kernel.project_dir%')] private string $projectDir,#[Autowire('%reunion_comptes_rendus%')] private string $dossier) {}
    public function joindre(Email $message,array $pieces): void
    {
        foreach($pieces as $p) {
            if(($p['type']??'')==='reunion') {
                $reunion=$this->em->getRepository(Reunion::class)->find($p['id']);
                if(!$reunion || !$reunion->isCloturee() || !$reunion->getCompteRendu())throw new \RuntimeException('Compte rendu en attente.');
                $base=realpath($this->projectDir.'/public/'.trim($this->dossier,'/'));
                $path=$base?realpath($base.'/'.basename($reunion->getCompteRendu())):false;
                if(!$base||!$path||!str_starts_with($path,$base.DIRECTORY_SEPARATOR)||!is_file($path))throw new \RuntimeException('Compte rendu indisponible.');
                $bytes=file_get_contents($path);$nom='Compte-rendu-reunion.pdf';
            } else {
                $bytes=base64_decode($p['base64']??'',true);$nom=basename($p['nom']??'Rapport.pdf');
            }
            if(!is_string($bytes)||!str_starts_with($bytes,'%PDF-'))throw new \RuntimeException('PDF invalide.');
            $message->attach($bytes,$nom,'application/pdf');
        }
    }
}
