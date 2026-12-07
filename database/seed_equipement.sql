PRAGMA foreign_keys = ON;

-- 1. Catégories de test
INSERT OR IGNORE INTO category (name) VALUES
    ('Informatique'),
    ('Audio-Visuel'),
    ('Réseau & Labo'),
    ('Outillage');

-- 2. Équipements de test (récupération dynamique des IDs via sous-requêtes)
INSERT INTO equipment (name, purchase_date, purchase_price, archived_at, id_category) VALUES
    (
        'Ordinateur portable ThinkPad T14',
        '2025-03-15',
        1150.00,
        NULL,
        (SELECT id FROM category WHERE name = 'Informatique')
    ),
    (
        'Écran externe 24 pouces Full HD',
        '2025-06-10',
        189.99,
        NULL,
        (SELECT id FROM category WHERE name = 'Informatique')
    ),
    (
        'Caméra hybride Sony Alpha + trépied',
        '2024-11-20',
        1420.50,
        NULL,
        (SELECT id FROM category WHERE name = 'Audio-Visuel')
    ),
    (
        'Micro-cravate sans fil double émetteur',
        '2025-09-02',
        249.00,
        NULL,
        (SELECT id FROM category WHERE name = 'Audio-Visuel')
    ),
    (
        'Switch manageable 8 ports Gigabit',
        '2025-01-18',
        95.00,
        NULL,
        (SELECT id FROM category WHERE name = 'Réseau & Labo')
    ),
    (
        'Multimètre numérique + kit sondes',
        '2024-08-05',
        64.50,
        NULL,
        (SELECT id FROM category WHERE name = 'Outillage')
    ),
    (
        'Câble HDMI 2.1 (lot don interne)',
        '2026-01-12',
        0.00,
        NULL,
        NULL
    ),
    (
        'Ancien vidéoprojecteur VGA (hors service)',
        '2021-05-10',
        320.00,
        '2026-02-01 09:30:00',
        (SELECT id FROM category WHERE name = 'Audio-Visuel')
    );