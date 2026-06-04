# Gestion d'Absence — ENSAH

Application web PHP (SQLite) pour la gestion des absences étudiantes à l'ENSA Al-Hoceima.

## Prérequis

- PHP 8.0+ avec extensions `pdo_sqlite`, `mbstring`
- Serveur web ou PHP built-in server

## Installation

1. Cloner ou copier le projet.
2. Initialiser la base de données :

```bash
php db/setup.php
```

Ou ouvrir `http://localhost/votre-dossier/db/setup.php` dans le navigateur.

3. Lancer l'application :

```bash
php -S localhost:8000
```

4. Ouvrir [http://localhost:8000](http://localhost:8000) (redirige vers la connexion).

## Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|------|-------------|--------------|
| Admin | `admin` | `Admin@123` |
| Enseignant | `nadiranouar` | `Teacher@123` |
| Étudiant | `karimalami` | `Student@123` |

## Fonctionnalités

- **Admin** : étudiants, enseignants, structure pédagogique, comptes, fiches d'absence, réclamations, paramètres système
- **Enseignant** : appel (roll call), permissions, historique des saisies
- **Étudiant** : suivi des absences, justificatifs, permissions, réclamations

## Structure

- `db/setup.php` — création et seed SQLite
- `includes/` — auth, DB, utilitaires
- `uploads/photos` et `uploads/justifications` — fichiers uploadés (créés par setup)

## Paramètres

Menu **Paramètres** (admin) : seuil d'alerte, délai d'annulation enseignant, année universitaire active.
