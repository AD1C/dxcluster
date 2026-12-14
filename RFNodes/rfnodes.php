<?php
// RF Nodes Directory - displays active nodes that have an RF value.

require_once __DIR__ . '/../telnet/adif.php';
require_once('/home/ad1ccus1/db_config.php');

$dbh = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$dbh) {
    error_log('RF Nodes Directory database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('The RF Nodes Directory is temporarily unavailable. Please try again later.');
}

mysqli_set_charset($dbh, 'utf8mb4');

$query = "SELECT Node, RF, City, State, Grid, ADIF
          FROM dxcluster
          WHERE Active = 'Yes'
            AND RF IS NOT NULL
            AND RF REGEXP '[0-9]'
          ORDER BY Node";

$result = mysqli_query($dbh, $query);
if (!$result) {
    error_log('RF Nodes Directory query failed: ' . mysqli_error($dbh));
    http_response_code(500);
    mysqli_close($dbh);
    exit('The RF Nodes Directory is temporarily unavailable. Please try again later.');
}

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Match the Web Nodes Directory: resolve the ADIF entity and its prefix.
    $entity = $dxcc[(int)$row['ADIF']] ?? '';
    $separator = strpos($entity, ' - ');
    $parts = ($separator === false) ? ['', ''] : explode(' - ', $entity, 2);
    $row['Prefix'] = $parts[0];
    $row['Country'] = $entity;

    $city = trim((string)($row['City'] ?? ''));
    $state = trim((string)($row['State'] ?? ''));
    $row['CityState'] = ($city !== '' && $state !== '')
        ? $city . ', ' . $state
        : ($city !== '' ? $city : $state);

    $rows[] = $row;
}

mysqli_free_result($result);
mysqli_close($dbh);

// Sort by DXCC entity prefix, then by node callsign, matching Web Nodes.
usort($rows, static function ($a, $b) {
    $prefixOrder = strcasecmp($a['Prefix'], $b['Prefix']);
    return ($prefixOrder !== 0) ? $prefixOrder : strcasecmp($a['Node'], $b['Node']);
});
?>
<?php
$site_page_title = 'RF NODES DIRECTORY';
$site_current_page = 'rf';
$site_page_css = 'css/rfnodes.css';
include __DIR__ . '/../page_start.php';
?>

<main class="rf-nodes-content site-content">
  <p class="rf-nodes-intro">The following active DX cluster nodes have an RF frequency or description entered in the database. The RF information is displayed as supplied by each node.</p>

  <p class="rf-nodes-count"><?php echo count($rows); ?> RF node<?php echo count($rows) === 1 ? '' : 's'; ?> listed.</p>

  <?php if (count($rows) > 0): ?>
  <div class="rf-nodes-table-wrap">
    <table class="directory-table rf-nodes-table">
      <thead>
        <tr>
          <th scope="col">Node</th>
          <th scope="col">RF Frequency (MHz)</th>
          <th scope="col">City, State</th>
          <th scope="col">Grid</th>
        </tr>
      </thead>

      <tbody>
<?php
        $lastCountry = null;
        $nodeRowNumber = 0;
        foreach ($rows as $row):
            if ($row['Country'] !== $lastCountry):
        ?>
        <tr class="rf-node-entity">
          <th class="directory-entity" scope="rowgroup" colspan="4"><?php echo h($row['Country']); ?></th>
        </tr>

<?php
                $lastCountry = $row['Country'];
            endif;
            $nodeRowNumber++;
            $rowClass = ($nodeRowNumber % 2 === 0) ? ' class="rf-node-even"' : '';
        ?>
        <tr<?php echo $rowClass; ?>>
          <td class="rf-node-call"><?php echo h($row['Node']); ?></td>
          <td><?php echo h($row['RF']); ?></td>
          <td><?php echo h($row['CityState']); ?></td>
          <td><?php echo h($row['Grid']); ?></td>
        </tr>

<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p class="rf-nodes-empty">There are currently no active nodes with RF information listed.</p>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/../page_end.php'; ?>
