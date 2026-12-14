<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Model\Admin\IssueCategoryCreated;
use App\Repository\IssueCategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: IssueCategoryRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(normalizationContext: ['groups' => ['issueCategory:read']]),
    ]
)]
class IssueCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['issue:read', 'issueCategory:read'])]
    private ?int $id = null;

    /**
     * @var Collection<int, Issue>
     */
    #[ORM\OneToMany(targetEntity: Issue::class, mappedBy: 'category')]
    private Collection $issues;

    /**
     * Une catégorie supprimée alors que des fiches l'utilisent est archivée : elle n'est plus proposée.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $archived = false;

    /**
     * Message d'aide affiché au cycliste quand il choisit cette catégorie (ex. photo de l'arrêté pour les travaux).
     */
    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['issueCategory:read'])]
    private ?string $hint = null;

    /**
     * Catégorie à traitement différencié (ex. stationnement gênant) : ses fiches n'apparaissent pas
     * sur la carte de base, seulement sous forme de carte de chaleur anonyme.
     */
    #[ORM\Column(options: ['default' => false])]
    #[Groups(['issueCategory:read'])]
    private bool $heatmap = false;

    public function __construct(
        #[ORM\Column(length: 255)]
        #[Groups(['issue:read', 'issueCategory:read'])]
        private string $libelle,

        #[ORM\Column(length: 255)]
        #[Groups(['issue:read', 'issueCategory:read'])]
        private ?string $image = 'image.png',
    ) {
        $this->issues = new ArrayCollection();
    }

    public static function createFromIssueCategoryCreated(IssueCategoryCreated $issueCategoryCreated): self
    {
        $category = new self(
            $issueCategoryCreated->libelle,
            $issueCategoryCreated->image,
        );
        $category->hint = $issueCategoryCreated->hint ?: null;
        $category->heatmap = $issueCategoryCreated->heatmap;

        return $category;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHint(): ?string
    {
        return $this->hint;
    }

    public function defineHint(?string $hint): void
    {
        $this->hint = $hint ?: null;
    }

    public function isHeatmap(): bool
    {
        return $this->heatmap;
    }

    public function displayAsHeatmap(bool $heatmap): void
    {
        $this->heatmap = $heatmap;
    }

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function archive(): void
    {
        $this->archived = true;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): static
    {
        $this->image = $image;

        return $this;
    }

    /**
     * @return Collection<int, Issue>
     */
    public function getIssues(): Collection
    {
        return $this->issues;
    }

    public function addIssue(Issue $issue): static
    {
        if (!$this->issues->contains($issue)) {
            $this->issues->add($issue);
            $issue->setCategory($this);
        }

        return $this;
    }

    public function removeIssue(Issue $issue): static
    {
        if ($this->issues->removeElement($issue)) {
            // set the owning side to null (unless already changed)
            if ($issue->getCategory() === $this) {
                $issue->setCategory(null);
            }
        }

        return $this;
    }
}
