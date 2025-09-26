<?php
// config.php - Configuration centralisée PAIILS
// ⚠️ IMPORTANT: Protégez ce fichier avec .htaccess

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'paiils_formations');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration de l'application
define('APP_NAME', 'PAIILS');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', false); // Changer en true pour le développement

// Configuration email
define('MAIL_FROM', 'noreply@paiils.org');
define('MAIL_FROM_NAME', 'PAIILS Formation');
define('MAIL_ADMIN', 'admin@paiils.org');

// Configuration de sécurité
define('SESSION_TIMEOUT', 3600); // 1 heure en secondes
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 1800); // 30 minutes

// Paramètres de formation
define('FORMATION_START_DATE', '2025-10-20');
define('REGISTRATION_DEADLINE', '2025-10-18');
define('DISCOUNT_PERCENTAGE', 25);
define('CONTACT_PHONE', '+229 90 97 47 67');

// Chemins et URLs
define('BASE_URL', (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']));
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('LOG_DIR', __DIR__ . '/logs/');

// Configuration des logs
define('LOG_LEVEL', APP_DEBUG ? 'DEBUG' : 'ERROR');
define('LOG_FILE', LOG_DIR . 'paiils_' . date('Y-m-d') . '.log');

// Classe de connexion à la base de données
class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            Logger::error('Erreur de connexion BDD: ' . $e->getMessage());
            throw new Exception('Erreur de connexion à la base de données');
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
}

// Classe de logging
class Logger {
    public static function log($level, $message) {
        if (!is_dir(LOG_DIR)) {
            mkdir(LOG_DIR, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $userId = $_SESSION['admin_id'] ?? 'Anonymous';
        
        $logEntry = "[{$timestamp}] [{$level}] [IP: {$ip}] [User: {$userId}] {$message}\n";
        file_put_contents(LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    public static function error($message) {
        self::log('ERROR', $message);
    }
    
    public static function info($message) {
        self::log('INFO', $message);
    }
    
    public static function debug($message) {
        if (APP_DEBUG) {
            self::log('DEBUG', $message);
        }
    }
}

// Classe utilitaire
class Utils {
    public static function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public static function validatePhone($phone) {
        return preg_match('/^[\+]?[0-9\s\-\(\)]{8,15}$/', $phone);
    }
    
    public static function generateReference($id) {
        return 'PAI-' . str_pad($id, 6, '0', STR_PAD_LEFT);
    }
    
    public static function formatDate($date, $format = 'd/m/Y H:i') {
        return date($format, strtotime($date));
    }
    
    public static function getTimeRemaining() {
        $deadline = strtotime(REGISTRATION_DEADLINE . ' 23:59:59');
        $now = time();
        $timeLeft = $deadline - $now;
        
        if ($timeLeft <= 0) {
            return ['expired' => true];
        }
        
        $days = floor($timeLeft / (60 * 60 * 24));
        $hours = floor(($timeLeft % (60 * 60 * 24)) / (60 * 60));
        
        return [
            'expired' => false,
            'days' => $days,
            'hours' => $hours,
            'total_hours' => floor($timeLeft / (60 * 60))
        ];
    }
}

// Classe de sécurité
class Security {
    public static function checkAuth() {
        if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
            header('Location: admin.php');
            exit;
        }
        
        // Vérifier le timeout de session
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
            session_destroy();
            header('Location: admin.php?timeout=1');
            exit;
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function generateToken() {
        return bin2hex(random_bytes(32));
    }
    
    public static function rateLimitCheck($ip, $action = 'login') {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            SELECT COUNT(*) as attempts 
            FROM activity_logs 
            WHERE ip_address = ? 
            AND action = ? 
            AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([$ip, $action, LOGIN_LOCKOUT_TIME]);
        $attempts = $stmt->fetchColumn();
        
        return $attempts < MAX_LOGIN_ATTEMPTS;
    }
}

// Classe de notification
class Notification {
    public static function sendEmail($to, $subject, $message, $isHTML = true) {
        $headers = [
            'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
            'Reply-To: ' . MAIL_FROM,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        if ($isHTML) {
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-type: text/html; charset=UTF-8';
        }
        
        try {
            $result = mail($to, $subject, $message, implode("\r\n", $headers));
            Logger::info("Email envoyé à {$to}: {$subject}");
            return $result;
        } catch (Exception $e) {
            Logger::error("Erreur envoi email à {$to}: " . $e->getMessage());
            return false;
        }
    }
    
    public static function sendAdminAlert($title, $message) {
        $subject = APP_NAME . " - Alerte: " . $title;
        $body = "
        <h2>{$title}</h2>
        <p>{$message}</p>
        <hr>
        <p><small>Alerte générée le " . date('d/m/Y à H:i:s') . "</small></p>
        ";
        
        return self::sendEmail(MAIL_ADMIN, $subject, $body);
    }
}

// Initialisation de la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration des erreurs selon l'environnement
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_DIR . 'php_errors.log');
}

// Fonction d'autoload simple pour les classes personnalisées
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Constantes pour les statuts
define('STATUS_PENDING', 'En attente');
define('STATUS_CONFIRMED', 'Confirmé');
define('STATUS_REFUSED', 'Refusé');
define('STATUS_POSTPONED', 'Reporté');

// Constantes pour les rôles
define('ROLE_ADMIN', 'admin');
define('ROLE_MODERATOR', 'moderator');

// Constantes pour les professions
define('PROFESSION_STUDENT', 'Étudiant');
define('PROFESSION_PROFESSIONAL', 'Professionnel');
define('PROFESSION_ENTREPRENEUR', 'Entrepreneur');
define('PROFESSION_JOBSEEKER', 'Chercheur d\'emploi');
define('PROFESSION_OTHER', 'Autre');

// Constantes pour les niveaux
define('LEVEL_BEGINNER', 'Débutant');
define('LEVEL_ELEMENTARY', 'Élémentaire');
define('LEVEL_INTERMEDIATE', 'Intermédiaire');
define('LEVEL_ADVANCED', 'Avancé');

// Constantes pour les modes de formation
define('MODE_CLASSROOM', 'Présentiel');
define('MODE_ONLINE', 'En ligne');
define('MODE_HYBRID', 'Hybride');

// Messages de succès et d'erreur
define('MSG_SUCCESS_REGISTRATION', 'Inscription enregistrée avec succès !');
define('MSG_ERROR_DUPLICATE_EMAIL', 'Cette adresse email est déjà enregistrée.');
define('MSG_ERROR_INVALID_DATA', 'Données invalides. Veuillez vérifier vos informations.');
define('MSG_ERROR_SYSTEM', 'Erreur système. Veuillez contacter l\'administrateur.');

// Configuration timezone
date_default_timezone_set('Africa/Porto-Novo'); // Timezone du Bénin

Logger::info('Configuration PAIILS chargée - Version ' . APP_VERSION);
?>