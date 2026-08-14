<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée un compte administrateur Stubborn.',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'name',
                null,
                InputOption::VALUE_REQUIRED,
                'Nom de l’administrateur'
            )
            ->addOption(
                'email',
                null,
                InputOption::VALUE_REQUIRED,
                'Adresse e-mail de l’administrateur'
            )
            ->addOption(
                'password',
                null,
                InputOption::VALUE_REQUIRED,
                'Mot de passe de l’administrateur'
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        $name = trim((string) $input->getOption('name'));
        $email = trim((string) $input->getOption('email'));
        $plainPassword = (string) $input->getOption('password');

        if ($name === '' || $email === '' || $plainPassword === '') {
            $io->error(
                'Les options --name, --email et --password sont obligatoires.'
            );

            return Command::FAILURE;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('L’adresse e-mail saisie est invalide.');

            return Command::FAILURE;
        }

        if (mb_strlen($plainPassword) < 6) {
            $io->error(
                'Le mot de passe doit contenir au moins 6 caractères.'
            );

            return Command::FAILURE;
        }

        $existingUser = $this->userRepository->findOneBy([
            'email' => $email,
        ]);

        if ($existingUser instanceof User) {
            $io->error(
                'Un utilisateur existe déjà avec cette adresse e-mail.'
            );

            return Command::FAILURE;
        }

        $admin = new User();

        $admin
            ->setName($name)
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN'])
            ->setDeliveryAddress(null)
            ->setIsVerified(true);

        $admin->setPassword(
            $this->passwordHasher->hashPassword(
                $admin,
                $plainPassword
            )
        );

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(
            sprintf(
                'Le compte administrateur "%s" a été créé avec succès.',
                $email
            )
        );

        return Command::SUCCESS;
    }
}