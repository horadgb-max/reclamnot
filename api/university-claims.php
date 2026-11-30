<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Connectez-vous pour consulter les réclamations.']);

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $institutionId = trim((string)($_GET['institution_id'] ?? ''));
    $membershipQuery = $db->prepare(
        "SELECT im.id, im.institution_id
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         WHERE im.user_id = :user_id AND im.role = 'institution_admin' AND im.status = 'active'
           AND (:institution_filter = '' OR im.institution_id = :institution_id)
         LIMIT 1"
    );
    $membershipQuery->execute([
        'user_id' => $_SESSION['user_id'], 'institution_filter' => $institutionId, 'institution_id' => $institutionId,
    ]);
    $membership = $membershipQuery->fetch();
    if (!$membership) apiRespond(403, ['message' => 'Vous n’avez pas accès aux réclamations de cet établissement.']);

    $query = $db->prepare(
        "SELECT c.id, c.status, c.assigned_to_membership_id, c.subject AS claim_subject, c.reason, c.submitted_at, c.due_at,
                c.decided_at, c.decision, u.full_name AS student_name, sp.student_number,
                p.name AS program_name, py.year_level, ay.label AS academic_year,
                s.name AS subject_name, s.code AS subject_code, a.name AS assessment_name,
                sr.grade_value, sr.grade_max, pc.semester, c.claim_type, c.payment_amount,
                COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AS program_curriculum_id,
                assigned_user.full_name AS assigned_teacher
         FROM claims c
         JOIN student_profiles sp ON sp.id = c.student_profile_id AND sp.institution_id = c.institution_id
         JOIN institution_memberships im ON im.id = sp.membership_id AND im.institution_id = sp.institution_id
         JOIN users u ON u.id = im.user_id
         JOIN program_years py ON py.id = sp.program_year_id AND py.institution_id = sp.institution_id
         JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
         LEFT JOIN student_results sr ON sr.id = c.student_result_id AND sr.institution_id = c.institution_id
         JOIN program_curriculum pc ON pc.id = COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AND pc.institution_id = c.institution_id
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         LEFT JOIN assessments a ON a.id = sr.assessment_id AND a.institution_id = sr.institution_id
         LEFT JOIN institution_memberships assigned_member ON assigned_member.id = c.assigned_to_membership_id AND assigned_member.institution_id = c.institution_id
         LEFT JOIN users assigned_user ON assigned_user.id = assigned_member.user_id
         WHERE c.institution_id = :institution_id
         ORDER BY FIELD(c.status, 'submitted', 'under_review', 'waiting_for_staff', 'waiting_for_student', 'decided', 'rejected', 'closed'), c.submitted_at DESC"
    );
    $query->execute(['institution_id' => $membership['institution_id']]);
    $claims = $query->fetchAll();
    foreach ($claims as &$claim) {
        $claim['staff_notes'] = [];
        $claim['status_history'] = [];
        $claim['available_teachers'] = [];
    }
    unset($claim);
    if ($claims) {
        $parameters = ['institution_id' => $membership['institution_id']];
        $placeholders = [];
        foreach (array_values(array_unique(array_column($claims, 'program_curriculum_id'))) as $index => $curriculumId) {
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

        $noteParameters = ['institution_id' => $membership['institution_id']];
        $claimPlaceholders = [];
        foreach ($claims as $index => $claim) {
            $key = 'claim_' . $index;
            $claimPlaceholders[] = ':' . $key;
            $noteParameters[$key] = $claim['id'];
        }
        $notesQuery = $db->prepare(
            'SELECT cc.claim_id, cc.body, cc.created_at, cc.visible_to_student, author.full_name AS author_name, im.role AS author_role
             FROM claim_comments cc
             JOIN institution_memberships im ON im.id = cc.author_membership_id AND im.institution_id = cc.institution_id
             JOIN users author ON author.id = im.user_id
             WHERE cc.institution_id = :institution_id
               AND cc.claim_id IN (' . implode(', ', $claimPlaceholders) . ')
             ORDER BY cc.created_at'
        );
        $notesQuery->execute($noteParameters);
        $notesByClaim = [];
        foreach ($notesQuery->fetchAll() as $staffNote) $notesByClaim[$staffNote['claim_id']][] = $staffNote;
        foreach ($claims as &$claim) $claim['staff_notes'] = $notesByClaim[$claim['id']] ?? [];
        unset($claim);

        $historyParameters = ['institution_id' => $membership['institution_id']];
        $historyPlaceholders = [];
        foreach ($claims as $index => $claim) {
            $key = 'history_claim_' . $index;
            $historyPlaceholders[] = ':' . $key;
            $historyParameters[$key] = $claim['id'];
        }
        $historyQuery = $db->prepare(
            "SELECT h.claim_id, h.previous_status, h.new_status, h.note, h.created_at,
                    actor.full_name AS actor_name, actor_membership.role AS actor_role
             FROM claim_status_history h
             LEFT JOIN institution_memberships actor_membership
               ON actor_membership.id = h.changed_by_membership_id AND actor_membership.institution_id = h.institution_id
             LEFT JOIN users actor ON actor.id = actor_membership.user_id
             WHERE h.institution_id = :institution_id
               AND h.claim_id IN (" . implode(', ', $historyPlaceholders) . ")
             ORDER BY h.created_at"
        );
        $historyQuery->execute($historyParameters);
        $historyByClaim = [];
        foreach ($historyQuery->fetchAll() as $historyEvent) $historyByClaim[$historyEvent['claim_id']][] = $historyEvent;
        foreach ($claims as &$claim) $claim['status_history'] = $historyByClaim[$claim['id']] ?? [];
        unset($claim);
    }
    apiRespond(200, ['claims' => $claims]);
} catch (Throwable $error) {
    error_log('Reclamnot university claims: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger les réclamations pour le moment.']);
}
