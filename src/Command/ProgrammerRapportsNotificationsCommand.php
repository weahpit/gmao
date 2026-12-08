<?php
declare(strict_types=1);
namespace App\Command;
use App\Entity\Notification\EvenementNotification;
use App\Service\Notifications\{ProgrammationNotifications,RapportsNotifications,ModelesEmails};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:notifications:rapports',description:'Programmer les PDF quotidiens et hebdomadaires (V91).')]
final class ProgrammerRapportsNotificationsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em,private ProgrammationNotifications $notifications,private RapportsNotifications $rapports) { parent::__construct(); }
    protected function configure(): void
    {
        $this->addOption('heure',null,InputOption::VALUE_REQUIRED,'Heure quotidienne et hebdomadaire (0-23)','18');
        $this->addOption('jour',null,InputOption::VALUE_REQUIRED,'Jour hebdomadaire ISO (lundi=1, dimanche=7)','1');
        $this->addOption('timezone',null,InputOption::VALUE_REQUIRED,'Fuseau métier','Africa/Abidjan');
    }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        try {
            $heure=filter_var($input->getOption('heure'),FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>23]]);
            $jour=filter_var($input->getOption('jour'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>7]]);
            if($heure===false||$jour===false)throw new \InvalidArgumentException('Horaire invalide.');
            $date=new \DateTimeImmutable('now',new \DateTimeZone((string)$input->getOption('timezone')));
            if((int)$date->format('G')<$heure){$output->writeln('Aucune édition due avant l’heure configurée.');return Command::SUCCESS;}
            $tasks=[['DEC_RAPPORT_STOCK','jour-'.$date->format('Y-m-d'),'Détail quotidien',fn()=>$this->rapports->stock(true,$date)]];
            if((int)$date->format('N')===$jour) {
                $tasks[]=['DEC_RAPPORT_STOCK','semaine-'.$date->format('o-W'),'Consolidé hebdomadaire',fn()=>$this->rapports->stock(false,$date)];
                $tasks[]=['EMB_RAPPORT_HEBDO','semaine-'.$date->format('o-W'),'OT / CV détaillés et consolidés',fn()=>$this->rapports->embarquements($date)];
            }
            $total=0;
            foreach($tasks as [$code,$periode,$format,$build]) {
                $total+=$this->em->wrapInTransaction(function()use($code,$periode,$format,$build,$date):int {
                    $db=$this->em->getConnection();
                    // Sérialise les planificateurs concurrents jusqu’au commit des PDF et de la file.
                    $db->fetchOne('SELECT pg_advisory_xact_lock(912026, 91)');
                    $key=$code.'|'.$periode;
                    if($db->fetchOne('SELECT cle FROM public.notification_evenement WHERE cle=?',[$key])||!$this->notifications->destinataires($code))return 0;
                    $pieces=$build();$m=ModelesEmails::rendre($code,['periode'=>$date->format('d/m/Y H:i T'),'format'=>$format]);
                    $mails=$this->notifications->programmer($code,$periode,$m['sujet'],$m['contenu'],null,$pieces);
                    if($mails)$this->em->persist(new EvenementNotification($key));
                    return count($mails);
                });
            }
            $output->writeln($total.' e-mail(s) avec PDF programmés ; lancer la commande d’envoi pour les livrer.');return Command::SUCCESS;
        } catch(\Throwable) {
            $output->writeln('Programmation PDF impossible : vérifier les migrations V90/V91, le fuseau, les données et le moteur PDF. Aucun envoi confirmé.');return Command::FAILURE;
        }
    }
}
