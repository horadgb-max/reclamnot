<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Votre session a expiré. Reconnectez-vous.']);

$data = apiJsonInput();
$institutionId = trim(is_string($data['institution_id'] ?? null) ? $data['institution_id'] : '');
$action = is_string($data['action'] ?? null) ? $data['action'] : '';

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $adminQuery = $db->prepare(
        "SELECT im.id, im.institution_id
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         WHERE im.user_id = :user_id AND im.role = 'institution_admin' AND im.status = 'active'
           AND (:institution_filter = '' OR im.institution_id = :institution_id)
         LIMIT 1"
    );
    $adminQuery->execute([
        'user_id' => $_SESSION['user_id'], 'institution_filter' => $institutionId, 'institution_id' => $institutionId,
    ]);
    $admin = $adminQuery->fetch();
    if (!$admin) apiRespond(403, ['message' => 'Vous n’avez pas les droits pour modifier les accès de cet établissement.']);
    $institutionId = $admin['institution_id'];

    if ($action === 'assign_teacher_courses') {
        $membershipId = trim(is_string($data['membership_id'] ?? null) ? $data['membership_id'] : '');
        $courseIds = array_values(array_unique(array_filter(
            is_array($data['program_curriculum_ids'] ?? null) ? $data['program_curriculum_ids'] : [],
            static fn($id): bool => is_string($id) && trim($id) !== ''
        )));
        if ($membershipId === '' || !$courseIds) apiRespond(422, ['message' => 'Choisissez un professeur et au moins une matière.']);
        $teacher = $db->prepare("SELECT id FROM institution_memberships WHERE id = :id AND institution_id = :institution_id AND role = 'teacher' AND status = 'active' LIMIT 1");
        $teacher->execute(['id' => $membershipId, 'institution_id' => $institutionId]);
        if (!$teacher->fetchColumn()) apiRespond(404, ['message' => 'Ce professeur actif est introuvable dans votre université.']);
        $placeholders = [];
        $parameters = ['institution_id' => $institutionId];
        foreach ($courseIds as $index => $courseId) {
            $key = 'course_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = trim($courseId);
        }
        $checkCourses = $db->prepare('SELECT COUNT(DISTINCT id) FROM program_curriculum WHERE institution_id = :institution_id AND id IN (' . implode(', ', $placeholders) . ')');
        $checkCourses->execute($parameters);
        if ((int)$checkCourses->fetchColumn() !== count($courseIds)) apiRespond(422, ['message' => 'Une matière sélectionnée n’appartient pas à votre université.']);
        $insertCourse = $db->prepare('INSERT IGNORE INTO course_assignments (id, institution_id, membership_id, program_curriculum_id) VALUES (:id, :institution_id, :membership_id, :curriculum_id)');
        $db->beginTransaction();
        foreach ($courseIds as $courseId) {
            $insertCourse->execute(['id' => apiUuid(), 'institution_id' => $institutionId, 'membership_id' => $membershipId, 'curriculum_id' => trim($courseId)]);
        }
        $db->commit();
        apiRespond(200, ['message' => 'Les matières ont été attribuées au professeur.']);
    }

    if ($action === 'activate_student' || $action === 'reject_student') {
        $membershipId = trim(is_string($data['membership_id'] ?? null) ? $data['membership_id'] : '');
        if ($membershipId === '') apiRespond(422, ['message' => 'La demande étudiante est introuvable.']);
        $db->beginTransaction();
        $studentQuery = $db->prepare(
            "SELECT im.id, im.user_id FROM institution_memberships im
             JOIN student_profiles sp ON sp.membership_id = im.id AND sp.institution_id = im.institution_id
             WHERE im.id = :membership_id AND im.institution_id = :institution_id
               AND im.role = 'student' AND im.status = 'invited'
             LIMIT 1 FOR UPDATE"
        );
        $studentQuery->execute(['membership_id' => $membershipId, 'institution_id' => $institutionId]);
        $student = $studentQuery->fetch();
        if (!$student) {
            $db->rollBack();
            apiRespond(404, ['message' => 'Cette demande n’est plus en attente. Actualisez la liste.']);
        }
        $newStatus = $action === 'activate_student' ? 'active' : 'suspended';
        $updateMembership = $db->prepare('UPDATE institution_memberships SET status = :status WHERE id = :id AND institution_id = :institution_id');
        $updateMembership->execute(['status' => $newStatus, 'id' => $student['id'], 'institution_id' => $institutionId]);
        $updateUser = $db->prepare('UPDATE users SET status = :status WHERE id = :id');
        $updateUser->execute(['status' => $newStatus, 'id' => $student['user_id']]);
        $db->commit();
        apiRespond(200, ['message' => $action === 'activate_student' ? 'Le compte étudiant est activé.' : 'La demande étudiante a été refusée.']);
    }

    if ($action === 'create_invitation') {
        $email = apiEmail($data['email'] ?? '');
        $role = is_string($data['role'] ?? null) ? $data['role'] : '';
        $curriculumIds = array_values(array_unique(array_filter(
            is_array($data['program_curriculum_ids'] ?? null) ? $data['program_curriculum_ids'] : [],
            static fn($id): bool => is_string($id) && trim($id) !== ''
        )));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            apiRespond(422, ['message' => 'Saisissez une adresse e-mail valide pour l’invitation.']);
        }
        if (!in_array($role, ['institution_admin', 'secretariat', 'teacher'], true)) {
            apiRespond(422, ['message' => 'Choisissez un rôle pour cette invitation.']);
        }
        if (($role === 'teacher' && !$curriculumIds) || ($role !== 'teacher' && $curriculumIds)) {
            apiRespond(422, ['message' => $role === 'teacher' ? 'Choisissez au moins une matière pour le professeur.' : 'Les matières sont réservées aux invitations de professeurs.']);
        }

        $existingUser = $db->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $existingUser->execute(['email' => $email]);
        if ($existingUser->fetchColumn()) {
            apiRespond(409, ['message' => 'Cette adresse possède déjà un compte Reclamnot.']);
        }
        if ($role === 'teacher') {
            $placeholders = [];
            $parameters = ['institution_id' => $institutionId];
            foreach ($curriculumIds as $index => $curriculumId) {
                $key = 'course_' . $index;
                $placeholders[] = ':' . $key;
                $parameters[$key] = trim($curriculumId);
            }
            $check = $db->prepare('SELECT COUNT(DISTINCT id) FROM program_curriculum WHERE institution_id = :institution_id AND id IN (' . implode(', ', $placeholders) . ')');
            $check->execute($parameters);
            if ((int)$check->fetchColumn() !== count($curriculumIds)) apiRespond(422, ['message' => 'Une matière sélectionnée n’appartient pas à votre établissement.']);
        }

        $code = bin2hex(random_bytes(32));
        $db->beginTransaction();
        $expireOld = $db->prepare(
            'UPDATE registration_invitations SET expires_at = NOW()
             WHERE institution_id = :institution_id AND invited_email = :email AND used_at IS NULL AND expires_at > NOW()'
        );
        $expireOld->execute(['institution_id' => $institutionId, 'email' => $email]);
        $invitationId = apiUuid();
        $insert = $db->prepare(
            'INSERT INTO registration_invitations
                (id, institution_id, invited_email, role, program_id, program_curriculum_id,
                 code_hash, expires_at, created_by_membership_id)
             VALUES (:id, :institution_id, :email, :role, :program_id, :program_curriculum_id,
                 :code_hash, DATE_ADD(NOW(), INTERVAL 7 DAY), :creator_id)'
        );
        $insert->execute([
            'id' => $invitationId, 'institution_id' => $institutionId, 'email' => $email, 'role' => $role,
            'program_id' => null,
            'program_curriculum_id' => $role === 'teacher' && count($curriculumIds) === 1 ? trim($curriculumIds[0]) : null,
            'code_hash' => hash('sha256', $code), 'creator_id' => $admin['id'],
        ]);
        if ($role === 'teacher') {
            $insertCourse = $db->prepare('INSERT INTO registration_invitation_courses (invitation_id, institution_id, program_curriculum_id) VALUES (:invitation_id, :institution_id, :curriculum_id)');
            foreach ($curriculumIds as $curriculumId) {
                $insertCourse->execute(['invitation_id' => $invitationId, 'institution_id' => $institutionId, 'curriculum_id' => trim($curriculumId)]);
            }
        }
        $db->commit();
        apiRespond(201, [
            'message' => 'Invitation créée. Transmettez ce code à la personne invitée ; il expire dans 7 jours.',
            'invitation_code' => $code,
        ]);
    }

    if ($action === 'revoke_invitation') {
        $invitationId = trim(is_string($data['invitation_id'] ?? null) ? $data['invitation_id'] : '');
        $revoke = $db->prepare(
            'UPDATE registration_invitations SET expires_at = NOW()
             WHERE id = :id AND institution_id = :institution_id AND used_at IS NULL AND expires_at > NOW()'
        );
        $revoke->execute(['id' => $invitationId, 'institution_id' => $institutionId]);
        if ($revoke->rowCount() !== 1) apiRespond(404, ['message' => 'Cette invitation n’est plus active.']);
        apiRespond(200, ['message' => 'L’invitation a été annulée.']);
    }

    apiRespond(422, ['message' => 'Choisissez une action valide.']);
} catch (PDOException $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if (($error->errorInfo[1] ?? null) === 1062) {
        apiRespond(409, ['message' => 'Une invitation active existe déjà pour ce compte ou ce périmètre.']);
    }
    error_log('Reclamnot university people action: ' . $error->getMessage());
    apiRespond(500, ['message' => 'L’action a échoué. Réessayez plus tard.']);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Reclamnot university people action: ' . $error->getMessage());
    apiRespond(500, ['message' => 'L’action a échoué. Réessayez plus tard.']);
}
