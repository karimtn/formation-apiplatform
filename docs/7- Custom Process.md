# Tutoriel : Utiliser un State Processor dans API Platform pour le hachage de mot de passe

## Introduction

Dans ce tutoriel, nous allons découvrir comment utiliser les **State Processors** dans API Platform pour effectuer des traitements spécifiques avant l'insertion de données. Notre exemple concret sera le hachage de mot de passe lors de la création d'un utilisateur.

## Prérequis

- Un projet Symfony avec API Platform
- PHP 8.0 ou supérieur
- Composer installé
- Une base de données configurée

## Étape 1 : Création de l'entité User

### Via la ligne de commande

```bash
# Création de l'entité User
php bin/console make:entity User

# Ajout des champs
? Ajoutez un champ à User (appuyez sur <return> pour arrêter) :
> first_name (string, 255)
> last_name (string, 255)
> email (string, 255) - unique
> password (string, 255)

# Création de la migration
php bin/console make:migration

# Exécution de la migration
php bin/console doctrine:migrations:migrate
```

### Structure de l'entité générée

```php
#[ApiResource]
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    // Getters et setters...
}
```

## Étape 2 : Test initial sans traitement

Créons d'abord un endpoint POST simple pour voir le problème :

```php
#[ApiResource]
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User
{
    // ... propriétés

    #[POST]
    public function post(): self
    {
        return $this;
    }
}
```

### Test avec Insomnia/Postman

```json
POST /api/users
{
    "firstName": "John",
    "lastName": "Doe",
    "email": "test1@gmail.com",
    "password": "monmotdepasse123"
}
```

**Problème** : Le mot de passe est stocké en clair dans la base de données.

## Étape 3 : Création du State Processor

### Méthode 1 : Via la ligne de commande

```bash
php bin/console make:state-processor InsertUserProcessor
```

### Méthode 2 : Manuellement

Créez un fichier `src/State/InsertUserProcessor.php`

## Étape 4 : Implémentation du hachage de mot de passe

```php
<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class InsertUserProcessor implements ProcessorInterface
{
    public function __construct(
        private UserPasswordHasherInterface $userPasswordHasher,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function process($data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        // Vérification que l'objet est bien un User
        if (!$data instanceof User) {
            return $data;
        }

        // Hachage du mot de passe
        $hashedPassword = $this->userPasswordHasher->hashPassword(
            $data,
            $data->getPassword()
        );

        // Mise à jour du mot de passe haché
        $data->setPassword($hashedPassword);

        // Persistance et flush
        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
```

## Étape 5 : Liaison du Processor avec l'entité

Modifiez l'entité User pour utiliser le processor :

```php
#[ApiResource(
    operations: [
        new Post(processor: InsertUserProcessor::class)
    ]
)]
class User
{
    // ... reste du code
}
```

## Étape 6 : Test du hachage

Testez à nouveau la création d'un utilisateur :

```json
POST /api/users
{
    "firstName": "Jane",
    "lastName": "Doe",
    "email": "test2@gmail.com",
    "password": "monmotdepasse123"
}
```

**Résultat** : Le mot de passe est maintenant correctement haché dans la base de données.

## Étape 7 : Alternative - Utilisation du Processor Interface

Pour déléguer la persistance à API Platform, modifiez le processor :

```php
<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class InsertUserProcessor implements ProcessorInterface
{
    public function __construct(
        private UserPasswordHasherInterface $userPasswordHasher,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor
    ) {
    }

    public function process($data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        // Vérification que l'objet est bien un User
        if (!$data instanceof User) {
            return $data;
        }

        // Hachage du mot de passe
        $hashedPassword = $this->userPasswordHasher->hashPassword(
            $data,
            $data->getPassword()
        );

        // Mise à jour du mot de passe haché
        $data->setPassword($hashedPassword);

        // Délégation de la persistance au processor par défaut
        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
```

## Étape 8 : Configuration alternative via services.yaml

Vous pouvez également configurer l'injection de dépendance dans `config/services.yaml` :

```yaml
services:
    App\State\InsertUserProcessor:
        arguments:
            $persistProcessor: '@api_platform.doctrine.orm.state.persist_processor'
```

## Points importants à retenir

1. **State Processors** permettent d'intercepter et de modifier les données avant persistance
2. Ils sont particulièrement utiles pour :
   - Le hachage de mots de passe
   - La validation complexe
   - La transformation de données
   - L'enrichissement automatique
3. Deux approches possibles :
   - Gérer la persistance manuellement (`persist()` + `flush()`)
   - Déléguer à API Platform via le `persist_processor`

## Cas d'utilisation avancés

### Pour les opérations DELETE

```php
#[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
private ProcessorInterface $removeProcessor;
```

### Processeurs spécifiques par opération

```php
#[ApiResource(
    operations: [
        new Post(processor: InsertUserProcessor::class),
        new Put(processor: UpdateUserProcessor::class),
        new Delete(processor: DeleteUserProcessor::class)
    ]
)]
```

## Conclusion

Les State Processors d'API Platform offrent une manière élégante et modulaire d'effectuer des traitements spécifiques sur vos données. Ils permettent de garder votre code propre et séparé des préoccupations, tout en tirant pleinement parti de l'écosystème API Platform.

## Prochaines étapes

- Explorer les **State Providers** pour les opérations de lecture
- Implémenter la validation personnalisée
- Ajouter la sérialisation/désérialisation avancée
- Sécuriser les endpoints avec des voters personnalisés

## Ressources supplémentaires

- [Documentation officielle d'API Platform](https://api-platform.com/docs/core/state-processors/)
- [Documentation Symfony sur le hachage de mot de passe](https://symfony.com/doc/current/security.html#hashing-the-user-s-password)
- [Exemples avancés de State Processors](https://github.com/api-platform/demo/tree/main/api/src/State)
