<?php
// Shared DXCluster.Info header, page title, and main navigation.
// Set $site_page_title and $site_current_page before including this file.
$site_page_title = $site_page_title ?? '';
$site_current_page = $site_current_page ?? '';
?>
<header class="site-header">
  <div class="site-header-inner">
    <img src="/dxcluster-header.png" alt="DX Cluster network" class="site-header-icon">
    <div class="site-header-brand">
      <span class="site-brand-name">DXcluster.info</span>
      <span class="site-brand-separator">&mdash;</span>
      <span class="site-tagline">Your DX Cluster Resource Connection</span>
    </div>
    <div class="site-header-spacer" aria-hidden="true"></div>
  </div>
</header>

<h1 class="page-title"><?php echo htmlspecialchars($site_page_title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h1>

<nav class="site-nav" aria-label="Main navigation">
  <a href="/index.php"<?php echo $site_current_page === 'home' ? ' aria-current="page"' : ''; ?>>HOME</a>
  <a href="/WebDXCluster/webcluster.php"<?php echo $site_current_page === 'webcluster' ? ' aria-current="page"' : ''; ?>>Web Clusters</a>
  <a href="/DXC_Software/dxcsoft.php"<?php echo $site_current_page === 'software' ? ' aria-current="page"' : ''; ?>>DXC Software</a>
  <a href="/DXResources/dxresources.php"<?php echo $site_current_page === 'resources' ? ' aria-current="page"' : ''; ?>>DXC Resources</a>
  <a href="/telnet/submit.php"<?php echo $site_current_page === 'submit' ? ' aria-current="page"' : ''; ?>>Submit A Node</a>
  <a href="/telnet/index.php"<?php echo $site_current_page === 'telnet' ? ' aria-current="page"' : ''; ?>>Telnet Directory</a>
  <a href="/RFNodes/rfnodes.php"<?php echo $site_current_page === 'rf' ? ' aria-current="page"' : ''; ?>>RF Nodes</a>
</nav>
