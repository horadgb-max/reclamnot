<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Connectez-vous pour accéder à votre espace universitaire.']);

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $membershipsQuery = $db->prepare(
        "SELECT im.id AS membership_id, im.institution_id, i.name AS institution_name, i.kind
         FROM institution_memberships im
         JOIN institutions i ON i.id = im.institution_id AND i.is_active = 1
         WHERE im.user_id = :user_id AND im.role = 'institution_admin' AND im.status = 'active'
         ORDER BY i.name"
    );
    $membershipsQuery->execute(['user_id' => $_SESSION['user_id']]);
    $memberships = $membershipsQuery->fetchAll();
    if (!$memberships) {
        if (!empty($_SESSION['is_platform_admin'])) {
            apiRespond(403, ['message' => 'Ce compte est administrateur général de Reclamnot, pas administrateur d’une université. Connectez-vous avec le compte qui a créé l’espace universitaire ou faites activer son accès.']);
        }
        apiRespond(403, ['message' => 'Ce compte n’a aucun accès administrateur actif à une université. Vérifiez que vous utilisez le bon compte ou demandez à l’administrateur de rétablir votre accès.']);
    }

    $requestedInstitution = trim((string)($_GET['institution_id'] ?? ''));
    $selected = null;
    foreach ($memberships as $membership) {
        if ($requestedInstitution === '' || $membership['institution_id'] === $requestedInstitution) {
            $selected = $membership;
            break;
        }
    }
    if (!$selected) apiRespond(403, ['message' => 'Cet espace ne fait pas partie de votre compte.']);

    $yearsQuery = $db->prepare(
        'SELECT id, label, is_current
         FROM academic_years WHERE institution_id = :institution_id ORDER BY created_at DESC'
    );
    $yearsQuery->execute(['institution_id' => $selected['institution_id']]);

    $programYearsQuery = $db->prepare(
        'SELECT py.id, py.program_id, py.academic_year_id, py.year_level,
                p.code AS program_code, p.name AS program_name, p.duration_years,
                ay.label AS academic_year, COUNT(DISTINCT sp.id) AS student_count,
                COUNT(DISTINCT pc.id) AS subject_count
         FROM program_years py
         JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id
         JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
         LEFT JOIN student_profiles sp ON sp.program_year_id = py.id AND sp.institution_id = py.institution_id
         LEFT JOIN program_curriculum pc ON pc.program_year_id = py.id AND pc.institution_id = py.institution_id
         WHERE py.institution_id = :institution_id
         GROUP BY py.id, py.program_id, py.academic_year_id, py.year_level,
                  p.code, p.name, p.duration_years, ay.label
         ORDER BY p.name, ay.label DESC, py.year_level'
    );
    $programYearsQuery->execute(['institution_id' => $selected['institution_id']]);
    $programYears = $programYearsQuery->fetchAll();

    $subjectsQuery = $db->prepare(
        'SELECT pc.program_year_id, pc.semester, s.code, s.name
         FROM program_curriculum pc
         JOIN subjects s ON s.id = pc.subject_id AND s.institution_id = pc.institution_id
         WHERE pc.institution_id = :institution_id
         ORDER BY pc.program_year_id, pc.semester, s.name'
    );
    $subjectsQuery->execute(['institution_id' => $selected['institution_id']]);
    $subjectsByYear = [];
    foreach ($subjectsQuery->fetchAll() as $subject) {
        $subjectsByYear[$subject['program_year_id']][] = [
            'semester' => (int)$subject['semester'], 'code' => $subject['code'], 'name' => $subject['name'],
        ];
    }
    foreach ($programYears as &$programYear) {
        $programYear['subjects'] = $subjectsByYear[$programYear['id']] ?? [];
        $programYear['student_count'] = (int)$programYear['student_count'];
        $programYear['subject_count'] = (int)$programYear['subject_count'];
        $programYear['duration_years'] = (int)$programYear['duration_years'];
    }
    unset($programYear);

    $userQuery = $db->prepare('SELECT full_name FROM users WHERE id = :id LIMIT 1');
    $userQuery->execute(['id' => $_SESSION['user_id']]);

    apiRespond(200, [
        'administrator' => ['name' => (string)$userQuery->fetchColumn()],
        'institution' => [
            'id' => $selected['institution_id'], 'name' => $selected['institution_name'], 'kind' => $selected['kind'],
        ],
        'memberships' => array_map(static fn(array $item): array => [
            'institution_id' => $item['institution_id'], 'institution_name' => $item['institution_name'],
        ], $memberships),
        'academic_years' => $yearsQuery->fetchAll(),
        'program_years' => $programYears,
    ]);
} catch (Throwable $error) {
    error_log('Reclamnot university data: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger cet espace universitaire pour le moment.']);
}
