# REC - Retail Sale of Electronic Components

Application web e-commerce pour la vente de composants électroniques, développée en PHP natif avec MySQL.

## Fonctionnalités

- **Catalogue produits** — navigation, recherche et filtrage par catégorie
- **Panier d'achat** — gestion en session (ajout, modification, suppression, vidage)
- **Système de réservation** — les clients passent des commandes, les administrateurs valident ou rejettent
- **Facture proforma** — affichage HTML et téléchargement PDF via TCPDF
- **Notifications par email** — confirmation de réservation, notification de validation/rejet via PHPMailer (SMTP Gmail)
- **Authentification** — inscription et connexion utilisateur, panneau d'administration séparé
- **Panneau d'administration** — tableau de bord, gestion des produits/catégories, gestion des réservations, gestion des administrateurs
- **Formulaire de contact** — envoi d'email via PHP `mail()`

## Technologies

- **Backend :** PHP 7/8 natif, PDO MySQL
- **Base de données :** MySQL
- **Frontend :** Bootstrap 5, Font Awesome 6, Google Fonts (Inter)
- **Bibliothèques :** PHPMailer, TCPDF

## Installation

### Prérequis

- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache / Nginx)
- Composer

### Étapes

1. **Cloner le dépôt**

```bash
git clone <url-du-depot>
cd rec
```

2. **Installer les dépendances Composer**

```bash
composer install
```

3. **Configurer la base de données**

   - Créez une base de données MySQL nommée `boutique_electronique`
   - Importez le fichier SQL s'il est fourni, ou créez les tables manuellement

4. **Configurer l'application**

   Éditez le fichier `includes/config.php` :

   - `APP_URL` — URL de base de votre application
   - `APP_EMAIL` — adresse email d'expédition
   - Paramètres de connexion à la base de données (hôte, nom d'utilisateur, mot de passe, nom de la base)
   - Paramètres SMTP Gmail (email et mot de passe d'application)

5. **Configurer le serveur web**

   Pointez votre serveur web vers le dossier racine du projet.

6. **Accéder à l'application**

   Ouvrez `http://localhost/rec` dans votre navigateur.

   - Panel admin : `http://localhost/rec/admin/`

## Structure du projet

```
rec/
├── admin/              # Panneau d'administration
│   ├── categories.php  # Gestion des catégories
│   ├── dashboard.php   # Tableau de bord
│   ├── login.php       # Connexion admin
│   ├── products.php    # Gestion des produits
│   └── reservation.php # Gestion des réservations
├── assets/
│   ├── css/            # Feuilles de style
│   ├── images/         # Images (logo, produits)
│   └── js/             # Scripts JavaScript
├── includes/
│   ├── config.php      # Configuration de l'application
│   ├── db.php          # Connexion à la base de données
│   ├── footer.php      # Pied de page
│   ├── functions.php   # Fonctions métier
│   └── header.php      # En-tête et navigation
├── libs/               # Dépendances Composer
├── catalogue.php       # Catalogue public
├── contact.php         # Formulaire de contact
├── facture.php         # Facture proforma
├── login.php           # Connexion utilisateur
├── panier.php          # Panier d'achat
├── register.php        # Inscription utilisateur
├── reservation.php     # Gestion du panier
└── validation.php      # Validation de commande
```

## Captures d'écran

*(Ajoutez ici des captures d'écran de l'application)*

## Licence

Projet privé — tous droits réservés.