<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'user:create',
    description: 'Crée un nouvel utilisateur',
)]
class CreateUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('login', InputArgument::OPTIONAL, 'Login de l\'utilisateur')
            ->addArgument('email', InputArgument::OPTIONAL, 'Email de l\'utilisateur')
            ->addArgument('password', InputArgument::OPTIONAL, 'Mot de passe de l\'utilisateur')
            ->addOption('admin', 'a', InputOption::VALUE_NONE, 'Créer un utilisateur administrateur')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $helper = $this->getHelper('question');

        $login = $input->getArgument('login');
        if (!$login) {
            $question = new Question('Login de l\'utilisateur: ');
            $question->setValidator(function ($answer) {
                if (empty($answer)) {
                    throw new \RuntimeException('Le login ne peut pas être vide.');
                }
                return $answer;
            });
            $login = $helper->ask($input, $output, $question);
        }

        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['login' => $login]);
        if ($existingUser) {
            $io->error('Un utilisateur avec ce login existe déjà.');
            return Command::FAILURE;
        }

        $email = $input->getArgument('email');
        if (!$email) {
            $question = new Question('Email de l\'utilisateur: ');
            $question->setValidator(function ($answer) {
                if (!filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                    throw new \RuntimeException('L\'email n\'est pas valide.');
                }
                return $answer;
            });
            $email = $helper->ask($input, $output, $question);
        }

        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existingUser) {
            $io->error('Un utilisateur avec cet email existe déjà.');
            return Command::FAILURE;
        }

        $password = $input->getArgument('password');
        if (!$password) {
            $question = new Question('Mot de passe: ');
            $question->setHidden(true);
            $question->setHiddenFallback(false);
            $question->setValidator(function ($answer) {
                if (empty($answer)) {
                    throw new \RuntimeException('Le mot de passe ne peut pas être vide.');
                }
                return $answer;
            });
            $password = $helper->ask($input, $output, $question);
        }

        $isAdmin = $input->getOption('admin');
        if (!$isAdmin && !$input->getArgument('login')) {
            $question = new ChoiceQuestion(
                'Type d\'utilisateur (par défaut: normal)',
                ['normal', 'administrateur'],
                0
            );
            $roleChoice = $helper->ask($input, $output, $question);
            $isAdmin = ($roleChoice === 'administrateur');
        }

        $user = new User();
        $user->setLogin($login);
        $user->setEmail($email);

        $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);

        if ($isAdmin) {
            $user->setRoles(['ROLE_ADMIN']);
        } else {
            $user->setRoles(['ROLE_USER']);
        }
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf(
            'Utilisateur "%s" (%s) créé avec succès en tant que %s.',
            $login,
            $email,
            $isAdmin ? 'administrateur' : 'utilisateur normal'
        ));

        return Command::SUCCESS;
    }
}