-- =============================================
-- SCRIPT SQL COMPLET POUR PAIILS
-- Base de données des formations en anglais
-- Version: 1.0
-- =============================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS paiils_formations 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Utiliser la base de données
USE paiils_formations;

-- =============================================
-- TABLE DES INSCRIPTIONS
-- =============================================

CREATE TABLE registrations (
    id INT(11) NOT NULL AUTO_INCREMENT,
    fullname VARCHAR(100) NOT NULL COMMENT 'Nom et prénom complets',
    email VARCHAR(100) NOT NULL UNIQUE COMMENT 'Adresse email unique',
    phone VARCHAR(20) NOT NULL COMMENT 'Numéro de téléphone',
    age INT(3) NULL COMMENT 'Âge de l\'étudiant',
    profession ENUM(
        'Étudiant', 
        'Professionnel', 
        'Entrepreneur', 
        'Chercheur d\'emploi', 
        'Autre'
    ) NOT NULL COMMENT 'Profession ou statut',
    level ENUM(
        'Débutant', 
        'Élémentaire', 
        'Intermédiaire', 
        'Avancé'
    ) NOT NULL COMMENT 'Niveau d\'anglais actuel',
    mode ENUM(
        'Présentiel', 
        'En ligne', 
        'Hybride'
    ) NOT NULL COMMENT 'Mode de formation préféré',
    goals TEXT NOT NULL COMMENT 'Objectifs avec l\'anglais',
    budget ENUM(
        '< 25,000 FCFA', 
        '25,000 - 50,000 FCFA', 
        '50,000 - 100,000 FCFA', 
        '> 100,000 FCFA'
    ) NULL COMMENT 'Budget mensuel envisagé',
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date d\'inscription',
    status ENUM(
        'En attente', 
        'Confirmé', 
        'Refusé', 
        'Reporté'
    ) DEFAULT 'En attente' COMMENT 'Statut de l\'inscription',
    notes TEXT NULL COMMENT 'Notes administrateur',
    ip_address VARCHAR(45) NULL COMMENT 'Adresse IP',
    user_agent TEXT NULL COMMENT 'Navigateur utilisé',
    contacted BOOLEAN DEFAULT FALSE COMMENT 'Étudiant contacté',
    contact_date TIMESTAMP NULL COMMENT 'Date de contact',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    INDEX idx_email (email),
    INDEX idx_registration_date (registration_date),
    INDEX idx_status (status),
    INDEX idx_profession (profession),
    INDEX idx_level (level),
    INDEX idx_mode (mode),
    INDEX idx_contacted (contacted),
    INDEX idx_fullname (fullname),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Table des inscriptions aux formations PAIILS';

-- =============================================
-- TABLE DES ADMINISTRATEURS
-- =============================================

CREATE TABLE admins (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE COMMENT 'Nom d\'utilisateur unique',
    password VARCHAR(255) NOT NULL COMMENT 'Mot de passe hashé',
    email VARCHAR(100) NOT NULL COMMENT 'Email de l\'admin',
    fullname VARCHAR(100) NOT NULL COMMENT 'Nom complet',
    role ENUM('admin', 'moderator') DEFAULT 'moderator' COMMENT 'Rôle administrateur',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL COMMENT 'Dernière connexion',
    active BOOLEAN DEFAULT TRUE COMMENT 'Compte actif',
    login_attempts INT(3) DEFAULT 0 COMMENT 'Tentatives de connexion',
    locked_until TIMESTAMP NULL COMMENT 'Verrouillage temporaire',
    
    PRIMARY KEY (id),
    UNIQUE KEY unique_username (username),
    UNIQUE KEY unique_email (email),
    INDEX idx_active (active),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Table des administrateurs PAIILS';

-- Insérer l'administrateur par défaut
-- Mot de passe: admin123 (à changer en production !)
INSERT INTO admins (username, password, email, fullname, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@paiils.org', 'Administrateur PAIILS', 'admin');

-- =============================================
-- TABLE DES SESSIONS DE FORMATION
-- =============================================

CREATE TABLE sessions (
    id INT(11) NOT NULL AUTO_INCREMENT,
    session_name VARCHAR(100) NOT NULL COMMENT 'Nom de la session',
    start_date DATE NOT NULL COMMENT 'Date de début',
    end_date DATE NOT NULL COMMENT 'Date de fin',
    mode ENUM('Présentiel', 'En ligne', 'Hybride') NOT NULL,
    max_participants INT(3) DEFAULT 20 COMMENT 'Nombre max de participants',
    current_participants INT(3) DEFAULT 0 COMMENT 'Participants actuels',
    price_fcfa INT(10) NOT NULL COMMENT 'Prix en FCFA',
    discount_percentage INT(3) DEFAULT 0 COMMENT 'Pourcentage de réduction',
    description TEXT COMMENT 'Description de la session',
    location VARCHAR(200) COMMENT 'Lieu (pour présentiel)',
    active BOOLEAN DEFAULT TRUE COMMENT 'Session active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    INDEX idx_start_date (start_date),
    INDEX idx_active (active),
    INDEX idx_mode (mode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Table des sessions de formation';

-- Insérer la session d'octobre 2025
INSERT INTO sessions (
    session_name, 
    start_date, 
    end_date, 
    mode, 
    max_participants, 
    price_fcfa, 
    discount_percentage, 
    description,
    location
) VALUES (
    'Formation Anglais Intensif - Octobre 2025', 
    '2025-10-20', 
    '2025-12-20', 
    'Hybride', 
    30, 
    75000, 
    25, 
    'Formation intensive d\'anglais professionnel et général avec méthodes interactives modernes. Idéal pour étudiants, professionnels et entrepreneurs.',
    'Cotonou, Bénin'
);

-- =============================================
-- TABLE DE LIAISON INSCRIPTIONS-SESSIONS
-- =============================================

CREATE TABLE registration_sessions (
    id INT(11) NOT NULL AUTO_INCREMENT,
    registration_id INT(11) NOT NULL,
    session_id INT(11) NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date d\'affectation',
    payment_status ENUM('En attente', 'Partiel', 'Complet', 'Remboursé') DEFAULT 'En attente',
    payment_amount DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Montant payé',
    notes TEXT COMMENT 'Notes spécifiques à cette affectation',
    
    PRIMARY KEY (id),
    FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration_session (registration_id, session_id),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Liaison entre inscriptions et sessions';

-- =============================================
-- TABLE DES LOGS D'ACTIVITÉ
-- =============================================

CREATE TABLE activity_logs (
    id INT(11) NOT NULL AUTO_INCREMENT,
    admin_id INT(11) NULL COMMENT 'ID de l\'admin (NULL = système)',
    action VARCHAR(100) NOT NULL COMMENT 'Action effectuée',
    target_type ENUM('registration', 'session', 'admin', 'system', 'export') NOT NULL,
    target_id INT(11) NULL COMMENT 'ID de la cible',
    description TEXT COMMENT 'Description détaillée',
    ip_address VARCHAR(45) COMMENT 'Adresse IP',
    user_agent TEXT COMMENT 'User Agent du navigateur',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_created_at (created_at),
    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action),
    INDEX idx_target_type (target_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Logs des activités du système';

-- =============================================
-- TABLE DES PARAMÈTRES SYSTÈME
-- =============================================

CREATE TABLE system_settings (
    id INT(11) NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT(11) NULL,
    
    PRIMARY KEY (id),
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL,
    UNIQUE KEY unique_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Paramètres de configuration du système';

-- Insérer les paramètres par défaut
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('formation_start_date', '2025-10-20', 'string', 'Date de début de la formation'),
('registration_deadline', '2025-10-18', 'string', 'Date limite d\'inscription'),
('discount_percentage', '25', 'integer', 'Pourcentage de réduction actuel'),
('contact_phone', '+229 90 97 47 67', 'string', 'Numéro de téléphone de contact'),
('contact_email', 'info@paiils.org', 'string', 'Email de contact'),
('max_registrations', '100', 'integer', 'Nombre maximum d\'inscriptions'),
('site_maintenance', 'false', 'boolean', 'Mode maintenance du site'),
('email_notifications', 'true', 'boolean', 'Notifications par email activées');

-- =============================================
-- VUES POUR LES STATISTIQUES
-- =============================================

-- Vue des statistiques quotidiennes
CREATE VIEW daily_stats AS
SELECT 
    DATE(registration_date) as date,
    COUNT(*) as total_registrations,
    COUNT(CASE WHEN status = 'Confirmé' THEN 1 END) as confirmed,
    COUNT(CASE WHEN status = 'En attente' THEN 1 END) as pending,
    COUNT(CASE WHEN status = 'Refusé' THEN 1 END) as refused,
    COUNT(CASE WHEN contacted = 1 THEN 1 END) as contacted
FROM registrations 
GROUP BY DATE(registration_date)
ORDER BY date DESC;

-- Vue des statistiques par profession
CREATE VIEW profession_stats AS
SELECT 
    profession,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM registrations), 2) as percentage
FROM registrations 
GROUP BY profession
ORDER BY count DESC;

-- Vue des statistiques par niveau
CREATE VIEW level_stats AS
SELECT 
    level,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM registrations), 2) as percentage
FROM registrations 
GROUP BY level
ORDER BY count DESC;

-- Vue des statistiques par mode de formation
CREATE VIEW mode_stats AS
SELECT 
    mode,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM registrations), 2) as percentage
FROM registrations 
GROUP BY mode
ORDER BY count DESC;

-- Vue des statistiques par statut
CREATE VIEW status_stats AS
SELECT 
    status,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM registrations), 2) as percentage
