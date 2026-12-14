<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Entity\Admin\Moderator;
use App\Model\Issue\IssueCreated;
use App\Model\Issue\IssueStatut;
use App\Processor\Issue\CreateIssueProcessor;
use App\Repository\IssueRepository;
use App\State\MyIssuesProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: IssueRepository::class)]
#[ApiResource(paginationEnabled: false)]
#[Post(
    uriTemplate: '/issues',
    normalizationContext: ['groups' => ['issue:read', 'issue:created']],
    denormalizationContext: ['groups' => ['issue:create']],
    input: IssueCreated::class,
    output: Issue::class,
    processor: CreateIssueProcessor::class
)]
#[GetCollection(normalizationContext: ['groups' => ['issue:read']])]
#[GetCollection(
    uriTemplate: '/me/issues',
    normalizationContext: ['groups' => ['issue:read']],
    security: "is_granted('ROLE_USER')",
    provider: MyIssuesProvider::class,
    name: 'my_issues',
)]
// Pas d'opération PUT/PATCH : la modération se fait dans l'admin (workflow "cyclofiche").
class Issue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['issue:read'])]
    private ?int $id = null;

    /**
     * @var Collection<int, Photo>
     */
    #[ORM\OneToMany(targetEntity: Photo::class, mappedBy: 'issue', orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    #[Groups(['issue:read'])]
    private Collection $photos;

    #[ORM\Column(length: 255)]
    #[Groups(['issue:read'])]
    private ?string $state = IssueStatut::SUBMITTED->value;

    #[ORM\ManyToOne(targetEntity: Moderator::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['issue:read'])]
    private ?Moderator $moderator = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $slackChannel = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $slackTs = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $slackUrl = null;

    /**
     * Observations de terrain d'autres cyclistes (« le traitement a été effectué »).
     *
     * @var Collection<int, FieldReport>
     */
    #[ORM\OneToMany(targetEntity: FieldReport::class, mappedBy: 'issue', orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $fieldReports;

    /**
     * @var Collection<int, IssueVote>
     */
    #[ORM\OneToMany(targetEntity: IssueVote::class, mappedBy: 'issue', orphanRemoval: true)]
    private Collection $votes;

    /**
     * @var Collection<int, IssueStatusChange>
     */
    #[ORM\OneToMany(targetEntity: IssueStatusChange::class, mappedBy: 'issue', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['changedAt' => 'ASC', 'id' => 'ASC'])]
    #[Groups(['issue:read'])]
    private Collection $statusChanges;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['issue:read'])]
    private \DateTimeImmutable $createdAt;

    /**
     * Numéro de la cyclofiche (F-ANNÉE-MOIS-NN), attribué à l'enregistrement.
     */
    #[ORM\Column(length: 20, unique: true, nullable: true)]
    #[Groups(['issue:read'])]
    private ?string $reference = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['issue:read'])]
    private ?string $title = null;

    /**
     * Jeton remis au seul auteur de la fiche (réponse de création) pour y joindre ses photos.
     */
    #[ORM\Column(length: 64, nullable: true)]
    #[Groups(['issue:created'])]
    private ?string $photoUploadToken = null;

    /**
     * Signalement sans compte : jeton du lien de confirmation envoyé par email (la fiche reste
     * « submitted » tant qu'il n'a pas été cliqué).
     */
    #[ORM\Column(length: 64, unique: true, nullable: true)]
    private ?string $emailConfirmationToken = null;

    public const MAX_PHOTOS = 3;
    public const PHOTO_UPLOAD_DELAY = '+1 day';

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['issue:read'])]
    private ?string $emailCrypted = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'issues')]
        #[ORM\JoinColumn(nullable: false)]
        #[Groups(['issue:read'])]
        private IssueCategory $category,

        #[ORM\Column(type: Types::TEXT)]
        #[Groups(['issue:read'])]
        private string $location,

        #[ORM\Column(length: 255)]
        #[Groups(['issue:read'])]
        private string $city,

        #[ORM\Column(length: 255)]
        #[Groups(['issue:read'])]
        private string $address,

        #[ORM\Column(type: Types::TEXT)]
        #[Groups(['issue:read'])]
        private string $description,

        #[ORM\Column(length: 255)]
        #[Groups(['issue:read'])]
        private string $firstname,

        #[ORM\Column(length: 255)]
        #[Groups(['issue:read'])]
        private string $lastname,

        #[ORM\Column(length: 255)]
        private string $email,

        #[ORM\ManyToOne(inversedBy: 'issues')]
        #[ORM\JoinColumn(nullable: true)]
        #[Groups(['issue:read'])]
        private ?User $creator = null,

        #[ORM\Column(length: 255, nullable: true)]
        private ?string $phone = null,
    ) {
        $this->photos = new ArrayCollection();
        $this->statusChanges = new ArrayCollection();
        $this->fieldReports = new ArrayCollection();
        $this->votes = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->emailCrypted = md5($this->email);
    }

    public static function createFromIssueCreated(IssueCreated $created): self
    {
        if (!$created->creator && (!$created->firstname || !$created->lastname || !$created->email)) {
            throw new \LogicException('The user or the (email and firstname and lastname) must be set');
        }

        $issue = new self(
            $created->category,
            $created->location,
            $created->city,
            $created->address,
            $created->description,
            $created->firstname,
            $created->lastname,
            $created->email,
            $created->creator,
            $created->phone,
        );
        $issue->title = $created->title ?: null;
        $issue->photoUploadToken = bin2hex(random_bytes(24));

        return $issue;
    }

    /**
     * Le cycliste est l'auteur de la fiche : créée avec son compte, ou signalée avec son adresse email.
     */
    public function isOwnedBy(mixed $user): bool
    {
        if (!$user instanceof User) {
            return false;
        }

        return $this->creator?->getId() === $user->getId()
            || 0 === strcasecmp($this->email, (string) $user->getEmail());
    }

    /**
     * @return Collection<int, FieldReport>
     */
    public function getFieldReports(): Collection
    {
        return $this->fieldReports;
    }

    /**
     * @return Collection<int, IssueVote>
     */
    public function getVotes(): Collection
    {
        return $this->votes;
    }

    #[Groups(['issue:read'])]
    public function getVoteCount(): int
    {
        return $this->votes->count();
    }

    #[Groups(['issue:read'])]
    public function getFieldReportCount(): int
    {
        return $this->fieldReports->count();
    }

    public function getSlackUrl(): ?string
    {
        return $this->slackUrl;
    }

    public function getSlackChannel(): ?string
    {
        return $this->slackChannel;
    }

    public function getSlackTs(): ?string
    {
        return $this->slackTs;
    }

    /**
     * Message publié dans le canal Slack de Vélo-Cité : les changements de statut y répondent en fil.
     */
    public function attachSlackMessage(string $channel, string $ts, string $url): void
    {
        $this->slackChannel = $channel;
        $this->slackTs = $ts;
        $this->slackUrl = $url;
    }

    public function getPhotoUploadToken(): ?string
    {
        return $this->photoUploadToken;
    }

    /**
     * L'auteur peut joindre des photos avec son jeton pendant un jour après la création, dans la limite de 3.
     */
    public function canUploadPhotoWith(string $token, ?\DateTimeImmutable $now = null): bool
    {
        $now ??= new \DateTimeImmutable();

        return null !== $this->photoUploadToken
            && hash_equals($this->photoUploadToken, $token)
            && $now <= $this->createdAt->modify(self::PHOTO_UPLOAD_DELAY);
    }

    public function hasReachedPhotoLimit(): bool
    {
        return $this->photos->count() >= self::MAX_PHOTOS;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * Contrôle de la fiche par un modérateur (titre, catégorie).
     */
    public function control(?string $title, IssueCategory $category): void
    {
        $this->title = $title ?: null;
        $this->category = $category;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getModerator(): ?Moderator
    {
        return $this->moderator;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    #[Groups(['issue:read'])]
    public function getStateLabel(): string
    {
        return IssueStatut::labelOf($this->state);
    }

    /**
     * Page publique de la fiche.
     */
    #[Groups(['issue:read'])]
    public function getUrl(): ?string
    {
        return null !== $this->reference ? '/cyclofiche/'.$this->reference : null;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function defineReference(string $reference): void
    {
        $this->reference = $reference;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, IssueStatusChange>
     */
    public function getStatusChanges(): Collection
    {
        return $this->statusChanges;
    }

    public function recordStatusChange(string $fromState, string $toState, ?string $comment = null, ?string $authorName = null, ?\DateTimeImmutable $changedAt = null): IssueStatusChange
    {
        $change = new IssueStatusChange($this, $fromState, $toState, $comment, $authorName, $changedAt);
        $this->statusChanges->add($change);

        return $change;
    }

    /**
     * Délai de modération par Vélo-Cité (en secondes), null tant que la fiche n'est pas modérée.
     */
    #[Groups(['issue:read'])]
    public function getModerationDelay(): ?int
    {
        $moderatedAt = $this->firstChangeTo([IssueStatut::TRANSMITTED, IssueStatut::REFUSED])?->getChangedAt();

        return $moderatedAt ? $moderatedAt->getTimestamp() - $this->createdAt->getTimestamp() : null;
    }

    /**
     * Délai de première réponse du service compétent après transmission (en secondes).
     */
    #[Groups(['issue:read'])]
    public function getResponseDelay(): ?int
    {
        $transmittedAt = $this->firstChangeTo([IssueStatut::TRANSMITTED])?->getChangedAt();
        $answeredAt = $this->firstChangeTo(IssueStatut::responses())?->getChangedAt();

        return $transmittedAt && $answeredAt ? $answeredAt->getTimestamp() - $transmittedAt->getTimestamp() : null;
    }

    public function requireEmailConfirmation(): string
    {
        return $this->emailConfirmationToken = bin2hex(random_bytes(24));
    }

    public function getEmailConfirmationToken(): ?string
    {
        return $this->emailConfirmationToken;
    }

    public function isAwaitingEmailConfirmation(): bool
    {
        return IssueStatut::SUBMITTED->value === $this->state;
    }

    /**
     * Ce que la fiche attend : 'moderation' (Vélo-Cité), 'response' (service compétent) ou null.
     */
    #[Groups(['issue:read'])]
    public function getWaitingFor(): ?string
    {
        return match ($this->state) {
            IssueStatut::PENDING->value => 'moderation',
            IssueStatut::TRANSMITTED->value => 'response',
            default => null,
        };
    }

    /**
     * Temps écoulé sans réponse (en secondes) : depuis la création si la fiche attend la modération,
     * depuis la transmission si elle attend la réponse du service compétent.
     */
    #[Groups(['issue:read'])]
    public function getWaitingDelay(?\DateTimeImmutable $now = null): ?int
    {
        $now ??= new \DateTimeImmutable();

        return match ($this->getWaitingFor()) {
            'moderation' => $now->getTimestamp() - $this->createdAt->getTimestamp(),
            'response' => $now->getTimestamp() - ($this->firstChangeTo([IssueStatut::TRANSMITTED])?->getChangedAt() ?? $this->createdAt)->getTimestamp(),
            default => null,
        };
    }

    /**
     * @param list<IssueStatut> $states
     */
    private function firstChangeTo(array $states): ?IssueStatusChange
    {
        $values = array_map(fn (IssueStatut $state) => $state->value, $states);
        $first = null;
        foreach ($this->statusChanges as $change) {
            if (in_array($change->getToState(), $values, true) && (null === $first || $change->getChangedAt() < $first->getChangedAt())) {
                $first = $change;
            }
        }

        return $first;
    }

    public function assignModerator(Moderator $moderator): void
    {
        $this->moderator = $moderator;
    }

    public function setState(?string $state): void
    {
        $this->state = $state;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    /**
     * @return Collection<int, Photo>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    /**
     * Appelé par le constructeur de Photo.
     */
    public function addPhoto(Photo $photo): void
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
        }
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getEmailCrypted(): ?string
    {
        return $this->emailCrypted;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getCreator(): ?User
    {
        return $this->creator;
    }

    /**
     * Suppression du compte (RGPD) : la fiche reste, sans aucune donnée permettant d'identifier le cycliste.
     */
    public function anonymize(): void
    {
        $this->creator = null;
        $this->firstname = 'Compte';
        $this->lastname = 'supprimé';
        $this->email = '';
        $this->emailCrypted = '';
        $this->phone = null;
    }

    public function setCreator(?User $creator): static
    {
        $this->creator = $creator;

        return $this;
    }

    public function getCategory(): ?IssueCategory
    {
        return $this->category;
    }

    public function setCategory(?IssueCategory $category): static
    {
        $this->category = $category;

        return $this;
    }
}
