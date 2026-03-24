-- Migration: Add role column to member_group + coordinators table
-- Run this in phpMyAdmin if you already imported the old schema
-- (No need to drop/recreate the whole database)

USE mms_db;

-- 1. Add role column to member_group
ALTER TABLE member_group 
ADD COLUMN role ENUM('Member', 'Leader') DEFAULT 'Member' 
AFTER group_id;

-- 2. Create coordinators table
CREATE TABLE IF NOT EXISTS coordinators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

-- 3. Insert coordinators (only if table is empty)
INSERT INTO coordinators (name, phone)
SELECT 'OLIVIER NDIHOKUBWAYO', '0786718716' 
WHERE NOT EXISTS (SELECT 1 FROM coordinators LIMIT 1);

INSERT INTO coordinators (name, phone)
SELECT 'NYIRABIZIMANA CONNSESSA', NULL
WHERE NOT EXISTS (SELECT 1 FROM coordinators WHERE name = 'NYIRABIZIMANA CONNSESSA');

-- 4. Assign default leaders per group
--    (Sets the first member of each group as Leader if no leader exists)
UPDATE member_group mg
JOIN (
    SELECT MIN(id) as min_id, group_id 
    FROM member_group 
    GROUP BY group_id
) first_in_group ON mg.id = first_in_group.min_id
SET mg.role = 'Leader'
WHERE NOT EXISTS (
    SELECT 1 FROM member_group mg2 
    WHERE mg2.group_id = mg.group_id AND mg2.role = 'Leader'
);