FROM registrations 
GROUP BY status
ORDER BY count DESC;

-- Vue des inscriptions récentes (7 derniers jours)
CREATE VIEW recent_registrations AS
SELECT 
    id,
    fullname,
    email,
    phone,
    profession,
    level,
    mode,
    status,
    contacted,
    registration_date,
    DATEDIFF(NOW(), registration_date) as days_ago
FROM registrations 
WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY registration_date DESC;

-- =============================================
-- TRIGGERS POUR AUTOMATISATION
-- =============================================

DELIMITER $$

-- Trigger pour mettre à jour le nombre de participants dans une session
CREATE TRIGGER update_session_participants_after_insert
AFTER INSERT ON registration_sessions
FOR EACH ROW
BEGIN
    UPDATE sessions 
    SET current_participants = (
        SELECT COUNT(*) 
        FROM registration_sessions rs
        JOIN registrations r ON rs.registration_id = r.id
        WHERE rs.session_id = NEW.session_id 
        AND r.status IN ('Confirmé', 'En attente')
    )
    WHERE id = NEW.session_id;
END$$

CREATE TRIGGER update_session_participants_after_delete
AFTER DELETE ON registration_sessions
FOR EACH ROW
BEGIN
    UPDATE sessions 
    SET current_participants = (
        SELECT COUNT(*) 
        FROM registration_sessions rs
        JOIN registrations r ON rs.registration_id = r.id
        WHERE rs.session_id = OLD.session_id 
        AND r.status IN ('Confirmé', 'En attente')
    )
    WHERE id = OLD.session_id;
