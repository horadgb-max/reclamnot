<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();

$data = apiJsonInput();
$type = trim((string)($data['type'] ?? ''));
$fullName = trim((string)($data['full_name'] ?? ''));
$email = apiEmail($data['email'] ?? '');
$password = is_string($data['password'] ?? null) ? $data['password'] : '';

if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 180) {
    apiRespond(422, ['message' => 'Saisissez votre nom et prénom.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    apiRespond(422, ['message' => 'Saisissez une adresse e-mail valide.']);
}
if (strlen($password) < 12 || strlen($password) > 72) {
    apiRespond(422, ['message' => 'Le mot de passe doit contenir au moins 12 caractères.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();

    if ($type === 'student') {
        $institutionId = trim((string)($data['institution_id'] ?? ''));
        $programYearId = trim((string)($data['program_year_id'] ?? ''));
        $studentNumber = trim((string)($data['student_number'] ?? ''));

        if ($institutionId === '' || $programYearId === '' || $studentNumber === '' || mb_strlen($studentNumber) > 60) {
            apiRespond(422, ['message' => 'Renseignez votre université, votre filière, votre niveau et votre numéro étudiant.']);
        }

        $checkInstitution = $db->prepare(
            'SELECT id FROM institutions WHERE id = :institution_id AND is_active = 1 LIMIT 1'
        );
        $checkInstitution->execute(['institution_id' => $institutionId]);
        if (!$checkInstitution->fetch()) {
            apiRespond(422, ['message' => 'Cette université n’est pas enregistrée ou active dans Reclamnot. L’inscription est bloquée.']);
        }

        $checkYear = $db->prepare(
            'SELECT py.id
             FROM program_years py
             INNER JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id AND p.is_active = 1
             WHERE py.id = :program_year_id AND py.institution_id = :institution_id'
        );
        $checkYear->execute(['program_year_id' => $programYearId, 'institution_id' => $institutionId]);
        if (!$checkYear->fetch()) {
            apiRespond(422, ['message' => 'Cette filière ou ce niveau ne correspond pas à l’université choisie.']);
        }

        $db->beginTransaction();
        $userId = apiUuid();
        $membershipId = apiUuid();
        $profileId = apiUuid();

        $createUser = $db->prepare(
            'INSERT INTO users (id, email, full_name, password_hash, status)
             VALUES (:id, :email, :full_name, :password_hash, \'invited\')'
        );
        $createUser->execute([
            'id' => $userId,
            'email' => $email,
            'full_name' => $fullName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $createMembership = $db->prepare(
            'INSERT INTO institution_memberships (id, institution_id, user_id, role, status)
             VALUES (:id, :institution_id, :user_id, \'student\', \'invited\')'
        );
        $createMembership->execute(['id' => $membershipId, 'institution_id' => $institutionId, 'user_id' => $userId]);

        $createProfile = $db->prepare(
            'INSERT INTO student_profiles (id, institution_id, membership_id, program_year_id, student_number)
             VALUES (:id, :institution_id, :membership_id, :program_year_id, :student_number)'
        );
        $createProfile->execute([
            'id' => $profileId,
            'institution_id' => $institutionId,
            'membership_id' => $membershipId,
            'program_year_id' => $programYearId,
            'student_number' => $studentNumber,
        ]);
        $db->commit();

        apiRespond(201, [
            'created' => true,
            'message' => 'Votre demande de création de compte est enregistrée. L’université doit l’activer avant votre première connexion.',
        ]);
    }

    if ($type === 'staff') {
        $invitationCode = trim((string)($data['invitation_code'] ?? ''));
        if (strlen($invitationCode) < 24 || strlen($invitationCode) > 128) {
            apiRespond(422, ['message' => 'Saisissez le code d’invitation transmis par votre université.']);
        }

        $db->beginTransaction();
        $findInvitation = $db->prepare(
            'SELECT ri.id, ri.institution_id, ri.role, ri.program_id, ri.program_curriculum_id
             FROM registration_invitations ri
             INNER JOIN institutions i ON i.id = ri.institution_id AND i.is_active = 1
             WHERE ri.code_hash = :code_hash AND ri.invited_email = :email
               AND ri.used_at IS NULL AND ri.expires_at > NOW()
             LIMIT 1 FOR UPDATE'
        );
        $findInvitation->execute(['code_hash' => hash('sha256', $invitationCode), 'email' => $email]);
        $invitation = $findInvitation->fetch();
        if (!$invitation) {
            $db->rollBack();
            apiRespond(422, ['message' => 'Le code est invalide, expiré ou associé à une autre adresse e-mail.']);
        }

        $userId = apiUuid();
        $membershipId = apiUuid();
        $createUser = $db->prepare(
            'INSERT INTO users (id, email, full_name, password_hash, status)
             VALUES (:id, :email, :full_name, :password_hash, \'active\')'
        );
        $createUser->execute([
            'id' => $userId,
            'email' => $email,
            'full_name' => $fullName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $createMembership = $db->prepare(
            'INSERT INTO institution_memberships (id, institution_id, user_id, role, status)
             VALUES (:id, :institution_id, :user_id, :role, \'active\')'
        );
        $createMembership->execute([
            'id' => $membershipId,
            'institution_id' => $invitation['institution_id'],
            'user_id' => $userId,
            'role' => $invitation['role'],
        ]);

        if ($invitation['role'] === 'teacher') {
            $courseQuery = $db->prepare(
                'SELECT program_curriculum_id FROM registration_invitation_courses
                 WHERE invitation_id = :invitation_id AND institution_id = :institution_id'
            );
            $courseQuery->execute(['invitation_id' => $invitation['id'], 'institution_id' => $invitation['institution_id']]);
            $curriculumIds = $courseQuery->fetchAll(PDO::FETCH_COLUMN);
            if (!$curriculumIds && $invitation['program_curriculum_id']) $curriculumIds = [$invitation['program_curriculum_id']];
            $assignment = $db->prepare(
                'INSERT INTO course_assignments (id, institution_id, membership_id, program_curriculum_id)
                 VALUES (:id, :institution_id, :membership_id, :program_curriculum_id)'
            );
            foreach ($curriculumIds as $curriculumId) {
                $assignment->execute([
                    'id' => apiUuid(), 'institution_id' => $invitation['institution_id'],
                    'membership_id' => $membershipId, 'program_curriculum_id' => $curriculumId,
                ]);
            }
        }

        $consumeInvitation = $db->prepare(
            'UPDATE registration_invitations SET used_at = NOW() WHERE id = :id AND used_at IS NULL'
        );
        $consumeInvitation->execute(['id' => $invitation['id']]);
        if ($consumeInvitation->rowCount() !== 1) {
            throw new RuntimeException('Invitation has already been used.');
        }
        $db->commit();

        apiRespond(201, ['created' => true, 'message' => 'Votre compte personnel est créé et son rôle est attribué. Vous pouvez maintenant vous connecter.']);
    }

    if ($type === 'university') {
        $institutionName = trim(is_string($data['institution_name'] ?? null) ? $data['institution_name'] : '');
        $institutionKind = is_string($data['institution_kind'] ?? null) ? $data['institution_kind'] : '';
        if (mb_strlen($institutionName) < 3 || mb_strlen($institutionName) > 180) {
            apiRespond(422, ['message' => 'Saisissez le nom complet de l’université.']);
        }
        if (!in_array($institutionKind, ['public', 'private'], true)) {
            apiRespond(422, ['message' => 'Choisissez si l’université est publique ou privée.']);
        }
        $duplicateInstitution = $db->prepare('SELECT id FROM institutions WHERE name = :name LIMIT 1');
        $duplicateInstitution->execute(['name' => $institutionName]);
        if ($duplicateInstitution->fetch()) {
            apiRespond(409, ['message' => 'Cette université est déjà enregistrée dans Reclamnot. Demandez un accès à son administrateur.']);
        }

        $institutionId = apiUuid();
        $userId = apiUuid();
        $membershipId = apiUuid();
        $normalizedName = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $institutionName);
        $baseSlug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $normalizedName ?: 'universite'), '-'));
        $slug = substr($baseSlug ?: 'universite', 0, 90) . '-' . substr(str_replace('-', '', $institutionId), 0, 12);

        $db->beginTransaction();
        $createInstitution = $db->prepare(
            'INSERT INTO institutions (id, name, slug, kind, contact_email, is_active)
             VALUES (:id, :name, :slug, :kind, :contact_email, 1)'
        );
        $createInstitution->execute([
            'id' => $institutionId,
            'name' => $institutionName,
            'slug' => $slug,
            'kind' => $institutionKind,
            'contact_email' => $email,
        ]);
        $createUser = $db->prepare(
            'INSERT INTO users (id, email, full_name, password_hash, status)
             VALUES (:id, :email, :full_name, :password_hash, \'active\')'
        );
        $createUser->execute([
            'id' => $userId,
            'email' => $email,
            'full_name' => $fullName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $createMembership = $db->prepare(
            'INSERT INTO institution_memberships (id, institution_id, user_id, role, status)
             VALUES (:id, :institution_id, :user_id, \'institution_admin\', \'active\')'
        );
        $createMembership->execute([
            'id' => $membershipId,
            'institution_id' => $institutionId,
            'user_id' => $userId,
        ]);
        $db->commit();

        apiRespond(201, [
            'created' => true,
            'message' => 'L’espace universitaire est créé. Connectez-vous pour configurer vos formations.',
        ]);
    }

    apiRespond(422, ['message' => 'Choisissez le parcours étudiant ou personnel universitaire.']);
} catch (PDOException $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if (($error->errorInfo[1] ?? null) === 1062) {
        apiRespond(409, ['message' => 'Cette adresse e-mail ou ce numéro étudiant est déjà utilisé.']);
    }
    error_log('Reclamnot registration: ' . $error->getMessage());
    apiRespond(500, ['message' => 'La création du compte a échoué. Réessayez plus tard.']);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Reclamnot registration: ' . $error->getMessage());
    apiRespond(500, ['message' => 'La création du compte a échoué. Réessayez plus tard.']);
}
