<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Commande pour créer un utilisateur administrateur.
 */
#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée un utilisateur administrateur',
)]
class CreateAdminCommand extends Command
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
            ->addArgument('email', InputArgument::REQUIRED, 'Email de l\'administrateur')
            ->addArgument('password', InputArgument::REQUIRED, 'Mot de passe de l\'administrateur')
            ->addArgument('firstName', InputArgument::OPTIONAL, 'Prénom', 'Admin')
            ->addArgument('lastName', InputArgument::OPTIONAL, 'Nom', 'User')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Forcer la création même si l\'utilisateur existe déjà')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        $password = $input->getArgument('password');
        $firstName = $input->getArgument('firstName');
        $lastName = $input->getArgument('lastName');
        $force = $input->getOption('force');

        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)->findOneByEmail($email);
        
        if ($existingUser && !$force) {
            $io->error("Un utilisateur avec l'email '{$email}' existe déjà. Utilisez --force pour le remplacer.");
            return Command::FAILURE;
        }

        if ($existingUser && $force) {
            $user = $existingUser;
            $io->warning("Mise à jour de l'utilisateur existant '{$email}'");
        } else {
            $user = new User();
            $user->setEmail($email);
            $io->info("Création d'un nouvel administrateur '{$email}'");
        }

        // Définir les informations
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            $user->setRoles([User::ROLE_ADMIN]);
            $user->setIsActive(true);
            // Valider automatiquement l'email pour les admins créés via commande
            $user->setEmailVerifiedAt(new \DateTime());

        // Enregistrer
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success([
            "✅ Administrateur créé avec succès !",
            "",
            "Email: {$email}",
            "Prénom: {$firstName}",
            "Nom: {$lastName}",
            "Rôle: ROLE_ADMIN",
            "",
            "Vous pouvez maintenant vous connecter avec ces identifiants."
        ]);

        return Command::SUCCESS;
    }
}
