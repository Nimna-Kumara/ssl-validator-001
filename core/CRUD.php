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

    function insertCertificate(array $certificate): int{
        $sql = "INSERT INTO certificates
                (serialNumberHex, subject_id, issuer_id, version, not_before, not_after)
                VALUES
                (:serialNumberHex, :subject_id, :issuer_id, :version, :not_before, :not_after)";

        $stmt = $this->db->prepare($sql);

        print_r($certificate);

        $stmt->execute([
            ':serialNumberHex' => $certificate['serialNumberHex'],
            ':subject_id'      => $certificate['subject_id'],
            ':issuer_id'       => $certificate['issuer_id'],
            ':version'         => $certificate['version'],
            ':not_before'      => $certificate['not_before'],
            ':not_after'       => $certificate['not_after']
        ]);

        return (int) $this->db->lastInsertId();
    }


    function findCertificateBySerialNumber(string $serialNumberHex): ?array{
        $sql = "SELECT * FROM certificates
                WHERE serialNumberHex = :serialNumberHex
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':serialNumberHex' => $serialNumberHex
        ]);

        $certificate = $stmt->fetch(PDO::FETCH_ASSOC);

        return $certificate ?: null;
    }

    function updateCertificateBySerialNumber(string $serialNumberHex, array $certificate): bool{
        $sql = "UPDATE certificates SET
                    subject_id = :subject_id,
                    issuer_id = :issuer_id,
                    version = :version,
                    not_before = :not_before,
                    not_after = :not_after
                WHERE serialNumberHex = :serialNumberHex";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':subject_id'      => $certificate['subject_id'],
            ':issuer_id'       => $certificate['issuer_id'],
            ':version'         => $certificate['version'],
            ':not_before'      => $certificate['not_before'],
            ':not_after'       => $certificate['not_after'],
            ':serialNumberHex' => $serialNumberHex
        ]);
    }

}

?>