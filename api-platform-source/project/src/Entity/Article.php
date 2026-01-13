<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use App\Dto\ArticleAuthorRequestDto;
use App\Dto\ArticleAuthorResponseDto;
use App\Repository\ArticleRepository;
use App\State\ArticleAuthorStateProcessor;
use App\State\ArticleAuthorStateProvider;
use App\State\CustomGetCollectionProvider;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
// #[ApiResource(
//     paginationEnabled: false
//  )]
// #[ApiResource(
//     operations:[
//         new Get()
//     ])
// ]
#[Get()]
#[GetCollection(
    // paginationEnabled:false
    // paginationItemsPerPage: 20,
//      paginationClientEnabled: true,
//      paginationClientItemsPerPage: true,
     uriTemplate: '/getArticle',
     name: 'getArticle'
)]
#[GetCollection(
    uriTemplate: '/getArticle2',
    name: 'getArticle2',
    filters: ['article.search_filter'],
    provider: CustomGetCollectionProvider::class
 )]

#[GetCollection(
    uriTemplate: '/articleAuthor',
    name: 'articleAuthor',
    filters: ['article.search_filter'],
    provider: ArticleAuthorStateProvider::class,
    output: ArticleAuthorResponseDto::class,
    security: 'is_granted("ROLE_USER")'
)]
 #[GetCollection(
             normalizationContext: ['groups' => ['read']]
          )]
#[Post(
    uriTemplate: '/articleAuthor',
    name: 'articleAuthorPost',
    processor: ArticleAuthorStateProcessor::class,
    input: ArticleAuthorRequestDto::class,
    output: ArticleAuthorResponseDto::class
)]
#[Post(
    normalizationContext: ['groups' => ['read']],
    denormalizationContext: ['groups' => ['write']]
)]
#[Put()]
#[Patch()]
#[Delete()]
//#[ApiFilter(SearchFilter::class, properties: ['title' => 'partial', 'content' => 'exact'])]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(
        message: 'not blank'
    )]
    #[Assert\Length(
        min: 3,
        max: 15,
        minMessage: 'Your title must be at least {{ limit }} characters long',
        maxMessage: 'Your title cannot be longer than {{ limit }} characters',
    )]
    #[Groups(['read', 'write'])]
    // #[ApiFilter(OrderFilter::class)]
    // #[ApiFilter(SearchFilter::class, strategy: 'exact')]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(
        message: 'not blank'
    )]
    #[Groups(['read', 'write'])]
    private ?string $content = null;

    #[ORM\Column]
    #[Groups(['write'])]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\ManyToOne(inversedBy: 'article')]
    #[Groups(['read'])]
    #[ApiFilter(SearchFilter::class, properties: ['author.firstName' => 'partial'])]
    private ?Author $author = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(\DateTimeImmutable $publishedAt): static
    {
        $this->publishedAt = $publishedAt;

        return $this;
    }

    public function getAuthor(): ?Author
    {
        return $this->author;
    }

    public function setAuthor(?Author $author): static
    {
        $this->author = $author;

        return $this;
    }
}
