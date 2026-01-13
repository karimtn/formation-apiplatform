# Tutoriel API Platform V4 : Data Transfer Object (DTO) avec un Provider

## Introduction
Dans ce tutoriel, nous allons explorer comment utiliser un Data Transfer Object (DTO) avec un Provider dans API Platform V4. Cette approche nous permet de contrôler la manière dont les données sont récupérées et formatées avant d'être renvoyées au client, offrant ainsi une flexibilité accrue par rapport aux opérations CRUD standard.

### Prérequis
- Connaissance de base de Symfony et API Platform V4
- Environnement de développement configuré
- Compréhension des concepts de base d'API Platform (entités, opérations)

## Étape 1 : Comprendre le besoin

### Pourquoi utiliser un Provider avec DTO ?
L'utilisation d'un Provider avec un DTO nous permet de :
- Contrôler précisément la source des données
- Combiner des données provenant de plusieurs entités
- Formater les données selon des besoins spécifiques
- Ajouter de la logique métier complexe lors de la récupération

### Cas d'utilisation
Dans notre exemple, nous voulons récupérer un article avec les informations détaillées de son auteur en un seul appel, sans avoir à faire plusieurs requêtes séparées.

## Étape 2 : Création du DTO de sortie

### Structure du DTO
Créons un DTO qui contiendra toutes les informations nécessaires :

```php
<?php
// src/DTO/ArticleWithAuthorOutput.php

namespace App\DTO;

class ArticleWithAuthorOutput
{
    public int $id;
    public string $title;
    public string $content;
    public \DateTimeInterface $publishedAt;
    public string $authorName;
    public string $authorEmail;
    public array $authorDetails;
    
    public function __construct(
        int $id,
        string $title,
        string $content,
        \DateTimeInterface $publishedAt,
        string $authorName,
        string $authorEmail,
        array $authorDetails = []
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->content = $content;
        $this->publishedAt = $publishedAt;
        $this->authorName = $authorName;
        $this->authorEmail = $authorEmail;
        $this->authorDetails = $authorDetails;
    }
}
```

## Étape 3 : Configuration de la ressource API

### Configuration via attributs
```php
<?php
// src/Entity/Article.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\DTO\ArticleWithAuthorOutput;
use App\State\ArticleWithAuthorProvider;

#[ApiResource(
    operations: [
        new Get(
            output: ArticleWithAuthorOutput::class,
            provider: ArticleWithAuthorProvider::class
        ),
        new GetCollection(
            output: ArticleWithAuthorOutput::class,
            provider: ArticleWithAuthorProvider::class
        )
    ]
)]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    
    #[ORM\Column(length: 255)]
    private ?string $title = null;
    
    #[ORM\Column(type: 'text')]
    private ?string $content = null;
    
    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $publishedAt = null;
    
    #[ORM\ManyToOne(targetEntity: Author::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Author $author = null;
    
    // ... getters et setters
}
```

## Étape 4 : Création du Provider

### Génération du Provider
```bash
php bin/console make:state-provider ArticleWithAuthorProvider
```

