<?php

namespace App\Entity;

use App\Repository\PaiementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $moyen = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $datePaiement = null;

    #[ORM\Column(length: 255)]
    private ?string $statutPaiement = null;

    #[ORM\Column(length: 50, unique: true, nullable: true)]
    private ?string $numeroPaiement = null;

    #[ORM\Column(length: 255)]
    private ?string $fichierPaiement = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtPaie = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtPaie = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtPaie = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $createdByPaie = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $updatedByPaie = null;

    #[ORM\ManyToOne(inversedBy: 'paiements')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Inscription $inscription = null;

    #[ORM\Column(nullable: true)]
    private ?float $avance = null;

    #[ORM\Column(nullable: true)]
    private ?float $reste = null;

    #[ORM\Column(nullable: true)]
    private ?float $reliquat = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    
    public function getMoyen(): ?string
    {
        return $this->moyen;
    }

    public function setMoyen(string $moyen): static
    {
        $this->moyen = $moyen;

        return $this;
    }

    public function getDate(): ?\DateTime
    {
        return $this->datePaiement;
    }

    public function setDate(\DateTime $date): static
    {
        $this->datePaiement = $date;

        return $this;
    }

    public function getStatutPaiement(): ?string
    {
        return $this->statutPaiement;
    }

    public function setStatutPaiement(string $statut): static
    {
        $this->statutPaiement = $statut;

        return $this;
    }

    public function getNumeroPaiement(): ?string
    {
        return $this->numeroPaiement;
    }

    public function setNumeroPaiement(string $numero): static
    {
        $this->numeroPaiement = $numero;

        return $this;
    }

    public function getFichierPaiement(): ?string
    {
        return $this->fichierPaiement;
    }

    public function setFichierPaiement(string $fichier): static
    {
        $this->fichierPaiement = $fichier;

        return $this;
    }
    
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtPaie;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtPaie;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtPaie): self
    {
        $this->updatedAtPaie = $updatedAtPaie;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtPaie;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtPaie): self
    {
        $this->deletedAtPaie = $deletedAtPaie;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByPaie;
    }

    public function setCreatedBy(?User $createdByPaie): self
    {
        $this->createdByPaie = $createdByPaie;

        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedByPaie;
    }

    public function setUpdatedBy(?User $updatedByPaie): self
    {
        $this->updatedByPaie = $updatedByPaie;

        return $this;
    }

    public function getInscription(): ?Inscription
    {
        return $this->inscription;
    }

    public function setInscription(?Inscription $inscription): static
    {
        $this->inscription = $inscription;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtPaie === null) {
            $this->createdAtPaie = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtPaie = new \DateTimeImmutable();
    }

    public function getAvance(): ?float
    {
        return $this->avance;
    }

    public function setAvance(?float $avance): static
    {
        $this->avance = $avance;

        return $this;
    }

    public function getReste(): ?float
    {
        return $this->reste;
    }

    public function setReste(?float $reste): static
    {
        $this->reste = $reste;

        return $this;
    }

    public function getReliquat(): ?float
    {
        return $this->reliquat;
    }

    public function setReliquat(?float $reliquat): static
    {
        $this->reliquat = $reliquat;

        return $this;
    }
    
}
