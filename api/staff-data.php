<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Connectez-vous pour accéder à votre espace personnel.']);

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $institutionId = trim((string)($_GET['institution_id'] ?? ''));
    $membershipQuery = $db->prepare(
        "SELECT im.id, im.institution_id, im.role, i.name AS institution_name, i.kind, u.full_name
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         JOIN users u ON u.id = im.user_id
         WHERE im.user_id = :user_id AND im.status = 'active'
           AND im.role IN ('secretariat', 'teacher')
         ORDER BY CASE WHEN im.institution_id = :preferred_institution_id THEN 0 ELSE 1 END, i.name LIMIT 1"
    );
    $membershipQuery->execute([
        'user_id' => $_SESSION['user_id'], 'preferred_institution_id' => $institutionId,
    ]);
    $membership = $membershipQuery->fetch();
    if (!$membership) {
        if (!empty($_SESSION['is_platform_admin'])) {
            apiRespond(403, ['message' => 'Ce compte est administrateur général de Reclamnot. Il n’a pas de rôle de professeur ou de responsable dans une université. Connectez-vous avec le compte du personnel concerné.']);
        }
        apiRespond(403, ['message' => 'Aucun accès actif de professeur ou de secrétariat n’est associé à ce compte. Vérifiez le compte utilisé ou demandez à l’administrateur de rétablir votre accès.']);
    }

    if ($membership['role'] === 'secretariat') {
        $assignmentsQuery = $db->prepare(
            'SELECT p.id, p.code, p.name
             FROM programs p
             WHERE p.institution_id = :institution_id AND p.is_active = 1
             ORDER BY p.name'
        );
    } else {
        $assignmentsQuery = $db->prepare(
            'SELECT pc.id AS program_curriculum_id, p.name AS program_name, py.year_level,
                    ay.label AS academic_year, s.name AS subject_name, s.code AS subject_code, pc.semester
             FROM course_assignments ca
             JOIN program_curriculum pc ON pc.id = ca.program_curriculum_id AND pc.institution_id = ca.institution_id
             JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
             JOIN program_years py ON py.id = pc.program_year_id AND py.institution_id = pc.institution_id
             JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id
             JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
             WHERE ca.membership_id = :membership_id AND ca.institution_id = :institution_id
             ORDER BY p.name, py.year_level, pc.semester, s.name'
        );
    }
    $assignmentParameters = ['institution_id' => $membership['institution_id']];
    if ($membership['role'] === 'teacher') $assignmentParameters['membership_id'] = $membership['id'];
    $assignmentsQuery->execute($assignmentParameters);

    $scopeCondition = $membership['role'] === 'secretariat'
        ? ''
        : 'AND c.assigned_to_membership_id = :membership_id AND c.status = \'waiting_for_staff\' AND EXISTS (SELECT 1 FROM course_assignments ca WHERE ca.membership_id = :course_membership_id AND ca.program_curriculum_id = COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AND ca.institution_id = c.institution_id)';
    $claimsQuery = $db->prepare(
        "SELECT c.id, c.status, c.reason, c.submitted_at, c.due_at, c.decided_at, c.decision,
                c.assigned_to_membership_id, c.claim_type, c.subject AS claim_title, c.payment_amount,
                COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AS program_curriculum_id,
                u.full_name AS student_name, sp.student_number, p.name AS program_name,
                py.year_level, ay.label AS academic_year, s.name AS subject_name, s.code AS subject_code,
                a.name AS assessment_name, sr.grade_value, sr.grade_max, pc.semester,
                assigned_user.full_name AS assigned_teacher
         FROM claims c
         JOIN student_profiles sp ON sp.id = c.student_profile_id AND sp.institution_id = c.institution_id
         JOIN institution_memberships student_member ON student_member.id = sp.membership_id AND student_member.institution_id = sp.institution_id
         JOIN users u ON u.id = student_member.user_id
         JOIN program_years py ON py.id = sp.program_year_id AND py.institution_id = sp.institution_id
         JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
         LEFT JOIN student_results sr ON sr.id = c.student_result_id AND sr.institution_id = c.institution_id
         JOIN program_curriculum pc ON pc.id = COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AND pc.institution_id = c.institution_id
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         LEFT JOIN assessments a ON a.id = sr.assessment_id AND a.institution_id = sr.institution_id
         LEFT JOIN institution_memberships assigned_member ON assigned_member.id = c.assigned_to_membership_id AND assigned_member.institution_id = c.institution_id
         LEFT JOIN users assigned_user ON assigned_user.id = assigned_member.user_id
         WHERE c.institution_id = :institution_id $scopeCondition
         ORDER BY FIELD(c.status, 'submitted', 'under_review', 'waiting_for_staff', 'waiting_for_student', 'decided', 'rejected', 'closed'), c.submitted_at DESC"
    );
    $claimsParameters = ['institution_id' => $membership['institution_id']];
    if ($membership['role'] === 'teacher') {
        $claimsParameters['membership_id'] = $membership['id'];
        $claimsParameters['course_membership_id'] = $membership['id'];
    }
    $claimsQuery->execute($claimsParameters);
    $claims = $claimsQuery->fetchAll();
    foreach ($claims as &$claim) $claim['staff_notes'] = [];
    unset($claim);
    if ($membership['role'] === 'secretariat' && $claims) {
        $curriculumIds = array_values(array_unique(array_column($claims, 'program_curriculum_id')));
        $parameters = ['institution_id' => $membership['institution_id']];
        $placeholders = [];
        foreach ($curriculumIds as $index => $curriculumId) {
            $key = 'curriculum_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $curriculumId;
        }
        $teachersQuery = $db->prepare(
            "SELECT ca.program_curriculum_id, im.id AS membership_id, u.full_name
             FROM course_assignments ca
             JOIN institution_memberships im ON im.id = ca.membership_id AND im.institution_id = ca.institution_id
             JOIN users u ON u.id = im.user_id
             WHERE ca.institution_id = :institution_id AND im.role = 'teacher' AND im.status = 'active'
               AND ca.program_curriculum_id IN (" . implode(', ', $placeholders) . ")
             ORDER BY u.full_name"
        );
        $teachersQuery->execute($parameters);
        $teachersByCourse = [];
        foreach ($teachersQuery->fetchAll() as $teacher) $teachersByCourse[$teacher['program_curriculum_id']][] = $teacher;
        foreach ($claims as &$claim) $claim['available_teachers'] = $teachersByCourse[$claim['program_curriculum_id']] ?? [];
        unset($claim);
    }
    if ($membership['role'] === 'secretariat' && $claims) {
        $claimIds = array_column($claims, 'id');
        $parameters = ['institution_id' => $membership['institution_id']];
        $placeholders = [];
        foreach ($claimIds as $index => $claimId) {
            $key = 'claim_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $claimId;
        }
        $notesQuery = $db->prepare(
            'SELECT cc.claim_id, cc.body, cc.created_at, cc.visible_to_student, author.full_name AS author_name, im.role AS author_role
             FROM claim_comments cc
             JOIN claims c ON c.id = cc.claim_id AND c.institution_id = cc.institution_id
             JOIN institution_memberships im ON im.id = cc.author_membership_id AND im.institution_id = cc.institution_id
             JOIN users author ON author.id = im.user_id
             WHERE cc.institution_id = :institution_id
               AND cc.claim_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY cc.created_at'
        );
        $notesQuery->execute($parameters);
        $notesByClaim = [];
        foreach ($notesQuery->fetchAll() as $staffNote) $notesByClaim[$staffNote['claim_id']][] = $staffNote;
        foreach ($claims as &$claim) $claim['staff_notes'] = $notesByClaim[$claim['id']] ?? [];
        unset($claim);
    }
    $notificationsQuery = $db->prepare(
        'SELECT id, claim_id, title, body, created_at
         FROM notifications
         WHERE institution_id = :institution_id AND recipient_membership_id = :membership_id AND read_at IS NULL
         ORDER BY created_at DESC LIMIT 8'
    );
    $notificationsQuery->execute(['institution_id' => $membership['institution_id'], 'membership_id' => $membership['id']]);
    $notifications = $notificationsQuery->fetchAll();
    if ($notifications) {
        $notificationIds = array_column($notifications, 'id');
        $parameters = ['institution_id' => $membership['institution_id'], 'membership_id' => $membership['id']];
        $placeholders = [];
        foreach ($notificationIds as $index => $notificationId) {
            $key = 'notification_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $notificationId;
        }
        $markRead = $db->prepare(
            'UPDATE notifications SET read_at = NOW()
             WHERE institution_id = :institution_id AND recipient_membership_id = :membership_id
               AND id IN (' . implode(', ', $placeholders) . ')'
        );
        $markRead->execute($parameters);
    }

    apiRespond(200, [
        'staff' => ['name' => $membership['full_name'], 'role' => $membership['role']],
        'institution' => ['id' => $membership['institution_id'], 'name' => $membership['institution_name'], 'kind' => $membership['kind']],
        'assignments' => $assignmentsQuery->fetchAll(),
        'claims' => $claims,
        'notifications' => $notifications,
    ]);
} catch (Throwable $error) {
    error_log('Reclamnot staff data: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger votre espace personnel pour le moment.']);
}
