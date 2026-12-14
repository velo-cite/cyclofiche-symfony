<?php

namespace App\Entity;

use App\Repository\IssueVoteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Soutien (« upvote ») d'un cycliste à une cyclofiche signalée par quelqu'un d'autre.
 */
#[ORM\Entity(repositoryClass: IssueVoteRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_ISSUE_VOTE_ISSUE_USER', fields: ['issue', 'user'])]
class IssueVote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'votes')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Issue $issue,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $issue->getVotes()->add($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIssue(): Issue
    {
        return $this->issue;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