### Implémentation du Provider
```php
<?php
// src/State/ArticleWithAuthorProvider.php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\DTO\ArticleWithAuthorOutput;
use App\Entity\Article;
use App\Repository\ArticleRepository;
use Doctrine\ORM\EntityManagerInterface;

class ArticleWithAuthorProvider implements ProviderInterface
{
    private EntityManagerInterface $entityManager;
    private ArticleRepository $articleRepository;
    
    public function __construct(
        EntityManagerInterface $entityManager,
        ArticleRepository $articleRepository
    ) {
        $this->entityManager = $entityManager;
        $this->articleRepository = $articleRepository;
    }
    
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        // Pour une opération GET simple (récupération d'un seul article)
        if ($operation->getName() === 'get') {
            $articleId = $uriVariables['id'];
            return $this->provideSingleArticle($articleId);
        }
        
        // Pour une opération GET collection (liste d'articles)
        if ($operation->getName() === 'get_collection') {
            $page = $context['filters']['page'] ?? 1;
            $itemsPerPage = $context['filters']['itemsPerPage'] ?? 10;
            return $this->provideArticleCollection($page, $itemsPerPage);
        }
        
        return null;
    }
    
    private function provideSingleArticle(int $articleId): ?ArticleWithAuthorOutput
    {
        $article = $this->articleRepository->find($articleId);
        
        if (!$article) {
            return null;
        }
        
        return $this->transformToOutput($article);
    }
    
    private function provideArticleCollection(int $page, int $itemsPerPage): array
    {
        $offset = ($page - 1) * $itemsPerPage;
        
        // Récupération des articles avec jointure sur l'auteur
        $articles = $this->articleRepository->createQueryBuilder('a')
            ->leftJoin('a.author', 'author')
            ->addSelect('author')
            ->setFirstResult($offset)
            ->setMaxResults($itemsPerPage)
            ->getQuery()
            ->getResult();
        
        return array_map([$this, 'transformToOutput'], $articles);
    }
    
    private function transformToOutput(Article $article): ArticleWithAuthorOutput
    {
        $author = $article->getAuthor();
        
        // Construction des détails de l'auteur
        $authorDetails = [];
        if ($author) {
            $authorDetails = [
                'biography' => $author->getBiography(),
                'website' => $author->getWebsite(),
                'socialLinks' => $author->getSocialLinks(),
            ];
        }
        
        return new ArticleWithAuthorOutput(
            $article->getId(),
            $article->getTitle(),
            $article->getContent(),
            $article->getPublishedAt(),
            $author ? $author->getFullName() : 'Auteur inconnu',
            $author ? $author->getEmail() : '',
            $authorDetails
        );
    }
}
```

## Étape 5 : Optimisation avec un Service dédié

### Création d'un Service de transformation
Pour les projets plus complexes, il est recommandé de créer un service dédié :

```php
<?php
// src/Service/ArticleTransformer.php

namespace App\Service;

use App\Entity\Article;
use App\DTO\ArticleWithAuthorOutput;

class ArticleTransformer
{
    public function transformToOutput(Article $article): ArticleWithAuthorOutput
    {
        $author = $article->getAuthor();
        
        // Logique de transformation complexe
        $authorDetails = $this->buildAuthorDetails($author);
        
        return new ArticleWithAuthorOutput(
            $article->getId(),
            $this->formatTitle($article->getTitle()),
            $this->truncateContent($article->getContent(), 200),
            $article->getPublishedAt(),
            $author ? $this->formatAuthorName($author) : 'Auteur inconnu',
            $author ? $author->getEmail() : '',
            $authorDetails
        );
    }
    
    private function buildAuthorDetails($author): array
    {
        if (!$author) {
            return [];
        }
        
        return [
            'biography' => $author->getBiography(),
            'website' => $author->getWebsite(),
            'socialLinks' => $this->formatSocialLinks($author->getSocialLinks()),
            'articlesCount' => $author->getArticles()->count(),
        ];
    }
    
    private function formatTitle(string $title): string
    {
        return ucfirst(strtolower($title));
    }
    
    private function truncateContent(string $content, int $length): string
    {
        if (strlen($content) <= $length) {
            return $content;
        }
        
        return substr($content, 0, $length) . '...';
    }
    
    private function formatAuthorName($author): string
    {
        return $author->getFirstName() . ' ' . strtoupper($author->getLastName());
    }
    
    private function formatSocialLinks(array $socialLinks): array
    {
        // Logique de formatage des liens sociaux
        return array_map(function($link) {
            return [
                'platform' => $link['platform'],
                'url' => $link['url'],
                'verified' => $link['verified'] ?? false,
            ];
        }, $socialLinks);
    }
}
```

