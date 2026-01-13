# Symfony avec API Platform : Créer une API REST

## Introduction
Bienvenue dans cette série de tutoriels sur **API Platform version 4**. Nous allons explorer comment créer des APIs RESTful de manière rapide et efficace avec Symfony et API Platform.

### 📋 Prérequis
- PHP 8.0 ou supérieur
- Composer installé
- MySQL/MariaDB ou PostgreSQL
- Connaissances de base en Symfony (recommandé)

---

## 🚀 Étape 1 : Installation de Docker

### Cloner repository 
```bash
# Télécharger repository
git clone git@github.com:amberlex78/symfony-docker.git && cd symfony-docker
```

### Ajouter les vituals Hosts
```bash
127.0.0.1 symfony.test
127.0.0.1 adminer.test
```
## 🗄️ Configuration de la base de données

```bash
cp compose.override.yaml.mysql compose.override.yaml && cp .env.mysql .env
```

### configuration dans project/.env file
```bash
cp project/.env.dist project/.env
```
### Installation 
```bash
make install
```

Dans le navigateur aller à symfony.test

---

## 🛠️ Étape 2 : Installation d'API Platform

### Installer le bundle API Platform
```bash
make composer c='req api'
```

Durant l'installation :
- **Utiliser Docker ?** → Répondez `yes` (nous n'utiliserons pas Docker dans ce tutoriel)
- **Environnement de développement** → Répondez `yes` pour installer les dépendances de dev

### Vérifier les composants installés
API Platform installe automatiquement :
- `api-pack` (le bundle principal)
- `doctrine/orm` (pour la persistance des données)
- `symfony/expression-language`
- Et d'autres dépendances nécessaires

---

**Commandes Doctrine raccourcies :**
- `d:d:c` pour `doctrine:database:create`
- `d:m:m` pour `doctrine:migrations:migrate`

---

## 📦 Étape 3 : Création d'une entité

### 1. Générer l'entité Article
```bash
make console c=make:entity Article
```

Répondez aux prompts :
- **Is this an API Platform resource?** → `yes`
- Cela ajoute automatiquement l'attribut `#[ApiResource]`

### 2. Ajouter les champs
```
Field name [press <return> to stop]: title
Field type [string]: string
Field length [255]: 255
Can this field be null in the database (nullable) [no]: no

Field name: content
Field type [string]: text
Can this field be null in the database (nullable) [no]: no

Field name: createdAt
Field type [datetime_immutable]: 
Can this field be null in the database (nullable) [no]: no
```

### 3. Structure de l'entité générée
```php
<?php
// src/Entity/Article.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ApiResource]  // Cette annotation rend l'entité disponible via API Platform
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

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // Getters et Setters...
}
```

---

## 📝 Étape 4 : Migrations et base de données

### 1. Générer la migration
```bash
make console c=make:migration
```

### 2. Vérifier le fichier de migration généré
```bash
# Le fichier se trouve dans migrations/
cat migrations/VersionXXXXXXXXXXXXXX.php
```

### 3. Exécuter la migration
```bash
make console c=doctrine:migrations:migrate
```

✅ La table `article` est maintenant créée dans votre base de données.

---

## 🌐 Étape 5 : Accéder à l'interface API Platform

### URL de l'API
- Interface web : http://symfony.test/api
- Documentation Swagger : http://symfony.test/api/docs
- Interface GraphQL (si activé) : http://symfony.test/api/graphql

### Routes disponibles par défaut
API Platform génère automatiquement :
- `GET /api/articles` - Liste tous les articles (collection)
- `GET /api/articles/{id}` - Récupère un article spécifique
- `POST /api/articles` - Crée un nouvel article
- `PATCH /api/articles/{id}` - Modifie partiellement un article
- `DELETE /api/articles/{id}` - Supprime un article

---

## ⚙️ Étape 6 : Personnaliser les opérations API

### Méthode 1 : Utiliser l'attribut `#[ApiResource]` avec opérations
```php
<?php
// src/Entity/Article.php

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(),
        new Post(),
        new Put(),
        new Delete(),
    ]
)]
class Article
{
    // ...
}
```

### Méthode 2 : Séparer les attributs (Recommandée)
```php
<?php
// src/Entity/Article.php

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ApiResource]
#[Get]
#[GetCollection]
#[Post]
#[Put]
#[Delete]
class Article
{
    // ...
}
```

### Méthode 3 : Restreindre les opérations
```php
<?php
// Exemple : Seulement GET et POST

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[Get]
#[Post]
class Article
{
    // ...
}
```

---

## 🧪 Étape 9 : Tester l'API

### Via l'interface Swagger
1. Allez sur http://symfony.test/api/docs
2. Cliquez sur "Try it out" pour chaque opération
3. Testez :
   - **POST** pour créer un article
   - **GET** pour récupérer la liste
   - **GET/{id}** pour un article spécifique
   - **PUT/PATCH** pour modifier
   - **DELETE** pour supprimer

### Exemple de requête POST
```json
{
  "title": "Mon premier article",
  "content": "Contenu de l'article...",
  "createdAt": "2024-01-15T10:30:00+00:00"
}
```

### Via cURL
```bash
# Créer un article
curl -X POST "http://symfony.test/api/articles" \
  -H "Content-Type: application/json" \
  -d '{"title":"Test","content":"Contenu test"}'

# Récupérer tous les articles
curl -X GET "http://symfony.test/api/articles"

# Récupérer un article spécifique
curl -X GET "http://symfony.test/api/articles/1"
```

---

## 🔍 Étape 10 : Utiliser le Symfony Profiler

Le profiler est accessible via la barre de débogage en bas de chaque page :

### Informations disponibles :
- **Performance** : Temps d'exécution, mémoire utilisée
- **Requêtes Doctrine** : Toutes les requêtes SQL exécutées
- **Logs** : Messages de log de l'application
- **Routes** : Routes correspondantes et paramètres
- **Configuration API Platform** : Options et métadonnées

### Accéder directement au profiler :
- http://symfony.test/_profiler

---

## 📚 Bonnes pratiques et astuces

### 1. Validation des données
Ajoutez des contraintes de validation à votre entité :
```php
use Symfony\Component\Validator\Constraints as Assert;

class Article
{
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 255)]
    private ?string $title = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $content = null;
}
```

### 2. Valeurs par défaut
```php
class Article
{
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
```

### 3. Filtres et recherche
```php
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;

#[ApiFilter(SearchFilter::class, properties: ['title' => 'partial'])]
class Article
{
    // ...
}
```
Accédez ensuite via : `/api/articles?title=keyword`

### 4. Pagination
```php
#[ApiResource(
    paginationItemsPerPage: 20,
    paginationMaximumItemsPerPage: 50
)]
```

---

## 🗂️ Structure du projet final
```
projet/
├── src/
│   ├── Entity/
│   │   └── Article.php
│   ├── Repository/
│   │   └── ArticleRepository.php
│   └── Kernel.php
├── config/
│   ├── packages/
│   │   ├── api_platform.yaml
│   │   └── doctrine.yaml
│   └── routes/
│       └── api_platform.yaml
├── migrations/
├── templates/
├── public/
├── .env
├── .env.local
├── composer.json
└── symfony.lock
```

---

## 🚨 Dépannage courant

### Problème : "No route found for GET /api"
**Solution** : Vérifiez que :
1. API Platform est bien installé (`composer show api-platform/core`)
2. L'attribut `#[ApiResource]` est présent sur votre entité
3. Le serveur Symfony est redémarré

### Problème : Erreurs de base de données
```bash
# Vérifier la configuration
symfony console doctrine:database:create --if-not-exists

# Régénérer les tables
symfony console doctrine:schema:update --force

# Voir les migrations en attente
symfony console doctrine:migrations:status
```

### Problème : Problèmes de CORS
Configurez CORS dans `config/packages/api_platform.yaml` :
```yaml
api_platform:
    cors:
        allow_origin: ['*']
        allow_methods: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']
        allow_headers: ['Content-Type', 'Authorization']
```

---

## 📖 Ressources supplémentaires

### Documentation officielle
- [API Platform Documentation](https://api-platform.com/docs/)
- [Symfony Documentation](https://symfony.com/doc/current/index.html)
- [Doctrine ORM Documentation](https://www.doctrine-project.org/projects/orm.html)

### Extensions utiles
```bash
# Pour les tests
composer require --dev phpunit/phpunit

# Pour les fixtures
composer require --dev doctrine/doctrine-fixtures-bundle

# Pour les tests fonctionnels
composer require --dev symfony/browser-kit
```

---

## 🎯 Prochaines étapes
Dans les prochains tutoriels, nous aborderons :
1. **Les relations entre entités** (OneToMany, ManyToMany)
2. **La sérialisation personnalisée** avec les groupes
3. **L'authentification et autorisation** (JWT, OAuth)
4. **Les événements et hooks** (prePersist, postUpdate)
5. **La documentation auto-générée** (OpenAPI)

---

## 📝 Conclusion
Vous avez maintenant une API REST fonctionnelle avec :
- ✅ Symfony 7.1 installé et configuré
- ✅ API Platform intégré avec Swagger UI
- ✅ Une entité Article avec CRUD complet
- ✅ Base de données MySQL configurée
- ✅ Outils de débogage (Profiler)

N'hésitez pas à explorer la documentation et à expérimenter avec différentes configurations. Happy coding! 🚀

---

*Tutoriel basé sur la transcription vidéo - Créé avec ❤️ pour la communauté Symfony/API Platform*
