<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();

$data = apiJsonInput();
$email = apiEmail($data['email'] ?? '');
$password = is_string($data['password'] ?? null) ? $data['password'] : '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    apiRespond(422, ['message' => 'Saisissez votre adresse e-mail et votre mot de passe.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $query = $db->prepare('SELECT id, full_name, password_hash, status FROM users WHERE email = :email LIMIT 1');
    $query->execute(['email' => $email]);
    $user = $query->fetch();

    if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
        apiRespond(401, ['message' => 'Connexion impossible. Vérifiez vos identifiants ou demandez l’activation de votre compte.']);
    }

    $membershipsQuery = $db->prepare(
        'SELECT im.institution_id, i.name AS institution_name, i.slug AS institution_slug, im.role
         FROM institution_memberships im
         INNER JOIN institutions i ON i.id = im.institution_id
         WHERE im.user_id = :user_id AND im.status = \'active\' AND i.is_active = 1
         ORDER BY i.name'
    );
    $membershipsQuery->execute(['user_id' => $user['id']]);
    $memberships = $membershipsQuery->fetchAll();
    $isPlatformAdminQuery = $db->prepare('SELECT 1 FROM platform_admins WHERE user_id = :user_id LIMIT 1');
    $isPlatformAdminQuery->execute(['user_id' => $user['id']]);
    $isPlatformAdmin = (bool)$isPlatformAdminQuery->fetchColumn();

    if (!$isPlatformAdmin && count($memberships) === 0) {
        apiRespond(401, ['message' => 'Connexion impossible. Vérifiez vos identifiants ou demandez l’activation de votre compte.']);
    }

    apiStartSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['is_platform_admin'] = $isPlatformAdmin;

    apiRespond(200, [
        'authenticated' => true,
        'user' => ['name' => $user['full_name']],
        'is_platform_admin' => $isPlatformAdmin,
        'memberships' => $memberships,
        'message' => 'Connexion réussie.',
    ]);
} catch (Throwable $error) {
    error_log('Reclamnot login: ' . $error->getMessage());
    apiRespond(503, ['message' => 'Le service de connexion est momentanément indisponible.']);
}
