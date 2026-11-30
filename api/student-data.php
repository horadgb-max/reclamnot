<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) {
    apiRespond(401, ['message' => 'Connectez-vous pour accéder à votre espace étudiant.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $membershipsQuery = $db->prepare(
        "SELECT im.id AS membership_id, im.institution_id, i.name AS institution_name,
                sp.id AS student_profile_id, sp.program_year_id, sp.student_number, py.year_level,
                p.name AS program_name, ay.label AS academic_year
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         JOIN student_profiles sp ON sp.membership_id = im.id AND sp.institution_id = im.institution_id
         JOIN program_years py ON py.id = sp.program_year_id AND py.institution_id = im.institution_id
         JOIN programs p ON p.id = py.program_id AND p.institution_id = im.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = im.institution_id
         WHERE im.user_id = :user_id AND im.role = 'student' AND im.status = 'active'
         ORDER BY i.name"
    );
    $membershipsQuery->execute(['user_id' => $_SESSION['user_id']]);
    $memberships = $membershipsQuery->fetchAll();
    if (!$memberships) {
        if (!empty($_SESSION['is_platform_admin'])) {
            apiRespond(403, ['message' => 'Ce compte est administrateur général de Reclamnot, pas étudiant. Connectez-vous avec un compte étudiant activé par son université.']);
        }
        apiRespond(403, ['message' => 'Aucun espace étudiant actif n’est associé à ce compte. Vérifiez que vous utilisez le bon compte ou demandez à votre université d’activer votre inscription.']);
    }

    $requestedInstitution = trim((string)($_GET['institution_id'] ?? ''));
    $membership = null;
    foreach ($memberships as $candidate) {
        if ($requestedInstitution === '' || $candidate['institution_id'] === $requestedInstitution) {
            $membership = $candidate;
            break;
        }
    }
    if (!$membership) {
        apiRespond(403, ['message' => 'Cet espace ne fait pas partie de votre compte.']);
    }

    $userQuery = $db->prepare('SELECT full_name, email FROM users WHERE id = :id LIMIT 1');
    $userQuery->execute(['id' => $_SESSION['user_id']]);
    $user = $userQuery->fetch();
    $fullName = (string)$user['full_name'];

    $resultsQuery = $db->prepare(
        "SELECT sr.id AS result_id, pc.id AS program_curriculum_id, s.name AS subject_name, s.code AS subject_code,
                a.name AS assessment_name, a.assessment_type, pc.semester,
                sr.grade_value, sr.grade_max,
                COALESCE(sr.published_at, a.published_at) AS published_at,
                COALESCE(cp.claim_deadline_days, 14) AS claim_deadline_days,
                c.id AS claim_id, c.status AS claim_status, c.submitted_at,
                c.due_at AS claim_due_at, c.decided_at, c.decision, c.reason AS claim_reason
         FROM student_results sr
         JOIN program_curriculum pc ON pc.id = sr.program_curriculum_id AND pc.institution_id = sr.institution_id
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = sr.institution_id
         JOIN assessments a ON a.id = sr.assessment_id AND a.institution_id = sr.institution_id
         LEFT JOIN claim_policies cp ON cp.institution_id = sr.institution_id
              AND cp.academic_year_id = (SELECT py.academic_year_id FROM program_years py WHERE py.id = :program_year_id)
         LEFT JOIN claims c ON c.id = (
              SELECT c2.id FROM claims c2 WHERE c2.student_result_id = sr.id
              ORDER BY c2.created_at DESC LIMIT 1
         )
         WHERE sr.student_profile_id = :profile_id AND sr.institution_id = :institution_id
           AND (sr.published_at IS NOT NULL OR a.published_at IS NOT NULL)
         ORDER BY COALESCE(sr.published_at, a.published_at) DESC, s.name, a.name"
    );
    $resultsQuery->execute([
        'program_year_id' => $membership['program_year_id'],
        'profile_id' => $membership['student_profile_id'],
        'institution_id' => $membership['institution_id'],
    ]);
    $results = $resultsQuery->fetchAll();
    $subjectsQuery = $db->prepare(
        'SELECT pc.id AS program_curriculum_id, s.name AS subject_name, s.code AS subject_code,
                pc.semester, ay.label AS academic_year
         FROM program_curriculum pc
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         JOIN program_years py ON py.id = pc.program_year_id AND py.institution_id = pc.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
         WHERE pc.program_year_id = :program_year_id AND pc.institution_id = :institution_id
         ORDER BY s.name, pc.semester'
    );
    $subjectsQuery->execute(['program_year_id' => $membership['program_year_id'], 'institution_id' => $membership['institution_id']]);
    $subjects = $subjectsQuery->fetchAll();

    $claimsQuery = $db->prepare(
        "SELECT c.id AS claim_id, c.claim_type, c.subject AS claim_title, c.reason AS claim_reason,
                c.payment_amount, c.payment_reference,
                c.status AS claim_status, c.submitted_at, c.due_at, c.decided_at, c.decision,
                COALESCE(s.name, 'Bulletin') AS subject_name, COALESCE(s.code, '') AS subject_code,
                a.name AS assessment_name, pc.semester, sr.grade_value, sr.grade_max
         FROM claims c
         LEFT JOIN student_results sr ON sr.id = c.student_result_id AND sr.student_profile_id = c.student_profile_id AND sr.institution_id = c.institution_id
         LEFT JOIN program_curriculum pc ON pc.id = COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AND pc.institution_id = c.institution_id
         LEFT JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         LEFT JOIN assessments a ON a.id = sr.assessment_id AND a.institution_id = sr.institution_id
         WHERE c.student_profile_id = :profile_id AND c.institution_id = :institution_id
         ORDER BY c.submitted_at DESC"
    );
    $claimsQuery->execute(['profile_id' => $membership['student_profile_id'], 'institution_id' => $membership['institution_id']]);
    $claims = $claimsQuery->fetchAll();
    $claimIds = array_values(array_unique(array_filter(array_column($claims, 'claim_id'))));
    $claimMessages = [];
    if ($claimIds) {
        $messageParams = ['institution_id' => $membership['institution_id']];
        $messagePlaceholders = [];
        foreach ($claimIds as $index => $claimId) {
            $key = 'claim_' . $index;
            $messagePlaceholders[] = ':' . $key;
            $messageParams[$key] = $claimId;
        }
        $messagesQuery = $db->prepare(
            'SELECT cc.claim_id, cc.body, cc.created_at, u.full_name AS author_name
             FROM claim_comments cc
             JOIN institution_memberships im ON im.id = cc.author_membership_id AND im.institution_id = cc.institution_id
             JOIN users u ON u.id = im.user_id
             WHERE cc.institution_id = :institution_id AND cc.visible_to_student = 1
               AND cc.claim_id IN (' . implode(', ', $messagePlaceholders) . ')
             ORDER BY cc.created_at ASC'
        );
        $messagesQuery->execute($messageParams);
        foreach ($messagesQuery->fetchAll() as $message) {
            $claimMessages[$message['claim_id']][] = $message;
        }
    }
    $now = new DateTimeImmutable('now');
    $activeStatuses = ['submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff'];
    foreach ($results as &$result) {
        $published = $result['published_at'] ? new DateTimeImmutable($result['published_at']) : null;
        $deadlineDays = $result['claim_deadline_days'] !== null ? (int)$result['claim_deadline_days'] : null;
        $due = $published && $deadlineDays !== null ? $published->modify('+' . $deadlineDays . ' days') : null;
        $isActiveClaim = $result['claim_id'] && in_array($result['claim_status'], $activeStatuses, true);
        $result['claimable'] = $published !== null && $due !== null && $now <= $due && !$isActiveClaim;
        $result['claimability_reason'] = !$due
            ? 'La note doit être publiée avant de pouvoir faire une réclamation.'
            : ($now > $due ? 'Le délai de réclamation (' . $deadlineDays . ' jours après publication) est expiré.' : ($isActiveClaim ? 'Une réclamation est déjà en cours.' : ''));
        $result['claim_deadline_at'] = $due?->format(DateTimeInterface::ATOM);
    }
    unset($result);

    $notificationsQuery = $db->prepare(
        'SELECT id, claim_id, title, body, created_at
         FROM notifications
         WHERE institution_id = :institution_id AND recipient_membership_id = :membership_id AND read_at IS NULL
         ORDER BY created_at DESC LIMIT 8'
    );
    $notificationsQuery->execute([
        'institution_id' => $membership['institution_id'], 'membership_id' => $membership['membership_id'],
    ]);
    $notifications = $notificationsQuery->fetchAll();
    if ($notifications) {
        $notificationIds = array_column($notifications, 'id');
        $parameters = ['institution_id' => $membership['institution_id'], 'membership_id' => $membership['membership_id']];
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
        'student' => ['name' => $fullName, 'email' => $user['email'], 'number' => $membership['student_number']],
        'institution' => ['id' => $membership['institution_id'], 'name' => $membership['institution_name']],
        'program' => ['name' => $membership['program_name'], 'year_level' => $membership['year_level'], 'academic_year' => $membership['academic_year']],
        'memberships' => array_map(static fn(array $item): array => [
            'institution_id' => $item['institution_id'], 'institution_name' => $item['institution_name'],
        ], $memberships),
        'notifications' => $notifications,
        'claim_messages' => $claimMessages,
        'claims' => $claims,
        'subjects' => $subjects,
        'results' => $results,
    ]);
} catch (Throwable $error) {
    error_log('Reclamnot student data: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger votre espace étudiant pour le moment.']);
}
