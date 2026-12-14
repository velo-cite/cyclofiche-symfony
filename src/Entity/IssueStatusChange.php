<?php

namespace App\Entity;

use App\Model\Issue\IssueStatut;
use App\Repository\IssueStatusChangeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Horodatage d'un changement de statut d'une cyclofiche.
 */
#[ORM\Entity(repositoryClass: IssueStatusChangeRepository::class)]
class IssueStatusChange
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['issue:read'])]
    private \DateTimeImmutable $changedAt;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'statusChanges')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Issue $issue,
        #[ORM\Column(length: 50)]
        #[Groups(['issue:read'])]
        private string $fromState,
        #[ORM\Column(length: 50)]
        #[Groups(['issue:read'])]
        private string $toState,
        #[ORM\Column(type: Types::TEXT, nullable: true)]
        #[Groups(['issue:read'])]
        private ?string $comment = null,
        #[ORM\Column(length: 255, nullable: true)]
        private ?string $authorName = null,
        ?\DateTimeImmutable $changedAt = null,
    ) {
        $this->changedAt = $changedAt ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIssue(): Issue
    {
        return $this->issue;
    }

    public function getFromState(): string
    {
        return $this->fromState;
    }

    public function getToState(): string
    {
        return $this->toState;
    }

    #[Groups(['issue:read'])]
    public function getToStateLabel(): string
    {
        return IssueStatut::labelOf($this->toState);
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getAuthorName(): ?string
    {
        return $this->authorName;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }
}
