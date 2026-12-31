<?php

require_once __DIR__ . '/CRUD.php';
require_once __DIR__ . '/SSLChecker.php';
date_default_timezone_set('Asia/Colombo');

class System {

    private CRUD $db;

    public function __construct() {
        $this->db = new CRUD();
    }

    public function prepareCertificateData(array $certInfo): array{
        // Extract Subject Common Name
        $subjectCN = $certInfo['subject']['CN'] ?? null;

        // Extract Issuer Common Name
        $issuerCN = $certInfo['issuer']['CN'] ?? null;

        // Find subject and issuer IDs
        $subject = $subjectCN
            ? $this->db->findSubjectByCommonName($subjectCN)
            : null;

        $issuer = $issuerCN
            ? $this->db->findSubjectByCommonName($issuerCN)
            : null;

        // Extract Subject Alternative Names
        $san = [];

        $sanString = $certInfo['extensions']['subjectAltName'] ?? '';

        if (!empty($sanString)) {
            preg_match_all('/DNS:([^,\s]+)/', $sanString, $matches);
            $san = $matches[1];
        }

        return [
            'serial_number' => $certInfo['serialNumber'] ?? null,

            'subject_id' => $subject['id'] ?? null,

            'issuer_id' => $issuer['id'] ?? null,

            'version' => $certInfo['version'] ?? null,

            'not_before' => isset($certInfo['validFrom_time_t'])
                ? gmdate('Y-m-d H:i:s', $certInfo['validFrom_time_t'])
                : null,

            'not_after' => isset($certInfo['validTo_time_t'])
                ? gmdate('Y-m-d H:i:s', $certInfo['validTo_time_t'])
                : null,

            'subjectAlternativeName' => $san
        ];
    }


    public function handleSubject(SSLChecker $sslChecker){
        $subjects = $sslChecker->getSubjects();
        foreach($subjects as $subject){
            $exist = $this->db->findSubjectByCommonName($subject['commonName']);
            if (!$exist){
                $this->db->insertSubject($subject);
            }
        }
    }


    public function handleSignature(array $certificate): int{
        $exist = $this->db->findSignatureTypeByNID($certificate['signatureTypeNID']);
        if(!$exist){
            $signature = [];

            $signature['nid'] = $certificate['signatureTypeNID'];
            $signature['short_name'] = $certificate['signatureTypeSN'];
            $signature['long_name'] = $certificate['signatureTypeLN'];

            $id = $this->db->insertSignatureType($signature);     

            return $id;
        }

        return $exist["id"];
            
    }


    public function getSubjectAlternativeNames(array $certificate): array
    {
        $sanString = $certificate['extensions']['subjectAltName'] ?? '';

        if (empty($sanString)) {
            return [];
        }
        // Extract DNS names
        preg_match_all('/DNS:([^,\s]+)/', $sanString, $matches);

        return $matches[1] ?? [];
    }

    public function handleSANs(array $sans, int $certId) {
        foreach($sans as $san){
            $exist = $this->db->findSANByCertIdAndName($certId, $san);
            if(!$exist) {
                $this->db->insertSAN($certId, $san);
            }
        }
    }

    public function handleCertificate(SSLChecker $sslChecker): int{
        $certificateChain = $sslChecker->getCertificateChain();
        foreach($certificateChain as $certificate){
            $exist = $this->db->findCertificateBySerialNumber($certificate['serialNumber']);
            $certificateObj = $this->prepareCertificateData($certificate);

            // handle signature
            $signatureId = $this->handleSignature($certificate);
            $certificateObj["signature_type"]= $signatureId;

            

            if($exist){  
                $this->db->updateCertificateBySerialNumber($certificateObj['serial_number'], $certificateObj);

                // handle SANs
                $sans = $this->getSubjectAlternativeNames($certificate);
                $this->handleSANs($sans, $exist['id']);

                return $exist['id'];
            }
            else {
                $id = $this->db->insertCertificate($certificateObj);
                $sans = $this->getSubjectAlternativeNames($certificate);
                $this->handleSANs($sans, $id);

                return $id;
            }

            
        } 
    }


