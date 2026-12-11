<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function baseSelect(): string
    {
        return "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.phone, u.student_number,
                       u.id_role, r.label AS role_label,
                       u.id_department, d.name AS department_name,
                       u.is_active, u.created_at
                FROM " . TableNames::USER . " u
                INNER JOIN " . TableNames::ROLE . " r ON r.id = u.id_role
                LEFT JOIN " . TableNames::DEPARTMENT . " d ON d.id = u.id_department";
    }

    public function save(
        string $username,
        string $email,
        string $password,
        string $firstName,
        string $lastName,
        ?string $phone = null,
        ?string $studentNumber = null,
        ?int $idRole = null,
        ?int $idDepartment = null,
        bool $active = true
    ): int|false {
        if ($this->existsByUsername($username) || $this->existsByEmail($email)) {
            return false;
        }
        if ($studentNumber !== null && $studentNumber !== '' && $this->existsByStudentNumber($studentNumber)) {
            return false;
        }

        if ($idRole === null) {
            $roleStmt = $this->db->prepare(
                "SELECT id FROM " . TableNames::ROLE . " WHERE label = :label LIMIT 1"
            );
            $roleStmt->execute([':label' => 'ETUDIANT']);
            $roleId = $roleStmt->fetchColumn();
            if ($roleId === false) {
                return false;
            }
            $idRole = (int) $roleId;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::USER . "
                    (username, email, password, first_name, last_name, phone, student_number, id_role, id_department, is_active)
                 VALUES
                    (:username, :email, :password, :first_name, :last_name, :phone, :student_number, :id_role, :id_department, :is_active)"
            );
            $stmt->execute([
                ':username'       => trim($username),
                ':email'          => trim($email),
                ':password'       => password_hash($password, PASSWORD_DEFAULT),
                ':first_name'     => trim($firstName),
                ':last_name'      => trim($lastName),
                ':phone'          => ($phone !== null && trim($phone) !== '') ? trim($phone) : null,
                ':student_number' => ($studentNumber !== null && trim($studentNumber) !== '') ? trim($studentNumber) : null,
                ':id_role'        => $idRole,
                ':id_department'  => $idDepartment,
                ':is_active'      => $active ? 1 : 0,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    /** Connexion par username ou email. Refuse les comptes désactivés. */
    public function verifyCredentials(string $identifier, string $password): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.email, u.password, u.first_name, u.last_name,
                    u.id_role, r.label AS role_label, u.id_department, u.is_active
             FROM " . TableNames::USER . " u
             INNER JOIN " . TableNames::ROLE . " r ON r.id = u.id_role
             WHERE (u.username = :identifier OR u.email = :identifier)
             LIMIT 1"
        );
        $stmt->execute([':identifier' => trim($identifier)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::USER . "
                SET password = :password
                WHERE id = :id"
            );
            $stmt->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id' => $userId
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function verifyCurrentPassword(int $userId, string $plainPassword): bool
    {
        $stmt = $this->db->prepare("SELECT password FROM " . TableNames::USER . " WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) && password_verify($plainPassword, $hash);
    }

    public function updateUsername(int $userId, string $username): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE " . TableNames::USER . " SET username = :username WHERE id = :id");
            return $stmt->execute([':username' => trim($username), ':id' => $userId]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateProfile(
        int $userId,
        string $email,
        string $firstName,
        string $lastName,
        ?string $phone,
        ?string $studentNumber,
        ?int $idDepartment
    ): bool {
        if ($this->existsForAnotherUser('email', $email, $userId)) {
            return false;
        }

        if (
            $studentNumber !== null &&
            trim($studentNumber) !== '' &&
            $this->existsForAnotherUser('student_number', $studentNumber, $userId)
        ) {
            return false;
        }
        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::USER . "
                 SET email = :email, first_name = :first_name, last_name = :last_name,
                     phone = :phone, student_number = :student_number, id_department = :id_department
                 WHERE id = :id"
            );
            return $stmt->execute([
                ':email'          => trim($email),
                ':first_name'     => trim($firstName),
                ':last_name'      => trim($lastName),
                ':phone'          => ($phone !== null && trim($phone) !== '') ? trim($phone) : null,
                ':student_number' => ($studentNumber !== null && trim($studentNumber) !== '') ? trim($studentNumber) : null,
                ':id_department'  => $idDepartment,
                ':id'             => $userId,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateAccount(
        int $userId,
        string $username,
        string $email,
        string $firstName,
        string $lastName,
        ?string $phone,
        ?string $studentNumber,
        int $roleId,
        ?int $departmentId,
        bool $active
    ): bool {
        if ($userId < 1 ||
            $this->existsForAnotherUser('username', $username, $userId) ||
            $this->existsForAnotherUser('email', $email, $userId) ||
            ($studentNumber !== null && $studentNumber !== '' &&
                $this->existsForAnotherUser('student_number', $studentNumber, $userId))) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::USER . "
                 SET username = :username, email = :email, first_name = :first_name,
                     last_name = :last_name, phone = :phone, student_number = :student_number,
                     id_role = :id_role, id_department = :id_department, is_active = :is_active
                 WHERE id = :id"
            );
            $stmt->execute([
                ':username' => trim($username),
                ':email' => trim($email),
                ':first_name' => trim($firstName),
                ':last_name' => trim($lastName),
                ':phone' => ($phone !== null && trim($phone) !== '') ? trim($phone) : null,
                ':student_number' => ($studentNumber !== null && trim($studentNumber) !== '')
                    ? trim($studentNumber)
                    : null,
                ':id_role' => $roleId,
                ':id_department' => $departmentId,
                ':is_active' => $active ? 1 : 0,
                ':id' => $userId,
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateRole(int $userId, int $idRole): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE " . TableNames::USER . " SET id_role = :id_role WHERE id = :id");
            return $stmt->execute([':id_role' => $idRole, ':id' => $userId]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function setActive(int $userId, bool $active): bool {
        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::USER . "
                SET is_active = :active
                WHERE id = :id"
            );
            $stmt->execute([
                ':active' => $active ? 1 : 0,
                ':id' => $userId
            ]);
            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            return false;
        }
    }

    public function getAll(): array
    {
        $stmt = $this->db->query($this->baseSelect() . " ORDER BY u.id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getPaginated(
        array $filters = [],
        int $page = 1,
        int $perPage = 10
    ): array {
        $page = max(1, $page);
        $perPage = in_array($perPage, [5, 10, 20, 50], true)
            ? $perPage
            : 10;

        $where = [];
        $params = [];

        // Recherche globale
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $where[] = "(
                u.username LIKE :search_username
                OR u.first_name LIKE :search_first_name
                OR u.last_name LIKE :search_last_name
                OR u.email LIKE :search_email
                OR u.student_number LIKE :search_student
            )";

            $keyword = '%' . $search . '%';

            $params['search_username'] = $keyword;
            $params['search_first_name'] = $keyword;
            $params['search_last_name'] = $keyword;
            $params['search_email'] = $keyword;
            $params['search_student'] = $keyword;
        }

        if (!empty($filters['role_id'])) {
            $where[] = "u.id_role = :role_id";
            $params['role_id'] = (int) $filters['role_id'];
        }

        if (!empty($filters['department_id'])) {
            $where[] = "u.id_department = :department_id";
            $params['department_id'] = (int) $filters['department_id'];
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $where[] = "u.is_active = :is_active";
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = !empty($where)
            ? ' WHERE ' . implode(' AND ', $where)
            : '';

        $countSql = "
            SELECT COUNT(*)
            FROM " . TableNames::USER . " u
            $whereSql
        ";

        $countStmt = $this->db->prepare($countSql);

        foreach ($params as $key => $value) {
            $countStmt->bindValue(
                ':' . $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT
                u.id,
                u.username,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                u.student_number,
                u.id_role,
                u.id_department,
                u.is_active,
                u.created_at,
                r.label AS role_label,
                d.name AS department_name
            FROM " . TableNames::USER . " u
            INNER JOIN " . TableNames::ROLE . " r
                ON r.id = u.id_role
            LEFT JOIN " . TableNames::DEPARTMENT . " d
                ON d.id = u.id_department
            $whereSql
            ORDER BY u.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                ':' . $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return [
            'users' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages
        ];
    }


    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect() . " WHERE u.id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function existsForAnotherUser(
        string $column,
        string $value,
        int $userId
    ): bool {
        $allowedColumns = ['username', 'email', 'student_number'];

        if (!in_array($column, $allowedColumns, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
            FROM " . TableNames::USER . "
            WHERE $column = :value AND id != :id"
        );

        $stmt->execute([
            ':value' => trim($value),
            ':id' => $userId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function existsByUsername(string $username): bool
    {
        return $this->exists('username', trim($username));
    }

    public function existsByEmail(string $email): bool
    {
        return $this->exists('email', trim($email));
    }

    public function existsByStudentNumber(string $studentNumber): bool
    {
        return $this->exists('student_number', trim($studentNumber));
    }

    private function exists(string $column, string $value): bool
    {
        // $column est toujours une constante interne (jamais une entrée utilisateur)
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::USER . " WHERE $column = :value");
        $stmt->execute([':value' => $value]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
