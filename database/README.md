# Base de données Reclamnot

Pour XAMPP, le schéma [`schema.mysql.sql`](schema.mysql.sql), compatible avec MariaDB 10.4, a été exécuté localement. La base `reclamnot` est créée. Le fichier [`schema.sql`](schema.sql) est une version PostgreSQL conservée comme variante.

Pour une base MariaDB déjà créée, appliquer dans l’ordre les migrations [`2026-11-28-program-duration.sql`](migrations/2026-11-28-program-duration.sql), [`2026-11-28-academic-years-without-dates.sql`](migrations/2026-11-28-academic-years-without-dates.sql), [`2026-11-28-invitation-scope.sql`](migrations/2026-11-28-invitation-scope.sql), [`2026-11-28-student-claim-types-payment.sql`](migrations/2026-11-28-student-claim-types-payment.sql), [`2026-11-28-secretariat-and-multi-course-teachers.sql`](migrations/2026-11-28-secretariat-and-multi-course-teachers.sql) et [`2026-11-29-persistent-user-sessions.sql`](migrations/2026-11-29-persistent-user-sessions.sql). La migration secrétariat remplace le rôle de responsable de filière et autorise plusieurs matières par professeur. Elle a été appliquée à la base locale `reclamnot`.

Chaque dossier universitaire est lié à un établissement par `institution_id`. Des clés étrangères composées empêchent qu’une filière, une matière, une note ou une réclamation soit rattachée par erreur à un autre établissement.

## Tables principales

- `institutions` : universités publiques et privées.
- `users`, `institution_memberships`, `platform_admins`, `registration_invitations` : comptes, rôles, invitations du personnel et administration générale.
- `programs`, `program_years`, `subjects`, `program_curriculum` : filières, niveaux, années et matières.
- `course_assignments` : matières et filières attribuées aux enseignants. Le secrétariat couvre toutes les filières de son université.
- `student_profiles`, `course_assignments`, `assessments`, `student_results` : inscriptions, enseignants, évaluations et notes publiées.
- `claim_policies` : délais et règles de dépôt par année universitaire.
- `claims`, `claim_status_history`, `claim_comments`, `claim_attachments`, `notifications` : réclamations, historique, échanges, références de pièces et notifications.

Les fichiers joints ne sont pas conservés dans MariaDB : `claim_attachments` contient une clé vers un stockage privé. Les identifiants UUID sont créés par l’application.

`user_sessions` conserve les sessions utilisateur de façon persistante pour un hébergement distribué comme Vercel. Le site local utilise par défaut les fichiers temporaires ; le déploiement Vercel doit définir `RECLAMNOT_SESSION_DRIVER=mysql`.

## Étape suivante

Les clés étrangères empêchent les associations incohérentes entre universités. Les endpoints de gestion vérifient la session, le rôle d’administrateur et l’établissement pour chaque opération sensible.

## Connexion locale au site

Le site utilise `api/db.php` pour se connecter à MariaDB via PDO. `api/health.php` vérifie la connexion ; le pied de page affiche son état. `auth.php` propose une connexion unique et trois parcours d’inscription : étudiant en attente d’activation par l’université, personnel avec un code d’invitation, et création d’un espace universitaire par son administrateur. `university.php` fournit une barre latérale de gestion : années universitaires, filières de 3, 5 ou 7 ans, matières, demandes étudiantes et personnel. L’administrateur peut activer ou refuser les demandes étudiantes ; il peut inviter un secrétariat couvrant toutes les filières ou un professeur auquel une ou plusieurs matières sont attribuées. Il peut aussi attribuer de nouvelles matières aux professeurs déjà enregistrés. Le code d’invitation est affiché à l’écran pour être transmis manuellement et expire sous 7 jours. Les endpoints de gestion sont `api/university-data.php`, `api/university-save.php`, `api/university-people.php` et `api/university-people-action.php`.

Pour servir le site et son API depuis le dossier du projet avec PHP XAMPP :

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

Ouvrir ensuite `http://127.0.0.1:8000/`. Les variables `RECLAMNOT_DB_HOST`, `RECLAMNOT_DB_PORT`, `RECLAMNOT_DB_NAME`, `RECLAMNOT_DB_USER` et `RECLAMNOT_DB_PASSWORD` permettent de remplacer les paramètres locaux par défaut. Une université doit exister et être active dans le catalogue pour qu’un étudiant puisse s’inscrire ; l’API vérifie cette règle même si le formulaire est contourné. Les inscriptions attendent l’activation d’un administrateur. Les codes du personnel sont transmis manuellement ; l’envoi automatique par e-mail n’est pas encore configuré.

Ne jamais enregistrer un mot de passe en clair dans `users.password_hash`. Utiliser un mécanisme d’authentification éprouvé et appliquer les migrations depuis une identité disposant uniquement des permissions nécessaires.

## Déploiement Vercel

Voir [`../DEPLOYMENT.md`](../DEPLOYMENT.md) pour configurer le conteneur PHP et la connexion à une base en ligne vide. Le schéma MySQL complet contient la structure finale et les sessions persistantes ; ne pas appliquer de nouveau les anciennes migrations après son import.
