<?php

require_once __DIR__ . '/DatabaseConnection.php';

class App
{
    private const DOMAIN_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    /**
     * Insert a domain into the `domains` table.
     *
     * - Active duplicate  -> throws "Domain already exists."
     * - Inactive duplicate (is_active = 0) -> re-activated instead of inserted
     *
     * @throws InvalidArgumentException  invalid domain name
     * @throws RuntimeException          domain already exists
     */
    public function addDomain(string $domain, string $port): bool
    {
        $domain = strtolower(trim($domain));

        if (!preg_match(self::DOMAIN_PATTERN, $domain)) {
            throw new InvalidArgumentException('Invalid domain name.');
        }

        $stmt = $this->db->prepare('SELECT id, is_active FROM domains WHERE domain = ?');
        $stmt->execute([$domain]);
        $row = $stmt->fetch();

        if ($row) {
            if ((int) $row['is_active'] === 1) {
                throw new RuntimeException('Domain already exists.');
            }
            $update = $this->db->prepare('UPDATE domains SET is_active = 1 WHERE id = ?');
            return $update->execute([$row['id']]);
        }

        try {
            $this->db->beginTransaction();

            $insert = $this->db->prepare('INSERT INTO domains (domain, port) VALUES (?, ?)');
            $insert->execute([$domain, $port]);
            $domId = (int) $this->db->lastInsertId();

            // empty placeholder row in records; filled in on the next refresh
            $record = $this->db->prepare('INSERT INTO records (dom_id) VALUES (?)');
            $record->execute([$domId]);

            $this->db->commit();
            return true;

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // 1062 = duplicate entry
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new RuntimeException('Domain already exists.');
            }
            throw $e;
        }
    }


    public function refresh(){

    }

    /** All active domains, A to Z. */
    public function getDomains(): array
    {
        $stmt = $this->db->query('SELECT domain, port FROM domains WHERE is_active = 1 ORDER BY domain ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    function getCertificate(string $domain): array {
    $port = 443; 

    $context = stream_context_create([
        "ssl" => [
            "capture_peer_cert" => true,
            "verify_peer" => true,
            "verify_peer_name" => true,
            "peer_name" => $domain
        ]
    ]);

    // Establish HTTPS/TLS connection
    $socket = stream_socket_client(
        "ssl://$domain:$port",
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!$socket) {
        throw new RuntimeException("Connection failed: $errstr ($errno)");
    }

    // Get the certificate sent by the server
    $params = stream_context_get_params($socket);

    $certificate = $params["options"]["ssl"]["peer_certificate"];

    // Parse the X.509 certificate
    $certInfo = openssl_x509_parse($certificate);
    return $certInfo;
}


function checkValidity(array $certInfo): array {

    date_default_timezone_set("Asia/Colombo");
    $currentDateTime = date("Y-m-d H:i:s");
    $endDateTime = $certInfo["validTo_time_t"];
    $beforeDateTime = $certInfo["validFrom_time_t"];

    $currDatetime = new DateTime($currentDateTime);
    $endDatetime = (new DateTimeImmutable())->setTimestamp($endDateTime);
    $beforeDatetime = (new DateTimeImmutable())->setTimestamp($beforeDateTime);

    $result = [
        'subject'    => $certInfo["subject"]["CN"] ?? null,
        'not_before' => date("Y-m-d H:i:s", $certInfo["validFrom_time_t"]),
        'not_after'  => date("Y-m-d H:i:s", $certInfo["validTo_time_t"]),
        'validity'   => '',
        'Duration'   => '',
    ];


    if ($currDatetime < $beforeDatetime){
        $diff = $currDatetime->diff($beforeDatetime);
        $result['validity'] = 'not_yet';
        $result['Duration'] = $diff->format("%a days, %h hours, %i minutes, %s seconds");
    }elseif ($currDatetime < $endDatetime) {
        $diff = $currDatetime->diff($endDatetime);
        $result['validity'] = 'ok';
        $result['Duration'] = $diff->format("%a days, %h hours, %i minutes, %s seconds");
    }elseif ($currDatetime > $endDatetime) {
        $diff = $currDatetime->diff($endDatetime);
        $result['validity'] = 'expired';
        $result['Duration'] = $diff->format("%a days, %h hours, %i minutes, %s seconds");
    }

    return $result;
}


    /**
 * Run checkValidity() for every active domain.
 * Returns [domain => result]. One failing domain doesn't stop the rest.
 */
/**
 * Check every active domain and write the outcome to `records`
 * (one row per domain, rewritten on every refresh).
 * Returns [domain => result] for the caller.
 */
public function checkAllDomains(): array
{
    $results = [];
    $tz = new DateTimeZone('Asia/Colombo');

    // checkValidity() wording -> records.validity enum
    $validityMap = [
        'ok' => 'ok',
        'expired'   => 'expired',
        'not_yet'  => 'not_yet',
    ];

    $domains = $this->db
        ->query('SELECT id, domain FROM domains WHERE is_active = 1 ORDER BY domain ASC')
        ->fetchAll();

    $find = $this->db->prepare('SELECT id FROM records WHERE dom_id = ?');

    $updateOk = $this->db->prepare(
        'UPDATE records
            SET subject = ?, not_before = ?, not_after = ?, validity = ?, duration = ?,
                checked_at = ?, is_error = 0, last_successful_check_at = ?
          WHERE dom_id = ?'
    );

    $insertOk = $this->db->prepare(
        'INSERT INTO records
            (dom_id, subject, not_before, not_after, validity, duration,
             checked_at, is_error, last_successful_check_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)'
    );

    $updateErr = $this->db->prepare(
        'UPDATE records SET checked_at = ?, is_error = 1 WHERE dom_id = ?'
    );

    foreach ($domains as $row) {
        $domId  = (int) $row['id'];
        $domain = $row['domain'];
        $now    = (new DateTime('now', $tz))->format('Y-m-d H:i:s');

        $find->execute([$domId]);
        $exists = (bool) $find->fetchColumn();

        try {
            $certInfo = $this->getCertificate($domain);
            $result   = $this->checkValidity($certInfo);

            if (!isset($validityMap[$result['validity']])) {
                throw new RuntimeException('Unknown validity status.');
            }

            $values = [
                $result['subject'] ?? $domain,
                $result['not_before'],
                $result['not_after'],
                $validityMap[$result['validity']],
                $result['Duration'],
            ];

            if ($exists) {
                $updateOk->execute([...$values, $now, $now, $domId]);
            } else {
                $insertOk->execute([$domId, ...$values, $now, $now]);
            }

            $results[$domain] = $result;

        } catch (Throwable $e) {
            // keep the old data, only mark the failed attempt
            if ($exists) {
                $updateErr->execute([$now, $domId]);
            }
            $results[$domain] = ['error' => $e->getMessage()];
        }
    }

    return $results;
}


/** All records joined with their active domain, A to Z. */
public function getRecords(): array
{
    $sql = 'SELECT d.domain, r.subject, r.not_before, r.not_after, r.validity,
                   r.duration, r.is_error, r.checked_at, r.last_successful_check_at
              FROM records r
              JOIN domains d ON d.id = r.dom_id
             WHERE d.is_active = 1
             ORDER BY d.domain ASC';

    return $this->db->query($sql)->fetchAll();
}

/** Soft delete: hides the domain by setting is_active = 0. */
public function deleteDomain(string $domain): bool
{
    $stmt = $this->db->prepare(
        'UPDATE domains SET is_active = 0 WHERE domain = ? AND is_active = 1'
    );
    $stmt->execute([strtolower(trim($domain))]);

    if ($stmt->rowCount() === 0) {
        throw new RuntimeException('Domain not found.');
    }

    return true;
}

/** Rename an active domain in the domains table. */
    public function editDomain(string $old, string $new, int $newPort, int $oldPort): bool
    {
        $old = strtolower(trim($old));
        $new = strtolower(trim($new));

        if (!preg_match(self::DOMAIN_PATTERN, $new)) {
            throw new InvalidArgumentException('Invalid domain name.');
        }

        if ($newPort < 1 || $newPort > 65535) {
            throw new InvalidArgumentException('Invalid port.');
        }

        if ($old === $new && $oldPort === $newPort) {
            return true;   // nothing to change
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE domains SET domain = ?, port = ?
                WHERE domain = ? AND port = ? AND is_active = 1'
            );
            $stmt->execute([$new, $newPort, $old, $oldPort]);
        } catch (PDOException $e) {
            // 1062 = this domain and port are already used by another row
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new RuntimeException('That domain and port already exist.');
            }
            throw $e;
        }

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('Domain not found.');
        }

        return true;
    }



}

/**
 * Procedural wrapper so settings.php can keep calling addNewDomain($domain).
 */
function addNewDomain(string $domain, $port): bool
{
    return (new App())->addDomain($domain, $port);
}

function refresh_records(): bool
{
    (new App())->checkAllDomains();
    return true;
}

function deleteDomain(string $domain): bool
{
    return (new App())->deleteDomain($domain);
}

function editDomain(string $old, string $domain, int $port, int $oldPort): bool
{
    return (new App())->editDomain($old, $domain, $port, $oldPort);
}