### Provider optimisé avec le service
```php
<?php
// src/State/ArticleWithAuthorProvider.php (version optimisée)

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\DTO\ArticleWithAuthorOutput;
use App\Repository\ArticleRepository;
use App\Service\ArticleTransformer;

class ArticleWithAuthorProvider implements ProviderInterface
{
    private ArticleRepository $articleRepository;
    private ArticleTransformer $transformer;
    
    public function __construct(
        ArticleRepository $articleRepository,
        ArticleTransformer $transformer
    ) {
        $this->articleRepository = $articleRepository;
        $this->transformer = $transformer;
    }
    
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        // Logique simplifiée grâce au service
        if ($operation->getName() === 'get') {
            $article = $this->articleRepository->find($uriVariables['id']);
            return $article ? $this->transformer->transformToOutput($article) : null;
        }
        
        if ($operation->getName() === 'get_collection') {
            $articles = $this->articleRepository->findAll();
            return array_map([$this->transformer, 'transformToOutput'], $articles);
        }
        
        return null;
    }
}
```

## Étape 6 : Ajout de filtres et de paramètres de requête

### Configuration des filtres
```php
<?php
// src/Entity/Article.php (ajout des filtres)

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;

#[ApiResource(
    operations: [
        new Get(
            output: ArticleWithAuthorOutput::class,
            provider: ArticleWithAuthorProvider::class
        ),
        new GetCollection(
            output: ArticleWithAuthorOutput::class,
            provider: ArticleWithAuthorProvider::class,
            paginationEnabled: true,
            paginationItemsPerPage: 20
        )
    ]
)]
#[ApiFilter(SearchFilter::class, properties: ['title' => 'partial', 'content' => 'partial'])]
#[ApiFilter(OrderFilter::class, properties: ['publishedAt', 'title'])]
#[ApiFilter(DateFilter::class, properties: ['publishedAt'])]
class Article
{
    // ... propriétés existantes
}
```

### Adaptation du Provider pour les filtres
```php
<?php
// Adaptation du Provider pour gérer les filtres

public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
{
    if ($operation->getName() === 'get_collection') {
        // Récupération des filtres du contexte
        $filters = $context['filters'] ?? [];
        $order = $context['order'] ?? ['publishedAt' => 'DESC'];
        
        return $this->provideFilteredCollection($filters, $order);
    }
    
    // ... reste du code
}

private function provideFilteredCollection(array $filters, array $order): array
{
    $queryBuilder = $this->articleRepository->createQueryBuilder('a')
        ->leftJoin('a.author', 'author')
        ->addSelect('author');
    
    // Application des filtres
    if (isset($filters['title'])) {
        $queryBuilder->andWhere('a.title LIKE :title')
            ->setParameter('title', '%' . $filters['title'] . '%');
    }
    
    // Application du tri
    foreach ($order as $field => $direction) {
        $queryBuilder->addOrderBy('a.' . $field, $direction);
    }
    
    $articles = $queryBuilder->getQuery()->getResult();
    
    return array_map([$this->transformer, 'transformToOutput'], $articles);
}
```

## Étape 7 : Test de l'API

### Test avec cURL
```bash
# Récupérer un article spécifique
curl -X GET "https://votre-api.com/api/articles/1" \
  -H "Accept: application/json"

# Récupérer la collection avec filtres
curl -X GET "https://votre-api.com/api/articles?title=api&order[publishedAt]=desc" \
  -H "Accept: application/json"

# Récupérer avec pagination
curl -X GET "https://votre-api.com/api/articles?page=2&itemsPerPage=10" \
  -H "Accept: application/json"
```

### Réponse attendue
```json
{
  "@context": "/api/contexts/Article",
  "@id": "/api/articles/1",
  "@type": "Article",
  "id": 1,
  "title": "Introduction à API Platform V4",
  "content": "API Platform est un framework PHP pour créer des API...",
  "publishedAt": "2024-01-15T10:30:00+00:00",
  "authorName": "Jean DUPONT",
  "authorEmail": "jean.dupont@example.com",
  "authorDetails": {
    "biography": "Développeur Symfony expérimenté...",
    "website": "https://jeandupont.dev",
    "socialLinks": [
      {
        "platform": "twitter",
        "url": "https://twitter.com/jeandupont",
        "verified": true
      }
    ],
    "articlesCount": 15
  }
}
```

## Étape 8 : Bonnes pratiques et optimisation

