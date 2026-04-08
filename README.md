# 🎓 Plateforme de Gestion des Stages CENADI

Une application web moderne et complète pour la gestion des offres et candidatures de stages, développée avec PHP natif et une architecture MVC professionnelle.

---

## 📋 Table des matières

- [Vue d'ensemble](#vue-densemble)
- [Fonctionnalités](#fonctionnalités)
- [Architecture](#architecture)
- [Installation](#installation)
- [Configuration](#configuration)
- [Utilisation](#utilisation)
- [Structure du projet](#structure-du-projet)
- [Technologies](#technologies)
- [Comptes de test](#comptes-de-test)
- [Documentation](#documentation)

---

## 🎯 Vue d'ensemble

Cette plateforme web permet la gestion complète du cycle de vie des stages :

- **Recruteurs** : Créer et gérer des offres de stage
- **Étudiants** : Consulter les offres et postuler
- **Administrateurs** : Superviser l'ensemble de la plateforme et accéder aux statistiques

L'application combine une **interface moderne** avec une **architecture sécurisée** et **scalable**.

### Points clés

✅ **Zéro dépendances externes** - CSS et JavaScript natifs  
✅ **Architecture MVC** - Séparation claire des responsabilités  
✅ **Sécurité renforcée** - PDO, validation des données, authentification robuste  
✅ **Interface responsive** - Design système professionnel multi-rôle  
✅ **Gestion optimisée** - Uploadfile, notifications, statistiques détaillées

---

## ✨ Fonctionnalités

### 🔐 Authentification & Gestion des utilisateurs

- Inscription et connexion sécurisées (hachage des mots de passe)
- 3 rôles distincts : **Admin**, **Étudiant**, **Recruteur**
- Gestion de profil personnalisé par rôle
- Déconnexion sécurisée avec destruction de session

### 📢 Gestion des offres de stage (Recruteurs)

- ✅ Créer de nouvelles offres
- ✅ Modifier les offres existantes
- ✅ Supprimer les offres
- ✅ Consulter la liste de candidatures par offre
- ✅ Filtrer les candidatures par statut
- ✅ Changer le statut des candidatures (reçue, en cours, acceptée, rejetée)
- ✅ Ajouter des notes pour chaque candidat

### 🎯 Consultation & Candidature (Étudiants)

- ✅ Voir toutes les offres disponibles
- ✅ Filtrer par domaine, localisation
- ✅ Consulter les détails des offres
- ✅ Postuler à une offre avec lettre de motivation
- ✅ Suivre l'état de ses candidatures
- ✅ Télécharger CV et lettre de motivation
- ✅ Gérer son profil (université, domaine, CV, compétences)

### 📊 Tableau de bord & Statistiques (Administrateurs)

- ✅ Consulter le nombre d'utilisateurs par rôle
- ✅ Voir les statistiques des stages
- ✅ Gérer tous les utilisateurs (activation/désactivation)
- ✅ Accéder à tous les rapports et statistiques

### 🔔 Notifications

- ✅ Notifications en temps réel pour les changements d'état
- ✅ Historique des notifications
- ✅ Marquer les notifications comme lues

### 📁 Gestion des fichiers

- ✅ Upload de CV (PDF, DOCX)
- ✅ Upload de lettres de motivation
- ✅ Upload de logos d'entreprise (JPEG, PNG)
- ✅ Validation des types MIME et taille (5 MB max)

---

## 🏗️ Architecture

### Pattern architectural : **MVC (Model-View-Controller)**

```
gestion_cenadi/
├── models/          → Logique métier (User, Offer, Application, Notification)
├── views/           → Interfaces utilisateur (HTML/CSS)
├── controllers/     → Logique métier supplémentaire
├── config/          → Configuration et constantes
├── includes/        → Fonctions utilitaires et middleware
├── public/          → Assets CSS/JS/Images
└── utils/           → Scripts utilitaires
```

### Flux de données

```
Utilisateur → View (HTML) → Controller → Model (DB) → Response
```

---

## 🚀 Installation

### Prérequis

- PHP 7.4+ (testé sur 8.0+)
- MySQL 5.7+ ou MariaDB 10.3+
- Serveur web (Apache avec mod_rewrite)
- WAMP, XAMPP ou équivalent

### Étapes d'installation

#### 1. Clonage du projet

```bash
git clone <repository-url>
cd gestion_cenadi
```

#### 2. Configuration du serveur web

Pour **WAMP/XAMPP**, placer le dossier dans `htdocs/` ou `www/` :

```bash
cp -r gestion_cenadi /path/to/wamp64/www/
```

#### 3. Création de la base de données

Ouvrir phpMyAdmin et importer le fichier SQL :

1. Aller à `phpMyAdmin` → `Importer`
2. Sélectionner le fichier `database.sql`
3. Cliquer sur `Exécuter`

Ou en ligne de commande MySQL :

```bash
mysql -u root < database.sql
```

#### 4. Configuration

Modifier `config/database.php` si nécessaire :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'plateforme_cenadi');
define('DB_USER', 'root');
define('DB_PASS', '');  // Ajouter le mot de passe si nécessaire
```

#### 5. Permissions

Assurer que les dossiers suivants sont accessibles en écriture :

```bash
chmod -R 755 public/uploads/
chmod -R 755 public/uploads/cv/
chmod -R 755 public/uploads/cover_letters/
chmod -R 755 public/uploads/logos/
```

#### 6. Accès à l'application

Ouvrir navigateur et aller à :

```
http://localhost/gestion_cenadi/
```

---

## ⚙️ Configuration

### Fichiers de configuration

#### `config/constants.php`

- **URLs de base** : Détection dynamique du `BASE_URL`
- **Chemins d'upload** : CV, lettres de motivation, logos
- **Rôles utilisateurs** : `ROLE_ADMIN`, `ROLE_STUDENT`, `ROLE_RECRUITER`
- **Statuts** : Applications et offres
- **Limitations d'upload** : Taille (5 MB) et types MIME autorisés

#### `config/database.php`

- **Connexion PDO** : Singleton pattern pour une connexion unique
- **Gestion des erreurs** : Exceptions PDO avec logging
- **Préparation** : Requêtes préparées contre injection SQL

### Variables d'environnement (à implémenter)

```env
DB_HOST=localhost
DB_NAME=plateforme_cenadi
DB_USER=root
DB_PASS=
BASE_URL=http://localhost/gestion_cenadi/
```

---

## 📖 Utilisation

### Guide par rôle

#### 👨‍🎓 Étudiant

1. **Inscription** : Créer un compte avec email et mot de passe
2. **Profil** : Compléter profil (université, domaine d'études, CV)
3. **Recherche** : Consulter les offres disponibles
4. **Candidature** : Postuler avec lettre de motivation
5. **Suivi** : Vérifier l'état des candidatures

#### 👔 Recruteur

1. **Inscription** : Créer un compte entreprise
2. **Profil** : Ajouter informations entreprise et logo
3. **Offres** : Créer et gérer les offres de stage
4. **Candidatures** : Consulter et évaluer les candidatures
5. **Statuts** : Mettre à jour le statut des candidats

#### 🔐 Administrateur

1. **Dashboard** : Accéder aux statistiques globales
2. **Utilisateurs** : Activer/désactiver les comptes
3. **Rapports** : Analyser les données de la plateforme
4. **Gestion** : Superviser l'ensemble du système

---

## 📁 Structure du projet

```
gestion_cenadi/
│
├── 📄 index.php                    # Point d'entrée principal
├── 📄 test_connexion.php           # Script de test BD
│
├── 📁 config/                      # Configuration
│   ├── constants.php               # Constantes et chemins
│   └── database.php                # Connexion PDO Singleton
│
├── 📁 models/                      # Logique métier
│   ├── User.php                    # Gestion des utilisateurs
│   ├── Offer.php                   # Gestion des offres
│   ├── Application.php             # Gestion des candidatures
│   └── Notification.php            # Gestion des notifications
│
├── 📁 controllers/                 # Contrôleurs (vide - logique dans models)
│
├── 📁 views/                       # Vues (interfaces)
│   ├── home.php                    # Accueil
│   ├── 📁 auth/
│   │   ├── login.php               # Connexion
│   │   ├── register.php            # Inscription
│   │   └── logout.php              # Déconnexion
│   ├── 📁 student/
│   │   ├── dashboard.php           # Tableau étudiant
│   │   ├── offers.php              # Liste des offres
│   │   ├── offer_detail.php        # Détail offre
│   │   ├── apply.php               # Formulaire candidature
│   │   ├── applications.php        # Mes candidatures
│   │   └── profile.php             # Profil étudiant
│   ├── 📁 recruiter/
│   │   ├── dashboard.php           # Tableau recruteur
│   │   ├── offers.php              # Mes offres
│   │   ├── offer_create.php        # Créer offre
│   │   ├── offer_edit.php          # Modifier offre
│   │   ├── offer_delete.php        # Supprimer offre
│   │   ├── applications.php        # Candidates reçues
│   │   ├── application_detail.php  # Détail candidature
│   │   └── profile.php             # Profil entreprise
│   ├── 📁 admin/
│   │   ├── dashboard.php           # Statistiques admin
│   │   ├── users.php               # Gestion utilisateurs
│   │   └── statistics.php          # Rapports détaillés
│   ├── 📁 errors/
│   │   ├── 403.php                 # Accès refusé
│   │   └── 404.php                 # Page non trouvée
│   └── 📁 layouts/
│       ├── header.php              # En-tête
│       ├── navbar.php              # Barre de navigation
│       └── footer.php              # Pied de page
│
├── 📁 includes/                    # Fonctions et middleware
│   ├── auth.php                    # Middleware d'authentification
│   ├── session.php                 # Gestion des sessions
│   ├── functions.php               # Fonctions utilitaires
│   ├── upload.php                  # Gestion des uploads
│   └── icons.php                   # Icônes SVG inline
│
├── 📁 public/                      # Assets statiques
│   ├── 📁 css/
│   │   ├── variables.css           # Système de variables (couleurs, fonts)
│   │   ├── reset.css               # Reset CSS
│   │   ├── layout.css              # Layout Flexbox
│   │   ├── components.css          # Composants (buttons, cards)
│   │   ├── base.css                # Styles de base
│   │   ├── custom.css              # Surcharges personnalisées
│   │   └── icons.css               # Styles icônes
│   ├── 📁 js/
│   │   ├── main.js                 # Scripts principaux
│   │   └── theme.js                # Gestion du thème
│   ├── 📁 images/                  # Images statiques
│   └── 📁 uploads/
│       ├── cv/                     # CVs uploadés
│       ├── cover_letters/          # Lettres de motivation
│       └── logos/                  # Logos d'entreprise
│
├── 📁 utils/                       # Scripts utilitaires
│   ├── password_generator.php      # Générateur de mots de passe
│   └── reset_test_passwords.php    # Réinitialisation des mots de passe test
│
├── 📄 database.sql                 # Export de la base de données
├── 📄 documentation_soutenance.md  # Architecture et décisions techniques
└── 📄 README.md                    # Ce fichier
```

---

## 🛠️ Technologies

### Frontend

- **HTML5** : Sémantique moderne
- **CSS3 natif** : 
  - Variables CSS personnalisées
  - Flexbox & Grid
  - Responsive design mobile-first
  - Animations et transitions
  - Zéro dépendance (pas de Bootstrap, Tailwind, etc.)
- **JavaScript vanilla** : 
  - DOM manipulation
  - Gestion d'événements
  - Thème dynamique

### Backend

- **PHP 7.4+** :
  - Programmation orientée objet (OOP)
  - Pattern Singleton pour la BD
  - Sessions sécurisées
  - Gestion d'erreurs
- **MySQL/MariaDB** :
  - Design relationnel normalisé
  - Transactions ACID
  - Index optimisés

### Sécurité

- **PDO with prepared statements** : Protection SQL injection
- **Password hashing** : `password_hash()` et `password_verify()`
- **Session management** : Validation de rôle et permissions
- **CSRF tokens** : Requêtes sécurisées (à implémenter)
- **File validation** : Vérification MIME types et tailles

### Architecture & Patterns

- **MVC** : Séparation logique/présentation
- **Singleton** : Connexion BD unique
- **Object-Oriented Programming** : Modèles comme classes

---

## 👥 Comptes de test

La base de données inclut des comptes pré-configurés. **Mot de passe : `password123`**

| Email | Rôle | Nom | Entreprise |
|-------|------|-----|-----------|
| `admin@cenadi.cm` | Admin | Admin CENADI | - |
| `jean@univ.cm` | Étudiant | Jean Dupont | Université de Yaoundé I |
| `marie@univ.cm` | Étudiant | Marie Mbarga | Université de Douala |
| `paul@univ.cm` | Étudiant | Paul Nguema | ENSP Yaoundé |
| `recruteur@cenadi.cm` | Recruteur | Sophie Bernard | CENADI |

### Offres de test disponibles

1. **Stage Développeur Web Full-Stack** - CENADI
2. **Stage Analyste Systèmes Information** - CENADI
3. **Stage Assistant Administratif** - CENADI
4. **Stage Réseaux et Sécurité Informatique** - CENADI

---

## 📚 Documentation

### Documents supplémentaires

- [📄 Documentation technique de la soutenance](documentation_soutenance.md) - Architecture CSS, décisions techniques, refactorisation UI/UX
- [📄 Schéma de la base de données](database.sql) - Structure complète avec données de test

### Fonctionnalités à développer

- [ ] Authentification OAuth (Google, GitHub)
- [ ] Système de notation/évaluation (stars)
- [ ] Messagerie directe entre étudiants et recruteurs
- [ ] Calendrier des stages
- [ ] Rapports PDF générés automatiquement
- [ ] API REST pour applications tierces
- [ ] Recherche avancée avec filtres multiples
- [ ] Système de contrats numériques

---

## 🐛 Troubleshooting

### Erreurs courantes

#### "Erreur de connexion à la base de données"

**Solution** : Vérifier les identifiants dans `config/database.php`

```php
define('DB_HOST', 'localhost');     // Serveur MySQL
define('DB_NAME', 'plateforme_cenadi');
define('DB_USER', 'root');          // Utilisateur MySQL
define('DB_PASS', '');              // Mot de passe
```

#### Les uploads ne fonctionnent pas

**Solution** : Vérifier les permissions des dossiers :

```bash
chmod -R 755 public/uploads/
```

#### Les styles CSS ne s'affichent pas

**Solution** : Vérifier le `BASE_URL` et les chemins relatifs dans les templates, ou nettoyer le cache navigateur.

#### Erreur 404 sur les pages

**Solution** : Activer `mod_rewrite` Apache et vérifier les `.htaccess`

---

## 👨‍💻 Contribution

Les contributions sont bienvenues ! Pour contribuer :

1. Fork le projet
2. Créer une branche (`git checkout -b feature/AmazingFeature`)
3. Commit les changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

---

## 📄 Licence

Ce projet est sous licence MIT. Voir le fichier LICENSE pour plus de détails.

---

## 📞 Support

Pour des questions ou des problèmes, veuillez :

- Ouvrir une issue sur le dépôt
- Contacter l'équipe développement
- Consulter la documentation technique

---

## 🙏 Remerciements

- **CENADI** : Institution hôte du projet
- **Équipe développement** : Refactorisation UI/UX complète
- **Communauté PHP** : Meilleures pratiques et ressources

---

**Développé avec ❤️ en 2026**

*Dernière mise à jour : 8 avril 2026*
