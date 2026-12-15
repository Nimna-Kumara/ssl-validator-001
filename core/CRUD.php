<?php

require_once __DIR__ . '/DatabaseConnection.php';

class CRUD {

    private PDO $db;

    public function __construct(){
        $this->db = DatabaseConnection::getConnection();
    }

    
       /** All active domains, A to Z. */
    public function getAllDomains(): array
    {
        $stmt = $this->db->query('SELECT domain FROM domains WHERE is_active = 1 ORDER BY domain ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getAllSubjects(){
        $stmt = $this->db->query('SELECT * FROM subjects ORDER BY organization ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function insertSubject(array $subject): int{
        $sql = 'INSERT INTO subjects (country, organization, common_name)
            VALUES (:country, :organization, :common_name)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':country' => $subject['country'] ?? null,
            ':organization' => $subject['organization'] ?? null,
            ':common_name' => $subject['commonName'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    function findSubjectByCommonName(string $commonName): ?array{
        $sql = "SELECT * FROM subjects WHERE common_name = :common_name LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':common_name' => $commonName
        ]);

        $subject = $stmt->fetch(PDO::FETCH_ASSOC);

        return $subject ?: null;
    }


}

?>