<?php

namespace App\Entity;
use App\Entity\Formation;
use App\Entity\Inscription;
use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
        #[ORM\Column(type: "string", length: 10, nullable: true)]
        private ?string $resetOtpCode = null;

        #[ORM\Column(type: "datetime", nullable: true)]
        private ?\DateTimeInterface $resetOtpCodeCreatedAt = null;

        public function getResetOtpCode(): ?string
        {
            return $this->resetOtpCode;
        }

        public function setResetOtpCode(?string $resetOtpCode): self
        {
            $this->resetOtpCode = $resetOtpCode;
            return $this;
        }

        public function getResetOtpCodeCreatedAt(): ?\DateTimeInterface
        {
            return $this->resetOtpCodeCreatedAt;
        }

        public function setResetOtpCodeCreatedAt(?\DateTimeInterface $resetOtpCodeCreatedAt): self
        {
            $this->resetOtpCodeCreatedAt = $resetOtpCodeCreatedAt;
            return $this;
        }
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $telephone = null;

    #[ORM\Column(length: 255)]
    private ?string $adresse = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isSuper = false; 

    #[ORM\Column(type: 'boolean')]
    private bool $isAdmin = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isFormateur = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isApprenant = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isResponsableFin = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $notifications = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $specialite = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    private ?string $codeFinancier = null;

    #[ORM\Column(length: 255, unique:true, nullable: true)]
    private ?string $matricule = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $permissions = [];


    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAt = null;

    #[ORM\Column(type: "string", length: 64, nullable: true)]
    private ?string $resetToken = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $resetTokenCreatedAt = null;
    public function getResetToken(): ?string
    {
        return $this->resetToken;
    }

    public function setResetToken(?string $resetToken): self
    {
        $this->resetToken = $resetToken;
        return $this;
    }

    public function getResetTokenCreatedAt(): ?\DateTimeInterface
    {
        return $this->resetTokenCreatedAt;
    }

    public function setResetTokenCreatedAt(?\DateTimeInterface $resetTokenCreatedAt): self
    {
        $this->resetTokenCreatedAt = $resetTokenCreatedAt;
        return $this;
    }

    
    
    /**
     * @var Collection<int, Formation>
     */
    #[ORM\OneToMany(targetEntity: Formation::class, mappedBy: 'userForm')]
    private Collection $formations;

    /**
     * @var Collection<int, Note>
     */
    #[ORM\OneToMany(mappedBy: 'apprenant', targetEntity: \App\Entity\Note::class, cascade: ['remove'])]
    private Collection $notes;

    public function __construct()
    {
        $this->formations = new ArrayCollection();
        $this->inscriptions = new ArrayCollection();
        $this->ticketSupports = new ArrayCollection();
        $this->notes = new ArrayCollection();
    }

    
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        
        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }
    public function getTelephone(): ?string
    {
        return $this->telephone;
    }
    
    public function setTelephone(string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }
    public function getAdresse(): ?string
    {
        return $this->adresse;
    }
    
    public function setAdresse(string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function isSuper(): bool
    {
        return $this->isSuper;
    }

    public function setisSuper(bool $isSuper): static
    {
        $this->isSuper = $isSuper;

        return $this;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

    public function setisAdmin(bool $isAdmin): static
    {
        $this->isAdmin = $isAdmin;

        return $this;
    }

    public function isResponsableFin(): bool
    {
        return $this->isResponsableFin;
    }

    public function setisResponsableFin(bool $isResponsableFin): static
    {
        $this->isResponsableFin = $isResponsableFin;

        return $this;
    }

    public function isFormateur(): bool
    {
        return $this->isFormateur;
    }

    public function setIsFormateur(bool $isFormateur): static
    {
        $this->isFormateur = $isFormateur;

        return $this;
    }
        
    public function isApprenant(): bool
    {
        return $this->isApprenant;
    }

    public function setIsApprenant(bool $isApprenant): static
    {
        $this->isApprenant = $isApprenant;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getSpecialite(): ?string
    {
        return $this->specialite;
    }

    public function setSpecialite(?string $specialite): static
    {
        $this->specialite = $specialite;

        return $this;
    }

    public function getCodeFinancier(): ?string
    {
        return $this->codeFinancier;
    }

    public function setCodeFinancier(?string $codeFinancier): static
    {
        $this->codeFinancier = $codeFinancier;

        return $this;
    }

    public function getMatricule(): ?string
    {
        return $this->matricule;
    }

    public function setMatricule(?string $matricule): static
    {
        $this->matricule = $matricule;

        return $this;
    }

    /**
     * @return array<int, array{inscription_id: int, message: string}>
     */
    public function getNotifications(): array
    {
        return $this->notifications ?? [];
    }

    /**
     * Ajoute une notification liée à une inscription
     */
    public function addNotification(int $inscriptionId, string $message): static
    {
        $notifs = $this->getNotifications();
        // Empêche les doublons pour la même inscription
        foreach ($notifs as $n) {
            if ($n['inscription_id'] === $inscriptionId) {
                return $this;
            }
        }
        $notifs[] = [
            'inscription_id' => $inscriptionId,
            'message' => $message
        ];
        $this->notifications = $notifs;
        return $this;
    }

    /**
     * Supprime la notification liée à une inscription
     */
    public function removeNotification(int $inscriptionId): static
    {
        $notifs = array_filter(
            $this->getNotifications(),
            fn($n) => $n['inscription_id'] !== $inscriptionId
        );
        $this->notifications = array_values($notifs);
        return $this;
    }

    public function getPermissions(): array
    {
        return $this->permissions ?? [];
    }

    public function setPermissions(?array $permissions): self
    {
        $this->permissions = $permissions ?? [];

        return $this;
    }

    public function addPermission(string $permission): self
    {
        $perms = $this->getPermissions();
        if (!in_array($permission, $perms, true)) {
            $perms[] = $permission;
            $this->permissions = $perms;
        }

        return $this;
    }

    public function removePermission(string $permission): self
    {
        $perms = $this->getPermissions();
        $this->permissions = array_values(array_filter($perms, fn ($p) => $p !== $permission));

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAt): self
    {
        $this->deletedAt = $deletedAt;
        return $this;
    }

    
    
    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAt === null) {
            $this->createdAt = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @return Collection<int, Formation>
     */
    public function getFormations(): Collection
    {
        return $this->formations;
    }

    public function addFormation(Formation $formation): static
    {
        if (!$this->formations->contains($formation)) {
            $this->formations->add($formation);
            $formation->setUserForm($this);
        }

        return $this;
    }

    public function removeFormation(Formation $formation): static
    {
        if ($this->formations->removeElement($formation)) {
            // set the owning side to null (unless already changed)
            if ($formation->getUserForm() === $this) {
                $formation->setUserForm(null);
            }
        }

        return $this;
    }

    #[ORM\OneToMany(mappedBy: 'apprenant', targetEntity: Inscription::class, cascade: ['remove'])]
        private Collection $inscriptions;

        /**
         * @return Collection<int, Inscription>
         */
        public function getInscriptions(): Collection
        {
            return $this->inscriptions;
        }

        public function addInscription(Inscription $inscription): static
        {
            if (!$this->inscriptions->contains($inscription)) {
                $this->inscriptions->add($inscription);
                $inscription->setApprenant($this);
            }

            return $this;
        }

        public function removeInscription(Inscription $inscription): static
        {
            if ($this->inscriptions->removeElement($inscription)) {
                if ($inscription->getApprenant() === $this) {
                    $inscription->setApprenant(null);
                }
            }

            return $this;
        }

        /**
         * @return Collection<int, Note>
         */
        public function getNotes(): Collection
        {
            return $this->notes;
        }

        public function addNote(\App\Entity\Note $note): static
        {
            if (!$this->notes->contains($note)) {
                $this->notes->add($note);
                $note->setApprenant($this);
            }

            return $this;
        }

        public function removeNote(\App\Entity\Note $note): static
        {
            if ($this->notes->removeElement($note)) {
                if ($note->getApprenant() === $this) {
                    $note->setApprenant(null);
                }
            }

            return $this;
        }

        #[ORM\OneToMany(mappedBy: 'apprenant', targetEntity: TicketSupport::class, cascade: ['remove'])]
        private Collection $ticketSupports;

        /**
         * @return Collection<int, ticketSupport>
         */
        public function getTicketSupports(): Collection
        {
            return $this->ticketSupports;
        }

        public function addTicketSupport(TicketSupport $ticketSupport): static
        {
            if (!$this->ticketSupports->contains($ticketSupport)) {
                $this->ticketSupports->add($ticketSupport);
                $ticketSupport->setApprenant($this);
            }

            return $this;
        }

        public function removeTicketSupport(TicketSupport $ticketSupport): static
        {
            if ($this->ticketSupports->removeElement($ticketSupport)) {
                if ($ticketSupport->getApprenant() === $this) {
                    $ticketSupport->setApprenant(null);
                }
            }

            return $this;
        }
}
