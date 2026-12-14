<?php
$site_page_title = 'DX CLUSTER TELNET DIRECTORY';
$site_current_page = 'telnet';
$site_page_css = 'css/telnet.css';
$site_extra_head = <<<'HTML'
<meta name="robots" content="noindex, nofollow">
<script src="js/telnet.js"></script>
HTML;
include __DIR__ . '/../page_start.php';
?>

<main class="site-content telnet-content">
<?php

$node_types = array('AR-Cluster' => 'AR-Cluster',
                    'CC Cluster' => 'CC Cluster',
                    'CLX'        => 'CLX',
                    'DX Spider'  => 'DX Spider',
                    'DxNet'      => 'DxNet',
                    'GoCluster'  => 'GoCluster',
                    'pyCluster'  => 'pyCluster',
                    'WinCluster' => 'WinCluster',
                    'OTHER'      => 'OTHER',
                    'RBN'        => 'RBN');

// A missing software parameter means the default selection: everything
// except RBN. Explicit software/filter parameters preserve custom selections,
// including the intentional case where no software types are checked.
$custom_software_filter = isset($_GET['filters']) || isset($_GET['software']) || isset($_GET['filter']);

foreach ($node_types as $key => $value) {
  $filter[$key] = ($custom_software_filter || $key == 'RBN') ? 'No' : 'Yes';
}

if (isset($_GET['software']) && array_key_exists($_GET['software'], $node_types)) {
  $filter[$_GET['software']] = 'Yes';
}
elseif (isset($_GET['filter']) && is_array($_GET['filter'])) {
  foreach ($_GET['filter'] as $f) {
    if (array_key_exists($f, $node_types)) {
      $filter[$f] = 'Yes';
    }
  }
}

$selected_country = isset($_GET['ADIF']) ? (string)$_GET['ADIF'] : '';

?>
<?php require_once __DIR__ . '/telnet.php'; ?>
</main>

<?php include __DIR__ . '/../page_end.php'; ?>
