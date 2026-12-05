<?php

namespace App\Command;

use App\Entity\Admin;
use App\Repository\AdminRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The password is only asked interactively, so that it never ends up in the shell history.
 */
#[AsCommand(name: 'app:create-admin', description: 'Creates an administrator account, or changes the password of an existing one.')]
final class CreateAdminCommand
{
    private const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly AdminRepository $admins,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument(description: 'Email address used to log in')] string $email): int
    {
        $email = mb_strtolower(trim($email));
        if (\count($this->validator->validate($email, new Email()))) {
            $io->error(\sprintf('"%s" is not a valid email address.', $email));

            return Command::FAILURE;
        }

        $admin = $this->admins->findOneBy(['email' => $email]);
        $isNew = null === $admin;
        $admin ??= (new Admin())->setEmail($email);

        $password = $io->askHidden(
            \sprintf('Password (%d characters minimum)', self::MIN_PASSWORD_LENGTH),
            static function (?string $value): string {
                if (mb_strlen((string) $value) < self::MIN_PASSWORD_LENGTH) {
                    throw new \RuntimeException(\sprintf('The password must contain at least %d characters.', self::MIN_PASSWORD_LENGTH));
                }

                return $value;
            },
        );
        if ($io->askHidden('Repeat the password') !== $password) {
            $io->error('The two passwords are different.');

            return Command::FAILURE;
        }

        $admin->setPassword($this->hasher->hashPassword($admin, $password));
        $this->em->persist($admin);
        $this->em->flush();

        $io->success($isNew
            ? \sprintf('Administrator %s created. Log in at /admin/connexion.', $email)
            : \sprintf('Password of %s changed.', $email));

        return Command::SUCCESS;
    }
}
