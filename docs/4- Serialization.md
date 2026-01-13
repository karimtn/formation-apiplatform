# Tutoriel : Sérialisation et Désérialisation avec Symfony et API Platform

## Introduction

Bonjour à tous et bienvenue dans ce tutoriel sur la sérialisation et la désérialisation avec Symfony et API Platform. Dans cette documentation, nous allons explorer les concepts de base, le workflow, et comment les implémenter dans vos applications.

## Table des matières

1. [Concepts de base](#concepts-de-base)
2. [Workflow de sérialisation](#workflow-de-sérialisation)
3. [Mise en pratique avec API Platform](#mise-en-pratique-avec-api-platform)
4. [Utilisation des groupes de normalisation](#utilisation-des-groupes-de-normalisation)
5. [Gestion des relations entre entités](#gestion-des-relations-entre-entités)
6. [Configuration globale](#configuration-globale)

## Concepts de base

### Sérialisation vs Désérialisation

- **Sérialisation** : Transformation d'un objet vers un format structuré (JSON, XML, etc.)
- **Désérialisation** : Transformation d'un format structuré vers un objet

### Fonctions principales

Le processus peut être décomposé en deux grandes fonctions :

1. **Normalisation** : Transformation d'un objet vers un tableau
2. **Encodage** : Transformation d'un tableau vers un format JSON/XML

## Workflow de sérialisation

```
[Objet] → [Normalisation] → [Tableau] → [Encodage] → [JSON/XML]
```

Et en sens inverse pour la désérialisation :

```
[JSON/XML] → [Décodage] → [Tableau] → [Dénormalisation] → [Objet]
```

## Mise en pratique avec API Platform

### Configuration de base

API Platform applique automatiquement la sérialisation et la désérialisation. Voici un exemple d'entité Article :

```php
<?php
// src/Entity/Article.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ApiResource]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 255)]
    private ?string $content = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $publishedAt = null;

    // Getters et setters...
}
```

## Utilisation des groupes de normalisation

### Problématique

Par défaut, toutes les propriétés de l'entité sont exposées dans l'API. Pour contrôler quels champs sont exposés, nous utilisons les groupes de normalisation.

### Implémentation

1. **Ajouter les attributs de groupe** :

```php
<?php
// src/Entity/Article.php

use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['read']]
        ),
        new Post(
            denormalizationContext: ['groups' => ['write']]
        )
    ]
)]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['read', 'write'])]
    private ?string $title = null;

    #[ORM\Column(length: 255)]
    #[Groups(['read', 'write'])]
    private ?string $content = null;

    #[ORM\Column]
    #[Groups(['write'])]
    private ?\DateTimeImmutable $publishedAt = null;

    // Getters et setters...
}
```

2. **Explication** :
   - `normalizationContext` : Contrôle les champs en lecture (GET)
   - `denormalizationContext` : Contrôle les champs en écriture (POST, PUT, PATCH)
   - Les groupes `read` et `write` sont appliqués aux propriétés concernées

### Avantages

- Contrôle précis des champs exposés
- Séparation des préoccupations (lecture vs écriture)
- Sécurité améliorée (ne pas exposer de données sensibles)

## Gestion des relations entre entités

### Création d'une entité avec relation

1. **Créer l'entité Author** :

```bash
symfony console make:entity Author
```

2. **Définir la relation** :

```php
<?php
// src/Entity/Author.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ApiResource]
class Author
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['read'])]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    #[Groups(['read'])]
    private ?string $lastName = null;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: Article::class)]
    private Collection $articles;

    // Getters et setters...
}
```

3. **Ajouter la relation dans Article** :

```php
<?php
// src/Entity/Article.php

#[ORM\ManyToOne(targetEntity: Author::class, inversedBy: 'articles')]
#[Groups(['read'])]
private ?Author $author = null;
```

### Utilisation des relations dans l'API

1. **Création d'un article avec un auteur** :

```json
{
  "title": "Titre de l'article",
  "content": "Contenu de l'article",
  "publishedAt": "2024-01-01T12:00:00+00:00",
  "author": "/api/authors/1"
}
```

2. **API Platform comprend automatiquement** :
   - Les références par URI (IRI)
   - Convertit les URI en objets
   - Gère les relations lors de la sérialisation/désérialisation

## Configuration globale

Au lieu de configurer les contextes de normalisation/dénormalisation sur chaque opération, vous pouvez les définir au niveau de la ressource :

```php
<?php
// src/Entity/Article.php

#[ApiResource(
    normalizationContext: ['groups' => ['read']],
    denormalizationContext: ['groups' => ['write']]
)]
class Article
{
    // ...
}
```

Cette configuration s'appliquera à toutes les opérations de la ressource.

## Bonnes pratiques

1. **Séparation des groupes** : Utilisez des groupes distincts pour la lecture et l'écriture
2. **Documentation** : Annotez vos propriétés avec des contraintes de validation
3. **Tests** : Testez vos endpoints avec différents jeux de données
4. **Sécurité** : N'exposez jamais les champs sensibles dans les groupes de lecture

## Conclusion

La sérialisation et la désérialisation sont des concepts fondamentaux dans la construction d'APIs. Avec API Platform et Symfony, vous disposez d'outils puissants pour :

- Contrôler précisément les données exposées
- Gérer les relations complexes entre entités
- Séparer les préoccupations de lecture et d'écriture
- Configurer globalement ou localement vos ressources

N'oubliez pas de :
1. Importer la classe `Groups` du composant Serializer
2. Appliquer les groupes aux relations
3. Utiliser les migrations Doctrine pour mettre à jour votre schéma de base de données

Avec ces concepts en main, vous pouvez construire des APIs robustes, sécurisées et maintenables.

## Ressources supplémentaires

- [Documentation Symfony Serializer](https://symfony.com/doc/current/serializer.html)
- [Documentation API Platform](https://api-platform.com/docs/core/serialization/)
- [Doctrine ORM Documentation](https://www.doctrine-project.org/projects/orm.html)

Bon développement !
