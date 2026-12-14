
<?php

require_once __DIR__ . '/adif.php';

// Database connection settings.
require_once('/home/ad1ccus1/db_config.php');

$dbh = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$dbh) {
    error_log('telnet.php: database connection failed: ' . mysqli_connect_error());
    return;
}

// Build the database conditions from the submitted software and country filters.
$selected_software = array();
foreach ($node_types as $software_type => $label) {
    if ($software_type !== 'RBN' && isset($filter[$software_type]) && $filter[$software_type] === 'Yes') {
        $selected_software[] = $software_type;
    }
}

$selected_country = (isset($selected_country) && ctype_digit((string)$selected_country))
    ? (int)$selected_country : 0;

$where_parts = array("Active = 'Yes'");
$query_params = array();
$query_types = '';

$include_rbn = isset($filter['RBN']) && $filter['RBN'] === 'Yes';

if (count($selected_software) > 0) {
    $placeholders = implode(',', array_fill(0, count($selected_software), '?'));
    $where_parts[] = "Software IN ($placeholders)";
    foreach ($selected_software as $software_type) {
        $query_params[] = $software_type;
        $query_types .= 's';
    }
}
elseif (!$include_rbn) {
    // No software types selected and RBN not selected: return no nodes.
    $where_parts[] = '1 = 0';
}

if ($include_rbn) {
    $where_parts[] = "Skimmer IN ('Yes', 'Also')";
}

if ($selected_country > 0) {
    $where_parts[] = 'ADIF = ?';
    $query_params[] = $selected_country;
    $query_types .= 'i';
}

$where_sql = implode(' AND ', $where_parts);

