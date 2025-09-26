<?php
// admin.php - Tableau de bord administrateur PAIILS
session_start();

// Configuration de la base de données
$host = 'localhost';
$dbname = 'paiils_formations';
$username = 'root';
$password = '';

// Vérification de l'authentification
if (!isset($_SESSION['admin_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND active = 1");
            $stmt->execute([$_POST['admin_username']]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin && password_verify($_POST['admin_password'], $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['fullname'];
                $_SESSION['admin_role'] = $admin['role'];
                
                // Mettre à jour la dernière connexion
                $updateStmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$admin['id']]);
                
                header('Location: admin.php');
                exit;
            } else {
                $error = "Identifiants incorrects";
            }
        } catch (PDOException $e) {
            $error = "Erreur de connexion";
        }
    }
    
    // Afficher le formulaire de connexion
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Administration PAIILS</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { 
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .login-container {
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.1);
                width: 100%;
                max-width: 400px;
            }
            .logo { text-align: center; margin-bottom: 30px; }
            .logo h1 { 
                background: linear-gradient(45deg, #667eea, #764ba2);
                -webkit-background-clip: text;
                background-clip: text;
                -webkit-text-fill-color: transparent;
                font-size: 2rem;
            }
            .form-group { margin-bottom: 20px; }
            label { display: block; margin-bottom: 5px; font-weight: 600; }
            input { 
                width: 100%; 
                padding: 12px; 
                border: 2px solid #e2e8f0; 
                border-radius: 8px; 
                font-size: 1rem;
            }
            input:focus {
                outline: none;
                border-color: #4299e1;
                box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
            }
            button {
                width: 100%;
                background: linear-gradient(45deg, #667eea, #764ba2);
                color: white;
                padding: 12px;
                border: none;
                border-radius: 8px;
                font-size: 1rem;
                font-weight: 600;
                cursor: pointer;
                transition: transform 0.2s;
            }
            button:hover { transform: translateY(-2px); }
            .error { 
                background: #fed7d7; 
                color: #9b2c2c; 
                padding: 10px; 
                border-radius: 5px; 
                margin-bottom: 20px; 
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="logo">
                <h1>PAIILS</h1>
                <p>Administration</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nom d'utilisateur</label>
                    <input type="text" name="admin_username" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="admin_password" required>
                </div>
                <button type="submit" name="login">Se connecter</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// L'utilisateur est connecté, afficher le tableau de bord
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['update_status'])) {
            $stmt = $pdo->prepare("UPDATE registrations SET status = ?, notes = ? WHERE id = ?");
            $stmt->execute([$_POST['status'], $_POST['notes'], $_POST['registration_id']]);
            $success = "Statut mis à jour avec succès";
        }
        
        if (isset($_POST['mark_contacted'])) {
            $stmt = $pdo->prepare("UPDATE registrations SET contacted = 1, contact_date = NOW() WHERE id = ?");
            $stmt->execute([$_POST['registration_id']]);
            $success = "Marqué comme contacté";
        }
    }
    
    // Statistiques
    $stats = [];
    $statsQueries = [
        'total' => "SELECT COUNT(*) FROM registrations",
        'today' => "SELECT COUNT(*) FROM registrations WHERE DATE(registration_date) = CURDATE()",
        'week' => "SELECT COUNT(*) FROM registrations WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
        'confirmed' => "SELECT COUNT(*) FROM registrations WHERE status = 'Confirmé'",
        'pending' => "SELECT COUNT(*) FROM registrations WHERE status = 'En attente'",
        'contacted' => "SELECT COUNT(*) FROM registrations WHERE contacted = 1"
    ];
    
    foreach ($statsQueries as $key => $query) {
        $stmt = $pdo->query($query);
        $stats[$key] = $stmt->fetchColumn();
    }
    
    // Récupérer les inscriptions
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 20;
    $offset = ($page - 1) * $perPage;
    
    $whereClause = "WHERE 1=1";
    $params = [];
    
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $whereClause .= " AND status = ?";
        $params[] = $_GET['status'];
    }
    
    if (isset($_GET['search']) && $_GET['search'] !== '') {
        $whereClause .= " AND (fullname LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $searchTerm = '%' . $_GET['search'] . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM registrations $whereClause ORDER BY registration_date DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Nombre total pour la pagination
    $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations $whereClause");
    $totalStmt->execute($params);
    $totalRegistrations = $totalStmt->fetchColumn();
    $totalPages = ceil($totalRegistrations / $perPage);
    
} catch (PDOException $e) {
    $error = "Erreur de base de données: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration PAIILS - Gestion des inscriptions</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f7fafc;
            color: #2d3748;
            line-height: 1.6;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .logo h1 { font-size: 1.5rem; }
        .user-info { font-size: 0.9rem; opacity: 0.9; }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #4299e1;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2d3748;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #718096;
            margin-top: 0.5rem;
        }
        
        .actions-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-box, .status-filter {
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .search-box:focus, .status-filter:focus {
            outline: none;
            border-color: #4299e1;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: #4299e1;
            color: white;
        }
        
        .btn-primary:hover { background: #3182ce; }
        
        .btn-success {
            background: #48bb78;
            color: white;
        }
        
        .btn-success:hover { background: #38a169; }
        
        .btn-warning {
            background: #ed8936;
            color: white;
        }
        
        .btn-warning:hover { background: #dd6b20; }
        
        .btn-danger {
            background: #e53e3e;
            color: white;
        }
        
        .btn-danger:hover { background: #c53030; }
        
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        th {
            background: #f7fafc;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #4a5568;
        }
        
        tr:hover {
            background: #f7fafc;
        }
        
        .status {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: #fed7d7;
            color: #9b2c2c;
        }
        
        .status-confirmed {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-refused {
            background: #fed7d7;
            color: #9b2c2c;
        }
        
        .contacted {
            background: #bee3f8;
            color: #2a69ac;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .pagination a {
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            text-decoration: none;
            color: #4a5568;
        }
        
        .pagination a:hover, .pagination .current {
            background: #4299e1;
            color: white;
            border-color: #4299e1;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #718096;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2d3748;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #9b2c2c;
            border: 1px solid #feb2b2;
        }
        
        .export-btn {
            background: #38a169;
            color: white;
        }
        
        .export-btn:hover {
            background: #2f855a;
        }
        
        @media (max-width: 768px) {
            .container { padding: 1rem; }
            .actions-bar { flex-direction: column; align-items: stretch; }
            .search-box, .status-filter { width: 100%; }
            table { font-size: 0.9rem; }
            th, td { padding: 0.5rem; }
            .modal-content { padding: 1rem; margin: 1rem; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <h1>🎓 PAIILS Admin</h1>
            </div>
            <div class="user-info">
                Connecté : <?php echo htmlspecialchars($_SESSION['admin_name']); ?>
                <a href="?logout=1" style="color: white; margin-left: 1rem;">Déconnexion</a>
            </div>
        </div>
    </div>
    
    <?php if (isset($_GET['logout'])): session_destroy(); header('Location: admin.php'); exit; endif; ?>
    
    <div class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total inscriptions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['today']; ?></div>
                <div class="stat-label">Aujourd'hui</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['week']; ?></div>
                <div class="stat-label">Cette semaine</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['confirmed']; ?></div>
                <div class="stat-label">Confirmées</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">En attente</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['contacted']; ?></div>
                <div class="stat-label">Contactées</div>
            </div>
        </div>
        
        <!-- Barre d'actions -->
        <div class="actions-bar">
            <form method="GET" style="display: flex; gap: 1rem; align-items: center; flex: 1;">
                <input type="text" name="search" placeholder="Rechercher par nom, email ou téléphone..." 
                       class="search-box" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                
                <select name="status" class="status-filter">
                    <option value="">Tous les statuts</option>
                    <option value="En attente" <?php echo ($_GET['status'] ?? '') === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                    <option value="Confirmé" <?php echo ($_GET['status'] ?? '') === 'Confirmé' ? 'selected' : ''; ?>>Confirmé</option>
                    <option value="Refusé" <?php echo ($_GET['status'] ?? '') === 'Refusé' ? 'selected' : ''; ?>>Refusé</option>
                    <option value="Reporté" <?php echo ($_GET['status'] ?? '') === 'Reporté' ? 'selected' : ''; ?>>Reporté</option>
                </select>
                
                <button type="submit" class="btn btn-primary">Filtrer</button>
            </form>
            
            <a href="export.php" class="btn export-btn">📊 Exporter CSV</a>
        </div>
        
        <!-- Tableau des inscriptions -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Profession</th>
                        <th>Niveau</th>
                        <th>Mode</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registrations as $reg): ?>
                    <tr>
                        <td><?php echo $reg['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($reg['fullname']); ?></strong>
                            <?php if ($reg['age']): ?>
                                <br><small><?php echo $reg['age']; ?> ans</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="mailto:<?php echo htmlspecialchars($reg['email']); ?>">
                                <?php echo htmlspecialchars($reg['email']); ?>
                            </a>
                        </td>
                        <td>
                            <a href="tel:<?php echo htmlspecialchars($reg['phone']); ?>">
                                <?php echo htmlspecialchars($reg['phone']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($reg['profession']); ?></td>
                        <td><?php echo htmlspecialchars($reg['level']); ?></td>
                        <td><?php echo htmlspecialchars($reg['mode']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($reg['registration_date'])); ?></td>
                        <td>
                            <span class="status status-<?php echo strtolower(str_replace(' ', '-', $reg['status'])); ?>">
                                <?php echo htmlspecialchars($reg['status']); ?>
                            </span>
                            <?php if ($reg['contacted']): ?>
                                <br><small class="status contacted">Contacté</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button onclick="viewDetails(<?php echo htmlspecialchars(json_encode($reg)); ?>)" 
                                    class="btn btn-primary" style="font-size: 0.8rem; padding: 0.5rem;">
                                👁️ Voir
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter(['status' => $_GET['status'] ?? '', 'search' => $_GET['search'] ?? ''])); ?>" 
                   class="<?php echo $i == $page ? 'current' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal de détails -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Détails de l'inscription</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div id="modalBody">
                <!-- Contenu dynamique -->
            </div>
        </div>
    </div>
    
    <script>
        function viewDetails(registration) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');
            
            const contactedBadge = registration.contacted === '1' ? 
                `<span class="status contacted">Contacté le ${registration.contact_date || 'N/A'}</span>` : 
                '<span class="status status-pending">Non contacté</span>';
            
            modalBody.innerHTML = `
                <div style="display: grid; gap: 1rem;">
                    <div><strong>Nom:</strong> ${registration.fullname}</div>
                    <div><strong>Email:</strong> <a href="mailto:${registration.email}">${registration.email}</a></div>
                    <div><strong>Téléphone:</strong> <a href="tel:${registration.phone}">${registration.phone}</a></div>
                    <div><strong>Âge:</strong> ${registration.age || 'Non spécifié'}</div>
                    <div><strong>Profession:</strong> ${registration.profession}</div>
                    <div><strong>Niveau:</strong> ${registration.level}</div>
                    <div><strong>Mode préféré:</strong> ${registration.mode}</div>
                    <div><strong>Budget:</strong> ${registration.budget || 'Non spécifié'}</div>
                    <div><strong>Date d'inscription:</strong> ${new Date(registration.registration_date).toLocaleString('fr-FR')}</div>
                    <div><strong>Statut:</strong> ${contactedBadge}</div>
                    <div><strong>Objectifs:</strong><br><p style="background: #f7fafc; padding: 1rem; border-radius: 5px; margin-top: 0.5rem;">${registration.goals}</p></div>
                    ${registration.notes ? `<div><strong>Notes:</strong><br><p style="background: #fff5b4; padding: 1rem; border-radius: 5px; margin-top: 0.5rem;">${registration.notes}</p></div>` : ''}
                </div>
                
                <hr style="margin: 2rem 0;">
                
                <form method="POST">
                    <input type="hidden" name="registration_id" value="${registration.id}">
                    
                    <div class="form-group">
                        <label>Changer le statut:</label>
                        <select name="status">
                            <option value="En attente" ${registration.status === 'En attente' ? 'selected' : ''}>En attente</option>
                            <option value="Confirmé" ${registration.status === 'Confirmé' ? 'selected' : ''}>Confirmé</option>
                            <option value="Refusé" ${registration.status === 'Refusé' ? 'selected' : ''}>Refusé</option>
                            <option value="Reporté" ${registration.status === 'Reporté' ? 'selected' : ''}>Reporté</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Notes administratives:</label>
                        <textarea name="notes" placeholder="Ajouter des notes...">${registration.notes || ''}</textarea>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <button type="submit" name="update_status" class="btn btn-primary">Mettre à jour</button>
                        ${registration.contacted === '0' ? `<button type="submit" name="mark_contacted" class="btn btn-success">Marquer comme contacté</button>` : ''}
                    </div>
                </form>
            `;
            
            modal.style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('detailsModal').style.display = 'none';
        }
        
        // Fermer la modal en cliquant à l'extérieur
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
            if (event.target === modal) {
                closeModal();
            }
        }
        
        // Auto-refresh toutes les 5 minutes
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>