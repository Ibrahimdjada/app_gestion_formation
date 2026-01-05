<?php

namespace App\Entity;

use App\Repository\TicketSupportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TicketSupportRepository::class)]
#[ORM\HasLifecycleCallbacks]
class TicketSupport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $typeTick = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $descTick = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $statutTick = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierTick = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtTick = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtTick = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtTick = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $createdByTick = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $updatedByTick = null;

    #[ORM\ManyToOne(inversedBy: 'ticketSupports')]
    #[ORM\JoinColumn( nullable: false)]
    private ?User $apprenant = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeTick(): ?string
    {
        return $this->typeTick;
    }

    public function setTypeTick(string $typeTick): static
    {
        $this->typeTick = $typeTick;

        return $this;
    }

    public function getDescTick(): ?string
    {
        return $this->descTick;
    }

    public function setDescTick(string $descTick): static
    {
        $this->descTick = $descTick;

        return $this;
    }

    public function getStatutTick(): ?string
    {
        return $this->statutTick;
    }

    public function setStatutTick(string $statutTick): static
    {
        $this->statutTick = $statutTick;

        return $this;
    }

    public function getFichierTick(): ?string
    {
        return $this->fichierTick;
    }

    public function setFichierTick(?string $fichierTick): static
    {
        $this->fichierTick = $fichierTick;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtTick;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtTick;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtTick): self
    {
        $this->updatedAtTick = $updatedAtTick;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtTick;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtTick): self
    {
        $this->deletedAtTick = $deletedAtTick;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByTick;
    }

    public function setCreatedBy(?User $createdByTick): self
    {
        $this->createdByTick = $createdByTick;

        return $this;
    }
    public function getUpdatedBy(): ?User
    {
        return $this->updatedByTick;
    }

    public function setUpdatedBy(?User $updatedByTick): self
    {
        $this->updatedByTick = $updatedByTick;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtTick === null) {
            $this->createdAtTick = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtTick = new \DateTimeImmutable();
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
}
