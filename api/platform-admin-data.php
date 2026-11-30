<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Connectez-vous pour ouvrir l’administration générale.']);

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $access = $db->prepare('SELECT 1 FROM platform_admins WHERE user_id = :user_id LIMIT 1');
    $access->execute(['user_id' => $_SESSION['user_id']]);
    if (!$access->fetchColumn()) apiRespond(403, ['message' => 'Cet espace est réservé à l’administrateur général de Reclamnot.']);

    $stats = $db->query(
        "SELECT
          (SELECT COUNT(*) FROM institutions) AS institutions_total,
          (SELECT COUNT(*) FROM institutions WHERE is_active = 1) AS institutions_active,
          (SELECT COUNT(*) FROM users WHERE status = 'active') AS users_active,
          (SELECT COUNT(*) FROM institution_memberships WHERE role = 'student' AND status = 'active') AS students_active,
          (SELECT COUNT(*) FROM institution_memberships WHERE role IN ('institution_admin','secretariat','teacher') AND status = 'active') AS staff_active,
          (SELECT COUNT(*) FROM claims) AS claims_total,
          (SELECT COUNT(*) FROM claims WHERE status IN ('submitted','under_review','waiting_for_staff','waiting_for_student')) AS claims_open"
    )->fetch();

    $institutions = $db->query(
        "SELECT i.id, i.name, i.kind, i.contact_email, i.is_active, i.created_at,
          COUNT(DISTINCT CASE WHEN im.status = 'active' THEN im.user_id END) AS active_users,
          COUNT(DISTINCT c.id) AS claims_total,
          COUNT(DISTINCT CASE WHEN c.status IN ('submitted','under_review','waiting_for_staff','waiting_for_student') THEN c.id END) AS claims_open
         FROM institutions i
         LEFT JOIN institution_memberships im ON im.institution_id = i.id
         LEFT JOIN claims c ON c.institution_id = i.id
         GROUP BY i.id, i.name, i.kind, i.contact_email, i.is_active, i.created_at
         ORDER BY i.created_at DESC"
    )->fetchAll();

    $recentClaims = $db->query(
        "SELECT c.id, c.status, c.claim_type, c.subject, c.submitted_at,
          i.name AS institution_name, u.full_name AS student_name, s.name AS subject_name
         FROM claims c
         JOIN institutions i ON i.id = c.institution_id
         JOIN student_profiles sp ON sp.id = c.student_profile_id AND sp.institution_id = c.institution_id
         JOIN institution_memberships sm ON sm.id = sp.membership_id AND sm.institution_id = sp.institution_id
         JOIN users u ON u.id = sm.user_id
         LEFT JOIN student_results sr ON sr.id = c.student_result_id AND sr.institution_id = c.institution_id
         LEFT JOIN program_curriculum pc ON pc.id = COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AND pc.institution_id = c.institution_id
         LEFT JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         ORDER BY c.submitted_at DESC LIMIT 12"
    )->fetchAll();

    $user = $db->prepare('SELECT full_name FROM users WHERE id = :user_id LIMIT 1');
    $user->execute(['user_id' => $_SESSION['user_id']]);
    apiRespond(200, ['administrator' => ['name' => (string)$user->fetchColumn()], 'stats' => $stats,
        'institutions' => $institutions, 'recent_claims' => $recentClaims]);
} catch (Throwable $error) {
    error_log('Reclamnot platform admin data: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger le tableau de bord de la plateforme pour le moment.']);
}
