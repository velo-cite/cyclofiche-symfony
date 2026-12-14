<?php

namespace App\Entity;

use App\Repository\PhotoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PhotoRepository::class)]
class Photo
{
    public const PUBLIC_PATH = '/uploads/photos/';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'photos')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Issue $issue,
        /** Nom du fichier dans le dossier des photos (app.photo_dir) */
        #[ORM\Column(length: 255)]
        private string $filename,
    ) {
        $issue->addPhoto($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    #[Groups(['issue:read'])]
    public function getUrl(): string
    {
        return self::PUBLIC_PATH.$this->filename;
    }

    public function getIssue(): Issue
    {
        return $this->issue;
    }
}