    public function getRecords(): array {

        $records = [];

        $active_domains = $this->db->getActiveDomains();

        $today = new DateTime('today');

        foreach($active_domains as $domain){

            $certificate = null;

            if (!empty($domain['certificate_id'])) {
            $certificate = $this->db->getCertificateById($domain['certificate_id']);
            }

            // Default values
            $subject_name = null;
            $not_before = null;
            $not_after = null;
            $validity = 'Unknown';
            $duration = null;
            $port = $domain['port'];

            if ($certificate) {

            // Get subject common name
            $subject_name = $this->db->getSubjectCommonNameById($certificate['subject_id']);

            $not_before = $certificate['not_before'];
            $not_after = $certificate['not_after'];

            // Convert certificate dates into DateTime objects
            $start_date = new DateTime($not_before);
            $expiry_date = new DateTime($not_after);

            // Determine certificate validity
                if ($start_date > $today) {

                    $validity = 'Not Yet';

                    $interval = $today->diff($start_date);

                    $duration = $interval->days . ' days';

                } elseif ($expiry_date < $today) {

                    $validity = 'Expired';

                    $interval = $expiry_date->diff($today);

                    $duration = $interval->days . ' days ago';

                } elseif ($expiry_date > $today) {

                    $validity = 'OK';

                    $interval = $today->diff($expiry_date);

                    $duration = $interval->days . ' days remaining';
                }

                
            } else {
                $validity = 'Error';
            }

            // Construct record
            $records[] = [
                'id' => $domain['id'],
                'is_error' => (bool) $domain['is_error'],
                'last_successful_check_at' => $domain['last_successful_check_at'],
                'domain' => $domain['domain'],
                'port' => $domain['port'],
                'subject' => $subject_name,
                'not_before' => $not_before,
                'not_after' => $not_after,
                'validity' => $validity,
                'duration' => $duration
            ];

        }

        return $records;
    }


    public function getDomainData(int $id) {

        $domain = $this->db->getDomainById($id);
        $domain_name = $domain['domain'];

        $common_name = null;
        $organization = null;
        $sans = null;
        $issuer_common_name = null;
        $issuer_organization = null;
        $status = "Error";
        $start_ts = null;
        $expiry_ts = null;

        
        if ($domain['certificate_id']) {

            $certificate = $this->db->getCertificateById($domain['certificate_id']);

            $subject = $this->db->getSubjectById($certificate['subject_id']);
            $common_name = $subject['common_name'];
            $organization = $subject['organization'];
            $sans = $this->db->getSANsByCertificateId($certificate['id']);

            $issuer = $this->db->getSubjectById($certificate['issuer_id']);
            $issuer_common_name = $issuer['common_name'];
            $issuer_organization = $issuer['organization'];

            $start_date  = $certificate['not_before'];
            $expiry_date = $certificate['not_after'];

            $toTimestamp = static function ($value): int {
                return is_numeric($value) ? (int) $value : (new DateTimeImmutable($value, new DateTimeZone('UTC')))->getTimestamp();
            };

            $start_d  = $toTimestamp($start_date);
            $expiry_d = $toTimestamp($expiry_date);

            $now = time();
            $status = $now < $start_d ? 'Not Yet' : ($now > $expiry_d ? 'Expired' : 'OK');

            $start_ts  = gmdate('Y-m-d H:i:s', $toTimestamp($start_date));
            $expiry_ts = gmdate('Y-m-d H:i:s', $toTimestamp($expiry_date));
        }

        return [
            "domain" => $domain_name,
            "common_name" => $common_name,
            "organization" => $organization,
            "sans" => $sans,
            "issuer_common_name" => $issuer_common_name,
            "issuer_organization" => $issuer_organization,
            "status" => $status,
            'not_before'         => $start_ts,
            'not_after'          => $expiry_ts,
        ];

    }

    public function refreshDB(){

        $domains = $this->db->getAllDomains();

        foreach($domains as $domain){

            try {
                $sslChecker = new SSLChecker($domain);
                $this->handleSubject($sslChecker);
                $certId = $this->handleCertificate($sslChecker);

                $this->db->updateDomainCertificate($domain['domain'], $certId, date('Y-m-d H:i:s'), false);
                
            } catch (Throwable $e) {
                $this->db->setIsErrorByDomain($domain['domain'], true);
                error_log(
                    "Failed to refresh {$domain['domain']}: " . $e->getMessage()
                );

                continue;
            }

            
        }
    }


    /** Rename an active domain in the domains table. */
    public function editDomain(string $old, string $new): bool
    {
        $old = strtolower(trim($old));
        $new = strtolower(trim($new));

        if (!preg_match(self::DOMAIN_PATTERN, $new)) {
            throw new InvalidArgumentException('Invalid domain name.');
        }

        if ($old === $new) {
            return true;   // nothing to change
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE domains SET domain = ? WHERE domain = ? AND is_active = 1'
            );
            $stmt->execute([$new, $old]);
        } catch (PDOException $e) {
            // 1062 = the new name is already used by another row
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new RuntimeException('That domain already exists.');
            }
            throw $e;
        }

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('Domain not found.');
        }

        return true;
    }

}

$app = new System();
$app->refreshDB();

?>