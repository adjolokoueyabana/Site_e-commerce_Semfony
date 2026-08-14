# Stubborn

Stubborn est une application e-commerce développée avec **Symfony** dans le cadre d'un projet de formation.

L'application permet de présenter et vendre des vêtements en ligne, de gérer un panier, d'effectuer un paiement avec Stripe et de disposer d'un espace d'administration pour gérer les produits et consulter les commandes.

---

## Fonctionnalités

### Visiteur

Un visiteur peut :

- accéder à la page d'accueil ;
- consulter la boutique ;
- filtrer les produits par prix ;
- consulter la fiche détaillée d'un produit ;
- créer un compte ;
- se connecter.

### Utilisateur connecté

Un utilisateur authentifié peut :

- consulter les produits ;
- choisir une taille ;
- ajouter un produit au panier ;
- augmenter ou diminuer la quantité d'un article ;
- supprimer un article du panier ;
- consulter le montant total de son panier ;
- finaliser sa commande ;
- effectuer un paiement via Stripe Checkout.

Le stock disponible est contrôlé afin d'empêcher une commande supérieure à la quantité disponible.

Après confirmation du paiement, la commande et ses articles sont enregistrés en base de données et les stocks correspondants sont mis à jour.

### Administrateur

Un compte disposant du rôle `ROLE_ADMIN` peut accéder au back-office.

L'administrateur peut notamment :

- consulter les produits enregistrés en base de données ;
- ajouter un produit ;
- modifier un produit ;
- gérer les stocks par taille ;
- supprimer un produit lorsqu'il n'est pas utilisé dans une commande ;
- consulter les commandes effectuées.

---

## Gestion des stocks

Chaque produit possède un stock indépendant pour les tailles :

- XS
- S
- M
- L
- XL

Le stock est vérifié avant le paiement.

Lorsqu'un paiement est confirmé, les quantités achetées sont retirées du stock correspondant.

---

## Paiement

Le paiement est réalisé avec **Stripe Checkout**.

L'application :

1. prépare le contenu du panier ;
2. crée une session Stripe Checkout ;
3. redirige le client vers Stripe ;
4. vérifie le paiement lors du retour sur l'application ;
5. enregistre la commande ;
6. enregistre les articles commandés ;
7. met à jour les stocks ;
8. vide le panier après confirmation du paiement.

---

## Technologies utilisées

- PHP
- Symfony
- Doctrine ORM
- Twig
- MariaDB / MySQL
- Stripe Checkout
- HTML
- CSS
- JavaScript
- PHPUnit
- Composer
- Git

---

## Installation

### 1. Cloner le projet

```bash
git clone https://github.com/adjolokoueyabana/Site_e-commerce_Semfony.git
cd stubborn
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer l'environnement local

Créer un fichier `.env.local` à la racine du projet.

Configurer notamment la connexion à la base de données et les informations nécessaires à Stripe.

Exemple :

```dotenv
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/stubborn?serverVersion=mariadb-VERSION&charset=utf8mb4"

STRIPE_SECRET_KEY="VOTRE_CLE_STRIPE_DE_TEST"
```

> Ne jamais publier les véritables identifiants de base de données ou clés Stripe sur GitHub.

---

## Base de données

Créer la base de données :

```bash
php bin/console doctrine:database:create
```

Exécuter les migrations :

```bash
php bin/console doctrine:migrations:migrate
```

Si le projet utilise les fixtures pour charger les données initiales :

```bash
php bin/console doctrine:fixtures:load
```

---

## Lancer l'application

Avec Symfony CLI :

```bash
symfony server:start
```

Puis ouvrir l'adresse indiquée par Symfony dans le navigateur.

---

## Routes principales

L'application contient notamment les pages suivantes :

| Fonction | Route |
|---|---|
| Accueil | `/` |
| Boutique | `/products` |
| Fiche produit | `/product/{id}` |
| Panier | `/cart` |
| Inscription | `/register` |
| Connexion | `/login` |
| Paiement | `/checkout` |
| Confirmation du paiement | `/checkout/success` |
| Annulation du paiement | `/checkout/cancel` |
| Back-office | `/admin` |
| Produits administrateur | `/admin/products` |
| Commandes administrateur | `/admin/orders` |

---

## Sécurité

L'application utilise le système de sécurité de Symfony.

Deux niveaux principaux sont utilisés :

- utilisateur authentifié ;
- administrateur avec le rôle `ROLE_ADMIN`.

L'accès au back-office est réservé aux administrateurs.

Les formulaires sensibles utilisent également une protection CSRF.

---

## Tests

Le projet contient des tests unitaires et fonctionnels avec PHPUnit.

Pour exécuter l'ensemble des tests :

```bash
php bin/phpunit
```

Lors de la dernière validation du projet :

```text
13 tests
61 assertions
```

Tous les tests étaient réussis.

Des tests couvrent notamment :

- le fonctionnement du panier ;
- le checkout ;
- la gestion des stocks ;
- l'enregistrement des commandes ;
- la sécurité du back-office.

---

## Vérification du projet

Validation du mapping Doctrine et de la base de données :

```bash
php bin/console doctrine:schema:validate
```

Validation des templates Twig :

```bash
php bin/console lint:twig templates
```

Validation de la configuration YAML :

```bash
php bin/console lint:yaml config
```

Audit des dépendances Composer :

```bash
composer audit
```

---

## Structure simplifiée

```text
stubborn/
├── assets/
│   ├── app.js
│   └── styles/
│       └── app.css
│
├── config/
│
├── migrations/
│
├── public/
│   └── images/
│
├── src/
│   ├── Command/
│   ├── Controller/
│   ├── DataFixtures/
│   ├── Entity/
│   ├── Form/
│   ├── Repository/
│   ├── Security/
│   └── Service/
│
├── templates/
│   ├── admin/
│   ├── cart/
│   ├── checkout/
│   ├── home/
│   ├── product/
│   ├── registration/
│   └── security/
│
├── tests/
│   ├── Controller/
│   └── Service/
│
├── composer.json
├── phpunit.dist.xml
└── README.md
```

---

## Principales entités

### User

Représente les utilisateurs de l'application et leurs rôles.

### Product

Représente les produits disponibles dans la boutique ainsi que leurs stocks par taille.

### Order

Représente une commande enregistrée après validation du paiement.

### OrderItem

Représente chaque article appartenant à une commande avec notamment :

- le produit ;
- la taille ;
- la quantité ;
- le prix unitaire au moment de la commande.

---

## Compte administrateur

L'administration nécessite un utilisateur possédant le rôle :

```text
ROLE_ADMIN
```

Pour des raisons de sécurité, les identifiants du compte administrateur ne sont pas publiés dans ce README.

---

## État du projet

Les fonctionnalités principales de l'application sont opérationnelles :

- authentification ;
- catalogue ;
- fiche produit ;
- panier ;
- gestion des quantités ;
- gestion des stocks ;
- paiement Stripe ;
- enregistrement des commandes ;
- back-office administrateur ;
- tests automatisés.

---

## Auteur

**ADJOLOKOU Eyabana**

Projet réalisé dans le cadre de la formation **Développeur Web Full Stack**.