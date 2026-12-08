<?php

declare(strict_types=1);
namespace App\Command;
use App\Service\Notifications\ProgrammationNotifications;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:notifications:envoyer',description:'Envoyer les notifications programmées DA / stocks PDR / bons de sortie via le transport LWS existant.')]
final class EnvoyerNotificationsCommand extends Command
{
    public function __construct(private ProgrammationNotifications $notifications) { parent::__construct(); }
    protected function configure(): void { $this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Nombre maximum de messages à traiter','50'); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        try {
            $r=$this->notifications->envoyer((int)$input->getOption('limit'));
            $output->writeln(sprintf('%d e-mail(s) envoyé(s), %d échec(s) avec nouvelle tentative, %d ignoré(s).',$r['envoyes'],$r['echecs'],$r['ignores']));
            return $r['echecs']?Command::FAILURE:Command::SUCCESS;
        } catch(\Throwable) {
            $output->writeln('Envoi impossible : vérifier la migration V90, la base et la configuration SMTP LWS sur le serveur. Aucun détail de connexion n’est affiché.');
            return Command::FAILURE;
        }
    }
}
