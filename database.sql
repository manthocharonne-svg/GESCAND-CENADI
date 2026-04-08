-- =====================================================
-- CENADI — Base de données Gestion des Stages
-- Version FINALE corrigée
-- Importer via phpMyAdmin : Importer > Choisir le fichier
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS plateforme_cenadi;
CREATE DATABASE plateforme_cenadi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE plateforme_cenadi;

-- =====================================================
-- TABLES
-- =====================================================

CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(255) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('student','recruiter','admin') NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name  VARCHAR(100) NOT NULL,
    phone      VARCHAR(20),
    is_active  BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email(email),
    INDEX idx_role(role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_profiles (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL UNIQUE,
    university        VARCHAR(255),
    field_of_study    VARCHAR(255),
    academic_level    ENUM('licence1','licence2','licence3','master1','master2') NOT NULL DEFAULT 'licence1',
    cv_path           VARCHAR(255),
    cover_letter_path VARCHAR(255),
    bio               TEXT,
    skills            TEXT,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recruiter_profiles (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL UNIQUE,
    company_name        VARCHAR(255) NOT NULL DEFAULT 'CENADI',
    company_address     TEXT,
    company_description TEXT,
    website             VARCHAR(255),
    logo_path           VARCHAR(255),
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE offers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id    INT NOT NULL,
    title           VARCHAR(255) NOT NULL,
    description     TEXT NOT NULL,
    requirements    TEXT,
    domain          VARCHAR(100),
    location        VARCHAR(255),
    duration_months INT,
    start_date      DATE,
    deadline        DATE,
    salary          VARCHAR(100),
    status          ENUM('active','closed','draft') DEFAULT 'active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recruiter_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status(status),
    INDEX idx_recruiter(recruiter_id),
    INDEX idx_deadline(deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    offer_id        INT NOT NULL,
    student_id      INT NOT NULL,
    status          ENUM('received','in_progress','accepted','rejected') DEFAULT 'received',
    cover_letter    TEXT,
    cv_path         VARCHAR(255),
    recruiter_notes TEXT,
    applied_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_application(offer_id, student_id),
    FOREIGN KEY (offer_id)   REFERENCES offers(id)  ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE,
    INDEX idx_status(status),
    INDEX idx_offer(offer_id),
    INDEX idx_student(student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    title        VARCHAR(255) NOT NULL,
    message      TEXT NOT NULL,
    is_read      BOOLEAN DEFAULT FALSE,
    related_type ENUM('application','offer','system') NOT NULL DEFAULT 'system',
    related_id   INT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_unread(user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- DONNEES DE TEST
-- Mot de passe de tous les comptes : password123
-- =====================================================

INSERT INTO users (email, password, role, first_name, last_name, phone) VALUES
('admin@cenadi.cm',     'password123', 'admin',     'Admin',  'CENADI',  '+237600000001'),
('jean@univ.cm',        'password123', 'student',   'Jean',   'Dupont',  '+237611111111'),
('marie@univ.cm',       'password123', 'student',   'Marie',  'Mbarga',  '+237622222222'),
('paul@univ.cm',        'password123', 'student',   'Paul',   'Nguema',  '+237633333333'),
('recruteur@cenadi.cm', 'password123', 'recruiter', 'Sophie', 'Bernard', '+237644444444');

INSERT INTO student_profiles (user_id, university, field_of_study, academic_level, bio, skills) VALUES
(2, 'Universite de Yaounde I', 'Genie Logiciel',       'master1',  'Passionne de developpement web et mobile.',         'PHP, JavaScript, MySQL, HTML/CSS, React'),
(3, 'Universite de Douala',    'Comptabilite Gestion', 'licence3', 'Etudiante rigoureuse en gestion des entreprises.',  'Excel, Comptabilite, Communication, Marketing'),
(4, 'ENSP Yaounde',            'Genie Civil',          'master2',  'Ingenieur en devenir, passionne par les travaux.',  'AutoCAD, BTP, Gestion de projets, Excel');

INSERT INTO recruiter_profiles (user_id, company_name, company_address, company_description, website) VALUES
(5, 'CENADI', 'Avenue Ahmadou Ahidjo, Yaounde, Cameroun',
'Le Centre National de Developpement de Informatique (CENADI) est un etablissement public administratif place sous la tutelle du Ministere des Finances du Cameroun.',
'https://www.cenadi.cm');

INSERT INTO offers (recruiter_id, title, description, requirements, domain, location, duration_months, start_date, deadline, status) VALUES
(5,
'Stage Developpeur Web Full-Stack',
'Le CENADI recherche un stagiaire developpeur Full-Stack. Missions : developpement PHP/MySQL, integration interfaces, participation reunions techniques, redaction documentation.',
'Licence 3 minimum en Informatique. PHP, MySQL, HTML/CSS, JavaScript requis. Rigueur et esprit equipe.',
'Informatique',
'Yaounde, CENADI',
3, '2026-04-01', '2026-12-31', 'active'),

(5,
'Stage Analyste Systemes Information',
'Le CENADI recrute un stagiaire pour appuyer analyse des processus informatiques. Missions : analyse besoins fonctionnels, redaction cahiers des charges, participation tests, suivi projets SI.',
'Master 1/2 en Informatique de Gestion ou SI. Modelisation UML/Merise appreciee. Bonne capacite redactionnelle.',
'Systemes Information',
'Yaounde, CENADI',
6, '2026-04-15', '2026-12-31', 'active'),

(5,
'Stage Assistant Administratif Informatique',
'Stage en administration pour decouvrir fonctionnement etablissement public informatique. Missions : gestion courriers et dossiers, saisie donnees, archivage numerique, projets transversaux.',
'Licence en Gestion, Administration ou Informatique. Maitrise Microsoft Office. Organisation et rigueur indispensables.',
'Administration',
'Yaounde, CENADI',
3, '2026-05-01', '2026-12-31', 'active'),

(5,
'Stage Reseaux et Securite Informatique',
'Stage pour renforcer securisation infrastructure reseau CENADI. Missions : audit configuration reseau, politiques securite, monitoring equipements, rapports techniques.',
'Licence 3 ou Master en Reseaux et Telecommunications. TCP/IP, VLAN, Firewall, Linux. Certifications Cisco ou CompTIA appreciees.',
'Reseaux',
'Yaounde, CENADI',
4, '2026-04-01', '2026-12-31', 'active');

INSERT INTO applications (offer_id, student_id, status, cover_letter) VALUES
(1, 2, 'in_progress', 'Madame Monsieur, je postule pour le stage Developpeur Web Full-Stack au CENADI. Etudiant en Master 1 Genie Logiciel, je maitrise PHP, MySQL, JavaScript et HTML/CSS. Cordialement, Jean Dupont'),
(2, 3, 'received',    'Madame Monsieur, etudiante en Licence 3 Comptabilite-Gestion, je postule pour le stage Analyste SI. Ma formation me permet analyser les besoins. Cordialement, Marie Mbarga'),
(3, 3, 'accepted',    'Bonjour, je postule pour le stage Assistant Administratif. Rigoureuse et organisee, je maitrise parfaitement Microsoft Office. Cordialement, Marie Mbarga'),
(4, 4, 'received',    'Madame Monsieur, ingenieur en formation ENSP, je suis interesse par le stage Reseaux et Securite. Mes connaissances en infrastructure reseau feront de moi un collaborateur efficace. Cordialement, Paul Nguema');

INSERT INTO notifications (user_id, title, message, is_read, related_type, related_id) VALUES
(2, 'Candidature en cours examen',   'Votre candidature pour Stage Developpeur Web Full-Stack est en cours examen par le CENADI.', 0, 'application', 1),
(2, 'Nouvelle offre disponible',     'Stage Analyste Systemes Information chez CENADI est disponible. Postulez maintenant !',      0, 'offer',       2),
(2, 'Nouvelle offre disponible',     'Stage Reseaux et Securite Informatique chez CENADI est disponible. Postulez maintenant !',   1, 'offer',       4),
(3, 'Candidature acceptee',          'Felicitations ! Votre candidature pour Stage Assistant Administratif a ete acceptee.',        0, 'application', 3),
(3, 'Candidature recue',             'Votre candidature pour Stage Analyste SI a bien ete recue par le CENADI.',                   1, 'application', 2),
(4, 'Candidature recue',             'Votre candidature pour Stage Reseaux et Securite a bien ete recue par le CENADI.',           0, 'application', 4),
(5, 'Nouvelle candidature recue',    'Jean Dupont a postule pour Stage Developpeur Web Full-Stack.',                                0, 'application', 1),
(5, 'Nouvelle candidature recue',    'Marie Mbarga a postule pour Stage Analyste Systemes Information.',                           0, 'application', 2),
(5, 'Nouvelle candidature recue',    'Marie Mbarga a postule pour Stage Assistant Administratif Informatique.',                    1, 'application', 3),
(5, 'Nouvelle candidature recue',    'Paul Nguema a postule pour Stage Reseaux et Securite Informatique.',                         0, 'application', 4);
