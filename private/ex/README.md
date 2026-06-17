# E-Services BUNEC : Copies et Extraits V2

![BUNEC Logo](./static/logo_bunec.png)

Bienvenue sur le dépôt du projet **Copies Extraits V2** de la plateforme e-services du **Bureau National de l'État Civil (BUNEC)** du Cameroun. Cette application a pour objectif de moderniser et de faciliter la gestion, l'enregistrement et la délivrance des actes d'état civil, incluant les copies et les extraits.

## 📋 Table des matières

- [À propos du projet](#-à-propos-du-projet)
- [Architecture du projet](#-architecture-du-projet)
- [Prérequis](#-prérequis)
- [Installation et Configuration](#-installation-et-configuration)
- [Fonctionnalités principales](#-fonctionnalités-principales)
- [Directives de développement](#-directives-de-développement)
- [Contributeurs](#-contributeurs)

## 📌 À propos du projet

Le système "Copies Extraits V2" est une application web conçue pour automatiser et sécuriser l'émission et le suivi des actes d'état civil. Elle offre une interface robuste pour les agents de l'état civil, couplée à une gestion de base de données performante.

## 🏗 Architecture du projet

L'application repose sur une architecture MVC (Modèle-Vue-Contrôleur) en PHP natif, structurée pour assurer la sécurité et la séparation des préoccupations :

```text
├── assets/             # Fichiers ressources globaux modifiables
├── private/            # Cœur de l'application (Protégé de l'accès public)
│   ├── config/         # Fichiers de configuration (ex: database.php, config.php)
│   ├── controllers/    # Logique de traitement des requêtes (MVC)
│   ├── src/            # Classes, modèles et logique métier (Services)
│   ├── vendor/         # Dépendances externes (Composer ou librairies tierces)
│   ├── views/          # Templates HTML/PHP pour les interfaces
│   ├── db.sh           # Script d'initialisation de la base de données
│   └── new_db.sql      # Script SQL de la base de données
├── static/             # Fichiers statiques (Images, diagrammes, CSS, JS)
├── .htaccess           # Règles de routage et de sécurité du serveur Apache
└── README.md           # Documentation actuelle
```

## ⚙️ Prérequis

Assurez-vous d'avoir l'environnement suivant installé sur votre machine ou serveur :

- Un serveur web (Apache recommandé avec `mod_rewrite` activé).
- **PHP** (version 8.0 ou supérieure recommandée).
- Un serveur de base de données relationnelle (**MySQL** ou **MariaDB**).
- [Git](https://git-scm.com/) pour la gestion de version.

## 🚀 Installation et Configuration

1. **Cloner le dépôt**

   ```bash
   git clone https://gitlab.etatcivil.cm/e-services/copies-extraits-v2.git
   cd copies-extraits-v2
   ```

2. **Configuration de la Base de Données**
   - Importez la base de données fournie à l'aide du script SQL :

     ```bash
     mysql -u <utilisateur> -p <nom_de_la_base_de_donnees> < private/new_db.sql
     ```

   - *Alternativement, vous pouvez utiliser le script shell `private/db.sh` s'il est configuré pour votre environnement.*

3. **Configuration de l'environnement**
   - Allez dans le répertoire `private/config/`.
   - Modifiez le fichier `database.php` ou `config.php` pour y insérer les identifiants de votre base de données locale (hôte, utilisateur, mot de passe, nom de la base) et l'URL de base du projet.

4. **Démarrer l'application**
   - Si vous utilisez un environnement de développement local (comme XAMPP, WAMP, Laragon, ou Docker), placez le dossier à la racine de votre serveur web et accédez-y via votre navigateur : `http://localhost/copies-extraits-v2`
   - Le routage est déjà géré par le fichier `.htaccess` situé à la racine.

## 🛠 Fonctionnalités principales

- **Gestion des dossiers** : Création, modification et suivi des demandes de copies et extraits.
- **Tableau de bord et Statistiques** : Visualisation des performances et des demandes en cours/traitées.
- **Sécurité et Traçabilité** : Outils de contrôle des accès et historique des opérations.
- **Routage centralisé** : Redirection de toutes les requêtes de manière sécurisée via un point d'entrée unique protégé par `.htaccess`.

## 🧑‍💻 Directives de développement

1. **Branche principale** : Toutes les fonctionnalités validées doivent être mergées sur la branche `main`.
2. **Gitflow** : Créez des branches dérivées pour toute nouvelle fonctionnalité (ex: `feature/nom-fonctionnalite` ou `fix/correction-bug`).
3. **Sécurité** : Ne jamais placer de fichiers contenant des mots de passe ou des clés API dans un répertoire accessible au public. Le dossier `private/` est strictement réservé au back-end et doit être bloqué virtuellement par le serveur web.

## 👥 Contributeurs

- Nathe       [ottouadn@gmail.com]
- Wisdom      [juniorwisdomprosper@gmail.com]
- Victorine   [danieltiti882@gmail.com]
- Yannick     [tchetcheyannick7@gmail.com]

---
*Ce projet est maintenu sous la supervision pédagogique et technique de l'équipe informatique du **BUNEC**.*