### 1. Cache des résultats
```php
// Ajout du cache dans le Provider
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\CacheInterface;

class ArticleWithAuthorProvider implements ProviderInterface
{
    private CacheInterface $cache;
    
    public function __construct(
        // ... autres dépendances
        CacheInterface $cache
    ) {
        $this->cache = $cache;
    }
    
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $cacheKey = 'article_' . ($uriVariables['id'] ?? 'collection');
        
        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($operation, $uriVariables, $context) {
            $item->expiresAfter(3600); // Cache pendant 1 heure
            
            // Logique originale de récupération des données
            if ($operation->getName() === 'get') {
                $article = $this->articleRepository->find($uriVariables['id']);
                return $article ? $this->transformer->transformToOutput($article) : null;
            }
            
            // ... reste du code
        });
    }
}
```

### 2. Gestion des erreurs
```php
// Ajout de la gestion des exceptions
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
{
    try {
        if ($operation->getName() === 'get') {
            $article = $this->articleRepository->find($uriVariables['id']);
            
            if (!$article) {
                throw new NotFoundHttpException('Article non trouvé');
            }
            
            return $this->transformer->transformToOutput($article);
        }
        
        // ... reste du code
    } catch (\Exception $e) {
        // Log de l'erreur
        $this->logger->error('Erreur dans ArticleWithAuthorProvider: ' . $e->getMessage());
        
        // Relancer l'exception ou retourner une réponse d'erreur
        throw $e;
    }
}
```

### 3. Tests unitaires
```php
<?php
// tests/State/ArticleWithAuthorProviderTest.php

namespace App\Tests\State;

use App\Entity\Article;
use App\Entity\Author;
use App\Repository\ArticleRepository;
use App\Service\ArticleTransformer;
use App\State\ArticleWithAuthorProvider;
use PHPUnit\Framework\TestCase;

class ArticleWithAuthorProviderTest extends TestCase
{
    public function testProvideSingleArticle()
    {
        // Mock des dépendances
        $articleRepository = $this->createMock(ArticleRepository::class);
        $transformer = $this->createMock(ArticleTransformer::class);
        
        // Création d'un article de test
        $article = new Article();
        $article->setId(1);
        $article->setTitle('Test Article');
        
        $author = new Author();
        $author->setFirstName('John');
        $author->setLastName('Doe');
        $article->setAuthor($author);
        
        // Configuration des mocks
        $articleRepository->method('find')
            ->with(1)
            ->willReturn($article);
        
        $provider = new ArticleWithAuthorProvider($articleRepository, $transformer);
        
        // Test de la méthode provide
        $result = $provider->provide(
            $this->createMockOperation('get'),
            ['id' => 1],
            []
        );
        
        $this->assertNotNull($result);
    }
    
    private function createMockOperation(string $name)
    {
        $operation = $this->createMock(Operation::class);
        $operation->method('getName')->willReturn($name);
        
        return $operation;
    }
}
```

## Conclusion

### Avantages de l'utilisation d'un Provider avec DTO
1. **Contrôle total** sur la récupération et le formatage des données
2. **Performance** grâce à la possibilité d'optimiser les requêtes
3. **Flexibilité** pour combiner des données de multiples sources
4. **Maintenabilité** en séparant la logique métier du contrôleur
5. **Réutilisabilité** du code à travers différentes opérations

### Cas d'utilisation recommandés
- Agrégation de données provenant de plusieurs entités
- Formatage complexe des données avant envoi
- Logique métier spécifique lors de la récupération
- Optimisation des performances avec cache
- Versionnement d'API avec différents formats de réponse

### Prochaines étapes
1. Explorer l'utilisation des Processors pour les opérations d'écriture
2. Implémenter la pagination personnalisée
3. Ajouter la gestion des sous-ressources
4. Mettre en place la sérialisation avancée
5. Configurer la documentation OpenAPI personnalisée

Ce tutoriel vous a montré comment maîtriser la récupération de données dans API Platform V4. N'hésitez pas à adapter ces concepts à vos besoins spécifiques et à explorer la documentation officielle pour approfondir vos connaissances.
