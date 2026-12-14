<?php

namespace App\Entity;

use App\Repository\FieldReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Observation de terrain : un cycliste signale que le traitement d'une cyclofiche a été effectué.
 * Un modérateur décide ensuite de changer (ou non) le statut.
 */
#[ORM\Entity(repositoryClass: FieldReportRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_FIELD_REPORT_ISSUE_USER', fields: ['issue', 'user'])]
class FieldReport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'fieldReports')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Issue $issue,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(type: Types::TEXT, nullable: true)]
        private ?string $comment = null,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $issue->getFieldReports()->add($this);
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

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
