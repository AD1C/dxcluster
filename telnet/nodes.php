<?php

// nodes.php

header('Content-Type: application/json; charset=utf-8');

// Always return JSON.
function respond($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'error' => 'POST required'], 405);
}

// Load configuration.
$config = require '/home/ad1ccus1/config.php';

// Authenticate client.
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $matches) ||
    empty($config['api_token']) ||
    !hash_equals($config['api_token'], $matches[1])) {
    respond(['success' => false, 'error' => 'Unauthorized'], 401);
}

// Read JSON request.
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(['success' => false, 'error' => 'Invalid JSON'], 400);
}

try {
    // Connect to MySQL.
    $dbh = new PDO(
        $config['dsn'],
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    $action = $input['action'] ?? '';

    switch ($action) {

        // Look up a callsign by index
        case 'lookup_by_index':

            $index = strtoupper(trim($input['index'] ?? ''));

            if ($index === '') {
                respond(['success' => false, 'error' => 'Missing index'], 400);
            }

            $sth = $dbh->prepare(
                'SELECT `Index`, `Node`
                 FROM dxcluster
                 WHERE `Index` = ?'
            );

            $sth->execute([$index]);

            $node = $sth->fetch();

            respond([
                'success' => true,
                'node' => $node ?: null
            ]);

        // Look up a node by node callsign
        case 'lookup_by_node':

            $node_name = strtoupper(trim($input['node'] ?? ''));

            if ($node_name === '') {
                respond(['success' => false, 'error' => 'Missing node'], 400);
            }

            $sth = $dbh->prepare(
                'SELECT *
                 FROM dxcluster
                 WHERE Node = ?'
            );

            $sth->execute([$node_name]);

            $node = $sth->fetch();

            respond([
                'success' => true,
                'node' => $node ?: null
            ]);

        // Add a new node.
        case 'add':

            $callsign = strtoupper(trim($input['callsign'] ?? ''));
            $name = trim($input['name'] ?? '');

            if ($callsign === '' || $name === '') {
                respond(['success' => false, 'error' => 'Missing fields'], 400);
            }

            $sth = $dbh->prepare(
                'INSERT INTO dxcluster (callsign, name)
                 VALUES (?, ?)'
            );

            $sth->execute([$callsign, $name]);

            respond([
                'success' => true,
                'message' => 'Node added'
            ]);

        // Update an existing node.
        case 'update':

            $callsign = strtoupper(trim($input['callsign'] ?? ''));
            $name = trim($input['name'] ?? '');

            if ($callsign === '' || $name === '') {
                respond(['success' => false, 'error' => 'Missing fields'], 400);
            }

            $sth = $dbh->prepare(
                'UPDATE dxcluster
                 SET name = ?
                 WHERE callsign = ?'
            );

            $sth->execute([$name, $callsign]);

            respond([
                'success' => true,
                'updated' => $sth->rowCount()
            ]);

        // download the database
        case 'list':

            $sth = $dbh->query(
                'SELECT `Index`, Node, Address, Port, Login, Software, Email,
                 Active, LastActive, DaysInactive
                 FROM dxcluster
                 ORDER BY `Node`'
            );

            $nodes = $sth->fetchAll();

            respond([
                'success' => true,
                'count' => count($nodes),
                'nodes' => $nodes
            ]);

        // download the database (active only)
        case 'list_active':

            $sth = $dbh->query(
                "SELECT `Index`, Node, Address, Port, Login, Software, Email,
                 Active, LastActive, DaysInactive
                 FROM dxcluster
                 WHERE Active = 'Yes'
                 ORDER BY `Node`"
            );

            $nodes = $sth->fetchAll();

            respond([
                'success' => true,
                'count' => count($nodes),
                'nodes' => $nodes
            ]);

        // update the database
        case 'update_activity':

            $updates = $input['updates'] ?? [];

            if (!is_array($updates)) {
                respond(['success' => false, 'error' => 'Invalid updates'], 400);
            }

            $sth = $dbh->prepare(
                "UPDATE dxcluster
         SET LastActive = CASE
                 WHEN ? = 1 THEN CURDATE()
                 ELSE LastActive
             END,
             DaysInactive = CASE
                 WHEN ? = 1 THEN 0
                 ELSE COALESCE(DaysInactive, 0) + 1
             END
         WHERE `Index` = ?"
            );

            $dbh->beginTransaction();

            try {
                $updated = 0;

                foreach ($updates as $item) {

                    if (!is_array($item) ||
                        !isset($item['index']) ||
                        !array_key_exists('accessible', $item) ||
                        !in_array($item['accessible'], [0, 1], true)) {

                        throw new Exception('Invalid update record');
                    }

                    $index = filter_var(
                        $item['index'],
                        FILTER_VALIDATE_INT
                    );

                    if ($index === false || $index <= 0) {
                        throw new Exception('Invalid Index');
                    }

                    $accessible = $item['accessible'];

                    $sth->execute([
                        $accessible,
                        $accessible,
                        $index
                    ]);

                    $updated += $sth->rowCount();
                }

                $dbh->commit();

                respond([
                    'success' => true,
                    'updated' => $updated
                ]);

            } catch (Throwable $e) {

                if ($dbh->inTransaction()) {
                    $dbh->rollBack();
                }

                // Log details on the server, not to the remote client.
                error_log('Database API error: ' . $e->getMessage());

                respond([
                    'success' => false,
                    'error' => 'Database operation failed'
                ], 500);
            }

        // set a node's Active status
        case 'set_node_active':

            $index = filter_var(
                $input['index'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($index === false || $index === null || $index <= 0) {
                respond(['success' => false, 'error' => 'Invalid Index'], 400);
            }

            if (!array_key_exists('active', $input) ||
                !in_array($input['active'], [0, 1], true)) {
                respond(['success' => false, 'error' => 'Invalid Active parameter'], 400);
            }

            $active = $input['active'];
            $active_value = $active ? 'Yes' : 'No';

            $sth = $dbh->prepare(
                "UPDATE dxcluster
                 SET Active = ?
                 WHERE `Index` = ?"
            );

            $sth->execute([
                $active_value,
                $index
            ]);

            respond([
                'success' => true,
                'updated' => $sth->rowCount(),
                'active'  => $active_value
            ]);

        // Update a node's email address.
        case 'update_email':

            $index = filter_var(
                $input['index'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ( ($index === false) || ($index === null) || ($index <= 0) ) {
                respond(['success' => false, 'error' => 'Invalid Index'], 400);
            }

            $old_email = $input['old_email'] ?? null;
            $new_email = $input['new_email'] ?? null;

            if ( !is_string($old_email) || !is_string($new_email) ) {
                respond(['success' => false, 'error' => 'Invalid email parameters'], 400);
            }

            $old_email = trim($old_email);
            $new_email = trim($new_email);

            if ( ($old_email === '') || ($new_email === '') ) {
                respond(['success' => false, 'error' => 'Missing email addresses'], 400);
            }

            if ( !filter_var($new_email, FILTER_VALIDATE_EMAIL) ) {
                respond(['success' => false, 'error' => 'Invalid new email address'], 400);
}
            // Verify that the existing email still matches.
            $sth = $dbh->prepare(
                'SELECT Email
                 FROM dxcluster
                 WHERE `Index` = ?'
            );

            $sth->execute([$index]);

            $node = $sth->fetch();

            if ( !$node ) {
                respond(['success' => false, 'error' => 'Node not found'], 404);
            }

            if ( strcasecmp((string)$node['Email'], $old_email) !== 0) {
                respond([
                    'success' => false,
                    'error' => 'Existing email does not match'
                ], 409);
            }

            $sth = $dbh->prepare(
                'UPDATE dxcluster
                 SET Email = ?
                 WHERE `Index` = ?
                   AND Email = ?'
            );

            $sth->execute([
                $new_email,
                $index,
                $old_email
            ]);

            respond([
                'success' => true,
                'updated' => $sth->rowCount()
            ]);

        // Delete a node.
        case 'delete':

            $index = filter_var(
                $input['index'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($index === false || $index === null || $index <= 0) {
                respond(['success' => false, 'error' => 'Invalid Index'], 400);
            }

            $sth = $dbh->prepare(
                'DELETE FROM dxcluster
                 WHERE `Index` = ?'
            );

            $sth->execute([$index]);

            if ($sth->rowCount() !== 1) {
                respond(['success' => false, 'error' => 'Node not found'], 404);
            }

            respond([
                'success' => true,
                'deleted' => 1
            ]);

        // default trap
        default:
            respond(['success' => false, 'error' => 'Unknown action'], 400);
    }

} catch (PDOException $e) {

    // Log details on the server, not to the remote client.
    error_log('Database API error: ' . $e->getMessage());

    respond([
        'success' => false,
        'error' => 'Database operation failed'
    ], 500);
}
