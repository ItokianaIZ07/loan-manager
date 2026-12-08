PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS role(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS department (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE IF NOT EXISTS user(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    phone TEXT,
    student_number TEXT UNIQUE,
    id_role INTEGER NOT NULL,
    id_department INTEGER,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_role_user FOREIGN KEY (id_role) REFERENCES role(id) ON DELETE RESTRICT,
    CONSTRAINT fk_department_user FOREIGN KEY (id_department) REFERENCES department(id) ON DELETE SET NULL,
    CONSTRAINT chk_is_active CHECK (is_active IN (0, 1))
);

CREATE TABLE IF NOT EXISTS category(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS equipment(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    purchase_date TEXT,
    purchase_price REAL,
    archived_at TEXT DEFAULT NULL,
    id_category INTEGER,
    CONSTRAINT chk_equipment_price CHECK (purchase_price >= 0),
    CONSTRAINT fk_category_equipement FOREIGN KEY (id_category) REFERENCES category(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS equipment_unit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_equipment INTEGER NOT NULL,
    condition TEXT NOT NULL DEFAULT 'BON',
    status TEXT NOT NULL DEFAULT 'DISPONIBLE',
    CONSTRAINT chk_unit_condition
        CHECK (condition IN (
            'NEUF',
            'BON',
            'ENDOMMAGE',
            'HORS_SERVICE'
        )),
    CONSTRAINT chk_unit_status
        CHECK (status IN (
            'DISPONIBLE',
            'EMPRUNTE',
            'MAINTENANCE',
            'RETIRE'
        )),
    CONSTRAINT fk_unit_equipment
        FOREIGN KEY (id_equipment)
        REFERENCES equipment(id)
        ON DELETE RESTRICT,
    CONSTRAINT uq_unit_equipment
    UNIQUE (id, id_equipment)
);

CREATE TABLE IF NOT EXISTS request_status(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

INSERT OR IGNORE INTO request_status (name) VALUES
    ('EN_ATTENTE'),
    ('ACCEPTEE'),
    ('REFUSEE'),
    ('ANNULEE');

CREATE TABLE IF NOT EXISTS loan_request (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    id_status INTEGER NOT NULL,
    reason TEXT NOT NULL,
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    desired_borrow_date TEXT NOT NULL,
    expected_return_date TEXT NOT NULL,
    rejection_reason TEXT,
    CONSTRAINT chk_request_dates
        CHECK (expected_return_date > desired_borrow_date),
    CONSTRAINT fk_request_user
        FOREIGN KEY (id_user)
        REFERENCES user(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_request_status
        FOREIGN KEY (id_status)
        REFERENCES request_status(id)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS loan_request_item (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_request INTEGER NOT NULL,
    id_equipment INTEGER NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 1,
    CONSTRAINT chk_request_item_quantity
        CHECK (quantity >= 1),
    CONSTRAINT uq_request_equipment
        UNIQUE (id_request, id_equipment),
    FOREIGN KEY (id_request)
        REFERENCES loan_request(id)
        ON DELETE RESTRICT,
    FOREIGN KEY (id_equipment)
        REFERENCES equipment(id)
        ON DELETE RESTRICT,
    CONSTRAINT uq_request_item_equipment
        UNIQUE (id, id_equipment)
);

CREATE TABLE IF NOT EXISTS loan_status (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE
);

INSERT OR IGNORE INTO loan_status (label) VALUES
    ('EN_COURS'),
    ('TERMINE');

CREATE TABLE IF NOT EXISTS loan (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_request INTEGER NOT NULL UNIQUE,
    id_status INTEGER NOT NULL,
    borrowed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_loan_dates
        CHECK (due_at > borrowed_at),
    CONSTRAINT fk_loan_request
        FOREIGN KEY (id_request)
        REFERENCES loan_request(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_loan_status
        FOREIGN KEY (id_status)
        REFERENCES loan_status(id)
        ON DELETE RESTRICT
);
CREATE TABLE IF NOT EXISTS loan_item (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_loan INTEGER NOT NULL,
    id_request_item INTEGER NOT NULL,
    id_equipment INTEGER NOT NULL,
    id_equipment_unit INTEGER NOT NULL,
    notes TEXT,
    CONSTRAINT uq_loan_item_unit
    UNIQUE (id_loan, id_equipment_unit),
    CONSTRAINT fk_loan_item_loan
        FOREIGN KEY (id_loan)
        REFERENCES loan(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_loan_item_request_item
        FOREIGN KEY (id_request_item, id_equipment)
        REFERENCES loan_request_item(id, id_equipment)
        ON DELETE RESTRICT,
    CONSTRAINT fk_loan_item_equipment_unit
        FOREIGN KEY (id_equipment_unit, id_equipment)
        REFERENCES equipment_unit(id, id_equipment)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS return_record (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_loan INTEGER NOT NULL,
    returned_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    general_notes TEXT,
    CONSTRAINT fk_return_loan
        FOREIGN KEY (id_loan)
        REFERENCES loan(id)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS return_item (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_return INTEGER NOT NULL,
    id_loan_item INTEGER NOT NULL UNIQUE,
    condition_on_return TEXT NOT NULL,
    notes TEXT,
    CONSTRAINT chk_return_condition
        CHECK (condition_on_return IN (
            'NEUF',
            'BON',
            'ENDOMMAGE',
            'HORS_SERVICE'
        )),
    CONSTRAINT fk_return_item_record
        FOREIGN KEY (id_return)
        REFERENCES return_record(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_return_item_loan_item
        FOREIGN KEY (id_loan_item)
        REFERENCES loan_item(id)
        ON DELETE RESTRICT
);