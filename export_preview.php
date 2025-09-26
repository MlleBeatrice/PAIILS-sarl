<?php
// export_preview.php - Prévisualisation des données d'export
session_start();

// Vérification de l'authentification
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

// Configuration de la base de données
$host = 'localhost';
$dbname = 'paiils_formations';
$username = 'root';
$password = '';

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Construction des filtres
    $whereClause = "WHERE 1=1";
    $params = [];
    
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $whereClause .= " AND status = ?";
        $params[] = $_GET['status'];
    }
    
    if (isset($_GET['date_from']) && $_GET['date_from'] !== '') {
        $whereClause .= " AND DATE(registration_date) >= ?";
        $params[] = $_GET['date_from'];
    }
    
    if (isset($_GET['date_to']) && $_GET['date_to'] !== '') {
        $whereClause .= " AND DATE(registration_date) <= ?";
        $params[] = $_GET['date_to'];
    }
    
    if (isset($_GET['profession']) && $_GET['profession'] !== '') {
        $whereClause .= " AND profession = ?";
        $params[] = $_GET['profession'];
    }
    
    if (isset($_GET['level']) && $_GET['level'] !== '') {
        $whereClause .= " AND level = ?";
        $params[] = $_GET['level'];
    }
    
    if (isset($_GET['mode']) && $_GET['mode'] !== '') {
        $whereClause .= " AND mode = ?";
        $params[] = $_GET['mode'];
    }
    
    // Requêtes de statistiques
    $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations $whereClause");
    $totalStmt->execute($params);
    $total = $totalStmt->fetchColumn();
    
    $confirmedStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations $whereClause AND status = 'Confirmé'");
    $confirmedParams = $params;
    $confirmedParams[] = 'Confirmé';
    $confirmedStmt->execute($confirmedParams);
    $confirmed = $confirmedStmt->fetchColumn();
    
    $pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations $whereClause AND status = 'En attente'");
    $pendingParams = $params;
    $pendingParams[] = 'En attente';
    $pendingStmt->execute($pendingParams);
    $pending = $pendingStmt->fetchColumn();
    
    $contactedStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations $whereClause AND contacted = 1");
    $contactedStmt->execute($params);
    $contacted = $contactedStmt->fetchColumn();
    
    // Statistiques détaillées par profession
    $professionStmt = $pdo->prepare("
        SELECT profession, COUNT(*) as count 
        FROM registrations $whereClause 
        GROUP BY profession 
        ORDER BY count DESC
    ");
    $professionStmt->execute($params);
    $professionStats = $professionStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques par niveau
    $levelStmt = $pdo->prepare("
        SELECT level, COUNT(*) as count 
        FROM registrations $whereClause 
        GROUP BY level 
        ORDER BY count DESC
    ");
    $levelStmt->execute($params);
    $levelStats = $levelStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques par mode
    $modeStmt = $pdo->prepare("
        SELECT mode, COUNT(*) as count 
        FROM registrations $whereClause 
        GROUP BY mode 
        ORDER BY count DESC
    ");
    $modeStmt->execute($params);
    $modeStats = $modeStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Évolution par jour (derniers 7 jours dans la plage sélectionnée)
    $dailyStmt = $pdo->prepare("
        SELECT 
            DATE(registration_date) as date,
            COUNT(*) as count
        FROM registrations 
        $whereClause 
        AND registration_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(registration_date)
        ORDER BY date DESC
        LIMIT 7
    ");
    $dailyStmt->execute($params);
    $dailyStats = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Réponse JSON
    echo json_encode([
        'success' => true,
        'total' => (int)$total,
        'confirmed' => (int)$confirmed,
        'pending' => (int)$pending,
        'contacted' => (int)$contacted,
        'refused' => (int)($total - $confirmed - $pending),
        'profession_stats' => $professionStats,
        'level_stats' => $levelStats,
        'mode_stats' => $modeStats,
        'daily_stats' => $dailyStats,
        'filters_applied' => count($params) > 0,
        'preview_generated_at' => date('Y-m-d H:i:s')
    ]);
    
} catch (PDOException $e) {
    error_log("Erreur preview export PAIILS: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Erreur de base de données',
        'details' => $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Erreur générale preview PAIILS: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Erreur système',
        'details' => $e->getMessage()
    ]);
}
?>