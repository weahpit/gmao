<?php
namespace App\Command;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
#[AsCommand(name:'app:informatique:etat',description:'Diagnostic en lecture seule des tables et prérequis du parc informatique V69.')]
final class EtatParcInformatiqueCommand extends Command
{
    public function __construct(private EntityManagerInterface $em) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int {
        $io=new SymfonyStyle($input,$output);$io->title('Parc informatique — diagnostic sans écriture');
        try {
            $sm=$this->em->getConnection()->createSchemaManager();$rows=[];$ok=true;
            foreach(['equipement','services','user','maintenance.gmao_dossier','maintenance.it_materiel','maintenance.it_affectation','maintenance.it_licence','maintenance.it_installation','maintenance.it_journal'] as $table){$present=$sm->tablesExist([$table]);$rows[]=[$table,$present?'Présente':'Absente'];$ok=$ok&&$present;}
            $io->table(['Table','État'],$rows);
            if(!$ok){$io->warning('Vérifier les migrations détectées, puis appliquer Version20261202140000 après les prérequis. Ne pas utiliser doctrine:schema:update --force.');return Command::FAILURE;}
            $io->success('Tables présentes. La cohérence métier, les autorisations et les migrations restent à valider sur votre installation.');return Command::SUCCESS;
        }catch(\Throwable $e){$io->error($e->getMessage());return Command::FAILURE;}
    }
}
