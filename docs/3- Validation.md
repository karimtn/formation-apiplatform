# Tutoriel : Validation des Données avec Symfony et API Platform

## Introduction
La validation des données est une étape essentielle pour garantir l'intégrité des informations envoyées à votre API. Dans ce tutoriel, nous allons découvrir comment utiliser le composant de validation de Symfony avec API Platform pour valider les champs de nos entités.

## Prérequis
- Connaissance de base de Symfony et API Platform
- Une entité existante à valider

## Le Composant de Validation de Symfony

### Documentation Officielle
La validation dans Symfony est documentée dans la [Validation Constraint Reference](https://symfony.com/doc/current/validation.html). Cette documentation est simple et complète, couvrant toutes les contraintes disponibles.

### Catégories de Contraintes

1. **Basic Constraints** : Validation de base
   - `NotBlank` : Vérifie qu'une valeur n'est pas vide
   - `NotNull` : Vérifie qu'une valeur n'est pas nulle
   - `IsTrue`/`IsFalse` : Vérifie les valeurs booléennes

2. **String Constraints** : Validation des chaînes de caractères
   - `Email` : Valide le format d'une adresse email
   - `Length` : Valide la longueur d'une chaîne
   - `Url` : Valide le format d'une URL
   - `Regex` : Valide via une expression régulière

3. **Autres Catégories**
   - Comparaison de valeurs
   - Contraintes numériques et de date
   - Contraintes de fichiers
   - Contraintes de choix

## Mise en Pratique

### 1. Installation et Configuration
Le composant de validation est généralement déjà installé avec Symfony. Vérifiez-le avec :
```bash
composer show symfony/validator
```

### 2. Utilisation des Contraintes dans une Entité

#### Exemple avec `NotBlank`

```php
<?php
// src/Entity/Article.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $title = null;
    
    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $content = null;
    
    // Getters et setters...
}
```

#### Test de la validation
Lorsque vous envoyez une requête POST/PUT/PATCH sans le champ `title`, l'API retournera :
```json
{
    "code": 422,
    "message": "Validation failed",
    "errors": [
        {
            "propertyPath": "title",
            "message": "This value should not be blank."
        }
    ]
}
```

### 3. Personnalisation des Messages d'Erreur

```php
#[ORM\Column(length: 255)]
#[Assert\NotBlank(message: "Le titre ne doit pas être vide")]
private ?string $title = null;
```

Après personnalisation, le message d'erreur devient :
```json
{
    "propertyPath": "title",
    "message": "Le titre ne doit pas être vide"
}
```

### 4. Utilisation de la Contrainte `Length`

```php
#[ORM\Column(length: 255)]
#[Assert\Length(
    min: 3,
    max: 5,
    minMessage: "Le titre doit contenir au moins {{ limit }} caractères",
    maxMessage: "Le titre ne peut pas dépasser {{ limit }} caractères"
)]
private ?string $title = null;
```

#### Scénarios de test :

1. **Chaîne trop courte** ("AB") :
```json
{
    "propertyPath": "title",
    "message": "Le titre doit contenir au moins 3 caractères"
}
```

2. **Chaîne trop longue** ("ABCDEF") :
```json
{
    "propertyPath": "title",
    "message": "Le titre ne peut pas dépasser 5 caractères"
}
```

### 5. Validation de l'Email

```php
#[ORM\Column(length: 255)]
#[Assert\Email(message: "L'adresse email '{{ value }}' n'est pas valide")]
private ?string $email = null;
```

### 6. Validation Multiple sur un Champ

```php
#[ORM\Column(length: 255)]
#[Assert\NotBlank(message: "Le titre est obligatoire")]
#[Assert\Length(
    min: 3,
    max: 100,
    minMessage: "Le titre doit contenir au moins {{ limit }} caractères"
)]
#[Assert\Regex(
    pattern: "/^[a-zA-Z0-9\s]+$/",
    message: "Le titre ne peut contenir que des lettres, chiffres et espaces"
)]
private ?string $title = null;
```

## Bonnes Pratiques

### 1. **Messages d'erreur clairs**
Toujours personnaliser les messages d'erreur pour qu'ils soient compréhensibles par les utilisateurs finaux.

### 2. **Validation côté serveur**
Ne jamais faire confiance aux validations côté client uniquement. La validation côté serveur est indispensable.

### 3. **Groupes de validation**
Utilisez des groupes de validation pour différentes opérations :

```php
#[Assert\NotBlank(groups: ["create"])]
#[Assert\Length(min: 3, groups: ["create", "update"])]
private ?string $title = null;
```

### 4. **Contraintes conditionnelles**
Utilisez `When` pour des contraintes conditionnelles :

```php
use Symfony\Component\Validator\Constraints as Assert;

#[Assert\NotNull]
#[Assert\When(
    expression: "this.getType() === 'email'",
    constraints: [
        new Assert\Email()
    ]
)]
private ?string $contact = null;
```

## Dépannage Courant

### Problème : Les contraintes ne sont pas appliquées
**Solution :** Vérifiez que :
1. Le composant Validator est installé
2. Les annotations/attributs sont correctement importés
3. L'entité est correctement configurée dans API Platform

### Problème : Messages d'erreur non personnalisés
**Solution :** Assurez-vous que le paramètre `message` est correctement défini dans vos contraintes.

## Exercices Pratiques

### Exercice 1
Créez une entité `User` avec les validations suivantes :
- Email : obligatoire et format valide
- Password : obligatoire, minimum 8 caractères
- Username : obligatoire, entre 3 et 20 caractères

### Exercice 2
Ajoutez des groupes de validation pour différencier les règles de création et de mise à jour.

### Exercice 3
Créez une contrainte personnalisée pour valider un numéro de téléphone français.

## Ressources Utiles

1. [Documentation officielle Symfony Validation](https://symfony.com/doc/current/validation.html)
2. [Toutes les contraintes disponibles](https://symfony.com/doc/current/reference/constraints.html)
3. [API Platform Validation Documentation](https://api-platform.com/docs/core/validation/)

## Conclusion
La validation des données est cruciale pour la sécurité et l'intégrité de votre application. Symfony fournit un système de validation puissant et flexible qui s'intègre parfaitement avec API Platform. N'hésitez pas à explorer toutes les contraintes disponibles et à créer vos propres contraintes personnalisées pour répondre aux besoins spécifiques de votre application.

---

**Prochaines étapes :**
- Découvrir les contraintes de validation avancées
- Créer des contraintes personnalisées
- Utiliser les validateurs en dehors des entités
- Internationalisation des messages d'erreur

Pour toute question ou problème, n'hésitez pas à consulter la documentation officielle ou à demander de l'aide dans les commentaires !
