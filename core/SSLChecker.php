<?php

class SSLChecker {

    private array $domain;
    private array $params;

    public function __construct(array $domain){
        $this->domain = $domain;
        $this->domain_name = $domain['domain'];
        $this->domain_port = $domain['port'];
        $this->params = $this->getParams($this->domain);
    }

    public function getParams() {
        // 1. Configure SSL context
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'capture_peer_cert_chain' => true,

                'verify_peer' => false,
                'verify_peer_name' => false,

                'SNI_enabled' => true,
                'peer_name' => $this->domain_name
            ]
        ]);

        // 2. Establish SSL connection
        $socket = @stream_socket_client(
            "ssl://{$this->domain_name}:{$this->domain_port}",
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );


        if ($socket === false) {
            throw new RuntimeException("Connection failed for {$this->domain['domain']}: {$errstr} ({$errno})");
        }

        // 3. Get all SSL context parameters
        $params = stream_context_get_params($socket);

        fclose($socket);

        return $params;
    }


    public function getServerCertificate(): array{
        $peerCertificate = $this->params['options']['ssl']['peer_certificate'] ?? [];;
        $serverCertificate = openssl_x509_parse($peerCertificate);
        return $serverCertificate;
    }


    public function getCertificateChain(): array {
        $peerCertificateChain = $this->params['options']['ssl']['peer_certificate_chain'] ?? [];;
        $certificateChain = [];

        foreach($peerCertificateChain as $cert){
            $info = openssl_x509_parse($cert);
            $certificateChain[] = $info;
        }
        return $certificateChain;
    }

    public function getSubjects(){
        $peerCertificateChain = $this->params['options']['ssl']['peer_certificate_chain'] ?? [];
        $subjects = [];

        foreach($peerCertificateChain as $cert){
            $info = openssl_x509_parse($cert);
            $subject = [];
            $subject['country'] = $info['subject']['C'] ?? null;
            $subject['organization'] = $info['subject']['O'] ?? null;
            $subject['commonName'] = $info['subject']['CN'];
            $subjects[] = $subject;
        }
        return $subjects;
    }

    public function getSginature(array $certificate): array {

        $signature = [];

        $signature['nid'] = $certificate['signatureTypeNID'];
        $signature['short_name'] = $certificate['signatureTypeSN'];
        $signature['long_name'] = $certificate['signatureTypeLN'];

        return $signature;
    }


}

// $c = new SSLChecker("vet-temp.pdn.ac.lk");
// $params = $c->getParams();

// foreach($params['options']['ssl']['peer_certificate_chain'] as $certificate ){
//     echo "-------------------------------";
//     $info = openssl_x509_parse($certificate);
//     print_r($info['subject']);
// }

// $cert= $params['options']['ssl']['peer_certificate'];
// $certInfo = openssl_x509_parse($cert);
// print_r($certInfo);


?>