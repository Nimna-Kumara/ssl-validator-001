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
                (serial_number, signature_type, subject_id, issuer_id, version, not_before, not_after)
                VALUES
                (:serial_number, :signature_type, :subject_id, :issuer_id, :version, :not_before, :not_after)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':serial_number' => $certificate['serial_number'],
            ':signature_type' => $certificate['signature_type'],
            ':subject_id'      => $certificate['subject_id'],
            ':issuer_id'       => $certificate['issuer_id'],
            ':version'         => $certificate['version'],
            ':not_before'      => $certificate['not_before'],
            ':not_after'       => $certificate['not_after']
        ]);

        return (int) $this->db->lastInsertId();
    }


    function findCertificateBySerialNumber(string $serial_number): ?array{
        $sql = "SELECT * FROM certificates
                WHERE serial_number = :serial_number
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':serial_number' => $serial_number
        ]);

        $certificate = $stmt->fetch(PDO::FETCH_ASSOC);

        return $certificate ?: null;
    }

    function updateCertificateBySerialNumber(string $serial_number, array $certificate): bool{
        $sql = "UPDATE certificates SET
                    signature_type = :signature_type,
                    subject_id = :subject_id,
                    issuer_id = :issuer_id,
                    version = :version,
                    not_before = :not_before,
                    not_after = :not_after
                WHERE serial_number = :serial_number";


        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':signature_type'      => $certificate['signature_type'],
            ':subject_id'      => $certificate['subject_id'],
            ':issuer_id'       => $certificate['issuer_id'],
            ':version'         => $certificate['version'],
            ':not_before'      => $certificate['not_before'],
            ':not_after'       => $certificate['not_after'],
            ':serial_number' => $serial_number
        ]);
    }


    public function insertSignatureType(array $signature): int
{
        $sql = "INSERT INTO signature_type (nid, short_name, long_name) VALUES (:nid, :short_name, :long_name)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':nid' => $signature['nid'],
            ':short_name' => $signature['short_name'],
            ':long_name' => $signature['long_name']
        ]);

        return $this->db->lastInsertId();
    }


    public function findSignatureTypeByNID(string $nid): ?array
    {
        $sql = "SELECT * FROM signature_type
                WHERE nid = :nid
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nid' => $nid
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }


    public function findSANByCertIdAndName(int $certificateId, string $san): ?array
    {
        $sql = "SELECT * FROM subject_alternative_names
                WHERE certificate_id = :certificate_id
                AND san = :san
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':certificate_id' => $certificateId,
            ':san' => $san
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }


    public function insertSAN(int $certificateId, string $san): bool
    {
        $sql = "INSERT INTO subject_alternative_names
                (certificate_id, san)
                VALUES (:certificate_id, :san)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':certificate_id' => $certificateId,
            ':san' => $san
        ]);
    }


    public function updateDomainCertificate(
    string $domain,
    ?int $certificateId,
    string $lastSuccessfulCheckAt,
    bool $isError
    ): bool {

        $sql = "UPDATE domains
                SET certificate_id = :certificate_id,
                    last_successful_check_at = :last_successful_check_at,
                    is_error = :is_error
                WHERE domain = :domain";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':certificate_id' => $certificateId,
            ':last_successful_check_at' => $lastSuccessfulCheckAt,
            ':is_error' => (int) $isError,
            ':domain' => $domain
        ]);
    }


    public function setIsErrorByDomain(string $domain, bool $isError): bool{
         $sql = "UPDATE domains
                SET is_error = :is_error
                WHERE domain = :domain";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':is_error' => (int) $isError,
            ':domain' => $domain
        ]);
    }


    function getActiveDomains(): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM domains WHERE is_active = :active");
            $stmt->execute([':active' => 1]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getActiveDomains failed: ' . $e->getMessage());
            return null;
        }
    }


    function getCertificateById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM certificates WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : $result;
    }


    function getSubjectCommonNameById(int $id): ?string
    {
        $stmt = $this->db->prepare("SELECT common_name FROM subjects WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetchColumn();
        return $result === false ? null : $result;
    }

    function getSubjectById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM subjects WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : $result;
    }

    function getDomainById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM domains WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : $result;
    }

    function getSANsByCertificateId(int $certificateId): array
    {
        $stmt = $this->db->prepare("SELECT san FROM subject_alternative_names WHERE certificate_id = :cid");
        $stmt->execute([':cid' => $certificateId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    

}

?>