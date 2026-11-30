# Déploiement Reclamnot sur Vercel

Reclamnot utilise PHP et MariaDB/MySQL. Vercel héberge l’application PHP dans un conteneur FrankenPHP ; la base reste chez un hébergeur SQL accessible depuis Internet.

## Configuration gratuite envisagée

Pour une démonstration sans frais, utiliser TiDB Cloud Starter en mode compatible MySQL pour la base. L’offre annonce, sans carte bancaire, 5 Gio de stockage ligne, 5 Gio de stockage colonne et 50 millions d’unités de requête par mois pour les instances admissibles. Au dépassement d’une limite, les nouvelles connexions peuvent être bloquées jusqu’à la remise à zéro mensuelle. Ne pas activer la facturation à l’usage si l’objectif est de rester à 0 $.

Vercel Hobby est gratuit mais limité aux usages personnels ou non commerciaux. Reclamnot peut y être présenté comme prototype ou démonstration ; ce plan ne convient pas à un service opérationnel fourni aux universités. Vercel documente PHP via un runtime communautaire. Le Dockerfile FrankenPHP de ce dépôt n’est pas, à lui seul, une configuration de déploiement Vercel : la cible d’hébergement PHP doit être confirmée et configurée avant publication.

## Base de production vide

Créer une nouvelle base MySQL/MariaDB chez l’hébergeur choisi, puis importer le schéma complet `database/schema.mysql.sql` dans cette base vide. Ce fichier contient la structure Reclamnot et la table de sessions persistantes ; il ne copie aucune donnée de la base XAMPP.

Créer un utilisateur SQL dédié à l’application, avec les permissions nécessaires sur cette seule base. Ne pas utiliser le compte `root` de XAMPP en production.

## Variables Vercel

Dans le projet Vercel, ajouter les variables suivantes pour Preview et Production :

| Variable | Valeur |
| --- | --- |
| `RECLAMNOT_DB_HOST` | Adresse TiDB fournie dans « Connect » |
| `RECLAMNOT_DB_PORT` | Port fourni par TiDB, généralement `4000` |
| `RECLAMNOT_DB_NAME` | Nom de la base vide Reclamnot |
| `RECLAMNOT_DB_USER` | Utilisateur SQL TiDB, avec le préfixe de cluster indiqué par TiDB |
| `RECLAMNOT_DB_PASSWORD` | Mot de passe SQL dédié |
| `RECLAMNOT_DB_SSL_CA` | Chemin du certificat CA racine dans l’environnement PHP, pour vérifier le certificat TLS TiDB |
| `RECLAMNOT_SESSION_DRIVER` | `mysql` |

Les valeurs secrètes se saisissent dans les paramètres Vercel. Ne pas les mettre dans le code, dans un fichier `.env` publié ou dans GitHub. Après leur ajout, créer un nouveau déploiement.

Pour créer l’unique administrateur général après le premier déploiement, ajouter aussi `RECLAMNOT_PLATFORM_SETUP_KEY` dans l’environnement Production. Utiliser une longue valeur aléatoire, ouvrir `/platform-admin-setup.php` et saisir cette valeur dans le champ de clé temporaire. Après la création réussie, supprimer cette variable des paramètres Vercel puis redéployer. L’API refuse toute nouvelle création dès qu’un administrateur général existe.

## Mise en ligne

Le `Dockerfile` à la racine configure FrankenPHP, `pdo_mysql`, `mbstring` et les certificats CA système pour un hébergeur acceptant les conteneurs PHP. `api/db.php` active la validation TLS si `RECLAMNOT_DB_SSL_CA` pointe vers le bundle CA du serveur. Le déploiement Vercel nécessite une configuration adaptée à son runtime PHP communautaire ; ne pas supposer que Vercel déploiera directement le Dockerfile.

Dans Vercel, importer le dépôt GitHub du projet, sélectionner ce dossier comme racine s’il est dans un dépôt plus large, puis déployer d’abord en Preview. Renseigner les variables de base de données, ouvrir le site, vérifier la connexion à la base et créer ensuite le premier compte administrateur de plateforme. Publier en Production après ces vérifications.

Les sessions sont enregistrées dans la table `user_sessions` quand `RECLAMNOT_SESSION_DRIVER=mysql`, car le stockage temporaire d’un conteneur ne garantit pas la persistance des connexions entre plusieurs instances.

## À préparer sur l’ordinateur

Le dossier actuel n’est pas un dépôt Git local et Docker/Vercel CLI ne sont pas installés dans l’environnement de travail. Le dépôt GitHub doit donc recevoir ces changements avant l’import Vercel, ou le dossier doit être relié à Git. La construction du conteneur et la publication n’ont pas encore été exécutées.
