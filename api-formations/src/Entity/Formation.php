<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

use App\State\FavoritesStateProvider;
use App\State\EntityProcessor;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\OpenApi\Model\Operation;

use DateTimeImmutable;

use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;

#[ORM\Entity]
#[ApiResource(
    normalizationContext: ['groups' => ['formation:read']],
    denormalizationContext: ['groups' => ['formation:write']],
    operations: [
        new Get(),
        new GetCollection(),
        new GetCollection(
            uriTemplate: '/favorites',
            provider: FavoritesStateProvider::class,
            openapi: new Operation(
                summary: 'Retrieves favorite formations',
                description: 'Retrieves formations favorited by the current user.'
            )
        ),
        new Post(security: "is_granted('ROLE_USER')"),
        new Delete()
    ]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial', // exact, partial, start, end, word_start
    'school' => 'partial',
    'author.username' => 'partial',
    'author.email' => 'partial',
    'critiques.id' => 'partial',
    'issuedAt' => 'partial',
])]
#[ApiFilter(OrderFilter::class, properties: ['id', 'issuedAt'])]
class Formation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['formation:read', 'user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:read', 'formation:write', 'user:read'])]
    #[Assert\NotBlank]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['formation:read', 'formation:write'])]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:read', 'formation:write'])]
    #[Assert\NotBlank]
    private ?string $school = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['formation:read', 'formation:write'])]
    private ?string $duration = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:read', 'formation:write'])]
    #[ApiProperty(security: "is_granted('ROLE_ADMIN')")]
    #[Assert\Choice(choices: ['PENDING', 'PUBLISHED'])]
    private ?string $status = 'PENDING';

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['formation:read', 'formation:write'])]
    #[Assert\Url]
    private ?string $link = null;

    #[ORM\ManyToOne(inversedBy: 'formations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['formation:read', 'formation:write'])]
    private ?User $author = null;

    #[ORM\OneToMany(mappedBy: 'formation', targetEntity: Critique::class, orphanRemoval: true)]
    #[Groups(['formation:read'])]
    private Collection $critiques;

    #[ORM\Column(type: 'date_immutable')]
    #[ApiProperty(description: 'date of issue of the formation')]
    #[Assert\NotNull]
    //#[Assert\LessThanOrEqual('today')]
    #[Groups(['formation:read', 'formation:write'])]
    private ?DateTimeImmutable $issuedAt = null;

    public function __construct()
    {
        $this->critiques = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getSchool(): ?string
    {
        return $this->school;
    }

    public function setSchool(string $school): self
    {
        $this->school = $school;

        return $this;
    }

    public function getDuration(): ?string
    {
        return $this->duration;
    }

    public function setDuration(?string $duration): self
    {
        $this->duration = $duration;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function setLink(?string $link): self
    {
        $this->link = $link;

        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): self
    {
        $this->author = $author;

        return $this;
    }

    public function getIssuedAt(): ?DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function setIssuedAt(DateTimeImmutable $issuedAt): self
    {
        $this->issuedAt = $issuedAt;

        return $this;
    }

    /**
     * @return Collection<int, Critique>
     */
    public function getCritiques(): Collection
    {
        return $this->critiques;
    }

    public function addCritique(Critique $critique): self
    {
        if (!$this->critiques->contains($critique)) {
            $this->critiques->add($critique);
            $critique->setFormation($this);
        }

        return $this;
    }

    public function removeCritique(Critique $critique): self
    {
        if ($this->critiques->removeElement($critique)) {
            if ($critique->getFormation() === $this) {
                $critique->setFormation(null);
            }
        }

        return $this;
    }
}
