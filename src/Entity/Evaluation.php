<?php

namespace App\Entity;

use App\Repository\EvaluationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Entity\Inscription;

#[ORM\Entity(repositoryClass: EvaluationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Evaluation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $type = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateEval = null;

    #[ORM\Column(length: 255)]
    private ?string $fichierEval = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAtEval = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAtEval = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deletedAtEval = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $createdByEval = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $updatedByEval = null;

    #[ORM\ManyToOne(inversedBy: 'evaluations')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Formation $formation = null;

    #[ORM\ManyToOne(targetEntity: Inscription::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Inscription $inscription = null;

    #[ORM\OneToMany(mappedBy: 'evaluation', targetEntity: Note::class, cascade: ['remove'])]
    private Collection $notes;

    public function __construct()
    {
        $this->notes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getDate(): ?\DateTime
    {
        return $this->dateEval;
    }

    public function setDate(\DateTime $date): static
    {
        $this->dateEval = $date;

        return $this;
    }

    public function getFichierEval(): ?string
    {
        return $this->fichierEval;
    }

    public function setFichierEval(string $fichier): static
    {
        $this->fichierEval = $fichier;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAtEval;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAtEval;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAtEval): self
    {
        $this->updatedAtEval = $updatedAtEval;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAtEval;
    }

    public function setDeletedAt(?\DateTimeInterface $deletedAtEval): self
    {
        $this->deletedAtEval = $deletedAtEval;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdByEval;
    }

    public function setCreatedBy(?User $createdByEval): self
    {
        $this->createdByEval = $createdByEval;

        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedByEval;
    }

    public function setUpdatedBy(?User $updatedByEval): self
    {
        $this->updatedByEval = $updatedByEval;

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

    public function getInscription(): ?Inscription
    {
        return $this->inscription;
    }

    public function setInscription(?Inscription $inscription): static
    {
        $this->inscription = $inscription;

        return $this;
    }

    /**
     * @return Collection<int, Note>
     */
    public function getNotes(): Collection
    {
        return $this->notes;
    }

    public function addNote(Note $note): static
    {
        if (!$this->notes->contains($note)) {
            $this->notes->add($note);
            $note->setEvaluation($this);
        }

        return $this;
    }

    public function removeNote(Note $note): static
    {
        if ($this->notes->removeElement($note)) {
            if ($note->getEvaluation() === $this) {
                $note->setEvaluation(null);
            }
        }

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->createdAtEval === null) {
            $this->createdAtEval = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAtEval = new \DateTimeImmutable();
    }
}