// Execute a prepared query with a variable number of parameters.
function telnet_query($dbh, $sql, $types, $params) {
    $stmt = mysqli_prepare($dbh, $sql);
    if (!$stmt) {
        error_log('telnet.php: database prepare failed: ' . mysqli_error($dbh));
        return false;
    }
    if ($types !== '') {
        $bind_values = array($types);
        foreach ($params as $key => $value) {
            $bind_values[] = &$params[$key];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind_values);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('telnet.php: database query failed: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    return $result;
}

$query = "SELECT * FROM dxcluster WHERE $where_sql ORDER BY ADIF, Node";
$result = telnet_query($dbh, $query, $query_types, $query_params);

if (!$result) {
    mysqli_close($dbh);
    return;
}

$date_query = "SELECT MAX(Date) AS last_update FROM dxcluster WHERE Active = 'Yes'";
$date_result = telnet_query($dbh, $date_query, '', array());
$date = '';
if ($date_result) {
    $date_row = mysqli_fetch_assoc($date_result);
    if ($date_row && !empty($date_row['last_update'])) {
        $date = $date_row['last_update'];
    }
    mysqli_free_result($date_result);
}

$count  = 0;
$prefixes = array();

while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    $count++;
    $adif = (int)$row['ADIF'];
    if (isset($dxcc[$adif])) {
        $prefixes[$dxcc[$adif]] = $adif;
    }
}
mysqli_free_result($result);
ksort($prefixes);
$num_entities = count($prefixes);

// Build the country dropdown from all active ADIF entities, independent of
// the current software selection, so changing software does not alter choices.
$country_result = mysqli_query($dbh, "SELECT DISTINCT ADIF FROM dxcluster WHERE Active = 'Yes' ORDER BY ADIF");
$countries = array();
if ($country_result) {
    while ($country_row = mysqli_fetch_assoc($country_result)) {
        $country_adif = (int)$country_row['ADIF'];
        if (isset($dxcc[$country_adif])) {
            $countries[$country_adif] = $dxcc[$country_adif];
        }
    }
    mysqli_free_result($country_result);
}
asort($countries);

?>

    <div class="telnet-intro">

    <p >This list contains <?php print("$count");?> active DX Cluster nodes in
        <?php print("$num_entities");?> entities. The database was last updated on <?php print("$date");?>.
        The nodes are sorted first by DXCC entity prefix, then by callsign.</p>

    <p >There is a <a href="DXCLUSTER.php" target="_blank">status page</a> showing the
        availability of each node. This page is updated daily. To see a breakdown of
        DX Cluster Nodes by Software Type, click <a href="software_types.php">here</a>.</p>

    <p >To log into a node, click on the node&#39;s callsign.
       You must have a Telnet client installed.</p>

    <p >The <b>Web</b> column refers to web cluster access, i.e. via a login page or Java
       script. <b>RBN</b> refers to the <a href="http://www.reversebeacon.net/">Reverse Beacon Network</a>.</p>

    </div>

<details id="options" class="telnet-options-details">
  <summary>URL Options — click to expand</summary>

  <blockquote>
    <div class="telnet-options">
      <dl>
        <dt><a href="https://www.dxcluster.info/telnet/index.php?node=NODE-ID">https://www.dxcluster.info/telnet/index.php?node=NODE-ID</a></dt>

        <dd>goes to the entry for that node callsign (must be capitalized and include -SSID if appropriate). This is a navigation target only; it does not filter the listing.</dd>

        <dt><a href="https://www.dxcluster.info/telnet/index.php?software=&lt;Type&gt;">https://www.dxcluster.info/telnet/index.php?software=&lt;Type&gt;</a></dt>

        <dd>filters the list to show only nodes running that software (do not include the &lt;&gt;). The name of the software
            must match exactly what is shown next to the check boxes above (including capitalization and spaces)</dd>

        <dt><a href="https://www.dxcluster.info/telnet/index.php?software=DX+Spider&amp;ADIF=291">https://www.dxcluster.info/telnet/index.php?software=DX+Spider&amp;ADIF=291</a></dt>

        <dd>filters the list to show only DX Spider nodes associated with ADIF entity 291 (K - United States). Software and ADIF filters can be combined.</dd>
      </dl>
    </div>

    <p class="telnet-important"><strong>Important:</strong> Use the <code>?node=NODE-ID</code> option by itself when you want to jump to a particular node's entry. Do not combine it with software or ADIF filters. The node option is for navigation only; it does not filter the directory.</p>
  </blockquote>
</details>

<hr class="telnet-filter-separator">

<div class="telnet-controls">
  <div class="telnet-filter-panel">
  <form id="software" action="index.php" method="get">
    <input type="hidden" name="filters" value="1">
    <div class="telnet-country-filter">
      <label for="ADIF">DXCC Entity:</label>
      <select name="ADIF" id="ADIF">
        <option value="">All Entities</option>
<?php
        foreach ($countries as $country_adif => $country_name) {
            $selected = ($selected_country === (int)$country_adif) ? ' selected' : '';
            $safe_country = htmlspecialchars($country_name, ENT_QUOTES, 'UTF-8');
            print("        <option value=\"$country_adif\"$selected>$safe_country</option>\n");
        }
        ?>
      </select>
    </div>

    <table class="telnet-software-types">
      <?php
      $software_rows = array_chunk($node_types, 5, true);
      foreach ($software_rows as $software_row) {
        print("      <tr>\n");
        foreach ($software_row as $key => $value) {
          $checked = ($filter[$key] == 'Yes') ? ' checked' : '';
          $safe_key = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
          $safe_value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
          print("        <td><label><input type=\"checkbox\" value=\"$safe_key\" name=\"filter[]\"$checked> <b>$safe_value</b></label></td>\n");
        }
        print("      </tr>\n");
      }
      ?>
    </table>

    <div class="telnet-software-actions">
      <div class="telnet-software-selection">
        <button type="button" id="select-all-software">Select All</button>
        <button type="button" id="clear-all-software">Clear All</button>
      </div>
      <input type="submit" name="formSubmit" value="Filter" />
    </div>
  </form>
  <script>
    const softwareCheckboxes = document.querySelectorAll('#software input[name="filter[]"]');

    document.getElementById('select-all-software').addEventListener('click', function () {
      softwareCheckboxes.forEach(function (checkbox) {
        checkbox.checked = checkbox.value !== 'RBN';
      });
    });

    document.getElementById('clear-all-software').addEventListener('click', function () {
      softwareCheckboxes.forEach(function (checkbox) {
        checkbox.checked = false;
      });
    });

    document.getElementById('software').addEventListener('submit', function () {
      const selected = Array.from(softwareCheckboxes)
        .filter(function (checkbox) { return checkbox.checked; })
        .map(function (checkbox) { return checkbox.value; })
        .sort();
      const defaults = Array.from(softwareCheckboxes)
        .filter(function (checkbox) { return checkbox.value !== 'RBN'; })
        .map(function (checkbox) { return checkbox.value; })
        .sort();

      const filtersMarker = document.querySelector('#software input[name="filters"]');

      if (JSON.stringify(selected) === JSON.stringify(defaults)) {
        // The default selection is implicit; omit all software parameters.
        filtersMarker.disabled = true;
        softwareCheckboxes.forEach(function (checkbox) { checkbox.disabled = true; });
      }
      else if (selected.length === 1) {
        // A single software type gets a short, readable software= URL.
        filtersMarker.disabled = true;
        softwareCheckboxes.forEach(function (checkbox) { checkbox.disabled = true; });
        const softwareParameter = document.createElement('input');
        softwareParameter.type = 'hidden';
        softwareParameter.name = 'software';
        softwareParameter.value = selected[0];
        this.appendChild(softwareParameter);
      }
    });
  </script>
  </div>
</div>

<br>

<table class="directory-table telnet-nodes">

  <thead>
    <tr>
      <th>NODECALL &amp; IP</th>
      <th>LOCATION/GRID</th>
      <th>WEB/RF PORT</th>
      <th>SYSOP/EMAIL</th>
      <th>NOTES/SOFTWARE</th>
    </tr>
  </thead>

<?php

$software_URLs = array('AR-Cluster' => "https://arcluster.org/",
                       'CC Cluster' => "https://cccluster.info/",
                       'CLX'        => "http://www.clx.muc.de/",
                       'CW Skimmer' => "http://www.dxatlas.com/CwSkimmer/",
                       'DX Spider'  => "https://www.dxcluster.org/",
                       'DxNet'      => "http://www.dxnet.free.fr/",
                       'GoCluster'  => "https://github.com/N2WQ/GoCluster#readme",
                       'pyCluster'  => "https://github.com/AI3I/pyCluster#readme",
                       'WinCluster' => "http://kh2d.net/software/wc/",
                       'OTHER'      => "");

$node_row_number = 0;

foreach ($prefixes as $key => $value) {

      /*
  // sort by STATE for USA, Canada, Australia
  if (($value == 1) || ($value == 150) || ($value == 291)) {
    $query = mysqli_query($dbh, "SELECT * FROM dxcluster WHERE ADIF=$value ORDER BY State,Node");
  }
  else {
    $query = mysqli_query($dbh, "SELECT * FROM dxcluster WHERE ADIF=$value ORDER BY Node");
  }
      */

$entity_params = $query_params;
$entity_params[] = (int)$value;
$entity_types = $query_types . 'i';
$query = "SELECT * FROM dxcluster WHERE $where_sql AND ADIF = ? ORDER BY Node";
$result = telnet_query($dbh, $query, $entity_types, $entity_params);

if (!$result) {
    error_log('telnet.php: entity query failed: ' . mysqli_error($dbh));
    continue;
}

$last_adif = 0;

while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC))
{
  $node      = $row['Node'];

  $address   = $row['Address'];
  $port      = $row['Port'];
//$active    = $row['Active'];
  $grid      = $row['Grid'];
  $city      = htmlentities($row['City']);
  $state     = htmlentities($row['State']);
  $adif      = $row['ADIF'];
  $sysop     = $row['Sysop'];
  $name      = htmlentities($row['Name']);
  $email     = $row['Email'];
  $publish   = $row['Publish'];
  $reflector = $row['Reflector'];
  $login     = $row['Login'];
  $software  = $row['Software'];
  $version   = $row['Version'];
  $skimmer   = $row['Skimmer'];
  $rf        = $row['RF'];
  $club      = htmlentities($row['Club']);
  $url       = $row['URL'];
  $notes     = $row['Notes'];

  // table layout for results

  if ($adif != $last_adif) {
    $entity = htmlspecialchars($dxcc[$adif]);
    print ("<TR><TH class=\"telnet-entity\" colspan=\"5\">$entity</TH></TR>\n");
    $last_adif = $adif;
  }

  $node_row_number++;
  $row_class = ($node_row_number % 2 == 0) ? ' class="telnet-node-even"' : '';
  print ("<tr$row_class>\n");

  $addr_with_port = ($port == 23) ? $address : $address . ':' . $port;

  print ("    <td><a id=\"$node\" href=\"telnet://$addr_with_port\">$node</a>");

  if (($skimmer == 'Also') || ($skimmer == 'Only')) {
    print (" (");
    if ($skimmer == 'Also') {
      print("+");
    }
    print("<a href=\"http://www.reversebeacon.net\">RBN</a>)");
  }

  print ("<br>");

  print ($addr_with_port);

  print ("</td>\n");

  print ("    <td>$city");
  if (!empty($state)) {
    print (", $state");
  }

  print ("<br>$grid</td>\n");

  print ("    <td>");

  if (!empty($login) && !empty($rf)) {
    print ("<a href=\"$login\">Web</a>");
    print ("<br>$rf");
  }
  elseif (empty($login) && !empty($rf)) {
    print ("$rf");
  }
  elseif (!empty($login) && empty($rf)) {
    print ("<a href=\"$login\">Web</a>");
  }
  else {
    print ("&nbsp;");
  }

  print ("</td>\n");

  print ("    <td>");

  if (empty($email) || ($publish == 'No')) {
    if (empty($sysop) && empty($name)) {
      print ("&nbsp;");
    }
    elseif (empty($sysop) && !empty($name)) {
      print ("$name");
    }
    elseif (!empty($sysop) && empty($name)) {
      print ("$sysop");
    }
    else {
      print ("$name $sysop");
    }
  }
  else {
    // split E-mail into two parts
    $email_array = preg_split('/@/',$email);

    print ("<script>generate_address(\"$email_array[0]\",");
    if (empty($sysop) && empty($name)) {
      print ("\"$email_array[0]@$email_array[1]\",\"$email_array[1]");
    }
    elseif (empty($sysop) && !empty($name)) {
      print ("\"$name\",\"$email_array[1]");
    }
    elseif (!empty($sysop) && empty($name)) {
      print ("\"$sysop\",\"$email_array[1]");
    }
    else {
      print ("\"$name $sysop\",\"$email_array[1]");
    }
    print ("\");</script>");
  }

  print ("</td>\n");

  print ("    <td>");

  if (empty($club)) {
    if (!empty($notes)) {
      print ("$notes");
    } else {
      print ("&nbsp;");
    }
  }
  elseif (empty($url)) {
    print ("$club");
  } else {
    print("<a href=\"$url\">$club</a>");
  }
  print ("<br>");

  if (empty($software)) {
    print ("&nbsp;");
  }
  else {
    $software_url = $software_URLs[$software] ?? '';

    if ($software_url) {
      print ("<a href=\"$software_url\">$software</a>");
    } else {
      print ("$software");
    }

    print (" ver. $version");
  }

  print ("</td>\n");

  print ("</tr>\n\n");

}
  mysqli_free_result($result);
}
  mysqli_close($dbh);
?>

</table>
<?php
// A node query parameter is a navigation target only; it does not alter the
// software or ADIF filters used to build the listing.
if (isset($_GET['node']) && $_GET['node'] !== '') {
    $node_id = json_encode((string)$_GET['node'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    print("<script>
window.addEventListener('load', function () {
  var node = document.getElementById($node_id);
  if (node) { node.scrollIntoView(); }
});
</script>
");
}
?>
