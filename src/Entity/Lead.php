<?php

namespace App\Entity;

use App\Repository\LeadRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LeadRepository::class)]
#[ORM\Table(name: 'leads')]
#[ORM\Index(name: 'idx_lead_status', columns: ['status'])]
#[ORM\Index(name: 'idx_lead_created', columns: ['created_at'])]
class Lead
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    public const INTENTS = ['call' => 'Free call', 'waitlist' => 'Early access'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['call', 'waitlist'])]
    private string $intent = 'call';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Please add your name.')]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Please add a valid email address.')]
    #[Assert\Email(message: 'Please add a valid email address.')]
    #[Assert\Length(max: 180)]
    private string $email = '';

    #[ORM\Column(length: 160, nullable: true)]
    #[Assert\Length(max: 160)]
    private ?string $company = null;

    #[ORM\Column(length: 40, nullable: true)]
    #[Assert\Length(max: 40)]
    private ?string $size = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Assert\Length(max: 80)]
    private ?string $area = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $message = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(callback: [self::class, 'statusKeys'])]
    private string $status = 'new';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 10000)]
    private ?string $notes = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ip = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function statusKeys(): array
    {
        return array_keys(self::STATUSES);
    }

    public function getId(): ?int { return $this->id; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getIntent(): string { return $this->intent; }
    public function setIntent(string $v): static { $this->intent = $v; return $this; }
    public function getIntentLabel(): string { return self::INTENTS[$this->intent] ?? $this->intent; }

    public function getName(): string { return $this->name; }
    public function setName(string $v): static { $this->name = $v; return $this; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $v): static { $this->email = $v; return $this; }

    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $v): static { $this->company = $v; return $this; }

    public function getSize(): ?string { return $this->size; }
    public function setSize(?string $v): static { $this->size = $v; return $this; }

    public function getArea(): ?string { return $this->area; }
    public function setArea(?string $v): static { $this->area = $v; return $this; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $v): static { $this->message = $v; return $this; }

    public function getSource(): ?string { return $this->source; }
    public function setSource(?string $v): static { $this->source = $v; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }

    public function getIp(): ?string { return $this->ip; }
    public function setIp(?string $v): static { $this->ip = $v; return $this; }
}
