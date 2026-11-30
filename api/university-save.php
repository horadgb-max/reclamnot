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
    if (!$membership) apiRespond(403, ['message' => 'Vous n’avez pas les droits pour modifier cet espace universitaire.']);
    $institutionId = $membership['institution_id'];

    if ($action === 'academic_year') {
        $label = trim(is_string($data['label'] ?? null) ? $data['label'] : '');
        if (mb_strlen($label) < 4 || mb_strlen($label) > 30) {
            apiRespond(422, ['message' => 'Saisissez le libellé de l’année universitaire, par exemple 2026-2027.']);
        }
        $db->beginTransaction();
        $clearCurrent = $db->prepare('UPDATE academic_years SET is_current = 0 WHERE institution_id = :institution_id');
        $clearCurrent->execute(['institution_id' => $institutionId]);
        $insert = $db->prepare(
            'INSERT INTO academic_years (id, institution_id, label, starts_on, ends_on, is_current)
             VALUES (:id, :institution_id, :label, NULL, NULL, 1)'
        );
        $insert->execute(['id' => apiUuid(), 'institution_id' => $institutionId, 'label' => $label]);
        $createdYear = $db->prepare('SELECT id FROM academic_years WHERE institution_id = :institution_id AND label = :label LIMIT 1');
        $createdYear->execute(['institution_id' => $institutionId, 'label' => $label]);
        $newYearId = (string)$createdYear->fetchColumn();
        $programsQuery = $db->prepare('SELECT id, duration_years FROM programs WHERE institution_id = :institution_id AND is_active = 1');
        $programsQuery->execute(['institution_id' => $institutionId]);
        $createProgramYear = $db->prepare(
            'INSERT INTO program_years (id, institution_id, program_id, academic_year_id, year_level)
             VALUES (:id, :institution_id, :program_id, :academic_year_id, :year_level)'
        );
        foreach ($programsQuery->fetchAll() as $program) {
            for ($level = 1; $level <= (int)$program['duration_years']; $level++) {
                $yearLabel = $level === 1 ? '1re année de licence' : $level . 'e année de licence';
                $createProgramYear->execute([
                    'id' => apiUuid(), 'institution_id' => $institutionId, 'program_id' => $program['id'],
                    'academic_year_id' => $newYearId, 'year_level' => $yearLabel,
                ]);
            }
        }
        $db->commit();
        apiRespond(201, ['message' => 'L’année universitaire a été ajoutée et définie comme année en cours. Les niveaux de licence des filières existantes y ont été créés.']);
    }

    if ($action === 'program_year') {
        $code = strtoupper(trim(is_string($data['code'] ?? null) ? $data['code'] : ''));
        $name = trim(is_string($data['name'] ?? null) ? $data['name'] : '');
        $durationYears = filter_var($data['duration_years'] ?? null, FILTER_VALIDATE_INT);
        $academicYearId = trim(is_string($data['academic_year_id'] ?? null) ? $data['academic_year_id'] : '');
        if (!preg_match('/^[A-Z0-9_-]{2,40}$/', $code) || mb_strlen($name) < 2 || mb_strlen($name) > 180 || !in_array($durationYears, [3, 5, 7], true) || $academicYearId === '') {
            apiRespond(422, ['message' => 'Complétez le code, le nom, le nombre d’années de licence et l’année universitaire.']);
        }
        $yearCheck = $db->prepare('SELECT id FROM academic_years WHERE id = :id AND institution_id = :institution_id LIMIT 1');
        $yearCheck->execute(['id' => $academicYearId, 'institution_id' => $institutionId]);
        if (!$yearCheck->fetch()) apiRespond(422, ['message' => 'Cette année universitaire n’appartient pas à votre établissement.']);

        $db->beginTransaction();
        $programCheck = $db->prepare('SELECT id, name, duration_years FROM programs WHERE institution_id = :institution_id AND code = :code LIMIT 1');
        $programCheck->execute(['institution_id' => $institutionId, 'code' => $code]);
        $program = $programCheck->fetch();
        if ($program && $program['name'] !== $name) {
            $db->rollBack();
            apiRespond(409, ['message' => 'Ce code est déjà utilisé pour une autre filière.']);
        }
        if ($program && (int)$program['duration_years'] !== $durationYears) {
            $db->rollBack();
            apiRespond(409, ['message' => 'Cette filière a déjà une durée de licence différente.']);
        }
        if (!$program) {
            $program = ['id' => apiUuid()];
            $insertProgram = $db->prepare('INSERT INTO programs (id, institution_id, code, name, duration_years, is_active) VALUES (:id, :institution_id, :code, :name, :duration_years, 1)');
            $insertProgram->execute([
                'id' => $program['id'], 'institution_id' => $institutionId, 'code' => $code,
                'name' => $name, 'duration_years' => $durationYears,
            ]);
        }
        $insertProgramYear = $db->prepare(
            'INSERT INTO program_years (id, institution_id, program_id, academic_year_id, year_level)
             VALUES (:id, :institution_id, :program_id, :academic_year_id, :year_level)'
        );
        for ($level = 1; $level <= $durationYears; $level++) {
            $yearLabel = $level === 1 ? '1re année de licence' : $level . 'e année de licence';
            $insertProgramYear->execute([
                'id' => apiUuid(), 'institution_id' => $institutionId, 'program_id' => $program['id'],
                'academic_year_id' => $academicYearId, 'year_level' => $yearLabel,
            ]);
        }
        $db->commit();
        apiRespond(201, ['message' => 'La filière et ses ' . $durationYears . ' années de licence ont été ajoutées.']);
    }

    if ($action === 'subject') {
        $programYearId = trim(is_string($data['program_year_id'] ?? null) ? $data['program_year_id'] : '');
        $code = strtoupper(trim(is_string($data['code'] ?? null) ? $data['code'] : ''));
        $name = trim(is_string($data['name'] ?? null) ? $data['name'] : '');
        $semester = filter_var($data['semester'] ?? null, FILTER_VALIDATE_INT);
        if ($programYearId === '' || !preg_match('/^[A-Z0-9_-]{2,40}$/', $code) || mb_strlen($name) < 2 || mb_strlen($name) > 180 || $semester === false || $semester < 1 || $semester > 4) {
            apiRespond(422, ['message' => 'Renseignez la filière, le code, le nom et un semestre entre 1 et 4.']);
        }
        $programYearCheck = $db->prepare('SELECT id FROM program_years WHERE id = :id AND institution_id = :institution_id LIMIT 1');
        $programYearCheck->execute(['id' => $programYearId, 'institution_id' => $institutionId]);
        if (!$programYearCheck->fetch()) apiRespond(422, ['message' => 'Ce niveau ne fait pas partie de votre établissement.']);

        $db->beginTransaction();
        $subjectCheck = $db->prepare('SELECT id, name FROM subjects WHERE institution_id = :institution_id AND code = :code LIMIT 1');
        $subjectCheck->execute(['institution_id' => $institutionId, 'code' => $code]);
        $subject = $subjectCheck->fetch();
        if ($subject && $subject['name'] !== $name) {
            $db->rollBack();
            apiRespond(409, ['message' => 'Ce code matière est déjà associé à un autre nom.']);
        }
        if (!$subject) {
            $subject = ['id' => apiUuid()];
            $insertSubject = $db->prepare('INSERT INTO subjects (id, institution_id, code, name, is_active) VALUES (:id, :institution_id, :code, :name, 1)');
            $insertSubject->execute(['id' => $subject['id'], 'institution_id' => $institutionId, 'code' => $code, 'name' => $name]);
        }
        $insertCurriculum = $db->prepare(
            'INSERT INTO program_curriculum (id, institution_id, program_year_id, subject_id, semester)
             VALUES (:id, :institution_id, :program_year_id, :subject_id, :semester)'
        );
        $insertCurriculum->execute([
            'id' => apiUuid(), 'institution_id' => $institutionId, 'program_year_id' => $programYearId,
            'subject_id' => $subject['id'], 'semester' => $semester,
        ]);
        $db->commit();
        apiRespond(201, ['message' => 'La matière a été ajoutée à cette filière et à ce niveau.']);
    }

    apiRespond(422, ['message' => 'Choisissez une action valide.']);
} catch (PDOException $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if (($error->errorInfo[1] ?? null) === 1062) {
        apiRespond(409, ['message' => 'Cette année, ce niveau ou cette matière existe déjà.']);
    }
    error_log('Reclamnot university save: ' . $error->getMessage());
    apiRespond(500, ['message' => 'L’enregistrement a échoué. Réessayez plus tard.']);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Reclamnot university save: ' . $error->getMessage());
    apiRespond(500, ['message' => 'L’enregistrement a échoué. Réessayez plus tard.']);
}
