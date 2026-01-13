# Tutoriel : Utiliser un DTO avec un Processeur pour une création conjointe

## Introduction
Dans ce tutoriel, nous allons découvrir comment utiliser un DTO (Data Transfer Object) avec un processeur dans le but d'insérer simultanément un auteur et un article via un seul appel API. Cela évite de faire deux appels séparés (un pour l'auteur, un pour l'article) et simplifie l'opération.

### Prérequis
- Connaissance de base de Symfony et API Platform.
- Environnement de développement configuré avec API Platform.

## Étape 1 : Définition du besoin
Le besoin est de créer un auteur et un article en une seule requête. Au lieu de :
1. Appeler la création de l'auteur.
2. Récupérer l'URI de l'auteur.
3. Appeler la création de l'article avec cet URI.

Nous allons tout faire en un seul appel avec un DTO.

## Étape 2 : Création de la méthode POST
Dans votre contrôleur (ou directement via API Platform), créez une nouvelle méthode POST. Utilisez un nom similaire à celui utilisé pour le provider, mais avec le suffixe `_post` pour le différencier.

Exemple de configuration dans une ressource API Platform :

```yaml
# api/resources/ArticleAuthor.yaml
ArticleAuthor:
    collectionOperations:
        post:
            method: 'POST'
            path: '/article_author/post'
            input: ArticleAuthorRequest
            output: ArticleAuthorResponse
            processor: ArticleAuthorStateProcessor
```

## Étape 3 : Création du processeur
Générez le processeur avec la ligne de commande :

```bash
php bin/console make:state-processor ArticleAuthorStateProcessor
```

Ce processeur contiendra la logique de création de l'auteur et de l'article.

## Étape 4 : Création des DTOs

### DTO d'entrée (Input) : ArticleAuthorRequest
Ce DTO définit les champs nécessaires pour la création.

```php
<?php
// src/DTO/ArticleAuthorRequest.php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class ArticleAuthorRequest
{
    /**
     * @Assert\NotBlank
     * @Assert\Length(max=255)
     */
    public string $title;

    /**
     * @Assert\NotBlank
     */
    public string $content;

    /**
     * @Assert\NotBlank
     * @Assert\Length(max=100)
     */
    public string $first;

    /**
     * @Assert\NotBlank
     * @Assert\Length(max=100)
     */
    public string $last;
}
```

### DTO de sortie (Output) : ArticleAuthorResponse
Ce DTO définit les données retournées après création.

```php
<?php
// src/DTO/ArticleAuthorResponse.php

namespace App\DTO;

class ArticleAuthorResponse
{
    public string $title;
    public string $authorFirstName;
    public string $authorLastName;

    public function __construct(string $title, string $authorFirstName, string $authorLastName)
    {
        $this->title = $title;
        $this->authorFirstName = $authorFirstName;
        $this->authorLastName = $authorLastName;
    }
}
```

## Étape 5 : Implémentation du processeur
Le processeur `ArticleAuthorStateProcessor` va :
1. Récupérer les données du DTO d'entrée.
2. Créer l'entité `Author` et l'entité `Article`.
3. Persister les deux entités.
4. Établir la relation entre l'article et l'auteur.
5. Retourner le DTO de sortie.

```php
<?php
// src/StateProcessor/ArticleAuthorStateProcessor.php

namespace App\StateProcessor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\DTO\ArticleAuthorRequest;
use App\DTO\ArticleAuthorResponse;
use App\Entity\Article;
use App\Entity\Author;
use Doctrine\ORM\EntityManagerInterface;

class ArticleAuthorStateProcessor implements ProcessorInterface
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function process($data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        // Vérifier que $data est bien une instance de ArticleAuthorRequest
        if (!$data instanceof ArticleAuthorRequest) {
            throw new \InvalidArgumentException('Expected instance of ArticleAuthorRequest');
        }

        // Création de l'auteur
        $author = new Author();
        $author->setFirstName($data->first);
        $author->setLastName($data->last);

        // Création de l'article
        $article = new Article();
        $article->setTitle($data->title);
        $article->setContent($data->content);
        $article->setAuthor($author); // Établir la relation

        // Persistance
        $this->entityManager->persist($author);
        $this->entityManager->persist($article);
        $this->entityManager->flush();

        // Retourner le DTO de réponse
        return new ArticleAuthorResponse(
            $article->getTitle(),
            $author->getFirstName(),
            $author->getLastName()
        );
    }
}
```

## Étape 6 : Test de l'endpoint
Utilisez l'interface Swagger ou un outil comme Postman pour tester.

- **URL** : `POST /article_author/post`
- **Corps de la requête** (JSON) :
```json
{
  "title": "Mon titre d'article",
  "content": "Contenu de l'article",
  "first": "John",
  "last": "Doe"
}
```

- **Réponse attendue** :
```json
{
  "title": "Mon titre d'article",
  "authorFirstName": "John",
  "authorLastName": "Doe"
}
```

## Étape 7 : Ajout de validation
Vous pouvez ajouter des contraintes de validation dans le DTO `ArticleAuthorRequest` comme montré précédemment. Par exemple, pour limiter la longueur du titre :

```php
/**
 * @Assert\NotBlank
 * @Assert\Length(max=100)
 */
public string $title;
```

Si la validation échoue, une erreur 400 sera retournée avec les détails.

## Conclusion
Ce tutoriel a montré comment :
- Utiliser un DTO avec un processeur pour insérer deux entités liées en un seul appel.
- Créer des DTOs d'entrée et de sortie.
- Implémenter la logique dans un processeur.
- Ajouter de la validation.

Vous pouvez maintenant adapter ce patron pour des cas plus complexes (mises à jour, suppressions, collections, etc.). N'hésitez pas à explorer les autres opérations (PUT, PATCH, DELETE) et à déléguer la logique métier à des services si nécessaire.

À bientôt pour un nouveau tutoriel !
