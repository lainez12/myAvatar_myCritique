<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'user:delete',
    description: 'Supprime un utilisateur à partir de son login',
)]
class DeleteUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('login', InputArgument::REQUIRED, 'login de l\'utilisateur à supprimer')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $login = $input->getArgument('login');

        // Recherche de l'utilisateur
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['login' => $login]);

        if (!$user) {
            $io->error(sprintf('Aucun utilisateur trouvé avec l\'login "%s".', $login));
            return Command::FAILURE;
        }

        // Confirmation de la suppression
        $helper = $this->getHelper('question');
        $question = new ConfirmationQuestion(
            sprintf('Êtes-vous sûr de vouloir supprimer l\'utilisateur "%s" ? (y/N) ', $login),
            false
        );

        if (!$helper->ask($input, $output, $question)) {
            $io->warning('Suppression annulée.');
            return Command::SUCCESS;
        }

        // Suppression de l'utilisateur
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        $io->success(sprintf('Utilisateur "%s" supprimé avec succès.', $login));

        return Command::SUCCESS;
    }
}