<?php
// register.php - Traitement des inscriptions PAIILS

// Configuration de la base de données
$host = 'localhost';
$dbname = 'paiils_formations';
$username = 'root';
$password = '';

// Headers pour JSON et CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Fonction pour nettoyer les données
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Fonction pour valider l'email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Fonction pour valider le téléphone
function validatePhone($phone) {
    // Accepte les numéros avec ou sans indicatifs
    return preg_match('/^[\+]?[0-9\s\-\(\)]{8,15}$/', $phone);
}

try {
    // Connexion à la base de données
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Vérifier si c'est une requête POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }
    
    // Récupération et validation des données
    $fullname = sanitizeInput($_POST['fullname'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $age = intval($_POST['age'] ?? 0);
    $profession = sanitizeInput($_POST['profession'] ?? '');
    $level = sanitizeInput($_POST['level'] ?? '');
    $mode = sanitizeInput($_POST['mode'] ?? '');
    $goals = sanitizeInput($_POST['goals'] ?? '');
    $budget = sanitizeInput($_POST['budget'] ?? '');
    
    // Validations
    if (empty($fullname) || strlen($fullname) < 2) {
        throw new Exception('Le nom complet est obligatoire (minimum 2 caractères)');
    }
    
    if (empty($email) || !validateEmail($email)) {
        throw new Exception('Adresse email invalide');
    }
    
    if (empty($phone) || !validatePhone($phone)) {
        throw new Exception('Numéro de téléphone invalide');
    }
    
    if (empty($profession)) {
        throw new Exception('La profession est obligatoire');
    }
    
    if (empty($level)) {
        throw new Exception('Le niveau d\'anglais est obligatoire');
    }
    
    if (empty($mode)) {
        throw new Exception('Le mode de formation est obligatoire');
    }
    
    if (empty($goals) || strlen($goals) < 10) {
        throw new Exception('Veuillez préciser vos objectifs (minimum 10 caractères)');
    }
    
    // Vérifier si l'email existe déjà
    $checkStmt = $pdo->prepare("SELECT id FROM registrations WHERE email = ?");
    $checkStmt->execute([$email]);
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception('Cette adresse email est déjà enregistrée. Contactez-nous si vous souhaitez modifier votre inscription.');
    }
    
    // Insertion en base de données
    $stmt = $pdo->prepare("
        INSERT INTO registrations (
            fullname, email, phone, age, profession, level, 
            mode, goals, budget, registration_date, ip_address, user_agent
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)
    ");
    
    $result = $stmt->execute([
        $fullname, $email, $phone, $age, $profession, 
        $level, $mode, $goals, $budget,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);
    
    if ($result) {
        $registrationId = $pdo->lastInsertId();
        
        // Envoi d'email de confirmation (optionnel)
        $subject = "Inscription PAIILS - Confirmation de votre demande";
        $message = "
        Bonjour $fullname,
        
        Merci pour votre inscription à la formation anglais PAIILS !
        
        Voici un récapitulatif de votre inscription :
        - Nom : $fullname
        - Email : $email
        - Téléphone : $phone
        - Mode : $mode
        - Niveau : $level
        
        Nous vous contacterons dans les 24h pour finaliser votre inscription.
        
        À très bientôt !
        L'équipe PAIILS
        
        ---
        Numéro de référence : PAI-" . str_pad($registrationId, 6, '0', STR_PAD_LEFT) . "
        ";
        
        // Décommentez cette ligne si vous voulez activer l'envoi d'emails
        // mail($email, $subject, $message, "From: no-reply@paiils.org");
        
        // Log de l'inscription réussie
        error_log("Nouvelle inscription PAIILS: $fullname ($email) - ID: $registrationId");
        
        // Réponse de succès
        echo json_encode([
            'success' => true,
            'message' => 'Inscription enregistrée avec succès !',
            'registration_id' => $registrationId,
            'reference' => 'PAI-' . str_pad($registrationId, 6, '0', STR_PAD_LEFT)
        ]);
        
    } else {
        throw new Exception('Erreur lors de l\'enregistrement');
    }
    
} catch (PDOException $e) {
    error_log("Erreur BDD PAIILS: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur technique. Veuillez réessayer ou nous contacter au +229 90 97 47 67'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>