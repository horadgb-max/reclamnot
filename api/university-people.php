<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Connectez-vous pour gérer les utilisateurs de votre université.']);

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
    if (!$membership) apiRespond(403, ['message' => 'Vous n’avez pas les droits pour gérer les utilisateurs de cet établissement.']);
    $institutionId = $membership['institution_id'];

    $studentsQuery = $db->prepare(
        "SELECT im.id AS membership_id, im.status AS membership_status, im.created_at,
                u.full_name, u.email, u.status AS user_status,
                sp.student_number, py.year_level, p.name AS program_name, ay.label AS academic_year
         FROM institution_memberships im
         JOIN users u ON u.id = im.user_id
         JOIN student_profiles sp ON sp.membership_id = im.id AND sp.institution_id = im.institution_id
         JOIN program_years py ON py.id = sp.program_year_id AND py.institution_id = im.institution_id
         JOIN programs p ON p.id = py.program_id AND p.institution_id = im.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = im.institution_id
         WHERE im.institution_id = :institution_id AND im.role = 'student'
         ORDER BY FIELD(im.status, 'invited', 'active', 'suspended'), im.created_at DESC"
    );
    $studentsQuery->execute(['institution_id' => $institutionId]);

    $staffQuery = $db->prepare(
        "SELECT im.id AS membership_id, im.role, im.status AS membership_status,
                u.full_name, u.email, p.name AS program_name, s.name AS subject_name, py.year_level, ay.label AS academic_year,
                ca.program_curriculum_id
         FROM institution_memberships im
         JOIN users u ON u.id = im.user_id
         LEFT JOIN course_assignments ca ON ca.membership_id = im.id AND ca.institution_id = im.institution_id
         LEFT JOIN program_curriculum pc ON pc.id = ca.program_curriculum_id AND pc.institution_id = im.institution_id
         LEFT JOIN program_years py ON py.id = pc.program_year_id AND py.institution_id = im.institution_id
         LEFT JOIN programs p ON p.id = py.program_id AND p.institution_id = im.institution_id
         LEFT JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = im.institution_id
         LEFT JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = im.institution_id
         WHERE im.institution_id = :institution_id AND im.role IN ('institution_admin','secretariat','teacher')
         ORDER BY im.role, u.full_name"
    );
    $staffQuery->execute(['institution_id' => $institutionId]);

    $invitationsQuery = $db->prepare(
        "SELECT ri.id, ri.invited_email, ri.role, ri.expires_at,
                COUNT(DISTINCT COALESCE(ric.program_curriculum_id, ri.program_curriculum_id)) AS course_count
         FROM registration_invitations ri
         LEFT JOIN registration_invitation_courses ric ON ric.invitation_id = ri.id AND ric.institution_id = ri.institution_id
         WHERE ri.institution_id = :institution_id AND ri.used_at IS NULL AND ri.expires_at > NOW()
         GROUP BY ri.id, ri.invited_email, ri.role, ri.expires_at
         ORDER BY ri.created_at DESC"
    );
    $invitationsQuery->execute(['institution_id' => $institutionId]);

    $programsQuery = $db->prepare('SELECT id, code, name FROM programs WHERE institution_id = :institution_id AND is_active = 1 ORDER BY name');
    $programsQuery->execute(['institution_id' => $institutionId]);
    $coursesQuery = $db->prepare(
        'SELECT pc.id, p.name AS program_name, py.year_level, ay.label AS academic_year, s.name AS subject_name, pc.semester
         FROM program_curriculum pc
         JOIN program_years py ON py.id = pc.program_year_id AND py.institution_id = pc.institution_id
         JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         WHERE pc.institution_id = :institution_id
         ORDER BY p.name, py.year_level, s.name'
    );
    $coursesQuery->execute(['institution_id' => $institutionId]);

    apiRespond(200, [
        'students' => $studentsQuery->fetchAll(),
        'staff' => $staffQuery->fetchAll(),
        'invitations' => $invitationsQuery->fetchAll(),
        'programs' => $programsQuery->fetchAll(),
        'courses' => $coursesQuery->fetchAll(),
    ]);
} catch (Throwable $error) {
    error_log('Reclamnot university people: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger les utilisateurs de l’établissement pour le moment.']);
}
