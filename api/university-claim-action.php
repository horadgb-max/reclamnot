<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Votre session a expiré. Reconnectez-vous.']);

$data = apiJsonInput();
$institutionId = trim(is_string($data['institution_id'] ?? null) ? $data['institution_id'] : '');
$claimId = trim(is_string($data['claim_id'] ?? null) ? $data['claim_id'] : '');
$action = is_string($data['action'] ?? null) ? $data['action'] : 'update_status';
$status = is_string($data['status'] ?? null) ? $data['status'] : '';
$teacherMembershipId = trim(is_string($data['teacher_membership_id'] ?? null) ? $data['teacher_membership_id'] : '');
$note = trim(is_string($data['note'] ?? null) ? $data['note'] : '');
$allowedStatuses = ['under_review', 'waiting_for_student', 'waiting_for_staff', 'decided', 'rejected', 'closed'];

if ($claimId === '' || !in_array($action, ['update_status', 'assign_teacher'], true) || mb_strlen($note) > 4000
    || ($action === 'assign_teacher' && $teacherMembershipId === '')
    || ($action === 'update_status' && !in_array($status, $allowedStatuses, true))) {
    apiRespond(422, ['message' => 'Vérifiez le statut et le message de votre mise à jour.']);
}
if (in_array($status, ['decided', 'rejected'], true) && mb_strlen($note) < 10) {
    apiRespond(422, ['message' => 'Ajoutez une explication d’au moins 10 caractères pour rendre la décision.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $membershipQuery = $db->prepare(
        "SELECT im.id, im.institution_id, im.role
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         WHERE im.user_id = :user_id AND im.role IN ('institution_admin', 'secretariat') AND im.status = 'active'
           AND (:institution_filter = '' OR im.institution_id = :institution_id)
         LIMIT 1"
    );
    $membershipQuery->execute([
        'user_id' => $_SESSION['user_id'], 'institution_filter' => $institutionId, 'institution_id' => $institutionId,
    ]);
    $membership = $membershipQuery->fetch();
    if (!$membership) apiRespond(403, ['message' => 'Vous n’avez pas le droit de traiter ces réclamations.']);

    $claimScopeSql = '';

    $db->beginTransaction();
    $claimQuery = $db->prepare("SELECT c.id, c.status, c.student_profile_id, c.student_result_id, c.assigned_to_membership_id,
        COALESCE(c.program_curriculum_id, sr.program_curriculum_id) AS program_curriculum_id
        FROM claims c LEFT JOIN student_results sr ON sr.id = c.student_result_id AND sr.institution_id = c.institution_id
        WHERE c.id = :id AND c.institution_id = :institution_id $claimScopeSql LIMIT 1 FOR UPDATE");
    $claimParams = ['id' => $claimId, 'institution_id' => $membership['institution_id']];
    $claimQuery->execute($claimParams);
    $claim = $claimQuery->fetch();
    if (!$claim) {
        $db->rollBack();
        apiRespond(404, ['message' => 'Cette réclamation est introuvable dans votre établissement.']);
    }

    if ($action === 'update_status' && in_array($status, ['decided', 'rejected'], true)) {
        $teacherReply = $db->prepare(
            "SELECT 1
             FROM claim_comments cc
             JOIN institution_memberships author ON author.id = cc.author_membership_id AND author.institution_id = cc.institution_id
             JOIN claims c ON c.id = cc.claim_id AND c.institution_id = cc.institution_id
             WHERE cc.claim_id = :claim_id AND cc.institution_id = :institution_id
               AND cc.visible_to_student = 0 AND author.role = 'teacher'
               AND author.id = c.assigned_to_membership_id
             LIMIT 1"
        );
        $teacherReply->execute(['claim_id' => $claimId, 'institution_id' => $membership['institution_id']]);
        if (!$teacherReply->fetchColumn()) {
            $db->rollBack();
            apiRespond(409, ['message' => 'Attendez le retour du professeur avant de rendre une décision à l’étudiant.']);
        }
    }

    if ($action === 'update_status' && $status === 'waiting_for_staff' && empty($claim['assigned_to_membership_id'])) {
        $db->rollBack();
        apiRespond(409, ['message' => 'Transmettez d’abord cette réclamation à un professeur attribué à la matière.']);
    }

    if ($action === 'assign_teacher') {
        $teacherQuery = $db->prepare(
            "SELECT im.id, u.full_name
             FROM institution_memberships im
             JOIN users u ON u.id = im.user_id
             JOIN course_assignments ca ON ca.membership_id = im.id AND ca.institution_id = im.institution_id
             WHERE im.id = :teacher_id AND im.institution_id = :institution_id
               AND im.role = 'teacher' AND im.status = 'active'
               AND ca.program_curriculum_id = :curriculum_id
             LIMIT 1"
        );
        $teacherQuery->execute([
            'teacher_id' => $teacherMembershipId, 'institution_id' => $membership['institution_id'],
            'curriculum_id' => $claim['program_curriculum_id'],
        ]);
        $teacher = $teacherQuery->fetch();
        if (!$teacher) {
            $db->rollBack();
            apiRespond(422, ['message' => 'Choisissez un professeur actif auquel cette matière a été attribuée.']);
        }

        $assign = $db->prepare(
            "UPDATE claims SET assigned_to_membership_id = :teacher_id, status = 'waiting_for_staff', decision = NULL, decided_at = NULL
             WHERE id = :claim_id AND institution_id = :institution_id"
        );
        $assign->execute([
            'teacher_id' => $teacher['id'], 'claim_id' => $claimId, 'institution_id' => $membership['institution_id'],
        ]);
        $history = $db->prepare(
            "INSERT INTO claim_status_history (id, institution_id, claim_id, changed_by_membership_id, previous_status, new_status, note)
             VALUES (:id, :institution_id, :claim_id, :membership_id, :previous_status, 'waiting_for_staff', NULL)"
        );
        $history->execute([
            'id' => apiUuid(), 'institution_id' => $membership['institution_id'], 'claim_id' => $claimId,
            'membership_id' => $membership['id'], 'previous_status' => $claim['status'],
        ]);
        $internalNote = $db->prepare(
            'INSERT INTO claim_comments (id, institution_id, claim_id, author_membership_id, body, visible_to_student)
             VALUES (:id, :institution_id, :claim_id, :author_id, :body, 0)'
        );
        $internalNote->execute([
            'id' => apiUuid(), 'institution_id' => $membership['institution_id'], 'claim_id' => $claimId,
            'author_id' => $membership['id'], 'body' => 'Réclamation transmise au professeur ' . $teacher['full_name'] . '.',
        ]);
        $notification = $db->prepare(
            'INSERT INTO notifications (id, institution_id, recipient_membership_id, claim_id, title, body)
             VALUES (:id, :institution_id, :recipient_id, :claim_id, :title, :body)'
        );
        $notification->execute([
            'id' => apiUuid(), 'institution_id' => $membership['institution_id'], 'recipient_id' => $teacher['id'],
            'claim_id' => $claimId, 'title' => 'Réclamation à examiner',
            'body' => 'Une réclamation concernant une matière qui vous est attribuée attend votre avis.',
        ]);
        $db->commit();
        apiRespond(200, ['message' => 'La réclamation a été transmise au professeur.']);
    }

    if (in_array($status, ['decided', 'rejected'], true)) {
        $update = $db->prepare('UPDATE claims SET status = :status, decision = :decision, decided_at = NOW() WHERE id = :id AND institution_id = :institution_id');
        $update->execute(['status' => $status, 'decision' => $note, 'id' => $claimId, 'institution_id' => $membership['institution_id']]);
    } elseif ($status === 'closed') {
        $update = $db->prepare('UPDATE claims SET status = :status WHERE id = :id AND institution_id = :institution_id');
        $update->execute(['status' => $status, 'id' => $claimId, 'institution_id' => $membership['institution_id']]);
    } else {
        $update = $db->prepare('UPDATE claims SET status = :status, decision = NULL, decided_at = NULL WHERE id = :id AND institution_id = :institution_id');
        $update->execute(['status' => $status, 'id' => $claimId, 'institution_id' => $membership['institution_id']]);
    }

    $history = $db->prepare(
        'INSERT INTO claim_status_history (id, institution_id, claim_id, changed_by_membership_id, previous_status, new_status, note)
         VALUES (:id, :institution_id, :claim_id, :membership_id, :previous_status, :new_status, :note)'
    );
    $history->execute([
        'id' => apiUuid(), 'institution_id' => $membership['institution_id'], 'claim_id' => $claimId,
        'membership_id' => $membership['id'], 'previous_status' => $claim['status'], 'new_status' => $status,
        'note' => $note !== '' ? $note : null,
    ]);
    if ($note !== '') {
        $comment = $db->prepare(
            'INSERT INTO claim_comments (id, institution_id, claim_id, author_membership_id, body, visible_to_student)
             VALUES (:id, :institution_id, :claim_id, :author_id, :body, 1)'
        );
        $comment->execute([
            'id' => apiUuid(), 'institution_id' => $membership['institution_id'], 'claim_id' => $claimId,
            'author_id' => $membership['id'], 'body' => $note,
        ]);
    }
    $studentMembershipQuery = $db->prepare(
        "SELECT im.id
         FROM claims c
         JOIN student_profiles sp ON sp.id = c.student_profile_id AND sp.institution_id = c.institution_id
         JOIN institution_memberships im ON im.id = sp.membership_id AND im.institution_id = sp.institution_id
         WHERE c.id = :claim_id AND c.institution_id = :institution_id
         LIMIT 1"
    );
    $studentMembershipQuery->execute(['claim_id' => $claimId, 'institution_id' => $membership['institution_id']]);
    $studentMembershipId = $studentMembershipQuery->fetchColumn();
    $statusMessages = [
        'under_review' => 'Votre réclamation est en cours d’examen.',
        'waiting_for_student' => 'Votre université attend des informations complémentaires de votre part.',
        'waiting_for_staff' => 'Votre réclamation a été transmise au service concerné.',
        'decided' => 'Une décision a été rendue concernant votre réclamation.',
        'rejected' => 'Votre réclamation a été refusée.',
        'closed' => 'Votre réclamation a été clôturée.',
    ];
    $notificationBody = $note !== '' ? $note : ($statusMessages[$status] ?? 'Le suivi de votre réclamation a été mis à jour.');
    $notification = $db->prepare(
        'INSERT INTO notifications (id, institution_id, recipient_membership_id, claim_id, title, body)
         VALUES (:id, :institution_id, :recipient_id, :claim_id, :title, :body)'
    );
    $notification->execute([
        'id' => apiUuid(), 'institution_id' => $membership['institution_id'], 'recipient_id' => $studentMembershipId,
        'claim_id' => $claimId, 'title' => 'Mise à jour de votre réclamation', 'body' => mb_substr($notificationBody, 0, 500),
    ]);
    $db->commit();
    apiRespond(200, ['message' => 'Le suivi de la réclamation a été mis à jour.']);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Reclamnot university claim action: ' . $error->getMessage());
    apiRespond(503, ['message' => 'La mise à jour a échoué. Réessayez plus tard.']);
}
