<?php

namespace App\Command;

use App\Entity\Formation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'app:update-formation-status',
    description: 'Met à jour le statut des formations selon la période.'
)]
class UpdateFormationStatusCommand extends Command
{
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct();
        $this->em = $em;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repo = $this->em->getRepository(Formation::class);
        $formations = $repo->findAll();
        $now = new \DateTime();
        $updated = 0;
        foreach ($formations as $formation) {
            if ($formation->getDateDebut() && $formation->getDateFin()) {
                if ($now < $formation->getDateDebut()) {
                    $newStatut = 'en attente';
                } elseif ($now >= $formation->getDateDebut() && $now <= $formation->getDateFin()) {
                    $newStatut = 'debuter';
                } elseif ($now > $formation->getDateFin()) {
                    $newStatut = 'terminer';
                } else {
                    $newStatut = $formation->getStatut();
                }
                if ($formation->getStatut() !== $newStatut) {
                    $formation->setStatut($newStatut);
                    $updated++;
                }
            }
        }
        $this->em->flush();
        $output->writeln("$updated formation(s) mise(s) à jour.");
        return Command::SUCCESS;
    }
}
