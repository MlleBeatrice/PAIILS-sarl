<?php
// export.php - Export des inscriptions PAIILS en CSV
session_start();

// Vérification de l'authentification administrateur
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

// Configuration de la base de données
$host = 'localhost';
$dbname = 'paiils_formations';
$username = 'root';
$password = '';

try {
    // Connexion à la base de données
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Gestion des filtres pour l'export
    $whereClause = "WHERE 1=1";
    $params = [];
    
    // Filtre par statut
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $whereClause .= " AND status = ?";
        $params[] = $_GET['status'];
    }
    
    // Filtre par date
    if (isset($_GET['date_from']) && $_GET['date_from'] !== '') {
        $whereClause .= " AND DATE(registration_date) >= ?";
        $params[] = $_GET['date_from'];
    }
    
    if (isset($_GET['date_to']) && $_GET['date_to'] !== '') {
        $whereClause .= " AND DATE(registration_date) <= ?";
        $params[] = $_GET['date_to'];
    }
    
    // Filtre par profession
    if (isset($_GET['profession']) && $_GET['profession'] !== '') {
        $whereClause .= " AND profession = ?";
        $params[] = $_GET['profession'];
    }
    
    // Filtre par niveau
    if (isset($_GET['level']) && $_GET['level'] !== '') {
        $whereClause .= " AND level = ?";
        $params[] = $_GET['level'];
    }
    
    // Filtre par mode de formation
    if (isset($_GET['mode']) && $_GET['mode'] !== '') {
        $whereClause .= " AND mode = ?";
        $params[] = $_GET['mode'];
    }
    
    // Récupération des données avec tous les champs
    $query = "
        SELECT 
            id,
            fullname,
            email,
            phone,
            age,
            profession,
            level,
            mode,
            goals,
            budget,
            registration_date,
            status,
            notes,
            contacted,
            contact_date,
            ip_address,
            user_agent
        FROM registrations 
        $whereClause
        ORDER BY registration_date DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Génération du nom de fichier avec filtres appliqués
    $filename = 'inscriptions_paiils_';
    
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $filename .= strtolower($_GET['status']) . '_';
    }
    
    if (isset($_GET['date_from']) && $_GET['date_from'] !== '') {
        $filename .= 'du_' . str_replace('-', '', $_GET['date_from']) . '_';
    }
    
    if (isset($_GET['date_to']) && $_GET['date_to'] !== '') {
        $filename .= 'au_' . str_replace('-', '', $_GET['date_to']) . '_';
    }
    
    $filename .= date('Y-m-d_H-i-s') . '.csv';
    
    // Headers pour forcer le téléchargement du fichier CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    
    // Ouverture du flux de sortie
    $output = fopen('php://output', 'w');
    
    // BOM UTF-8 pour assurer la compatibilité avec Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // En-têtes des colonnes CSV
    $headers = [
        'ID Inscription',
        'Nom Complet',
        'Adresse Email',
        'Numéro Téléphone',
        'Âge',
        'Profession/Statut',
        'Niveau Anglais',
        'Mode Formation',
        'Objectifs détaillés',
        'Budget prévu',
        'Date Inscription',
        'Heure Inscription',
        'Statut Actuel',
        'Notes Administrateur',
        'Contacté',
        'Date Contact',
        'Adresse IP',
        'Navigateur/Appareil'
    ];
    
    // Utilisation du point-virgule comme séparateur (standard français)
    fputcsv($output, $headers, ';');
    
    // Traitement et export des données
    foreach ($registrations as $reg) {
        // Formatage des données pour l'export
        $contactedText = $reg['contacted'] ? 'Oui' : 'Non';
        $contactDate = $reg['contact_date'] ? 
            date('d/m/Y à H:i', strtotime($reg['contact_date'])) : 
            'Jamais contacté';
        
        $registrationDateTime = new DateTime($reg['registration_date']);
        $registrationDate = $registrationDateTime->format('d/m/Y');
        $registrationTime = $registrationDateTime->format('H:i:s');
        
        // Nettoyage des textes multi-lignes
        $goals = str_replace(["\r\n", "\r", "\n", '"'], [' | ', ' | ', ' | ', "'"], $reg['goals']);
        $notes = str_replace(["\r\n", "\r", "\n", '"'], [' | ', ' | ', ' | ', "'"], $reg['notes'] ?: 'Aucune note');
        $userAgent = str_replace(["\r\n", "\r", "\n"], ' ', $reg['user_agent'] ?: 'Non disponible');
        
        // Construction de la ligne de données
        $row = [
            'PAI-' . str_pad($reg['id'], 6, '0', STR_PAD_LEFT), // ID formaté
            $reg['fullname'],
            $reg['email'],
            $reg['phone'],
            $reg['age'] ?: 'Non précisé',
            $reg['profession'],
            $reg['level'],
            $reg['mode'],
            $goals,
            $reg['budget'] ?: 'Non précisé',
            $registrationDate,
            $registrationTime,
            $reg['status'],
            $notes,
            $contactedText,
            $contactDate,
            $reg['ip_address'] ?: 'Non disponible',
            $userAgent
        ];
        
        // Écriture de la ligne dans le CSV
        fputcsv($output, $row, ';');
    }
    
    // Ajout de statistiques à la fin du fichier
    fputcsv($output, [], ';'); // Ligne vide
    fputcsv($output, ['=== STATISTIQUES DE L\'EXPORT ==='], ';');
    fputcsv($output, ['Total des inscriptions exportées', count($registrations)], ';');
    fputcsv($output, ['Date et heure de l\'export', date('d/m/Y à H:i:s')], ';');
    fputcsv($output, ['Exporté par', $_SESSION['admin_name']], ';');
    
    // Statistiques par statut
    $statusStats = [];
    foreach ($registrations as $reg) {
        $statusStats[$reg['status']] = ($statusStats[$reg['status']] ?? 0) + 1;
    }
    
    fputcsv($output, [], ';'); // Ligne vide
    fputcsv($output, ['=== RÉPARTITION PAR STATUT ==='], ';');
    foreach ($statusStats as $status => $count) {
        fputcsv($output, [$status, $count], ';');
    }
    
    // Statistiques par profession
    $professionStats = [];
    foreach ($registrations as $reg) {
        $professionStats[$reg['profession']] = ($professionStats[$reg['profession']] ?? 0) + 1;
    }
    
    fputcsv($output, [], ';'); // Ligne vide
    fputcsv($output, ['=== RÉPARTITION PAR PROFESSION ==='], ';');
    foreach ($professionStats as $profession => $count) {
        fputcsv($output, [$profession, $count], ';');
    }
    
    // Statistiques par niveau
    $levelStats = [];
    foreach ($registrations as $reg) {
        $levelStats[$reg['level']] = ($levelStats[$reg['level']] ?? 0) + 1;
    }
    
    fputcsv($output, [], ';'); // Ligne vide
    fputcsv($output, ['=== RÉPARTITION PAR NIVEAU ==='], ';');
    foreach ($levelStats as $level => $count) {
        fputcsv($output, [$level, $count], ';');
    }
    
    // Fermeture du flux
    fclose($output);
    
    // Enregistrement de l'activité dans les logs
    $logStmt = $pdo->prepare("
        INSERT INTO activity_logs (admin_id, action, target_type, description, ip_address) 
        VALUES (?, 'export_csv', 'registration', ?, ?)
    ");
    
    $exportDescription = "Export CSV de " . count($registrations) . " inscriptions";
    if (!empty($params)) {
        $exportDescription .= " avec filtres appliqués";
    }
    
    $logStmt->execute([
        $_SESSION['admin_id'], 
        $exportDescription,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
    ]);
    
} catch (PDOException $e) {
    // Gestion des erreurs de base de données
    error_log("Erreur export PAIILS: " . $e->getMessage());
    
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <title>Erreur d'export - PAIILS</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
            .error { background: #ffebee; color: #c62828; padding: 30px; border-radius: 10px; max-width: 500px; margin: 0 auto; }
            .btn { background: #1976d2; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>❌ Erreur d'export</h2>
            <p>Une erreur est survenue lors de l'export des données.</p>
            <p><strong>Erreur technique :</strong> " . htmlspecialchars($e->getMessage()) . "</p>
            <a href='admin.php' class='btn'>🔙 Retour au tableau de bord</a>
        </div>
    </body>
    </html>";
    
} catch (Exception $e) {
    // Gestion des autres erreurs
    error_log("Erreur générale export PAIILS: " . $e->getMessage());
    
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <title>Erreur - PAIILS</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
            .error { background: #ffebee; color: #c62828; padding: 30px; border-radius: 10px; max-width: 500px; margin: 0 auto; }
            .btn { background: #1976d2; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>❌ Erreur système</h2>
            <p>Une erreur inattendue s'est produite.</p>
            <p>Veuillez contacter l'administrateur système.</p>
            <a href='admin.php' class='btn'>🔙 Retour au tableau de bord</a>
        </div>
    </body>
    </html>";
}
?>