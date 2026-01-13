# Tutoriel : Traitements personnalisés pour les méthodes GET dans API Platform

## Introduction

Dans ce tutoriel, nous allons explorer comment créer des traitements personnalisés pour les méthodes GET (GET item et GET collection) dans API Platform. Nous verrons comment utiliser les **providers** pour personnaliser le comportement par défaut, soit en créant nos propres requêtes, soit en ajoutant des traitements supplémentaires aux résultats d'API Platform.

## Prérequis

- Une installation fonctionnelle d'API Platform
- Une entité `Article` avec un repository
- Postman ou un client API similaire pour les tests

## 1. Création d'un provider custom pour GET collection

### 1.1 Création du provider via la ligne de commande

Pour créer un provider, vous pouvez utiliser la commande Symfony :

```bash
php bin/console make:state-provider CustomGetCollectionProvider
```

Cette commande crée un fichier dans le dossier `src/State/` qui implémente l'interface `ProviderInterface`.

### 1.2 Structure de base du provider

```php
<?php
// src/State/CustomGetCollectionProvider.php

namespace App\State;

use App\Repository\ArticleRepository;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

class CustomGetCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ArticleRepository $articleRepository
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): iterable
    {
        // Votre logique personnalisée ici
    }
}
```

### 1.3 Implémentation d'une requête personnalisée

Supposons que vous vouliez récupérer uniquement les articles avec un titre spécifique :

```php
public function provide(Operation $operation, array $uriVariables = [], array $context = []): iterable
{
    // Exemple : récupérer uniquement l'article avec le titre "title one"
    return $this->articleRepository->findOneBy([
        'title' => 'Title One'
    ]);
}
```

### 1.4 Liaison du provider à la méthode GET collection

Dans votre entité `Article`, configurez l'opération GET collection pour utiliser votre provider :

```php
#[ApiResource(
    operations: [
        new GetCollection(
            provider: CustomGetCollectionProvider::class
        ),
        // ... autres opérations
    ]
)]
class Article
{
    // ... propriétés et méthodes
}
```

## 2. Utilisation du traitement standard avec modifications supplémentaires

### 2.1 Injection du provider standard d'API Platform

Si vous souhaitez utiliser le traitement standard d'API Platform et y ajouter des modifications, injectez le provider standard :

```php
<?php
// src/State/CustomGetCollectionProvider.php

namespace App\State;

use App\Entity\Article;
use ApiPlatform\Doctrine\Orm\State\CollectionProvider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

class CustomGetCollectionProvider implements ProviderInterface
{
    public function __construct(
        #[Autowire(service: CollectionProvider::class)]
        private ProviderInterface $provider
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): iterable
    {
        // Utilisation du provider standard
        $data = $this->provider->provide($operation, $uriVariables, $context);
        
        // Traitements supplémentaires
        foreach ($data as $article) {
            if ($article instanceof Article) {
                // Exemple : mettre le titre en majuscules
                $article->setTitle(strtoupper($article->getTitle()));
            }
        }
        
        return $data;
    }
}
```

### 2.2 Configuration avec l'attribut Autowire

Notez l'utilisation de l'attribut `#[Autowire]` pour spécifier quel service injecter. Pour les méthodes GET collection, utilisez `CollectionProvider::class`, et pour les méthodes GET item, utilisez `ItemProvider::class`.

## 3. Configuration alternative via services.yaml

Au lieu d'utiliser l'attribut `#[Autowire]`, vous pouvez configurer l'injection dans le fichier `config/services.yaml` :

```yaml
services:
    App\State\CustomGetCollectionProvider:
        arguments:
            $provider: '@api_platform.doctrine.orm.state.collection_provider'
        tags:
            - { name: 'api_platform.state_provider' }
```

## 4. Utilisation des filtres avec traitement personnalisé

Votre provider peut également utiliser les filtres définis sur votre entité. Le provider standard injecté appliquera automatiquement ces filtres :

```php
public function provide(Operation $operation, array $uriVariables = [], array $context = []): iterable
{
    // Le provider standard applique les filtres définis (ex: filtre sur le titre)
    $data = $this->provider->provide($operation, $uriVariables, $context);
    
    // Vos traitements supplémentaires
    // ...
    
    return $data;
}
```

## 5. Résumé et bonnes pratiques

### 5.1 Quand utiliser un provider custom

- **Requêtes personnalisées** : Lorsque vous avez besoin d'une logique de récupération de données spécifique que le système par défaut ne peut pas gérer
- **Traitements post-récupération** : Lorsque vous devez modifier les données après leur récupération par API Platform
- **Logique métier complexe** : Quand la récupération des données nécessite une logique métier complexe

### 5.2 Points clés à retenir

1. **Deux types de providers** :
   - `ItemProvider` pour les opérations GET sur un seul item (avec ID)
   - `CollectionProvider` pour les opérations GET collection

2. **Deux approches d'injection** :
   - Via l'attribut `#[Autowire]` dans le constructeur
   - Via la configuration dans `services.yaml`

3. **Compatibilité avec les filtres** : Le provider standard applique automatiquement les filtres définis sur votre entité.

4. **Flexibilité** : Vous pouvez choisir entre remplacer complètement la logique de récupération ou simplement l'enrichir.

## 6. Exemple complet

Voici un exemple complet de provider qui utilise le traitement standard et modifie les résultats :

```php
<?php
// src/State/CustomGetCollectionProvider.php

namespace App\State;

use App\Entity\Article;
use ApiPlatform\Doctrine\Orm\State\CollectionProvider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

class CustomGetCollectionProvider implements ProviderInterface
{
    public function __construct(
        #[Autowire(service: CollectionProvider::class)]
        private ProviderInterface $provider
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): iterable
    {
        // 1. Récupération des données via le provider standard
        $data = $this->provider->provide($operation, $uriVariables, $context);
        
        // 2. Traitements personnalisés
        $processedData = [];
        
        foreach ($data as $article) {
            if ($article instanceof Article) {
                // Modification du titre
                $article->setTitle(strtoupper($article->getTitle()));
                
                // Autres traitements possibles...
                // $article->setContent(htmlspecialchars($article->getContent()));
                
                $processedData[] = $article;
            }
        }
        
        // 3. Retour des données modifiées
        return $processedData;
    }
}
```

## Conclusion

Les providers d'API Platform offrent une grande flexibilité pour personnaliser le comportement des méthodes GET. Que vous ayez besoin de requêtes complètement personnalisées ou simplement d'ajouter des traitements aux résultats existants, cette approche vous permet de garder votre code propre et maintenable.

N'oubliez pas de tester vos providers avec Postman ou un client similaire pour vérifier que les résultats correspondent à vos attentes.
