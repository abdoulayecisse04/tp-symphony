<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\Table(name: 'contact')]
#[ORM\Index(name: 'idx_contact_email_creation', columns: ['email', 'dateOfCreation'])]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'dateOfCreation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateOfCreation;

    #[ORM\Column(name: 'dateOfUpdate', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateOfUpdate;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $object;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    public function __construct(string $email, string $object, string $content)
    {
        $now = new \DateTimeImmutable();

        $this->dateOfCreation = $now;
        $this->dateOfUpdate = $now;
        $this->email = $email;
        $this->object = $object;
        $this->content = $content;
    }

    public function update(string $email, string $object, string $content): void
    {
        $this->email = $email;
        $this->object = $object;
        $this->content = $content;
        $this->dateOfUpdate = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateOfCreation(): \DateTimeImmutable
    {
        return $this->dateOfCreation;
    }

    public function getDateOfUpdate(): \DateTimeImmutable
    {
        return $this->dateOfUpdate;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getObject(): string
    {
        return $this->object;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * @return array{id: int|null, dateOfCreation: string, dateOfUpdate: string, email: string, object: string, content: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'dateOfCreation' => $this->dateOfCreation->format(\DATE_ATOM),
            'dateOfUpdate' => $this->dateOfUpdate->format(\DATE_ATOM),
            'email' => $this->email,
            'object' => $this->object,
            'content' => $this->content,
        ];
    }
}