END$$

-- Trigger pour logger les modifications d'inscriptions
CREATE TRIGGER log_registration_updates
AFTER UPDATE ON registrations
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO activity_logs (
            action, 
            target_type, 
            target_id, 
            description
        ) VALUES (
            'status_change',
            'registration',
            NEW.id,
            CONCAT('Statut changé de "', OLD.status, '" vers "', NEW.status, '" pour ', NEW.fullname)
        );
    END IF;
    
    IF OLD.contacted != NEW.contacted AND NEW.contacted = 1 THEN
        INSERT INTO activity_logs (
            action, 
            target_type, 
            target_id, 
            description
        ) VALUES (
            'contact_marked',
            'registration',
            NEW.id,
            CONCAT('Marqué comme contacté: ', NEW.fullname, ' (', NEW.email, ')')
        );
    END IF;
END$$

-- Trigger pour logger les nouvelles inscriptions
CREATE TRIGGER log_new_registration
AFTER INSERT ON registrations
FOR EACH ROW
BEGIN
    INSERT INTO activity_logs (
        action, 
        target_type, 
        target_id, 
        description,
        ip_address
    ) VALUES (
        'new_registration',
        'registration',
        NEW.id,
        CONCAT('Nouvelle inscription: ', NEW.fullname, ' (', NEW.email, ') - ', NEW.profession, ' niveau ', NEW.level),
        NEW.ip_address
    );
END$$

DELIMITER ;

-- =============================================
-- PROCÉDURES STOCKÉES
-- =============================================

DELIMITER $$

-- Procédure pour obtenir les statistiques complètes
CREATE PROCEDURE GetCompleteStats()
BEGIN
    SELECT 
        'total_registrations' as metric,
        COUNT(*) as value
    FROM registrations
    
    UNION ALL
    
    SELECT 
        'registrations_today' as metric,
        COUNT(*) as value
    FROM registrations 
    WHERE DATE(registration_date) = CURDATE()
    
    UNION ALL
    
    SELECT 
        'registrations_this_week' as metric,
        COUNT(*) as value
    FROM registrations 
    WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    
    UNION ALL
    
    SELECT 
        'confirmed_registrations' as metric,
        COUNT(*) as value
    FROM registrations 
    WHERE status = 'Confirmé'
    
    UNION ALL
    
    SELECT 
        'pending_registrations' as metric,
        COUNT(*) as value
    FROM registrations 
    WHERE status = 'En attente'
    
    UNION ALL
    
    SELECT 
        'contacted_registrations' as metric,
        COUNT(*) as value
    FROM registrations 
    WHERE contacted = 1;
