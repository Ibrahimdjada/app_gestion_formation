<?php

namespace App\Entity;

use App\Repository\SupportCoursRepository;
use App\Entity\User;
use App\Entity\Module;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SupportCoursRepository::class)]
#[ORM\HasLifecycleCallbacks]
class SupportCours
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titreSupport = null;

    #[ORM\Column(length: 255)]
    private ?string $fichierSupport = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtSupCour = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtSupCour = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtSupCour = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $createdBySupCour = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $updatedBySupCour = null;

    #[ORM\ManyToOne(inversedBy: 'supportCours')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Module $module = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $formateur = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitreSupport(): ?string
    {
        return $this->titreSupport;
    }

    public function setTitreSupport(string $titre): static
    {
        $this->titreSupport = $titre;

        return $this;
    }

    public function getFichierSupport(): ?string
    {
        return $this->fichierSupport;
    }

    public function setFichierSupport(string $fichier): static
    {
        $this->fichierSupport = $fichier;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtSupCour;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtSupCour;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtSupCour): self
    {
        $this->updatedAtSupCour = $updatedAtSupCour;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtSupCour;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtSupCour): self
    {
        $this->deletedAtSupCour = $deletedAtSupCour;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBySupCour;
    }

    public function setCreatedBy(?User $createdBySupCour): self
    {
        $this->createdBySupCour = $createdBySupCour;

        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBySupCour;
    }

    public function setUpdatedBy(?User $updatedBySupCour): self
    {
        $this->updatedBySupCour = $updatedBySupCour;

        return $this;
    }

    public function getModule(): ?Module
    {
        return $this->module;
    }

    public function setModule(?Module $module): static
    {
        $this->module = $module;

        return $this;
    }

    public function getFormateur(): ?User
    {
        return $this->formateur;
    }

    public function setFormateur(?User $formateur): static
    {
        $this->formateur = $formateur;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtSupCour === null) {
            $this->createdAtSupCour = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtSupCour = new \DateTimeImmutable();
    }
}
