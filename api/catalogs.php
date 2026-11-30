<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $institutions = $db->query(
        'SELECT id, name, kind FROM institutions WHERE is_active = 1 ORDER BY name'
    )->fetchAll();

    $programYears = [];
    $institutionId = trim((string)($_GET['institution_id'] ?? ''));
    if ($institutionId !== '') {
        $query = $db->prepare(
            'SELECT py.id, py.institution_id, py.year_level, p.name AS program_name, ay.label AS academic_year
             FROM program_years py
             INNER JOIN programs p ON p.id = py.program_id AND p.institution_id = py.institution_id
             INNER JOIN academic_years ay ON ay.id = py.academic_year_id AND ay.institution_id = py.institution_id
             WHERE py.institution_id = :institution_id AND p.is_active = 1
             ORDER BY p.name, py.year_level, ay.label DESC'
        );
        $query->execute(['institution_id' => $institutionId]);
        $programYears = $query->fetchAll();
    }

    apiRespond(200, ['institutions' => $institutions, 'program_years' => $programYears]);
} catch (Throwable $error) {
    error_log('Reclamnot catalogs: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Les établissements sont momentanément indisponibles.']);
}