END$$

-- Procédure pour nettoyer les anciens logs
CREATE PROCEDURE CleanOldLogs(IN days_to_keep INT)
BEGIN
    DELETE FROM activity_logs 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL days_to_keep DAY);
    
    SELECT ROW_COUNT() as deleted_logs;
END$$

DELIMITER ;

-- =============================================
-- FONCTION PERSONNALISÉE
-- =============================================

DELIMITER $$

-- Fonction pour générer une référence unique
CREATE FUNCTION GenerateReference(reg_id INT) 
RETURNS VARCHAR(20)
READS SQL DATA
DETERMINISTIC
BEGIN
    RETURN CONCAT('PAI-', LPAD(reg_id, 6, '0'));
END$$

DELIMITER ;

-- =============================================
-- INDEX ADDITIONNELS POUR PERFORMANCE
-- =============================================

-- Index composites pour les requêtes courantes
CREATE INDEX idx_status_date ON registrations(status, registration_date);
CREATE INDEX idx_profession_level ON registrations(profession, level);
CREATE INDEX idx_mode_status ON registrations(mode, status);
CREATE INDEX idx_contacted_date ON registrations(contacted, contact_date);

-- Index pour les logs (recherche par date et action)
CREATE INDEX idx_logs_date_action ON activity_logs(created_at, action);
CREATE INDEX idx_logs_target ON activity_logs(target_type, target_id);

-- =============================================
-- DONNÉES DE TEST (OPTIONNEL)
-- =============================================

-- Décommentez ces lignes pour avoir des données de test
/*
INSERT INTO registrations (fullname, email, phone, profession, level, mode, goals, status, contacted) VALUES
('Awa Diallo', 'awa.diallo@email.com', '+229 97 12 34 56', 'Étudiant', 'Débutant', 'Hybride', 'Améliorer mon niveau pour mes études', 'Confirmé', TRUE),
('Marc Houessou', 'marc.houessou@email.com', '+229 96 78 90 12', 'Entrepreneur', 'Intermédiaire', 'En ligne', 'Développer mon business à l\'international', 'Confirmé', TRUE),
('Fatima Koné', 'fatima.kone@email.com', '+229 95 45 67 89', 'Professionnel', 'Élémentaire', 'Présentiel', 'Évoluer dans ma carrière professionnelle', 'En attente', FALSE),
('Ibrahim Traoré', 'ibrahim.traore@email.com', '+229 94 23 45 67', 'Chercheur d\'emploi', 'Débutant', 'En ligne', 'Améliorer mes chances d\'emploi', 'Confirmé', TRUE),
('Aïcha Sankara', 'aicha.sankara@email.com', '+229 93 56 78 90', 'Professionnel', 'Avancé', 'Hybride', 'Perfectionner mon anglais business', 'En attente', FALSE);
*/

-- =============================================
-- OPTIMISATION FINALE
-- =============================================

-- Analyser les tables pour optimiser les performances
ANALYZE TABLE registrations, admins, sessions, registration_sessions, activity_logs, system_settings;

-- =============================================
-- INFORMATION DE VERSION
-- =============================================

INSERT INTO activity_logs (action, target_type, description) VALUES
('database_creation', 'system', 'Base de données PAIILS créée avec succès - Version 1.0');

-- =============================================
-- RÉSUMÉ DE LA STRUCTURE
-- =============================================

/*
TABLES CRÉÉES:
✅ registrations - Inscriptions des étudiants (avec tous les champs)
✅ admins - Comptes administrateurs
✅ sessions - Sessions de formation
✅ registration_sessions - Liaison inscriptions/sessions
✅ activity_logs - Journalisation des activités
✅ system_settings - Paramètres configurables

VUES CRÉÉES:
✅ daily_stats - Statistiques quotidiennes
✅ profession_stats - Répartition par profession
✅ level_stats - Répartition par niveau
✅ mode_stats - Répartition par mode
✅ status_stats - Répartition par statut
✅ recent_registrations - Inscriptions récentes

TRIGGERS CRÉÉS:
✅ Mise à jour automatique du nombre de participants
✅ Logging automatique des modifications
✅ Traçabilité complète des actions

PROCÉDURES:
✅ GetCompleteStats() - Statistiques complètes
✅ CleanOldLogs() - Nettoyage des anciens logs

FONCTIONS:
✅ GenerateReference() - Génération de références uniques

UTILISATEUR PAR DÉFAUT:
👤 Username: admin
🔑 Password: admin123
📧 Email: admin@paiils.org
*/