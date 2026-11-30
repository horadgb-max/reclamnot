<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiStartSession();
if (empty($_SESSION['user_id'])) {
    apiRespond(401, ['message' => 'Votre session a expiré. Reconnectez-vous.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $userQuery = $db->prepare('SELECT full_name FROM users WHERE id = :user_id AND status = \'active\' LIMIT 1');
    $userQuery->execute(['user_id' => $_SESSION['user_id']]);
    $user = $userQuery->fetch();
    if (!$user) {
        apiRespond(401, ['message' => 'Ce compte n’est plus actif. Contactez l’administrateur de votre université.']);
    }

    $membershipsQuery = $db->prepare(
        'SELECT im.institution_id, i.name AS institution_name, i.slug AS institution_slug, im.role
         FROM institution_memberships im
         INNER JOIN institutions i ON i.id = im.institution_id
         WHERE im.user_id = :user_id AND im.status = \'active\' AND i.is_active = 1
         ORDER BY i.name'
    );
    $membershipsQuery->execute(['user_id' => $_SESSION['user_id']]);
    $memberships = $membershipsQuery->fetchAll();
    $isPlatformAdminQuery = $db->prepare('SELECT 1 FROM platform_admins WHERE user_id = :user_id LIMIT 1');
    $isPlatformAdminQuery->execute(['user_id' => $_SESSION['user_id']]);
    $isPlatformAdmin = (bool)$isPlatformAdminQuery->fetchColumn();

    if (!$isPlatformAdmin && !$memberships) {
        apiRespond(403, ['message' => 'Votre compte est actif, mais aucun rôle universitaire actif ne lui est associé. Demandez à l’administrateur de vérifier vos accès.']);
    }

    apiRespond(200, [
        'authenticated' => true,
        'user' => ['name' => $user['full_name']],
        'is_platform_admin' => $isPlatformAdmin,
        'memberships' => $memberships,
    ]);
} catch (Throwable $error) {
    error_log('Reclamnot session spaces: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Impossible de charger les espaces de ce compte pour le moment.']);
}
