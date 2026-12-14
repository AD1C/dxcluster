<?php
// Combined Web DX Cluster links and active Web Nodes Directory.
// Database query and row preparation are retained from webnodes.php.
require_once __DIR__ . '/../telnet/adif.php';
require_once('/home/ad1ccus1/db_config.php');

$dbh = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$dbh) {
    error_log('Web Nodes Directory database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('The Web Nodes Directory is temporarily unavailable. Please try again later.');
}

mysqli_set_charset($dbh, 'utf8mb4');

$query = "SELECT Node, Login, City, State, Grid, ADIF
          FROM dxcluster
          WHERE Active = 'Yes'
            AND Login IS NOT NULL
            AND LOWER(Login) LIKE '%http%'
          ORDER BY Node";

$result = mysqli_query($dbh, $query);

if (!$result) {
    error_log('Web Nodes Directory query failed: ' . mysqli_error($dbh));
    http_response_code(500);
    mysqli_close($dbh);
    exit('The Web Nodes Directory is temporarily unavailable. Please try again later.');
}

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$rows = [];

while ($row = mysqli_fetch_assoc($result)) {
    // adif.php maps the numeric ADIF entity code to a prefix and country,
    // formatted as "prefix - country name".
    $entity = $dxcc[(int)$row['ADIF']] ?? '';
    $separator = strpos($entity, ' - ');
    $parts = ($separator === false) ? ['', ''] : explode(' - ', $entity, 2);
    $row['Prefix'] = $parts[0];
    // Display the complete ADIF entity string in the Country column.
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

// Sort by the DXCC entity prefix, then by node callsign.
usort($rows, static function ($a, $b) {
    $prefixOrder = strcasecmp($a['Prefix'], $b['Prefix']);
    return ($prefixOrder !== 0) ? $prefixOrder : strcasecmp($a['Node'], $b['Node']);
});
?>

<?php
$site_page_title = 'WEB CLUSTERS';
$site_current_page = 'webcluster';
$site_page_css = 'css/webcluster.css';
include __DIR__ . '/../page_start.php';
?>

<main class="site-content">


<h2 class="cluster-section-title">Standalone Web Clusters</h2>

<div class="cluster-list">
  <a href="https://arcluster.org/webcluster/">AR-WebCluster</a>
  <a href="https://dj8rz.de/">DJ8RZ</a>
  <a href="https://dxdata.io/">DX Data</a>
  <a href="https://www.dxsummit.fi/#/">DX Summit</a>
  <a href="https://www.dxfuncluster.com/">DXFun Web Cluster</a>
  <a href="https://dxheat.com/dxc/">DX Heat</a>
  <a href="http://www.dxscape.com/">DXSCAPE</a>
  <a href="http://www.dxwatch.com/dx">DXWATCH.COM</a>
  <a href="https://cluster.f5len.org/">F5LEN</a>
  <a href="https://dx.prgm.org/">Hamcloud</a>
  <a href="https://www.hamqth.com/dxcluster.php">HamQTH</a>
  <a href="https://www.hrdlog.net/DxCluster.aspx">HRDLOG.net</a>
  <a href="https://www.big.or.jp/~ham/pubhtml/dxclhf.html">Japan HF DX Web Cluster</a>
  <a href="http://odxc.ru/">RW3XA-8 (Obninsk)</a>
  <a href="https://cluster.op0p.be/">UBA-LGE</a>
</div>

<h2 class="cluster-section-title">Thin/optimized Web DX Clusters</h2>

<div class="cluster-list">
  <a href="http://dxlite.g7vjr.org/">DXLite (G7VJR)</a>
  <a href="https://www.dxfuncluster.com/iPhonecluster">DXFun Cluster (iPhone)</a>
</div>

<h2 class="cluster-section-title">Web Nodes Directory</h2>

  <section class="web-nodes-content">
    <p class="web-nodes-intro">The following active DX cluster nodes have a Web Cluster URL entered in the Login field of the database. Select a link to visit the node's Web Cluster.</p>
<p class="web-nodes-intro">There is a <a href="WEBCLUSTERS.php">status page</a> showing the availability of each Web Cluster node.</p>
    <p class="web-nodes-count"><?php echo count($rows); ?> Web node<?php echo count($rows) === 1 ? '' : 's'; ?> listed.</p>

<?php if (count($rows) > 0): ?>
      <div class="web-nodes-table-wrap">
        <table class="directory-table web-nodes-table">
          <thead>
            <tr>
              <th scope="col">Node</th>
              <th scope="col">Web</th>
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
          <tr class="web-node-entity">
              <th class="directory-entity" scope="rowgroup" colspan="4"><?php echo h($row['Country']); ?></th>
          </tr>

<?php
                    $lastCountry = $row['Country'];
                endif;
                $nodeRowNumber++;
                $rowClass = ($nodeRowNumber % 2 === 0) ? ' class="web-node-even"' : '';
?>
          <tr<?php echo $rowClass; ?>>
              <td class="web-node-call"><?php echo h($row['Node']); ?></td>
              <td><a href="<?php echo h(trim($row['Login'])); ?>" target="_blank" rel="noopener noreferrer">Web Cluster</a></td>
              <td><?php echo h($row['CityState']); ?></td>
              <td><?php echo h($row['Grid']); ?></td>
          </tr>

<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="web-nodes-empty">There are currently no active nodes with Web Cluster URLs listed.</p>
    <?php endif; ?>
  </section>
</main>

<?php include __DIR__ . '/../page_end.php'; ?>
