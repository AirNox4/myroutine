<?php

namespace App\Entity;

use App\Enum\Platform;
use App\Enum\Profile;
use App\Repository\EarlyAccessSignupRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EarlyAccessSignupRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse est déjà inscrite à l’accès anticipé.')]
class EarlyAccessSignup
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Indique ton prénom.')]
    #[Assert\Length(max: 50, maxMessage: '50 caractères maximum.')]
    private ?string $firstName = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Indique ton adresse e-mail.')]
    #[Assert\Email(message: 'Cette adresse e-mail n’est pas valide.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column(enumType: Platform::class)]
    #[Assert\NotNull(message: 'Choisis ton appareil.')]
    private ?Platform $platform = null;

    #[ORM\Column(nullable: true, enumType: Profile::class)]
    private ?Profile $profile = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 500, maxMessage: '500 caractères maximum.')]
    private ?string $motivation = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $invitedAt = null;

    // SET NULL: deleting an admin account must not delete the signups this admin invited.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Admin $invitedBy = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = null === $firstName ? null : trim($firstName);

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    // Lowercased so that the unique constraint also catches "Toi@Mail.com" vs "toi@mail.com".
    public function setEmail(?string $email): static
    {
        $this->email = null === $email ? null : mb_strtolower(trim($email));

        return $this;
    }

    public function getPlatform(): ?Platform
    {
        return $this->platform;
    }

    public function setPlatform(?Platform $platform): static
    {
        $this->platform = $platform;

        return $this;
    }

    public function getProfile(): ?Profile
    {
        return $this->profile;
    }

    public function setProfile(?Profile $profile): static
    {
        $this->profile = $profile;

        return $this;
    }

    public function getMotivation(): ?string
    {
        return $this->motivation;
    }

    public function setMotivation(?string $motivation): static
    {
        $motivation = null === $motivation ? null : trim($motivation);
        $this->motivation = '' === $motivation ? null : $motivation;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isInvited(): bool
    {
        return null !== $this->invitedAt;
    }

    public function getInvitedAt(): ?\DateTimeImmutable
    {
        return $this->invitedAt;
    }

    public function getInvitedBy(): ?Admin
    {
        return $this->invitedBy;
    }

    public function markInvited(Admin $by, \DateTimeImmutable $at = new \DateTimeImmutable()): static
    {
        $this->invitedAt = $at;
        $this->invitedBy = $by;

        return $this;
    }

    public function cancelInvitation(): static
    {
        $this->invitedAt = null;
        $this->invitedBy = null;

        return $this;
    }
}
