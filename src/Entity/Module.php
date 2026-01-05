<?php

namespace App\Entity;

use App\Repository\ModuleRepository;
use App\Entity\SupportCours;
use App\Entity\Progression;
use App\Entity\Formation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: ModuleRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Module
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titreMod = null;

    #[ORM\Column]
    private ?int $ordre = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateDebutMod = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateFinMod = null;

    #[ORM\ManyToOne(inversedBy: 'modules')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Formation $formation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtMod = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtMod = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtMod = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $createdByMod = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $updatedByMod = null;
    

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitreMod(): ?string
    {
        return $this->titreMod;
    }

    public function setTitreMod(string $titreMod): static
    {
        $this->titreMod = $titreMod;

        return $this;
    }

    public function getOrdre(): ?int
    {
        return $this->ordre;
    }

    public function setOrdre(int $ordre): static
    {
        $this->ordre = $ordre;

        return $this;
    }

    public function getDateDebutMod(): ?\DateTime
    {
        return $this->dateDebutMod;
    }

    public function setDateDebutMod(\DateTime $dateDebutMod): static
    {
        $this->dateDebutMod = $dateDebutMod;

        return $this;
    }

    public function getDateFinMod(): ?\DateTime
    {
        return $this->dateFinMod;
    }

    public function setDateFinMod(\DateTime $dateFinMod): static
    {
        $this->dateFinMod = $dateFinMod;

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
        return $this->createdAtMod;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtMod;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtMod): self
    {
        $this->updatedAtMod = $updatedAtMod;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtMod;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtMod): self
    {
        $this->deletedAtMod = $deletedAtMod;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByMod;
    }

    public function setCreatedBy(?User $createdByMod): self
    {
        $this->createdByMod = $createdByMod;

        return $this;
    }
    public function getUpdatedBy(): ?User
    {
        return $this->updatedByMod;
    }

    public function setUpdatedBy(?User $updatedByMod): self
    {
        $this->updatedByMod = $updatedByMod;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtMod === null) {
            $this->createdAtMod = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtMod = new \DateTimeImmutable();
    }

    #[ORM\OneToMany(mappedBy: 'module', targetEntity: SupportCours::class, cascade: ['remove'])]
    private Collection $supportCours;

    #[ORM\OneToMany(mappedBy: 'module', targetEntity: Progression::class, cascade: ['remove'])]
    private Collection $progressions;

    public function __construct()
    {
            $this->supportCours = new ArrayCollection();
            $this->progressions = new ArrayCollection();
    }

    /**
             * @return Collection<int, SupportCours>
             */
            public function getSupportCours(): Collection
            {
                return $this->supportCours;
            }

            public function addSupportCours(SupportCours $support): static
            {
                if (!$this->supportCours->contains($support)) {
                    $this->supportCours->add($support);
                    $support->setModule($this);
                }

                return $this;
            }

            public function removeSupportCours(SupportCours $support): static
            {
                if ($this->supportCours->removeElement($support)) {
                    if ($support->getModule() === $this) {
                        $support->setModule(null);
                    }
                }

                return $this;
            }

            /**
             * @return Collection<int, Progression>
             */
            public function getProgressions(): Collection
            {
                return $this->progressions;
            }

            public function addProgression(Progression $progression): static
            {
                if (!$this->progressions->contains($progression)) {
                    $this->progressions->add($progression);
                    $progression->setModule($this);
                }

                return $this;
            }

            public function removeProgression(Progression $progression): static
            {
                if ($this->progressions->removeElement($progression)) {
                    if ($progression->getModule() === $this) {
                        $progression->setModule(null);
                    }
                }

                return $this;
            }
}
