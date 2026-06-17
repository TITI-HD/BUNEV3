-- =========================================================================
-- 1. TABLES UTILISATEURS ET STRUCTURES PARENTES
-- =========================================================================

CREATE TABLE IF NOT EXISTS users (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    matricule VARCHAR(100) UNIQUE,
    password TEXT NOT NULL,
    type VARCHAR(100),
    statues VARCHAR(100),
    theme VARCHAR(20) NOT NULL DEFAULT 'light',
    language VARCHAR(10) NOT NULL DEFAULT 'fr',
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS super_agent (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    matricule VARCHAR(100) UNIQUE,
    structure TEXT,
    nom TEXT,
    prenom TEXT,
    sexe VARCHAR(10),
    telephone VARCHAR(20) NULL,
    commune TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_service VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO services (nom_service) VALUES ('DSI'), ('DNCC');

CREATE TABLE IF NOT EXISTS sub_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    nom_sous_service VARCHAR(100) NOT NULL,
    UNIQUE KEY unique_sub_service (service_id, nom_sous_service),
    CONSTRAINT fk_sub_service_parent FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================================
-- 2. CRÉATION SÉCURISÉE DE LA TABLE AGENT
-- =========================================================================

CREATE TABLE IF NOT EXISTS agent (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL UNIQUE AUTO_INCREMENT,
    matricule VARCHAR(100) NOT NULL UNIQUE,
    structure VARCHAR(255),
    nom VARCHAR(150),
    prenom VARCHAR(150),
    sexe VARCHAR(10),
    telephone VARCHAR(20) NULL,
    commune VARCHAR(150),
    sigle VARCHAR(50) NULL,
    service_id INT NULL,    
    sub_service_id INT NULL,
    super_agent_id CHAR(10) NULL,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_agent_super FOREIGN KEY (super_agent_id) REFERENCES super_agent(id),
    CONSTRAINT fk_agent_service FOREIGN KEY (service_id) REFERENCES services(id),
    CONSTRAINT fk_agent_sub_service FOREIGN KEY (sub_service_id) REFERENCES sub_services(id)
) ENGINE=InnoDB;





-- =========================================================================
-- 3. GESTION DES DOSSIERS ET DEMANDES (NAISSANCE, MARIAGE, DÉCÈS)
-- =========================================================================

CREATE TABLE IF NOT EXISTS dossier (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    agent_id CHAR(10),
    noms_demandeur TEXT,
    contact TEXT,
    address TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    etat_traitement VARCHAR(100),
    KEY (number),
    CONSTRAINT fk_dossier_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS demande_naisances (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    dossier_id CHAR(10),
    agent_id CHAR(10),
    object TEXT,
    numero_acte VARCHAR(100),
    nom_enfant TEXT,
    prenom_enfant TEXT,
    sexe VARCHAR(10),
    lieux_naissance TEXT,
    date_naissance DATE,
    type_demande VARCHAR(100),
    cec TEXT,
    date_de_lacte DATE,
    nom_pere TEXT,
    nom_mere TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    chemin_scan TEXT,
    KEY (number),
    CONSTRAINT fk_nais_dossier FOREIGN KEY (dossier_id) REFERENCES dossier(id),
    CONSTRAINT fk_nais_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS demande_mariage (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    dossier_id CHAR(10),
    agent_id CHAR(10),
    object TEXT,
    numero_acte VARCHAR(100),
    noms_epoux TEXT,
    date_naiss_epoux DATE,
    lieu_epoux TEXT,
    nationalite_epoux TEXT,
    noms_pere_epoux TEXT,
    noms_mere_epoux TEXT,
    noms_epouse TEXT,
    date_naiss_epouse DATE,
    lieu_epouse TEXT,
    nationalite_epouse TEXT,
    noms_pere_epouse TEXT,
    noms_mere_epouse TEXT,
    regime VARCHAR(100),
    lieu_mariage TEXT,
    date_mariage DATE,
    date_acte DATE,
    centre_etat TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    chemin_scan TEXT,
    KEY (number),
    CONSTRAINT fk_mar_dossier FOREIGN KEY (dossier_id) REFERENCES dossier(id),
    CONSTRAINT fk_mar_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS demande_deces (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    dossier_id CHAR(10),
    agent_id CHAR(10),
    object TEXT,
    numero_acte VARCHAR(100),
    noms_decede TEXT,
    prenom_decede TEXT,
    date_naiss DATE,
    date_deces DATE,
    lieu_deces TEXT,
    lieu_naiss TEXT,
    sexe VARCHAR(10),
    noms_pere TEXT,
    noms_mere TEXT,
    date_acte DATE,
    centre_etat TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    chemin_scan TEXT,
    KEY (number),
    CONSTRAINT fk_dec_dossier FOREIGN KEY (dossier_id) REFERENCES dossier(id),
    CONSTRAINT fk_dec_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- =========================================================================
-- 4. TABLES DE LOGIQUE, SUIVI ET SESSIONS
-- =========================================================================

CREATE TABLE IF NOT EXISTS coter (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    super_agent_id CHAR(10),
    vers_agent_id CHAR(10),
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (number),
    CONSTRAINT fk_coter_super FOREIGN KEY (super_agent_id) REFERENCES super_agent(id),
    CONSTRAINT fk_coter_vers FOREIGN KEY (vers_agent_id) REFERENCES users(id) -- <-- Le mot FOREIGN a été rajouté ici
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS action_sur_dossier (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    agent_id CHAR(10),
    type_action VARCHAR(100),
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dossier_id CHAR(10),
    preceder TEXT,
    KEY (number),
    CONSTRAINT fk_action_agent_dossier FOREIGN KEY (agent_id) REFERENCES users(id),
    CONSTRAINT fk_action_dossier FOREIGN KEY (dossier_id) REFERENCES dossier(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS session (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    agent_id CHAR(10),
    start_date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    stop_date_heur TIMESTAMP NULL,
    KEY (number),
    CONSTRAINT fk_session_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS actions (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    `table` VARCHAR(100) NOT NULL,
    agent_id CHAR(10) NOT NULL,
    type_action VARCHAR(100) NOT NULL,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    objet_id CHAR(10) NOT NULL,
    precede CHAR(10),
    KEY (number),
    CONSTRAINT fk_actions_global_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- =========================================================================
-- 5. PIÈCES JOINTES ET PRODUCTIONS (PDF)
-- =========================================================================

CREATE TABLE IF NOT EXISTS piece_jointe_naissance (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    demande_id CHAR(10),
    user_id CHAR(10),
    type_piece VARCHAR(100),
    chemin_scan TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (number),
    CONSTRAINT fk_pj_nais_demande FOREIGN KEY (demande_id) REFERENCES demande_naisances(id),
    CONSTRAINT fk_pj_nais_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS piece_jointe_deces (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    demande_id CHAR(10),
    agent_id CHAR(10),
    type_piece VARCHAR(100),
    chemin_scan TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (number),
    CONSTRAINT fk_pj_dec_demande FOREIGN KEY (demande_id) REFERENCES demande_deces(id),
    CONSTRAINT fk_pj_dec_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS piece_jointe_marriage (
    id CHAR(10) PRIMARY KEY,
    number INT NOT NULL AUTO_INCREMENT,
    demande_id CHAR(10),
    agent_id CHAR(10),
    type_piece VARCHAR(100),
    chemin_scan TEXT,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (number),
    CONSTRAINT fk_pj_mar_demande FOREIGN KEY (demande_id) REFERENCES demande_mariage(id),
    CONSTRAINT fk_pj_mar_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productions_naissances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id CHAR(10) NOT NULL,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    chemin_pdf TEXT NOT NULL,
    CONSTRAINT fk_prod_nais_demande FOREIGN KEY (demande_id) REFERENCES demande_naisances(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productions_mariage (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id CHAR(10) NOT NULL,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    chemin_pdf TEXT NOT NULL,
    CONSTRAINT fk_prod_mar_demande FOREIGN KEY (demande_id) REFERENCES demande_mariage(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productions_deces (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id CHAR(10) NOT NULL,
    date_heur TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    chemin_pdf TEXT NOT NULL,
    CONSTRAINT fk_prod_dec_demande FOREIGN KEY (demande_id) REFERENCES demande_deces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================================
-- 6. EXÉCUTION DES MISES À JOUR DE STRUCTURES (PROCÉDURES)
-- =========================================================================

DELIMITER //

-- Procédure pour les statuts de demandes
CREATE PROCEDURE AddStatusColumnIfMissing()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'demande_naisances' AND COLUMN_NAME = 'status' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE demande_naisances ADD COLUMN status VARCHAR(50) DEFAULT 'En attente' AFTER chemin_scan;
    END IF;

    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'demande_mariage' AND COLUMN_NAME = 'status' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE demande_mariage ADD COLUMN status VARCHAR(50) DEFAULT 'En attente' AFTER chemin_scan;
    END IF;

    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'demande_deces' AND COLUMN_NAME = 'status' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE demande_deces ADD COLUMN status VARCHAR(50) DEFAULT 'En attente' AFTER chemin_scan;
    END IF;
END //

-- Procédure pour la table agent
CREATE PROCEDURE FixAgentColumnsIfMissing()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'agent' AND COLUMN_NAME = 'telephone' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE agent ADD COLUMN telephone VARCHAR(20) NULL AFTER sexe;
    END IF;

    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'agent' AND COLUMN_NAME = 'matricule' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE agent ADD COLUMN matricule VARCHAR(100) NOT NULL UNIQUE AFTER telephone;
    END IF;

    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'agent' AND COLUMN_NAME = 'sigle' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE agent ADD COLUMN sigle VARCHAR(50) NULL AFTER commune;
    END IF;

    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'agent' AND COLUMN_NAME = 'service_id' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE agent ADD COLUMN service_id INT NULL AFTER sigle;
    END IF;

    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'agent' AND COLUMN_NAME = 'sub_service_id' AND TABLE_SCHEMA = DATABASE()
    ) THEN
        ALTER TABLE agent ADD COLUMN sub_service_id INT NULL AFTER service_id;
    END IF;
END //

DELIMITER ;

-- Lancement des procédures de contrôle
CALL AddStatusColumnIfMissing();
CALL FixAgentColumnsIfMissing();

-- Nettoyage des procédures
DROP PROCEDURE IF EXISTS AddStatusColumnIfMissing;
DROP PROCEDURE IF EXISTS FixAgentColumnsIfMissing;