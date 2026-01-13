# Tutoriel : Sécuriser une application Symfony avec JWT (LexikJWTAuthenticationBundle)

## Introduction
Dans ce tutoriel, nous allons sécuriser une application Symfony en utilisant JSON Web Tokens (JWT) via le bundle **LexikJWTAuthenticationBundle**. Ce bundle facilite l'intégration de l'authentification par token dans votre projet.

## Prérequis
- Un projet Symfony fonctionnel
- PHP avec les extensions nécessaires (voir ci-dessous)
- Composer installé
- OpenSSL (pour générer les clés)

---

## Étape 1 : Installation du bundle

### 1.1 Installation via Composer
Exécutez la commande suivante :
```bash
composer require lexik/jwt-authentication-bundle
```

> **Note** : Si vous rencontrez des problèmes d'installation, vérifiez que toutes les extensions PHP nécessaires sont activées (comme `openssl`). Vous devrez peut-être également mettre à jour certains composants.

### 1.2 Vérification de l'installation
Après l'installation, vérifiez que le bundle a bien été ajouté à votre fichier `composer.json`.

---

## Étape 2 : Génération des clés JWT

### 2.1 Génération des clés publique et privée
Utilisez la commande suivante pour générer les clés :
```bash
php bin/console lexik:jwt:generate-keypair
```

**Important** :
- Si `openSSL` n'est pas installé sur votre machine, installez-le d'abord.
- Assurez-vous que le répertoire `config/jwt` existe et est accessible en écriture.

### 2.2 Fichiers générés
Après l'exécution, les fichiers suivants sont créés :
- `config/jwt/private.pem` (clé privée)
- `config/jwt/public.pem` (clé publique)
- `config/jwt/.gitignore` (pour ignorer les clés dans Git)

Vérifiez également que le bundle est activé dans `config/bundles.php` :
```php
Lexik\Bundle\JWTAuthenticationBundle\LexikJWTAuthenticationBundle::class => ['all' => true],
```

---

## Étape 3 : Configuration

### 3.1 Fichier de configuration JWT
Un fichier `config/packages/lexik_jwt_authentication.yaml` est automatiquement créé. Vérifiez son contenu :
```yaml
lexik_jwt_authentication:
    secret_key: '%kernel.project_dir%/config/jwt/private.pem'
    public_key: '%kernel.project_dir%/config/jwt/public.pem'
    pass_phrase: 'votre_passphrase' # si vous en avez défini une
    token_ttl: 3600 # durée de vie du token en secondes
```

### 3.2 Configuration de la sécurité (`security.yaml`)
Modifiez le fichier `config/packages/security.yaml` pour ajouter la configuration JWT :

```yaml
security:
    # ... (configuration existante)

    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: email

    firewalls:
        login:
            pattern: ^/api/login
            stateless: true
            json_login:
                check_path: /api/login_check
                username_path: email
                password_path: password
                success_handler: lexik_jwt_authentication.handler.authentication_success
                failure_handler: lexik_jwt_authentication.handler.authentication_failure

        api:
            pattern: ^/api
            stateless: true
            jwt: ~

    access_control:
        - { path: ^/api/login, roles: PUBLIC_ACCESS }
        - { path: ^/api/doc, roles: PUBLIC_ACCESS } # pour Swagger/OpenAPI
        - { path: ^/api, roles: IS_AUTHENTICATED_FULLY }
```

**Points à noter** :
- Remplacez `App\Entity\User` par votre entité utilisateur.
- Le `check_path` doit correspondre à la route définie pour le login.
- Les champs `username_path` et `password_path` correspondent aux propriétés de votre formulaire de connexion.

### 3.3 Configuration des routes (`routes.yaml`)
Ajoutez la route pour le login dans `config/routes.yaml` :
```yaml
api_login_check:
    path: /api/login_check
```

---

## Étape 4 : Tests

### 4.1 Création d'un utilisateur
Assurez-vous d'avoir au moins un utilisateur dans votre base de données. Vous pouvez en créer un via une commande, un fixture ou une route publique.

Exemple de configuration pour une route publique de création d'utilisateurs :
```yaml
access_control:
    - { path: ^/api/users, methods: [POST], roles: PUBLIC_ACCESS }
```

### 4.2 Obtenir un token
Utilisez un outil comme Postman ou cURL pour tester le login :

**Requête** :
```http
POST http://votre-domaine/api/login_check
Content-Type: application/json

{
    "email": "votre-utilisateur@example.com",
    "password": "votre-mot-de-passe"
}
```

**Réponse** :
```json
{
    "token": "votre-jwt-token"
}
```

### 4.3 Utiliser le token
Pour accéder aux routes protégées, ajoutez le token dans l'en-tête `Authorization` :
```http
Authorization: Bearer votre-jwt-token
```

### 4.4 Configuration Swagger/OpenAPI (optionnel)
Si vous utilisez API Platform avec Swagger, ajoutez cette configuration dans `config/packages/api_platform.yaml` pour intégrer l'authentification JWT :

```yaml
api_platform:
    swagger:
        api_keys:
            JWT:
                name: Authorization
                type: header
```

---

## Étape 5 : Sécurisation avancée

### 5.1 Sécurité au niveau des méthodes
Vous pouvez restreindre l'accès à des méthodes spécifiques avec des annotations :

```php
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

// Dans votre contrôleur
public function someAction()
{
    if (!$this->isGranted('ROLE_ADMIN')) {
        throw new AccessDeniedException();
    }
    
    // ... votre logique
}
```

Ou avec l'annotation `@IsGranted` (si vous utilisez SensioFrameworkExtraBundle) :
```php
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * @IsGranted("ROLE_ADMIN")
 */
public function adminAction()
{
    // ... accessible seulement aux administrateurs
}
```

---

## Exercice pratique
**Modification de la durée de validité du token**  
Par défaut, le token JWT a une durée de vie de 1 heure (3600 secondes). Pour modifier cette durée :

1. Cherchez dans la documentation du bundle LexikJWTAuthenticationBundle comment configurer le `token_ttl`.
2. Testez différentes valeurs (ex: 7200 pour 2 heures, 86400 pour 24 heures).
3. Partagez vos résultats dans les commentaires !

**Indice** : La configuration se fait dans le fichier `lexik_jwt_authentication.yaml`.

---

## Dépannage

### Problèmes courants

1. **Erreur "JWT token not found"** :
   - Vérifiez que le token est bien envoyé dans l'en-tête `Authorization: Bearer <token>`.
   - Assurez-vous que la route est bien protégée par le firewall `api`.

2. **Erreur d'espacement dans les fichiers YAML** :
   - Les fichiers YAML sont sensibles à l'indentation. Utilisez 4 espaces (pas de tabulations).
   - Validez votre syntaxe avec un validateur YAML en ligne.

3. **Problèmes de génération de clés** :
   - Vérifiez que OpenSSL est installé : `openssl version`.
   - Assurez-vous que le dossier `config/jwt` existe et est accessible en écriture.

---

## Conclusion
Vous avez maintenant sécurisé votre application Symfony avec JWT. Cette méthode permet une authentification stateless (sans état) idéale pour les API REST. N'hésitez pas à explorer la documentation officielle du bundle pour des fonctionnalités avancées.

**Rappel** :
- Gardez vos clés privées en sécurité et ne les versionnez pas.
- Adaptez les durées de validité des tokens selon vos besoins de sécurité.
- Testez toujours vos endpoints après configuration.

À la prochaine vidéo !
