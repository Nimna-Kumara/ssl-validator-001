<?php

require_once __DIR__ . '/CRUD.php';
require_once __DIR__ . '/SSLChecker.php';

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

    public function handleCertificate(SSLChecker $sslChecker){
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
            }
            else {
                $id = $this->db->insertCertificate($certificateObj);
                $sans = $this->getSubjectAlternativeNames($certificate);
                $this->handleSANs($sans, $id);
            }

            
        } 
    }

    public function refreshDB(){

        $domains = $this->db->getAllDomains();

        foreach($domains as $domain){

            try {
                $sslChecker = new SSLChecker($domain);
                $this->handleSubject($sslChecker);
                $this->handleCertificate($sslChecker);
                //[TODO]: Hanle SANs
            } catch (Throwable $e) {

                error_log(
                    "Failed to refresh {$domain}: " . $e->getMessage()
                );

            continue;
    }

            
        }
    }

}

$app = new System();
$app->refreshDB();

?>