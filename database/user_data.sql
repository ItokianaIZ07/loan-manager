
PRAGMA foreign_keys = ON;

-- ROLES
INSERT INTO role (label) VALUES
('ETUDIANT'),
('ENSEIGNANT'),
('RESPONSABLE_DEPARTEMENT'),
('ADMINISTRATEUR');

-- DEPARTEMENTS
INSERT INTO department (name, description) VALUES
('Informatique', 'Département informatique'),
('Gestion', 'Département gestion'),
('Mathematiques', 'Département mathématiques'),
('Electronique', 'Département électronique');

-- UTILISATEURS
-- Le hash correspond au mot de passe Test1234!
INSERT INTO user (
    username, email, password,
    first_name, last_name, phone,
    student_number, id_role, id_department, is_active
) VALUES
(
    'etudiant01', 'etudiant01@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Jean', 'Rakoto', '0341234567',
    'STD2026001', 1, 1, 1
),
(
    'etudiant02', 'etudiant02@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Sarah', 'Razanakoto', '0341234568',
    'STD2026002', 1, 1, 1
),
(
    'etudiant03', 'etudiant03@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Andry', 'Rabe', '0341234569',
    'STD2026003', 1, 2, 1
),
(
    'enseignant01', 'enseignant01@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Marie', 'Rasoanaivo', '0341234570',
    NULL, 2, 1, 1
),
(
    'enseignant02', 'enseignant02@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Paul', 'Randria', '0341234571',
    NULL, 2, 2, 1
),
(
    'responsable01', 'responsable01@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Hery', 'Rakotomalala', '0341234572',
    NULL, 3, 1, 1
),
(
    'admin01', 'admin01@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Solo', 'Andrianina', '0341234573',
    NULL, 4, 3, 1
),
(
    'etudiant04', 'etudiant04@uems.mg',
    '$2y$12$H/FJa4KsV6Uz2qJeW/1HQOAD64iYksHhpPeRsO35cjS3Z3xmDDc52',
    'Mialy', 'Ravaka', '0341234574',
    'STD2026004', 1, 3, 0
);
