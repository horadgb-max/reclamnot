<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
apiRequirePost();
$data = apiJsonInput();
$isVercel = getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false;
if ($isVercel) {
    $setupKey = getenv('RECLAMNOT_PLATFORM_SETUP_KEY') ?: '';
    $providedKey = is_string($data['setup_key'] ?? null) ? $data['setup_key'] : '';
    if ($setupKey === '' || $providedKey === '' || !hash_equals($setupKey, $providedKey)) {
        apiRespond(403, ['message' => 'Saisissez la clé temporaire de création fournie dans les paramètres Vercel.']);
    }
} elseif (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    apiRespond(403, ['message' => 'La création initiale doit être faite depuis l’ordinateur qui héberge Reclamnot.']);
}

$name = trim(is_string($data['full_name'] ?? null) ? $data['full_name'] : '');
$email = apiEmail($data['email'] ?? '');
$password = is_string($data['password'] ?? null) ? $data['password'] : '';
if (mb_strlen($name) < 2 || mb_strlen($name) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    apiRespond(422, ['message' => 'Saisissez votre nom, une adresse e-mail valide et un mot de passe d’au moins 12 caractères.']);
}

try {
    require_once __DIR__ . '/db.php';
    $db = reclamnotDatabase();
    $lock = $db->query("SELECT GET_LOCK('reclamnot_platform_admin_setup', 10)")->fetchColumn();
    if ((int)$lock !== 1) apiRespond(503, ['message' => 'La création est déjà en cours. Réessayez dans un instant.']);
    $count = (int)$db->query('SELECT COUNT(*) FROM platform_admins')->fetchColumn();
    if ($count > 0) apiRespond(409, ['message' => 'Le compte administrateur général a déjà été créé. Cette création initiale est fermée.']);
    $db->beginTransaction();
    $userId = apiUuid();
    $createUser = $db->prepare("INSERT INTO users (id, email, full_name, password_hash, status) VALUES (:id, :email, :name, :password_hash, 'active')");
    $createUser->execute(['id' => $userId, 'email' => $email, 'name' => $name, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    $createAdmin = $db->prepare('INSERT INTO platform_admins (user_id) VALUES (:user_id)');
    $createAdmin->execute(['user_id' => $userId]);
    $db->commit();
    $db->query("SELECT RELEASE_LOCK('reclamnot_platform_admin_setup')");
    apiRespond(201, ['created' => true, 'message' => 'Votre compte d’administrateur général est créé. Vous pouvez maintenant vous connecter.']);
} catch (PDOException $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if (isset($db)) $db->query("SELECT RELEASE_LOCK('reclamnot_platform_admin_setup')");
    if ($error->getCode() === '23000') apiRespond(409, ['message' => 'Cette adresse e-mail possède déjà un compte Reclamnot. Choisissez une autre adresse.']);
    error_log('Reclamnot platform admin setup: ' . $error->getMessage());
    apiRespond(503, ['message' => 'La création du compte a échoué. Vérifiez que la base de données est disponible.']);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if (isset($db)) $db->query("SELECT RELEASE_LOCK('reclamnot_platform_admin_setup')");
    error_log('Reclamnot platform admin setup: ' . $error->getMessage());
    apiRespond(503, ['message' => 'La création du compte a échoué. Réessayez plus tard.']);
}
