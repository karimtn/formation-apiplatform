# Tutoriel : Utilisation des filtres dans API Platform

## Introduction

Bienvenue dans ce tutoriel sur les filtres proposés par API Platform. Nous allons voir comment configurer et utiliser ces filtres sans développement spécifique, juste par configuration selon nos besoins.

## Prérequis

- Un projet Symfony avec API Platform installé
- Connaissance de base des entités et des repositories

## 1. Filtres de base avec l'attribut `#[ApiFilter]`

### 1.1 Filtre sur un champ string (title)

Pour ajouter un filtre sur un champ, utilisez l'attribut `#[ApiFilter]` :

```php
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;

#[ApiFilter(SearchFilter::class, properties: ['title' => 'partial'])]
class Article
{
    // ...
}
```

### 1.2 Stratégies de recherche pour les strings

Plusieurs stratégies sont disponibles pour les champs string :

- **exact** : recherche exacte (équivalent SQL `=`)
- **partial** : recherche avec `%` au début et à la fin (équivalent SQL `LIKE '%valeur%'`)
- **start** : recherche avec `%` à la fin (équivalent SQL `LIKE 'valeur%'`)
- **end** : recherche avec `%` au début (équivalent SQL `LIKE '%valeur'`)

Exemple avec stratégie partial :
```php
#[ApiFilter(SearchFilter::class, properties: ['title' => 'partial'])]
```

Exemple avec stratégie exact :
```php
#[ApiFilter(SearchFilter::class, properties: ['title' => 'exact'])]
```

### 1.3 Utilisation dans Swagger

Une fois configuré, votre interface Swagger affichera un champ de recherche pour le titre. Vous pouvez tester avec différentes valeurs.

## 2. Filtres sur plusieurs champs

Vous pouvez appliquer des stratégies différentes à plusieurs champs :

```php
#[ApiFilter(SearchFilter::class, properties: [
    'title' => 'partial',
    'content' => 'exact'
])]
```

## 3. Filtre de tri (OrderFilter)

Pour ajouter un tri sur un champ :

```php
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;

#[ApiFilter(OrderFilter::class, properties: ['title'], arguments: ['orderParameterName' => 'order'])]
```

Dans Swagger, vous pourrez alors utiliser les paramètres `?order[title]=asc` ou `?order[title]=desc`.

## 4. Création d'un service de filtre personnalisé

Si vous avez plusieurs endpoints (`GET collection`) avec des besoins de filtrage différents, créez un service dédié.

### 4.1 Création du fichier de configuration

Dans `config/services.yaml`, ajoutez :

```yaml
services:
    app.article.search_filter:
        parent: 'api_platform.doctrine.orm.search_filter'
        arguments:
            $properties:
                title: 'partial'
                content: 'partial'
        tags: ['api_platform.filter']
```

### 4.2 Utilisation dans le contrôleur

Dans votre contrôleur, spécifiez le filtre à utiliser :

```php
#[ApiResource(
    operations: [
        new GetCollection(
            filters: ['app.article.search_filter']
        )
    ]
)]
class Article
{
    // ...
}
```

## 5. Filtrage sur les relations

Pour filtrer sur les relations entre entités :

```php
#[ApiFilter(SearchFilter::class, properties: [
    'author.firstName' => 'partial'
])]
```

Dans Swagger, vous pourrez filtrer avec le paramètre `?author.firstName=valeur`.

## 6. Filtres spécifiques par opération

Pour éviter que les filtres s'appliquent à toutes les méthodes `GET collection` d'une entité, spécifiez-les au niveau de chaque opération :

```php
#[ApiResource(
    operations: [
        new GetCollection(
            filters: [SearchFilter::class]
        )
    ]
)]
#[ApiFilter(SearchFilter::class, properties: ['title' => 'partial'])]
```

## 7. Recherche insensible à la casse

API Platform offre des options pour la recherche insensible à la casse :

- **i_partial** : recherche partial insensible à la casse
- **i_exact** : recherche exacte insensible à la casse

```php
#[ApiFilter(SearchFilter::class, properties: ['title' => 'i_partial'])]
```

**Question à la communauté :** Dans un système utilisant MySQL, y a-t-il une différence entre l'utilisation de `partial` et `i_partial` ? Partagez vos réponses en commentaires !

## Conclusion

Les filtres d'API Platform sont puissants et configurables. Vous pouvez :
- Les appliquer directement sur les champs
- Utiliser différentes stratégies de recherche
- Créer des services de filtre personnalisés
- Filtrer sur les relations
- Spécifier des filtres par opération

N'oubliez pas de consulter la documentation officielle pour plus d'options et de détails.

## Ressources supplémentaires

- [Documentation officielle des filtres](https://api-platform.com/docs/core/filters/)
- [Documentation de l'attribut ApiFilter](https://api-platform.com/docs/core/filters/#apifilter-attribute)

Bon développement !
