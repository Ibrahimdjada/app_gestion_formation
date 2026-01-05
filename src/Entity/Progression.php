<?php

namespace App\Entity;

use App\Repository\ProgressionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProgressionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Progression
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?bool $moduleTerminer = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateValidation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtProg = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtProg = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtProg = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $createdByProg = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $updatedByProg = null;

    #[ORM\ManyToOne(inversedBy: 'progressions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Module $module = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function isModuleTerminer(): ?bool
    {
        return $this->moduleTerminer;
    }

    public function setModuleTerminer(bool $moduleTerminer): static
    {
        $this->moduleTerminer = $moduleTerminer;

        return $this;
    }

    public function getDateValidation(): ?\DateTime
    {
        return $this->dateValidation;
    }

    public function setDateValidation(\DateTime $dateValidation): static
    {
        $this->dateValidation = $dateValidation;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtProg;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtProg;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtProg): self
    {
        $this->updatedAtProg = $updatedAtProg;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtProg;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtProg): self
    {
        $this->deletedAtProg = $deletedAtProg;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByProg;
    }

    public function setCreatedBy(?User $createdByProg): self
    {
        $this->createdByProg = $createdByProg;

        return $this;
    }
    public function getUpdatedBy(): ?User
    {
        return $this->updatedByProg;
    }

    public function setUpdatedBy(?User $updatedByProg): self
    {
        $this->updatedByProg = $updatedByProg;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtProg === null) {
            $this->createdAtProg = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtProg = new \DateTimeImmutable();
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
}
