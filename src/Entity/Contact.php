<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateOfCreation = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateOfUpdate = null;

    #[ORM\Column(length: 255)]
    private string $email = '';

    #[ORM\Column(length: 50)]
    private string $object = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $content = '';

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->dateOfCreation = $now;
        $this->dateOfUpdate = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->dateOfUpdate = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): static { $this->email = $email; return $this; }
    public function getObject(): string { return $this->object; }
    public function setObject(string $object): static { $this->object = $object; return $this; }
    public function getContent(): string { return $this->content; }
    public function setContent(string $content): static { $this->content = $content; return $this; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'dateOfCreation' => $this->dateOfCreation?->format(\DATE_ATOM),
            'dateOfUpdate' => $this->dateOfUpdate?->format(\DATE_ATOM),
            'email' => $this->email,
            'object' => $this->object,
            'content' => $this->content,
        ];
    }
}