<?php

require_once __DIR__ . '/CRUD.php';
require_once __DIR__ . '/SSLChecker.php';

class System {

    private CRUD $db;

    public function __construct() {
        $this->db = new CRUD();
    }

    public function printAllDomains(){
        $doms = $this->db->getAllDomains();
        print_r($doms);
    }

    public function refresh() {

        $domains = $this->db->getAllDomains();
        foreach($domains as $domain){
            $sslChecker = new SSLChecker($domain);
            try {
                $params = $sslChecker->getParams();
                print_r($params);
            }
            catch (RuntimeException $e) {
                //echo $e->getMessage();
            }
            
        }
    }

    public function getChain(){
        $sslChecker = new SSLChecker("sci.pdn.ac.lk");
        $chain = $sslChecker-> getSubjects();

        print_r($chain);
    }

    public function getSubjects(){
        $sslChecker = new SSLChecker("sciims.pdn.ac.lk");
        $subjects = $sslChecker->getSubjects();

        foreach($subjects as $subject){
            $exist = $this->db->findSubjectByCommonName($subject['commonName']);
            if (!$exist){
                $this->db->insertSubject($subject);
            }
        }
        print_r($subjects);
    }

}

$app = new System();
$app->getSubjects();

?>