<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();
apiStartSession();
if (empty($_SESSION['user_id'])) apiRespond(401, ['message' => 'Votre session a expiré. Reconnectez-vous.']);

$data = apiJsonInput();
$institutionId = trim(is_string($data['institution_id'] ?? null) ? $data['institution_id'] : '');
$active = filter_var($data['is_active'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if ($institutionId === '' || $active === null) apiRespond(422, ['message' => 'Sélectionnez un établissement et un état valide.']);

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $access = $db->prepare('SELECT 1 FROM platform_admins WHERE user_id = :user_id LIMIT 1');
    $access->execute(['user_id' => $_SESSION['user_id']]);
    if (!$access->fetchColumn()) apiRespond(403, ['message' => 'Vous ne pouvez pas modifier les accès des établissements.']);
    $update = $db->prepare('UPDATE institutions SET is_active = :is_active WHERE id = :id');
    $update->execute(['is_active' => $active ? 1 : 0, 'id' => $institutionId]);
    if ($update->rowCount() === 0) {
        $exists = $db->prepare('SELECT 1 FROM institutions WHERE id = :id LIMIT 1');
        $exists->execute(['id' => $institutionId]);
        if (!$exists->fetchColumn()) apiRespond(404, ['message' => 'Cet établissement est introuvable.']);
    }
    apiRespond(200, ['message' => $active ? 'L’établissement est maintenant actif.' : 'L’accès à l’établissement est suspendu.']);
} catch (Throwable $error) {
    error_log('Reclamnot platform admin action: ' . $error->getMessage());
    apiRespond(503, ['message' => 'La modification n’a pas abouti. Réessayez plus tard.']);
}
