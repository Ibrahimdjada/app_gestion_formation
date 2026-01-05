<?php

namespace App\Entity;

use App\Entity\User;
use App\Entity\Formation;
use App\Repository\InscriptionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: InscriptionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Inscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateInsc = null;

    #[ORM\Column(length: 255)]
    private ?string $statutInsc = null;
    
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtInsc = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtInsc = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtInsc = null;

    #[ORM\Column(length: 50, unique: true, nullable: true)]
    private ?string $numeroInsc = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $createdByInsc = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $updatedByInsc = null;

    #[ORM\ManyToOne(inversedBy: 'inscriptions')]
    #[ORM\JoinColumn( nullable: false)]
    private ?Formation $formation = null;

    #[ORM\ManyToOne(inversedBy: 'inscriptions')]
    #[ORM\JoinColumn( nullable: false)]
    private ?User $apprenant = null;
    
    #[ORM\OneToMany(mappedBy: 'inscription', targetEntity: Paiement::class, cascade: ['remove'])]
    private Collection $paiements;

    public function __construct()
    {
        $this->paiements = new ArrayCollection();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroInsc(): ?string
    {
        return $this->numeroInsc;
    }

    public function setNumeroInsc(string $numeroInsc): static
    {
        $this->numeroInsc = $numeroInsc;

        return $this;
    }

    public function getDateInsc(): ?\DateTime
    {
        return $this->dateInsc;
    }

    public function setDateInsc(\DateTime $dateInsc): static
    {
        $this->dateInsc = $dateInsc;

        return $this;
    }

    public function getStatutInsc(): ?string
    {
        return $this->statutInsc;
    }

    public function setStatutInsc(string $statutInsc): static
    {
        $this->statutInsc = $statutInsc;

        return $this;
    }
    public function getApprenant(): ?User
    {
        return $this->apprenant;
    }

    public function setApprenant(?User $apprenant): static
    {
        $this->apprenant = $apprenant;

        return $this;
    }

    public function getFormation(): ?Formation
    {
        return $this->formation;
    }

    public function setFormation(?Formation $formation): static
    {
        $this->formation = $formation;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtInsc;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtInsc;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtInsc): self
    {
        $this->updatedAtInsc = $updatedAtInsc;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtInsc;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtInsc): self
    {
        $this->deletedAtInsc = $deletedAtInsc;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByInsc;
    }

    public function setCreatedBy(?User $createdByInsc): self
    {
        $this->createdByInsc = $createdByInsc;

        return $this;
    }
    public function getUpdatedBy(): ?User
    {
        return $this->updatedByInsc;
    }

    public function setUpdatedBy(?User $updatedByInsc): self
    {
        $this->updatedByInsc = $updatedByInsc;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtInsc === null) {
            $this->createdAtInsc = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtInsc = new \DateTimeImmutable();
    }

    
    /**
     * @return Collection<int, Paiement>
     */
    public function getPaiements(): Collection
    {
        return $this->paiements;
    }

    public function addPaiement(Paiement $paiement): static
    {
        if (!$this->paiements->contains($paiement)) {
            $this->paiements->add($paiement);
            $paiement->setInscription($this);
        }

        return $this;
    }

    public function removePaiement(Paiement $paiement): static
    {
        if ($this->paiements->removeElement($paiement)) {
            if ($paiement->getInscription() === $this) {
                $paiement->setInscription(null);
            }
        }

        return $this;
    }
}
