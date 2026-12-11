PRAGMA foreign_keys = ON;

-- ============================================================
-- Données de base — Gestionnaire de matériel & prêts
-- Mot de passe de TOUS les comptes : password123
-- À exécuter UNE fois, après db.sql, sur une base vide.
-- ============================================================

-- Référentiels ------------------------------------------------
INSERT INTO role (id, label) VALUES
 (1, 'ETUDIANT'),
 (2, 'ENSEIGNANT'),
 (3, 'RESPONSABLE_MATERIEL'),
 (4, 'ADMINISTRATEUR');

INSERT INTO department (id, name, description) VALUES
 (1, 'Informatique',  'Département d''informatique et de réseaux'),
 (2, 'Gestion',       'Département de gestion et de commerce'),
 (3, 'Communication', 'Département de communication et d''audiovisuel'),
 (4, 'Sciences',      'Département des sciences et laboratoires');

INSERT INTO category (id, name) VALUES
 (1, 'Informatique'),
 (2, 'Audiovisuel'),
 (3, 'Sonorisation'),
 (4, 'Laboratoire');

INSERT OR IGNORE INTO request_status (id, name) VALUES
 (1, 'EN_ATTENTE'),
 (2, 'ACCEPTEE'),
 (3, 'REFUSEE');

INSERT OR IGNORE INTO loan_status (id, label) VALUES
 (1, 'EN_COURS'),
 (2, 'TERMINE');

-- Utilisateurs ------------------------------------------------
INSERT INTO user (id, username, email, password, first_name, last_name, phone, student_number, id_role, id_department, is_active, created_at) VALUES
 (1, 'admin',  'admin@universite.mg',  '$2b$12$vfMMsIjehslJ3poA4PLWVe3FXgS.g0TpmeppV/3Q6.pl388JorEc6', 'Admin',  'Système',      NULL,            NULL,           4, NULL, 1, '2026-09-01 08:00:00'),
 (2, 'hery',   'hery@universite.mg',   '$2b$12$vfMMsIjehslJ3poA4PLWVe3FXgS.g0TpmeppV/3Q6.pl388JorEc6', 'Hery',   'Rasoanaivo',   '034 11 111 11', NULL,           3, 1,    1, '2026-09-01 08:05:00'),
 (3, 'aina',   'aina@universite.mg',   '$2b$12$vfMMsIjehslJ3poA4PLWVe3FXgS.g0TpmeppV/3Q6.pl388JorEc6', 'Aina',   'Rakoto',       '034 22 222 22', 'ETU-2026-001', 1, 1,    1, '2026-09-10 09:00:00'),
 (4, 'miora',  'miora@universite.mg',  '$2b$12$vfMMsIjehslJ3poA4PLWVe3FXgS.g0TpmeppV/3Q6.pl388JorEc6', 'Miora',  'Andry',        '033 33 333 33', NULL,           2, 3,    1, '2026-09-10 09:10:00'),
 (5, 'faly',   'faly@universite.mg',   '$2b$12$vfMMsIjehslJ3poA4PLWVe3FXgS.g0TpmeppV/3Q6.pl388JorEc6', 'Faly',   'Randria',      '032 44 444 44', 'ETU-2026-002', 1, 2,    1, '2026-09-12 10:00:00');

-- Équipements -------------------------------------------------
INSERT INTO equipment (id, name, purchase_date, purchase_price, archived_at, id_category) VALUES
 (1, 'Ordinateur portable HP ProBook', '2025-02-15', 2500000, NULL, 1),
 (2, 'Vidéoprojecteur Epson',          '2025-03-10', 1800000, NULL, 2),
 (3, 'Appareil photo Canon',           '2025-04-20', 3200000, NULL, 2),
 (4, 'Microphone sans fil',            '2025-05-05',  450000, NULL, 3),
 (5, 'Kit Arduino',                    '2025-06-18',  180000, NULL, 4);

