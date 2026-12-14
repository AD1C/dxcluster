<?php
// Shared DXCluster.Info page opening.
// Set these optional variables before including this file:
//   $site_page_title  - visible page heading and document title
//   $site_current_page - home, webcluster, software, resources, submit, telnet, or rf
//   $site_page_css    - one stylesheet path or an array of stylesheet paths
//   $site_body_class  - optional body class (defaults to "grid-1")
//   $site_extra_head  - optional trusted page-specific markup for the <head>

$site_page_title = $site_page_title ?? '';
$site_current_page = $site_current_page ?? '';
$site_body_class = $site_body_class ?? 'grid-1';
$site_page_css = $site_page_css ?? [];
$site_extra_head = $site_extra_head ?? '';

if (is_string($site_page_css) && $site_page_css !== '') {
    $site_page_css = [$site_page_css];
} elseif (!is_array($site_page_css)) {
    $site_page_css = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="/dxcluster.ico" type="image/x-icon">
  <title><?php echo htmlspecialchars($site_page_title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> | DXCluster.Info</title>
  <link rel="stylesheet" href="/css/dxc-common.css?v=20261212-47">
<?php foreach ($site_page_css as $stylesheet): ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars($stylesheet, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
<?php endforeach; ?>
<?php echo $site_extra_head; ?>
</head>

<body class="<?php echo htmlspecialchars($site_body_class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">

<?php
require_once __DIR__ . '/header.php';
echo "\n";
?>
