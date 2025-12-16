<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\State\FavoritesCritiquesStateProvider;
use App\State\EntityProcessor;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ApiResource(
    operations: [
        new Get(normalizationContext: ['groups' => ['critique:read']]),
        new GetCollection(),
        new GetCollection(
            uriTemplate: '/favorites/critiques',
            provider: FavoritesCritiquesStateProvider::class,
            openapi: new Operation(
                summary: 'Retrieves critiques of favorite formations',
                description: 'Retrieves critiques of formations favorited by the current user.'
            )
        ),
        new Post(denormalizationContext: ['groups' => ['critique:write']], security: "is_granted('ROLE_USER')", processor: EntityProcessor::class),
        new Put(denormalizationContext: ['groups' => ['critique:write']], security: "is_granted('CRITIQUE_EDIT', object)"),
        new Patch(denormalizationContext: ['groups' => ['critique:write']], security: "is_granted('CRITIQUE_EDIT', object)"),
        new Delete(security: "is_granted('CRITIQUE_DELETE', object)")
    ],
    normalizationContext: ['groups' => ['critique:read']],
    denormalizationContext: ['groups' => ['critique:write']]
)]
class Critique
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['critique:read', 'formation:read', 'user:read'])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(['critique:read', 'critique:write', 'formation:read'])]
    #[Assert\Range(min: 0, max: 5)]
    private ?int $rating = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['critique:read', 'critique:write', 'formation:read'])]
    #[Assert\NotBlank]
    private ?string $comment = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['critique:read', 'critique:write'])]
    private array $criteria = [];

    #[ORM\ManyToOne(inversedBy: 'critiques')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['critique:read', 'critique:write'])]
    private ?Formation $formation = null;

    #[ORM\ManyToOne(inversedBy: 'critiques')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['critique:read', 'critique:write'])]
    private ?User $author = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(int $rating): self
    {
        $this->rating = $rating;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    public function getCriteria(): array
    {
        return $this->criteria;
    }

    public function setCriteria(?array $criteria): self
    {
        $this->criteria = $criteria;

        return $this;
    }

    public function getFormation(): ?Formation
    {
        return $this->formation;
    }

    public function setFormation(?Formation $formation): self
    {
        $this->formation = $formation;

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
}
