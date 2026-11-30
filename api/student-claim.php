<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Votre session a expiré. Reconnectez-vous.']);

$data = apiJsonInput();
$resultId = trim(is_string($data['result_id'] ?? null) ? $data['result_id'] : '');
$curriculumId = trim(is_string($data['program_curriculum_id'] ?? null) ? $data['program_curriculum_id'] : '');
$claimType = is_string($data['claim_type'] ?? null) ? $data['claim_type'] : '';
$evaluationName = trim(is_string($data['evaluation_name'] ?? null) ? $data['evaluation_name'] : '');
$reason = trim(is_string($data['reason'] ?? null) ? $data['reason'] : '');
$institutionId = trim(is_string($data['institution_id'] ?? null) ? $data['institution_id'] : '');
if (!in_array($claimType, ['exam', 'assignment', 'bulletin'], true) || $curriculumId === ''
    || ($claimType !== 'bulletin' && ($evaluationName === '' || mb_strlen($evaluationName) > 180))
    || ($claimType === 'bulletin' && ($resultId !== '' || $evaluationName !== ''))
    || mb_strlen($reason) > 4000 || ($data['payment_confirmed'] ?? false) !== true) {
    apiRespond(422, ['message' => 'Complétez la matière et les informations de la réclamation, puis confirmez la simulation du paiement.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $memberQuery = $db->prepare(
        "SELECT im.id AS membership_id, im.institution_id, sp.id AS profile_id, sp.program_year_id
         FROM institution_memberships im
         JOIN student_profiles sp ON sp.membership_id = im.id AND sp.institution_id = im.institution_id
         WHERE im.user_id = :user_id AND im.role = 'student' AND im.status = 'active'
           AND (:institution_filter = '' OR im.institution_id = :institution_id)
         LIMIT 1"
    );
    $memberQuery->execute(['user_id' => $_SESSION['user_id'], 'institution_filter' => $institutionId, 'institution_id' => $institutionId]);
    $member = $memberQuery->fetch();
    if (!$member) apiRespond(403, ['message' => 'Votre espace étudiant n’est pas encore actif.']);

    $db->beginTransaction();
    $curriculumQuery = $db->prepare(
        'SELECT pc.id, pc.semester, s.name AS subject_name
         FROM program_curriculum pc
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         WHERE pc.id = :curriculum_id AND pc.program_year_id = :program_year_id AND pc.institution_id = :institution_id
         LIMIT 1 FOR UPDATE'
    );
    $curriculumQuery->execute([
        'curriculum_id' => $curriculumId, 'program_year_id' => $member['program_year_id'],
        'institution_id' => $member['institution_id'],
    ]);
    $curriculum = $curriculumQuery->fetch();
    if (!$curriculum) {
        $db->rollBack();
        apiRespond(422, ['message' => 'Cette matière ne fait pas partie de votre niveau de formation.']);
    }

    $result = null;
    $dueAt = null;
    if ($claimType !== 'bulletin' && $resultId !== '') {
        $resultQuery = $db->prepare(
            "SELECT sr.id, sr.program_curriculum_id, a.assessment_type, a.name AS assessment_name,
                    COALESCE(sr.published_at, a.published_at) AS published_at,
                    COALESCE(cp.claim_deadline_days, 14) AS claim_deadline_days
             FROM student_results sr
             JOIN assessments a ON a.id = sr.assessment_id AND a.institution_id = sr.institution_id
             LEFT JOIN claim_policies cp ON cp.institution_id = sr.institution_id
                  AND cp.academic_year_id = (SELECT py.academic_year_id FROM program_years py WHERE py.id = :program_year_id)
             WHERE sr.id = :result_id AND sr.program_curriculum_id = :curriculum_id
               AND sr.student_profile_id = :profile_id AND sr.institution_id = :institution_id
               AND (sr.published_at IS NOT NULL OR a.published_at IS NOT NULL)
             LIMIT 1 FOR UPDATE"
        );
        $resultQuery->execute([
            'program_year_id' => $member['program_year_id'], 'result_id' => $resultId,
            'curriculum_id' => $curriculumId, 'profile_id' => $member['profile_id'],
            'institution_id' => $member['institution_id'],
        ]);
        $result = $resultQuery->fetch();
        if (!$result) {
            $db->rollBack();
            apiRespond(404, ['message' => 'Cette évaluation publiée n’a pas été trouvée dans votre dossier.']);
        }
        $assessmentType = mb_strtolower((string)$result['assessment_type']);
        $typeTerms = $claimType === 'exam'
            ? ['exam', 'examen', 'contrôle', 'controle', 'composition', 'partiel', 'test']
            : ['devoir', 'assignment', 'homework', 'travail', 'projet', 'exercice'];
        $matchesType = false;
        foreach ($typeTerms as $term) {
            if (str_contains($assessmentType, $term)) { $matchesType = true; break; }
        }
        if (!$matchesType) {
            $db->rollBack();
            apiRespond(422, ['message' => 'Le type de réclamation ne correspond pas à cette évaluation.']);
        }
        $due = (new DateTimeImmutable($result['published_at']))->modify('+' . (int)$result['claim_deadline_days'] . ' days');
        if (new DateTimeImmutable('now') > $due) {
            $db->rollBack();
            apiRespond(422, ['message' => 'Le délai de réclamation pour cette évaluation est expiré.']);
        }
        $dueAt = $due->format('Y-m-d H:i:s');
    }

    $typeLabels = ['exam' => 'Examen', 'assignment' => 'Devoir', 'bulletin' => 'Bulletin'];
    $title = $claimType === 'bulletin' ? 'Bulletin' : $evaluationName;
    $duplicateQuery = $resultId !== ''
        ? $db->prepare("SELECT id FROM claims WHERE student_result_id = :result_id AND status IN ('submitted','under_review','waiting_for_student','waiting_for_staff') LIMIT 1")
        : $db->prepare("SELECT id FROM claims WHERE student_profile_id = :profile_id AND program_curriculum_id = :curriculum_id AND claim_type = :claim_type AND subject = :subject AND status IN ('submitted','under_review','waiting_for_student','waiting_for_staff') LIMIT 1");
    $duplicateQuery->execute($resultId !== ''
        ? ['result_id' => $resultId]
        : ['profile_id' => $member['profile_id'], 'curriculum_id' => $curriculumId, 'claim_type' => $claimType, 'subject' => mb_substr($title, 0, 180)]);
    if ($duplicateQuery->fetchColumn()) {
        $db->rollBack();
        apiRespond(409, ['message' => 'Une réclamation est déjà en cours pour cet élément.']);
    }

    $claimId = apiUuid();
    $paymentReference = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
    $insert = $db->prepare(
        "INSERT INTO claims
            (id, institution_id, student_profile_id, student_result_id, claim_type, program_curriculum_id,
             status, subject, reason, payment_amount, payment_status, payment_reference, due_at)
         VALUES (:id, :institution_id, :profile_id, :result_id, :claim_type, :curriculum_id,
             'submitted', :subject, :reason, 1500, 'simulated', :payment_reference, :due_at)"
    );
    $insert->execute([
        'id' => $claimId, 'institution_id' => $member['institution_id'], 'profile_id' => $member['profile_id'],
        'result_id' => $resultId !== '' ? $resultId : null, 'claim_type' => $claimType,
        'curriculum_id' => $curriculumId, 'subject' => mb_substr($title, 0, 180), 'reason' => $reason,
        'payment_reference' => $paymentReference, 'due_at' => $dueAt,
    ]);
    $history = $db->prepare(
        "INSERT INTO claim_status_history (id, institution_id, claim_id, changed_by_membership_id, new_status, note)
         VALUES (:id, :institution_id, :claim_id, :membership_id, 'submitted', :note)"
    );
    $history->execute([
        'id' => apiUuid(), 'institution_id' => $member['institution_id'], 'claim_id' => $claimId,
        'membership_id' => $member['membership_id'], 'note' => 'Réclamation déposée après simulation d’un paiement de 1 500 FCFA.',
    ]);

    $recipientsQuery = $db->prepare("SELECT id FROM institution_memberships WHERE institution_id = :institution_id AND role IN ('secretariat', 'institution_admin') AND status = 'active'");
    $recipientsQuery->execute(['institution_id' => $member['institution_id']]);
    $recipients = $recipientsQuery->fetchAll(PDO::FETCH_COLUMN);
    $notifyStaff = $db->prepare(
        'INSERT INTO notifications (id, institution_id, recipient_membership_id, claim_id, title, body)
         VALUES (:id, :institution_id, :recipient_id, :claim_id, :title, :body)'
    );
    foreach ($recipients as $recipientId) {
        $notifyStaff->execute([
            'id' => apiUuid(), 'institution_id' => $member['institution_id'], 'recipient_id' => $recipientId,
            'claim_id' => $claimId, 'title' => 'Nouvelle réclamation à traiter',
            'body' => 'Une réclamation (' . $typeLabels[$claimType] . ') a été déposée pour ' . $curriculum['subject_name'] . '. Consultez-la et transmettez-la au professeur concerné.',
        ]);
    }
    $db->commit();
    apiRespond(201, ['message' => 'Simulation réussie : votre réclamation a été enregistrée pour 1 500 FCFA.', 'claim_id' => $claimId, 'payment_reference' => $paymentReference]);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Reclamnot student claim: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible d’enregistrer la réclamation pour le moment.']);
}