-- Exemplaires (unités) ----------------------------------------
INSERT INTO equipment_unit (id, id_equipment, condition, status) VALUES
 (1,  1, 'BON',       'DISPONIBLE'),
 (2,  1, 'BON',       'EMPRUNTE'),     -- loan 1
 (3,  1, 'NEUF',      'DISPONIBLE'),
 (4,  1, 'BON',       'DISPONIBLE'),
 (5,  1, 'NEUF',      'DISPONIBLE'),
 (6,  2, 'BON',       'EMPRUNTE'),     -- loan 2 (en retard)
 (7,  2, 'BON',       'DISPONIBLE'),   -- rendu (loan 3)
 (8,  2, 'NEUF',      'DISPONIBLE'),
 (9,  3, 'BON',       'DISPONIBLE'),
 (10, 3, 'ENDOMMAGE', 'MAINTENANCE'),  -- rendu abîmé (loan 3)
 (11, 4, 'BON',       'EMPRUNTE'),     -- loan 2 (en retard)
 (12, 4, 'BON',       'DISPONIBLE'),
 (13, 4, 'NEUF',      'DISPONIBLE'),
 (14, 5, 'NEUF',      'DISPONIBLE'),
 (15, 5, 'NEUF',      'DISPONIBLE');

-- Demandes ----------------------------------------------------
INSERT INTO loan_request (id, id_user, id_status, reason, requested_at, desired_borrow_date, expected_return_date, rejection_reason) VALUES
 (1, 3, 2, 'Travaux pratiques de programmation',          '2026-11-30 09:15:00', '2026-12-02', '2026-12-10', NULL),
 (2, 4, 2, 'Cours magistral et sonorisation de la salle', '2026-11-28 14:00:00', '2026-12-01', '2026-12-05', NULL),
 (3, 5, 2, 'Reportage photo et projection de soutenance', '2026-11-18 11:30:00', '2026-11-20', '2026-11-24', NULL),
 (4, 3, 1, 'Préparation de présentation de projet',        '2026-12-04 16:20:00', '2026-12-08', '2026-12-12', NULL),
 (5, 5, 1, 'Événement du club photo',                      '2026-12-06 10:00:00', '2026-12-09', '2026-12-11', NULL),
 (6, 3, 3, 'Atelier de groupe',                            '2026-11-24 08:45:00', '2026-11-25', '2026-11-29', 'Quantité demandée supérieure au stock disponible');

INSERT INTO loan_request_item (id, id_request, id_equipment, quantity) VALUES
 (1, 1, 1, 1),
 (2, 2, 2, 1),
 (3, 2, 4, 1),
 (4, 3, 2, 1),
 (5, 3, 3, 1),
 (6, 4, 1, 2),
 (7, 4, 3, 1),
 (8, 5, 3, 1),
 (9, 6, 1, 3);

-- Prêts -------------------------------------------------------
INSERT INTO loan (id, id_request, id_status, borrowed_at, due_at, created_at) VALUES
 (1, 1, 1, '2026-12-02 08:30:00', '2026-12-10 17:00:00', '2026-12-02 08:30:00'),
 (2, 2, 1, '2026-12-01 09:00:00', '2026-12-05 17:00:00', '2026-12-01 09:00:00'),
 (3, 3, 2, '2026-11-20 08:30:00', '2026-11-24 17:00:00', '2026-11-20 08:30:00');

INSERT INTO loan_item (id, id_loan, id_request_item, id_equipment, id_equipment_unit, notes) VALUES
 (1, 1, 1, 1, 2,  NULL),
 (2, 2, 2, 2, 6,  NULL),
 (3, 2, 3, 4, 11, NULL),
 (4, 3, 4, 2, 7,  NULL),
 (5, 3, 5, 3, 10, NULL);

-- Retours -----------------------------------------------------
INSERT INTO return_record (id, id_loan, returned_at, general_notes) VALUES
 (1, 3, '2026-11-24 10:15:00', 'Retour complet, un appareil à vérifier');

INSERT INTO return_item (id, id_return, id_loan_item, condition_on_return, notes) VALUES
 (1, 1, 4, 'BON',       NULL),
 (2, 1, 5, 'ENDOMMAGE', 'Objectif rayé, envoyé en maintenance');
