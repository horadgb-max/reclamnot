<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function apiRespond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function apiRequirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        apiRespond(405, ['message' => 'Cette action utilise une requête POST.']);
    }
}

function apiJsonInput(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function apiUuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
}

function apiEmail(mixed $value): string
{
    return strtolower(trim(is_string($value) ? $value : ''));
}

function apiStartSession(): void
{
    ini_set('session.use_strict_mode', '1');
    session_name('RECLAMNOTSESSID');
    $sessionDriver = strtolower((string)(getenv('RECLAMNOT_SESSION_DRIVER') ?: 'file'));
    if ($sessionDriver === 'mysql') {
        try {
            require_once __DIR__ . '/db.php';
            $sessionHandler = new ReclamnotDatabaseSessionHandler(reclamnotDatabase());
            if (!session_set_save_handler($sessionHandler, true)) {
                throw new RuntimeException('Unable to register the database session handler.');
            }
        } catch (Throwable $error) {
            error_log('Reclamnot session store: ' . $error->getMessage());
            apiRespond(503, ['message' => 'Le service de connexion ne peut pas ouvrir de session pour le moment.']);
        }
    } elseif ($sessionDriver === 'file') {
        $projectRoot = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
        $sessionDirectory = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR
            . 'reclamnot-' . substr(hash('sha256', $projectRoot), 0, 12);
        if (!is_dir($sessionDirectory) && !@mkdir($sessionDirectory, 0700, true) && !is_dir($sessionDirectory)) {
            apiRespond(503, ['message' => 'Le service de connexion ne peut pas ouvrir de session sur ce serveur.']);
        }
        if (!is_writable($sessionDirectory)) {
            apiRespond(503, ['message' => 'Le service de connexion ne peut pas ouvrir de session sur ce serveur.']);
        }
        session_save_path($sessionDirectory);
    } else {
        apiRespond(503, ['message' => 'Le mode de stockage des sessions est invalide.']);
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

final class ReclamnotDatabaseSessionHandler implements SessionUpdateTimestampHandlerInterface
{
    public function __construct(private PDO $db)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $query = $this->db->prepare('SELECT session_data FROM user_sessions WHERE session_id = :id AND expires_at > :now LIMIT 1');
        $query->execute(['id' => $id, 'now' => time()]);
        $data = $query->fetchColumn();
        return $data === false ? '' : (string)$data;
    }

    public function write(string $id, string $data): bool
    {
        $expiresAt = time() + (int)ini_get('session.gc_maxlifetime');
        $query = $this->db->prepare(
            'INSERT INTO user_sessions (session_id, session_data, expires_at)
             VALUES (:id, :data, :expires_at)
             ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), expires_at = VALUES(expires_at)'
        );
        return $query->execute(['id' => $id, 'data' => $data, 'expires_at' => $expiresAt]);
    }

    public function destroy(string $id): bool
    {
        $query = $this->db->prepare('DELETE FROM user_sessions WHERE session_id = :id');
        return $query->execute(['id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $query = $this->db->prepare('DELETE FROM user_sessions WHERE expires_at <= :now');
        if (!$query->execute(['now' => time()])) {
            return false;
        }
        return $query->rowCount();
    }

    public function validateId(string $id): bool
    {
        $query = $this->db->prepare('SELECT 1 FROM user_sessions WHERE session_id = :id AND expires_at > :now LIMIT 1');
        $query->execute(['id' => $id, 'now' => time()]);
        return (bool)$query->fetchColumn();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $query = $this->db->prepare('UPDATE user_sessions SET expires_at = :expires_at WHERE session_id = :id');
        return $query->execute([
            'expires_at' => time() + (int)ini_get('session.gc_maxlifetime'),
            'id' => $id,
        ]);
    }
}
