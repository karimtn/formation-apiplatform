# Tutorial : Configuration des Méthodes HTTP, Format de Réponse et Pagination avec API Platform

## Introduction
Ce tutoriel explique comment configurer les méthodes HTTP, les formats de réponse et la pagination dans une API créée avec API Platform. Nous allons couvrir plusieurs niveaux de configuration et options avancées.

## Prérequis
- Connaissance de base d'API Platform
- Projet Symfony avec API Platform installé
- Entité existante (ex: `Article`)

## 1. Configuration des Méthodes HTTP

### Ajout des méthodes manquantes

```php
// src/ApiResource/Article.php
#[ApiResource(
    operations: [
        new Get(),           // Récupération par ID
        new GetCollection(), // Récupération de collection
        new Post(),
        new Put(),
        new Patch(),         // Méthode PATCH ajoutée
        new Delete(),        // Méthode DELETE ajoutée
    ]
)]
class Article
{
    // ... vos propriétés et méthodes
}
```

## 2. Configuration des Formats de Réponse

### Modification du fichier de configuration

```yaml
# api_platform.yaml
api_platform:
    version: '1.0.0'
    formats:
        jsonld:   ['application/ld+json']
        json:     ['application/json']      # Format JSON simple
```

### Résultat des configurations
Avec cette configuration, votre API accepte deux formats :
- `application/ld+json` : Format JSON-LD avec métadonnées
- `application/json` : Format JSON simple sans métadonnées

### Test avec différents headers
```bash
# Format JSON-LD
curl -H "Accept: application/ld+json" https://votre-api.com/articles

# Format JSON simple
curl -H "Accept: application/json" https://votre-api.com/articles
```

## 3. Configuration de la Pagination

API Platform offre trois niveaux de configuration pour la pagination.

### Niveau 1 : Configuration globale (application)

```yaml
# api_platform.yaml
api_platform:
    defaults:
        pagination_enabled: true           # Active/désactive la pagination
        pagination_items_per_page: 30      # Nombre d'items par page par défaut
```

### Niveau 2 : Configuration par entité

```php
#[ApiResource(
    paginationEnabled: false,              # Désactive la pagination pour cette entité
    // ou
    paginationItemsPerPage: 20,            # 20 items par page pour cette entité
)]
class Article
{
    // ...
}
```

### Niveau 3 : Configuration par opération

```php
#[ApiResource(
    operations: [
        new GetCollection(
            paginationEnabled: false,      # Désactive la pagination pour cette opération
            paginationItemsPerPage: 10,    # 10 items par page pour cette opération
        ),
    ]
)]
```

### Options de pagination avancées

```php
new GetCollection(
    paginationClientEnabled: true,         # Permet au client de contrôler la pagination
    paginationClientItemsPerPage: true,    # Permet au client de définir items_per_page
    paginationPartial: true,               // Pagination partielle
)
```

Avec ces options, les clients peuvent utiliser des paramètres de requête :
- `?pagination=true/false`
- `?itemsPerPage=nombre`
- `?page=numero`

## 4. Personnalisation des Routes avec URI Template

### Création de routes personnalisées

```php
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/get-articles',  // Route personnalisée
            name: 'get_articles'           // Nom de la route
        ),
        new GetCollection(
            uriTemplate: '/get-articles-2', // Autre route personnalisée
            name: 'get_articles_2'
        ),
    ]
)]
```

### Avantages des routes personnalisées
- Permet d'avoir plusieurs endpoints `GetCollection` avec des comportements différents
- Utile pour des filtres ou requêtes spécifiques
- Améliore la lisibilité et l'organisation de l'API

## 5. Débogage et Vérification

### Vérification des requêtes Doctrine

Lors du débogage, vous pouvez vérifier les requêtes SQL générées :

```bash
# Avec la pagination activée
SELECT * FROM article ORDER BY id ASC LIMIT 30

# Avec pagination_items_per_page: 20
SELECT * FROM article ORDER BY id ASC LIMIT 20
```

### Hiérarchie des configurations

La pagination suit cette hiérarchie (du plus spécifique au plus général) :
1. **Configuration d'opération** : Écrase toutes les autres
2. **Configuration d'entité** : Écrase la configuration globale
3. **Configuration globale** : Valeurs par défaut

## 6. Exemple Complet

```php
#[ApiResource(
    paginationEnabled: true,
    paginationItemsPerPage: 25,
    operations: [
        new Get(),
        new GetCollection(
            uriTemplate: '/articles/custom',
            name: 'articles_custom',
            paginationEnabled: false      // Écrase la configuration de l'entité
        ),
        new GetCollection(
            uriTemplate: '/articles/paginated',
            name: 'articles_paginated',
            paginationClientEnabled: true,
            paginationClientItemsPerPage: true
        ),
        new Post(),
        new Put(),
        new Patch(),
        new Delete(),
    ]
)]
class Article
{
    #[ApiProperty(identifier: true)]
    private ?int $id = null;
    
    // ... autres propriétés et méthodes
}
```

## 7. Gestion du Code Source

### Mise sur GitHub

```bash
# Initialisation du dépôt
git init
git add .
git commit -m "Configuration API Platform : méthodes HTTP, format et pagination"

# Configuration du remote
git remote add origin https://github.com/votre-utilisateur/api-platform-config.git

# Push sur la branche principale
git push -u origin master
```

## Bonnes Pratiques

1. **Toujours nommer vos routes** : Évite les conflits lors de la création de routes personnalisées
2. **Utiliser les formats appropriés** : JSON-LD pour les applications sémantiques, JSON simple pour les clients légers
3. **Documenter les options de pagination** : Informez vos clients des paramètres disponibles
4. **Tester les différentes configurations** : Vérifiez la hiérarchie des configurations
5. **Versionner votre code** : Gardez une trace des changements de configuration

## Conclusion

API Platform offre une grande flexibilité pour configurer les méthodes HTTP, les formats de réponse et la pagination. En comprenant les différents niveaux de configuration (global, entité, opération), vous pouvez adapter finement votre API aux besoins spécifiques de vos clients.

## Ressources

- [Dépôt GitHub exemple](https://github.com/votre-utilisateur/api-platform-config)
- [Documentation officielle API Platform](https://api-platform.com/docs)
- [Guide des formats de réponse](https://api-platform.com/docs/core/content-negotiation)

---

*Ce tutoriel est basé sur une transcription vidéo et a été adapté pour une documentation claire et structurée.*
