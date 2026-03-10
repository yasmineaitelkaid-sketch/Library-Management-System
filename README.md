# 📚 Library Management System - Symfony

![Symfony](https://img.shields.io/badge/Symfony-6.4-000000?style=for-the-badge&logo=symfony)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql)
![Doctrine](https://img.shields.io/badge/Doctrine-ORM-009B77?style=for-the-badge&logo=doctrine)
![Twig](https://img.shields.io/badge/Twig-3.x-78B932?style=for-the-badge&logo=twig)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap)

> Application web de gestion de bibliothèque universitaire développée avec **Symfony 6** dans le cadre de mon projet de fin de module à l'EMSI.  
> Architecture MVC, authentification sécurisée, gestion complète des entités.

---

## ✨ Fonctionnalités

### 📖 Gestion des livres (CRUD complet)
- Ajout, modification, suppression et consultation des livres
- Recherche avancée par titre, auteur ou ISBN
- Statut de disponibilité en temps réel

### 👤 Gestion des auteurs
- CRUD complet avec biographie et nationalité
- Association automatique avec les livres

### 🏷️ Gestion des catégories
- Organisation des livres par genres
- Slug automatique pour les URLs

### 👥 Gestion des membres
- Inscription des membres (étudiants, enseignants, personnel)
- Numéro étudiant, faculté, département
- Statut (actif/inactif/suspendu)

### 📚 Gestion des emprunts
- Emprunter et retourner des livres
- Prolongation d'emprunt (admin)
- Calcul automatique des retards
- Limite de 5 emprunts par membre

### 🔐 Authentification & Sécurité
- Inscription et connexion sécurisées
- Hash des mots de passe
- Système de rôles : **Admin** / **User**
- Protection CSRF sur tous les formulaires

### 📊 Interface utilisateur
- Design responsive (mobile, tablette, desktop)
- Tableaux avec tri et filtres
- Modals de confirmation
- Messages flash (succès/erreur)

---

## 🛠️ Technologies utilisées

| Technologie | Version | Utilisation |
|-------------|---------|-------------|
| PHP | 8.2 | Langage principal |
| Symfony | 6.4 | Framework MVC |
| MySQL | 8.0 | Base de données |
| Doctrine ORM | 2.14 | Mapping objet-relationnel |
| Twig | 3.x | Moteur de templates |
| Bootstrap | 5.3 | Framework CSS |
| Font Awesome | 6.x | Icônes |
| Git | - | Versionnement |

---

## 🚀 Installation

### Prérequis
- PHP 8.2 ou supérieur
- MySQL 8.0
- Composer
- Git

### Étapes d'installation

```bash
# 1. Cloner le dépôt
git clone https://github.com/yasmineaitelkaid-sketch/Library-Management-System.git

# 2. Accéder au dossier
cd Library-Management-System

# 3. Installer les dépendances
composer install

# 4. Créer le fichier d'environnement
cp .env .env.local

# 5. Éditer .env.local avec vos identifiants MySQL
# DATABASE_URL="mysql://root:@127.0.0.1:3306/library_db"

# 6. Créer la base de données
php bin/console doctrine:database:create

# 7. Exécuter les migrations
php bin/console doctrine:migrations:migrate

# 8. Charger les données de test
php bin/console doctrine:fixtures:load

# 9. Lancer le serveur
symfony serve
# ou
php -S localhost:8000 -t public
