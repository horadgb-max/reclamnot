<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Votre session a expiré. Reconnectez-vous.']);

$data = apiJsonInput();
$claimId = trim(is_string($data['claim_id'] ?? null) ? $data['claim_id'] : '');
$institutionId = trim(is_string($data['institution_id'] ?? null) ? $data['institution_id'] : '');
$note = trim(is_string($data['note'] ?? null) ? $data['note'] : '');
if ($claimId === '' || mb_strlen($note) < 10 || mb_strlen($note) > 4000) {
    apiRespond(422, ['message' => 'Rédigez un avis pédagogique d’au moins 10 caractères.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $teacherQuery = $db->prepare(
        "SELECT im.id, im.institution_id
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         WHERE im.user_id = :user_id AND im.role = 'teacher' AND im.status = 'active'
           AND (:institution_filter = '' OR im.institution_id = :institution_id)
         LIMIT 1"
    );
    $teacherQuery->execute([
        'user_id' => $_SESSION['user_id'], 'institution_filter' => $institutionId, 'institution_id' => $institutionId,
    ]);
    $teacher = $teacherQuery->fetch();
    if (!$teacher) apiRespond(403, ['message' => 'Seul un professeur invité par l’université peut transmettre un avis pédagogique.']);

    $db->beginTransaction();
    $claimQuery = $db->prepare(
        "SELECT c.id, c.status, c.student_profile_id
         FROM claims c
         LEFT JOIN student_results sr ON sr.id = c.student_result_id AND sr.institution_id = c.institution_id
         JOIN course_assignments ca ON ca.program_curriculum_id = COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AND ca.institution_id = c.institution_id
         WHERE c.id = :claim_id AND c.institution_id = :institution_id AND ca.membership_id = :membership_id
           AND c.assigned_to_membership_id = :assigned_membership_id AND c.status = 'waiting_for_staff'
         LIMIT 1 FOR UPDATE"
    );
    $claimQuery->execute([
        'claim_id' => $claimId, 'institution_id' => $teacher['institution_id'], 'membership_id' => $teacher['id'],
        'assigned_membership_id' => $teacher['id'],
    ]);
    $claim = $claimQuery->fetch();
    if (!$claim) {
        $db->rollBack();
        apiRespond(404, ['message' => 'Cette réclamation ne vous a pas été transmise ou a déjà reçu votre avis.']);
    }

    $comment = $db->prepare(
        'INSERT INTO claim_comments (id, institution_id, claim_id, author_membership_id, body, visible_to_student)
         VALUES (:id, :institution_id, :claim_id, :author_id, :body, 0)'
    );
    $comment->execute([
        'id' => apiUuid(), 'institution_id' => $teacher['institution_id'], 'claim_id' => $claimId,
        'author_id' => $teacher['id'], 'body' => $note,
    ]);
    $updateClaim = $db->prepare('UPDATE claims SET status = \'under_review\' WHERE id = :claim_id AND institution_id = :institution_id');
    $updateClaim->execute(['claim_id' => $claimId, 'institution_id' => $teacher['institution_id']]);
    $history = $db->prepare(
        "INSERT INTO claim_status_history (id, institution_id, claim_id, changed_by_membership_id, previous_status, new_status, note)
         VALUES (:id, :institution_id, :claim_id, :membership_id, :previous_status, 'under_review', NULL)"
    );
    $history->execute([
        'id' => apiUuid(), 'institution_id' => $teacher['institution_id'], 'claim_id' => $claimId,
        'membership_id' => $teacher['id'], 'previous_status' => $claim['status'],
    ]);
    $managersQuery = $db->prepare("SELECT id AS membership_id FROM institution_memberships WHERE institution_id = :institution_id AND role = 'secretariat' AND status = 'active'");
    $managersQuery->execute(['institution_id' => $teacher['institution_id']]);
    $notification = $db->prepare(
        'INSERT INTO notifications (id, institution_id, recipient_membership_id, claim_id, title, body)
         VALUES (:id, :institution_id, :recipient_id, :claim_id, :title, :body)'
    );
    foreach ($managersQuery->fetchAll() as $manager) {
        $notification->execute([
            'id' => apiUuid(), 'institution_id' => $teacher['institution_id'], 'recipient_id' => $manager['membership_id'],
            'claim_id' => $claimId, 'title' => 'Avis du professeur reçu',
            'body' => 'Le professeur a transmis son avis. La réclamation est prête pour votre suivi.',
        ]);
    }
    $db->commit();
    apiRespond(201, ['message' => 'Votre avis a été transmis au secrétariat.']);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Reclamnot staff review: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Votre avis n’a pas pu être transmis pour le moment.']);
}
