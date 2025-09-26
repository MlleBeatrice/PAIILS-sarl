<?php
// export_interface.php - Interface pour l'export personnalisé
session_start();

// Vérification de l'authentification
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
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les options pour les filtres
    $professions = $pdo->query("SELECT DISTINCT profession FROM registrations ORDER BY profession")->fetchAll(PDO::FETCH_COLUMN);
    $levels = $pdo->query("SELECT DISTINCT level FROM registrations ORDER BY level")->fetchAll(PDO::FETCH_COLUMN);
    $modes = $pdo->query("SELECT DISTINCT mode FROM registrations ORDER BY mode")->fetchAll(PDO::FETCH_COLUMN);
    $statuses = $pdo->query("SELECT DISTINCT status FROM registrations ORDER BY status")->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $error = "Erreur de connexion: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Personnalisé - PAIILS Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .form-container {
            padding: 40px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 15px;
            border-left: 4px solid #667eea;
        }
        
        .section-title {
            font-size: 1.3rem;
            color: #2d3748;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .form-group select,
        .form-group input {
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .export-options {
            background: #fff;
            padding: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
        }
        
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: #f7fafc;
            border-radius: 8px;
            transition: background 0.2s ease;
        }
        
        .checkbox-item:hover {
            background: #edf2f7;
        }
        
        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(45deg, #48bb78, #38a169);
            color: white;
        }
        
        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(72, 187, 120, 0.3);
        }
        
        .preview-section {
            background: #1a202c;
            color: white;
            padding: 30px;
            margin-top: 30px;
            border-radius: 15px;
        }
        
        .preview-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: #81e6d9;
        }
        
        .preview-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #81e6d9;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                border-radius: 15px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Export Personnalisé</h1>
            <p>Exportez vos données d'inscription selon vos critères</p>
        </div>
        
        <div class="form-container">
            <form action="export.php" method="GET" id="exportForm">
                <!-- Filtres temporels -->
                <div class="form-section">
                    <h3 class="section-title">📅 Période</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="date_from">Date de début</label>
                            <input type="date" id="date_from" name="date_from">
                        </div>
                        <div class="form-group">
                            <label for="date_to">Date de fin</label>
                            <input type="date" id="date_to" name="date_to">
                        </div>
                    </div>
                </div>
                
                <!-- Filtres par critères -->
                <div class="form-section">
                    <h3 class="section-title">🎯 Critères de filtrage</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="status">Statut</label>
                            <select id="status" name="status">
                                <option value="">Tous les statuts</option>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo htmlspecialchars($status); ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="profession">Profession</label>
                            <select id="profession" name="profession">
                                <option value="">Toutes les professions</option>
                                <?php foreach ($professions as $profession): ?>
                                    <option value="<?php echo htmlspecialchars($profession); ?>">
                                        <?php echo htmlspecialchars($profession); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="level">Niveau d'anglais</label>
                            <select id="level" name="level">
                                <option value="">Tous les niveaux</option>
                                <?php foreach ($levels as $level): ?>
                                    <option value="<?php echo htmlspecialchars($level); ?>">
                                        <?php echo htmlspecialchars($level); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="mode">Mode de formation</label>
                            <select id="mode" name="mode">
                                <option value="">Tous les modes</option>
                                <?php foreach ($modes as $mode): ?>
                                    <option value="<?php echo htmlspecialchars($mode); ?>">
                                        <?php echo htmlspecialchars($mode); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Options d'export -->
                <div class="form-section">
                    <h3 class="section-title">⚙️ Options d'export</h3>
                    <div class="export-options">
                        <label>
                            <input type="checkbox" id="include_stats" name="include_stats" checked>
                            Inclure les statistiques dans le fichier
                        </label>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="include_personal" name="include_personal" checked>
                                <label for="include_personal">Données personnelles</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="include_contact" name="include_contact" checked>
                                <label for="include_contact">Infos de contact</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="include_goals" name="include_goals" checked>
                                <label for="include_goals">Objectifs détaillés</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="include_technical" name="include_technical">
                                <label for="include_technical">Données techniques (IP, navigateur)</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Aperçu des résultats -->
                <div class="preview-section" id="previewSection" style="display: none;">
                    <h3 class="preview-title">👁️ Aperçu des résultats</h3>
                    <div class="preview-stats" id="previewStats">
                        <!-- Stats dynamiques via JavaScript -->
                    </div>
                </div>
                
                <!-- Boutons d'action -->
                <div class="action-buttons">
                    <button type="button" class="btn btn-secondary" onclick="previewResults()">
                        👁️ Aperçu
                    </button>
                    <button type="submit" class="btn btn-primary">
                        📥 Télécharger CSV
                    </button>
                    <button type="button" class="btn btn-success" onclick="exportToGoogleSheets()">
                        📊 Ouvrir dans Google Sheets
                    </button>
                    <a href="admin.php" class="btn btn-secondary">
                        🔙 Retour
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Fonction pour prévisualiser les résultats
        function previewResults() {
            const formData = new FormData(document.getElementById('exportForm'));
            const params = new URLSearchParams();
            
            for (let [key, value] of formData.entries()) {
                if (value) params.append(key, value);
            }
            params.append('preview', '1');
            
            fetch('export_preview.php?' + params.toString())
                .then(response => response.json())
                .then(data => {
                    document.getElementById('previewSection').style.display = 'block';
                    document.getElementById('previewStats').innerHTML = `
                        <div class="stat-item">
                            <div class="stat-number">${data.total}</div>
                            <div class="stat-label">Total inscriptions</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">${data.confirmed}</div>
                            <div class="stat-label">Confirmées</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">${data.pending}</div>
                            <div class="stat-label">En attente</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">${data.contacted}</div>
                            <div class="stat-label">Contactées</div>
                        </div>
                    `;
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de la prévisualisation');
                });
        }
        
        // Fonction pour exporter vers Google Sheets
        function exportToGoogleSheets() {
            const form = document.getElementById('exportForm');
            const formData = new FormData(form);
            formData.append('format', 'google_sheets');
            
            // Créer un formulaire temporaire pour la redirection
            const tempForm = document.createElement('form');
            tempForm.method = 'POST';
            tempForm.action = 'export_google_sheets.php';
            tempForm.target = '_blank';
            
            for (let [key, value] of formData.entries()) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                tempForm.appendChild(input);
            }
            
            document.body.appendChild(tempForm);
            tempForm.submit();
            document.body.removeChild(tempForm);
        }
        
        // Auto-remplir les dates par défaut
        document.addEventListener('DOMContentLoaded', function() {
            // Date de fin = aujourd'hui
            document.getElementById('date_to').value = new Date().toISOString().split('T')[0];
            
            // Date de début = il y a 30 jours
            const thirtyDaysAgo = new Date();
            thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
            document.getElementById('date_from').value = thirtyDaysAgo.toISOString().split('T')[0];
        });
        
        // Validation du formulaire
        document.getElementById('exportForm').addEventListener('submit', function(e) {
            const dateFrom = document.getElementById('date_from').value;
            const dateTo = document.getElementById('date_to').value;
            
            if (dateFrom && dateTo && dateFrom > dateTo) {
                e.preventDefault();
                alert('La date de début ne peut pas être postérieure à la date de fin.');
                return;
            }
            
            // Confirmation de l'export
            if (!confirm('Êtes-vous sûr de vouloir exporter ces données ?')) {
                e.preventDefault();
            }
        });
        
        // Raccourcis clavier
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                document.querySelector('.btn-primary').click();
            }
            if (e.key === 'Escape') {
                window.location.href = 'admin.php';
            }
        });
    </script>
</body>
</html>