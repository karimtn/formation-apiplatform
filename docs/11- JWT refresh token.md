# Tutoriel : Implémentation des Refresh Tokens avec LexikJWTAuthenticationBundle

## Introduction
Dans ce tutoriel, nous allons apprendre à implémenter un système de refresh tokens pour sécuriser notre application API Symfony. Ce système permet de renouveler les tokens JWT sans demander à l'utilisateur de resaisir ses identifiants.

## Prérequis
- Symfony 5.4 ou supérieur
- LexikJWTAuthenticationBundle déjà installé et configuré
- Base de données fonctionnelle avec Doctrine

## Étape 1 : Configuration de l'expiration du token
Par défaut, les tokens JWT expirent après 1 heure (3600 secondes). Vous pouvez modifier cette durée dans le fichier de configuration :

```yaml
# config/packages/lexik_jwt_authentication.yaml
lexik_jwt_authentication:
    # ...
    token_ttl: 3600  # Durée en secondes (par défaut: 3600)
```

**Exemple :** Pour tester rapidement, vous pouvez mettre 20 secondes :
```yaml
token_ttl: 20
```

## Étape 2 : Le problème des tokens expirés
Quand un token expire, l'utilisateur doit se réauthentifier en fournissant à nouveau son email et mot de passe. Cela pose des problèmes de sécurité car :
- Soit vous demandez à l'utilisateur de ressaisir ses identifiants (mauvaise expérience utilisateur)
- Soit vous stockez ces identifiants côté client (risque de sécurité)

## Étape 3 : Installation du bundle Refresh Token
La solution est d'utiliser le refresh token. Installez le bundle nécessaire :

```bash
composer require gesdinet/jwt-refresh-token-bundle
```

## Étape 4 : Configuration
### 4.1 Vérification des fichiers ajoutés
Après installation, vérifiez que les fichiers suivants ont été créés :
- `config/packages/gesdinet_jwt_refresh_token.yaml`
- `src/Entity/RefreshToken.php`
- `src/Repository/RefreshTokenRepository.php`

### 4.2 Configuration des routes
Dans le fichier de configuration du bundle, vous pouvez personnaliser la route du refresh endpoint :

```yaml
# config/packages/gesdinet_jwt_refresh_token.yaml
gesdinet_jwt_refresh_token:
    refresh_token_class: App\Entity\RefreshToken
    single_use: false  # Nous modifierons cette option plus tard
    ttl: 2592000       # Durée de vie du refresh token (30 jours par défaut)
    
    # Personnalisation de la route (optionnel)
    path: '/token/refresh'  # Retirez '/api' si nécessaire
```

### 4.3 Configuration de la sécurité
Mettez à jour votre fichier `security.yaml` :

```yaml
# config/packages/security.yaml
security:
    firewalls:
        api:
            pattern: ^/api
            stateless: true
            json_login:
                check_path: /api/login_check
                success_handler: lexik_jwt_authentication.handler.authentication_success
                failure_handler: lexik_jwt_authentication.handler.authentication_failure
            jwt: ~
            
            # Ajoutez ces lignes :
            entry_point: jwt
            refresh_jwt:
                check_path: /token/refresh  # Correspond à la route configurée ci-dessus
```

## Étape 5 : Mise à jour de la base de données
Le bundle crée une nouvelle entité `RefreshToken`. Générez et exécutez les migrations :

```bash
# Générer la migration
php bin/console make:migration

# Exécuter la migration
php bin/console doctrine:migrations:migrate
```

La table `refresh_tokens` sera créée avec les colonnes :
- `id`
- `refresh_token` (le token lui-même)
- `username` (l'identifiant de l'utilisateur)
- `valid` (si le token est encore valide)

## Étape 6 : Test du système
### 6.1 Obtenir un token initial
Faites une requête POST vers `/api/login_check` avec les identifiants :

```json
{
    "username": "votre@email.com",
    "password": "votre-mot-de-passe"
}
```

**Réponse :**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "refresh_token": "d7a8f8c9b2a4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1"
}
```

### 6.2 Utiliser le token pour accéder aux ressources
Utilisez le token dans l'en-tête Authorization :
```
Authorization: Bearer <votre-token>
```

### 6.3 Récupérer un nouveau token avec le refresh token
Quand le token expire, utilisez le refresh token pour en obtenir un nouveau :

**Requête POST** vers `/token/refresh` :
```json
{
    "refresh_token": "votre-refresh-token"
}
```

**Réponse :**
```json
{
    "token": "nouveau-token-jwt",
    "refresh_token": "nouveau-refresh-token"  # Dépend de la configuration
}
```

## Étape 7 : Options de sécurité avancées
### 7.1 Single Use Tokens (Recommandé)
Pour plus de sécurité, configurez les refresh tokens pour un usage unique :

```yaml
# config/packages/gesdinet_jwt_refresh_token.yaml
gesdinet_jwt_refresh_token:
    single_use: true  # Le refresh token est invalidé après utilisation
```

**Avantage :** Un attaquant qui intercepterait un refresh token ne pourrait l'utiliser qu'une seule fois.

### 7.2 Ajouter la date d'expiration dans la réponse
Pour informer le client de la date d'expiration du refresh token :

```yaml
gesdinet_jwt_refresh_token:
    return_expiration: true
```

**Réponse :**
```json
{
    "token": "...",
    "refresh_token": "...",
    "refresh_token_expiration": "2023-12-31T23:59:59+00:00"
}
```

## Étape 8 : Bonnes pratiques
1. **Durée de vie :** Ajustez les TTL selon vos besoins de sécurité :
   - Token JWT : 15 minutes à 1 heure
   - Refresh token : 1 à 30 jours

2. **Stockage sécurisé :** Stockez les refresh tokens côté client de manière sécurisée (HttpOnly cookies pour les applications web).

3. **Révocation :** Implémentez un endpoint pour révoquer les refresh tokens lors de la déconnexion.

4. **Rotation des tokens :** Avec `single_use: true`, vous obtenez une rotation automatique des tokens.

5. **Documentation :** Documentez votre endpoint `/token/refresh` dans votre documentation API (Swagger/OpenAPI).

## Dépannage
### Problème : "JWT Refresh Token Not Found"
- Vérifiez que le refresh token existe dans la base de données
- Vérifiez que le refresh token n'a pas expiré
- Avec `single_use: true`, assurez-vous d'utiliser le dernier refresh token émis

### Problème : Route non trouvée
- Vérifiez la configuration de la route dans `gesdinet_jwt_refresh_token.yaml`
- Assurez-vous que la route correspond à celle configurée dans `security.yaml`

## Conclusion
Vous avez maintenant implémenté un système complet de refresh tokens qui :
- Améliore la sécurité en évitant le stockage des identifiants
- Offre une meilleure expérience utilisateur
- Permet une rotation sécurisée des tokens
- Est configurable selon vos besoins spécifiques

N'hésitez pas à explorer la documentation officielle du bundle pour découvrir d'autres options de configuration.

---
**Note :** Ce tutoriel couvre les fonctionnalités de base. Adaptez la configuration selon les besoins spécifiques de votre application et vos politiques de sécurité.
