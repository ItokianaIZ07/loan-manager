PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS role(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS user(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL,
    password TEXT NOT NULL,
    id_role INTEGER,
    CONSTRAINT fk_role_user FOREIGN KEY (id_role) REFERENCES role(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS category(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS equipment(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    total_quantity INTEGER NOT NULL DEFAULT 1,
    available_quantity INTEGER NOT NULL DEFAULT 1,
    archived_at TEXT DEFAULT NULL,
    id_category INTEGER,
    CONSTRAINT fk_category_equipement FOREIGN KEY (id_category) REFERENCES category(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS status(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS loan (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_equipment INTEGER NOT NULL,
    id_user INTEGER NOT NULL,
    id_status INTEGER NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 1,
    reason TEXT NOT NULL,
    borrowed_at TEXT NOT NULL,
    due_at TEXT NOT NULL,
    returned_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_loan_equipment FOREIGN KEY (id_equipment)
        REFERENCES equipment(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_loan_user FOREIGN KEY (id_user)
        REFERENCES user(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_loan_status FOREIGN KEY (id_status)
        REFERENCES status(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_loan_qty CHECK (quantity >= 1),
    CONSTRAINT chk_loan_dates CHECK (due_at >= borrowed_at)
);

