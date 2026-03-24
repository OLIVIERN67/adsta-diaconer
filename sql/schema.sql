-- Member Management System Database Schema v2.1
DROP DATABASE IF EXISTS mms_db;
CREATE DATABASE mms_db;
USE mms_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE coordinators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lastname VARCHAR(100) NOT NULL,
    firstname VARCHAR(100),
    phone_number VARCHAR(20),
    status ENUM('Active', 'Absent', 'Transferred', 'Not Available') DEFAULT 'Active',
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE member_group (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    group_id INT NOT NULL,
    role ENUM('Member', 'Leader') DEFAULT 'Member',
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE transfer_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    from_group_id INT NOT NULL,
    to_group_id INT NOT NULL,
    transfer_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reason TEXT
) ENGINE=MyISAM;

-- System users
INSERT INTO users (username, password, role) VALUES ('admin', 'admin123', 'admin');

-- Coordinators
INSERT INTO coordinators (name, phone) VALUES
('OLIVIER NDIHOKUBWAYO', '0786718716'),
('NYIRABIZIMANA CONNSESSA', NULL);

-- Groups
INSERT INTO groups (name, description) VALUES
('Team 1', 'Diaconer Team 1'),
('Team 2', 'Diaconer Team 2'),
('Y1', 'Year 1 Group'),
('Y2', 'Year 2 Group');

-- Members
INSERT INTO members (lastname, phone_number, status) VALUES
('FURAHA',       '0784976849', 'Active'),
('CLENIE',       '0784081261', 'Active'),
('DENYS',        '0780679441', 'Active'),
('PASCALINE',    '0793747703', 'Active'),
('FABIOLA',      '0793657916', 'Active'),
('FLATERINITE',  '0799384207', 'Active'),
('JONSON',       '0782899086', 'Active'),
('CLAUDINE',     '0790627593', 'Active'),
('FABRICE',      '0732123109', 'Active'),
('DIVINE Y1',    '0791513757', 'Active'),
('NAOMIE',       '0793231190', 'Active'),
('FLORENCE',     '0787700365', 'Active'),
('BOSCO',        '0738834708', 'Active'),
('NADINE',       '0783328706', 'Active'),
('CLEMENT',      '0790078524', 'Active'),
('REBECCA',      '0794275000', 'Active'),
('KEVIN',        '0738381849', 'Active'),
('ADELINE',      '0791790866', 'Active'),
('NGOGA',        '0735554455', 'Active'),
('NOELLA',       '0793611801', 'Active'),
('SAMUEL',       '0799395233', 'Active'),
('DIVINE Y2',    '0788276897', 'Active'),
('DANIEL',       '0792520929', 'Active'),
('YVETTE',       '0782149260', 'Active');

-- Assign members to groups with roles
-- Team 1 (group 1): FURAHA is Leader
INSERT INTO member_group (member_id, group_id, role) VALUES
(1,  1, 'Leader'),
(2,  1, 'Member'),
(3,  1, 'Member'),
(4,  1, 'Member'),
(5,  1, 'Member'),
(6,  1, 'Member'),
(13, 1, 'Member'),
(14, 1, 'Member'),
(15, 1, 'Member'),
(16, 1, 'Member'),
(17, 1, 'Member'),
(18, 1, 'Member');

-- Team 2 (group 2): JONSON is Leader
INSERT INTO member_group (member_id, group_id, role) VALUES
(7,  2, 'Leader'),
(8,  2, 'Member'),
(9,  2, 'Member'),
(11, 2, 'Member'),
(12, 2, 'Member'),
(19, 2, 'Member'),
(20, 2, 'Member'),
(21, 2, 'Member'),
(23, 2, 'Member'),
(24, 2, 'Member');

-- Y1 (group 3): DIVINE Y1 is Leader
INSERT INTO member_group (member_id, group_id, role) VALUES
(10, 3, 'Leader');

-- Y2 (group 4): DIVINE Y2 is Leader
INSERT INTO member_group (member_id, group_id, role) VALUES
(22, 4, 'Leader');
