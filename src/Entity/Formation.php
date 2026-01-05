<?php

namespace App\Entity;

use App\Entity\User;
use App\Entity\Inscription;
use App\Entity\Module;
use App\Entity\Evaluation;
use App\Repository\FormationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: FormationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Formation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateDebut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateFin = null;

    #[ORM\Column]
    private ?float $tarif = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtForm = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtForm = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtForm = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $createdByForm = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn( nullable: true)]
    private ?User $updatedByForm = null;

    #[ORM\ManyToOne(inversedBy: 'formations')]
    #[ORM\JoinColumn( nullable: false)]
    private ?User $userForm = null;

   
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDateDebut(): ?\DateTime
    {
        return $this->dateDebut;
    }

    public function setDateDebut(\DateTime $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?\DateTime
    {
        return $this->dateFin;
    }

    public function setDateFin(\DateTime $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getTarif(): ?float
    {
        return $this->tarif;
    }

    public function setTarif(float $tarif): static
    {
        $this->tarif = $tarif;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtForm;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtForm;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtForm): self
    {
        $this->updatedAtForm = $updatedAtForm;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtForm;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtForm): self
    {
        $this->deletedAtForm = $deletedAtForm;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByForm;
    }

    public function setCreatedBy(?User $createdByForm): self
    {
        $this->createdByForm = $createdByForm;

        return $this;
    }
    public function getUpdatedBy(): ?User
    {
        return $this->updatedByForm;
    }

    public function setUpdatedBy(?User $updatedByForm): self
    {
        $this->updatedByForm = $updatedByForm;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtForm === null) {
            $this->createdAtForm = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtForm = new \DateTimeImmutable();
    }

    public function getUserForm(): ?User
    {
        return $this->userForm;
    }

    public function setUserForm(?User $userForm): static
    {
        $this->userForm = $userForm;

        return $this;
    }

    #[ORM\OneToMany(mappedBy: 'formation', targetEntity: Inscription::class, cascade: ['remove'])]
        private Collection $inscriptions;

        #[ORM\OneToMany(mappedBy: 'formation', targetEntity: Module::class, cascade: ['remove'])]
        private Collection $modules;

        #[ORM\OneToMany(mappedBy: 'formation', targetEntity: Evaluation::class, cascade: ['remove'])]
        private Collection $evaluations;

        
        public function __construct()
        {
            $this->inscriptions = new ArrayCollection();
                $this->modules = new ArrayCollection();
                $this->evaluations = new ArrayCollection();
        }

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
                $inscription->setFormation($this);
            }

            return $this;
        }

        public function removeInscription(Inscription $inscription): static
        {
            if ($this->inscriptions->removeElement($inscription)) {
                if ($inscription->getFormation() === $this) {
                    $inscription->setFormation(null);
                }
            }

            return $this;
        }

            /**
             * @return Collection<int, Module>
             */
            public function getModule(): Collection
            {
                return $this->modules;
            }

            public function addModule(Module $module): static
            {
                if (!$this->modules->contains($module)) {
                    $this->modules->add($module);
                    $module->setFormation($this);
                }

                return $this;
            }

            public function removeModule(Module $module): static
            {
                if ($this->modules->removeElement($module)) {
                    if ($module->getFormation() === $this) {
                        $module->setFormation(null);
                    }
                }

                return $this;
            }

            /**
             * @return Collection<int, Evaluation>
             */
            public function getEvaluations(): Collection
            {
                return $this->evaluations;
            }

            public function addEvaluation(Evaluation $evaluation): static
            {
                if (!$this->evaluations->contains($evaluation)) {
                    $this->evaluations->add($evaluation);
                    $evaluation->setFormation($this);
                }

                return $this;
            }

            public function removeEvaluation(Evaluation $evaluation): static
            {
                if ($this->evaluations->removeElement($evaluation)) {
                    if ($evaluation->getFormation() === $this) {
                        $evaluation->setFormation(null);
                    }
                }

                return $this;
            }

}