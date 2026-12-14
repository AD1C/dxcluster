<?php

session_start();

// Database connection settings.
require_once('/home/ad1ccus1/db_config.php');

// DXCC countries
require_once __DIR__ . '/adif.php';

// Initialize form variables if not already set.

$node      = $node      ?? null;
$address   = $address   ?? null;
$port      = $port      ?? null;
$active    = $active    ?? null;

$software  = $software  ?? null;
$version   = $version   ?? null;
$skimmer   = $skimmer   ?? null;
$login     = $login     ?? null;
$rf        = $rf        ?? null;

$grid      = $grid      ?? null;
$city      = $city      ?? null;
$state     = $state     ?? null;
$adif      = $adif      ?? null;

$sysop     = $sysop     ?? null;
$name      = $name      ?? null;
$email     = $email     ?? null;
$publish   = $publish   ?? null;
$reflector = $reflector ?? null;

$club      = $club      ?? null;
$url       = $url       ?? null;
$notes     = $notes     ?? null;

$lastactive   = null;
$daysinactive = null;

$daysinactive = null;

// Restore a previously submitted record when the user chooses "Correct this submission" on results.php.
if (isset($_GET['restore']) && $_GET['restore'] == '1' &&
    !empty($_SESSION['submission_recall']) &&
    is_array($_SESSION['submission_recall'])) {
  $saved = $_SESSION['submission_recall'];
  $node      = $saved['Node']      ?? $node;
  $address   = $saved['Address']   ?? $address;
  $port      = $saved['Port']      ?? $port;
  $active    = $saved['Active']    ?? $active;
  $software  = $saved['Software']  ?? $software;
  $version   = $saved['Version']   ?? $version;
  $skimmer   = $saved['Skimmer']   ?? $skimmer;
  $login     = $saved['Login']     ?? $login;
  $rf        = $saved['RF']        ?? $rf;
  $grid      = $saved['Grid']      ?? $grid;
  $city      = $saved['City']      ?? $city;
  $state     = $saved['State']     ?? $state;
  $adif      = $saved['ADIF']      ?? $adif;
  $sysop     = $saved['Sysop']     ?? $sysop;
  $name      = $saved['Name']      ?? $name;
  $email     = $saved['Email']     ?? $email;
  $publish   = $saved['Publish']   ?? $publish;
  $reflector = $saved['Reflector'] ?? $reflector;
  $club      = $saved['Club']      ?? $club;
  $url       = $saved['URL']       ?? $url;
  $notes     = $saved['Notes']     ?? $notes;
}

// A restored form always gets a fresh CAPTCHA.
if (isset($_GET['restore']) && $_GET['restore'] == '1') {
  unset($_SESSION['6_letters_code']);
}


$yes_no     = array( 'Yes'        => 'Yes',
                     'No'         => 'No' );

$skim_types = array( 'No'         => 'No',
                     'Also'       => 'Also',
                     'Only'       => 'Only' );

$node_types = array( 'AK1A'       => 'AK1A',
                     'AR-Cluster' => 'AR-Cluster',
                     'CC Cluster' => 'CC Cluster',
                     'CLX'        => 'CLX',
                     'DX Spider'  => 'DX Spider',
                     'DxNet'      => 'DxNet',
                     'GoCluster'  => 'GoCluster',
                     'pyCluster'  => 'pyCluster',
                     'WinCluster' => 'WinCluster',
                     'OTHER'      => 'OTHER' );

// Fields that are on form
$expected   = array( 'Node',
                     'Address',
                     'Port',
                     'Active',
                     'Software',
                     'Version',
                     'Skimmer',
                     'Login',
                     'RF',
                     'Grid',
                     'City',
                     'State',
                     'ADIF',
                     'Sysop',
                     'Name',
                     'Email',
                     'Publish',
                     'Reflector',
                     'Club',
                     'URL',
                     'Notes' );

// Set required fields
$required   = array( 'Node',
                     'Address',
                     'ADIF',
                     'Sysop',
                     'Email',
                     'Software' );

function  form_input($field, $caption, $data) {
  global $required;
  global $errors;
  global $_POST;

  print ("<tr>\n");
  print ("    <td><input type=\"text\" name=\"$field\" size=\"24\"");

  if (isset($errors)) {
    print (" value=\"" . htmlentities($_POST[$field] ?? '', ENT_QUOTES, 'UTF-8') . "\"");
  } else if (isset($data)) {
    print (" value=\"" . htmlentities($data, ENT_QUOTES, 'UTF-8') . "\"");
  } else if ($field == 'Port') {
    print (" value=\"23\"");
  }

  print ("></td>\n");

  if (isset($errors) && in_array($field, $errors)) {
    print ("    <td class=\"field-error-label\">");
  } else {
    print ("    <td class=\"form-field-label\">");
  }

  print ("$caption");
  if (in_array($field, $required)) {
    print (" (<strong>required</strong>)");
  }
  print ("</td>\n");
  print ("</tr>\n\n");

  return;
}

function  option_input($field, $caption, $array, $data) {
  global $required;
  global $errors;
  global $_POST;

  print ("<tr>\n");
  print ("    <td class=\"form-field-label\"><select class=\"node-select\" name=\"$field\">\n");

  if (in_array($field, $required)) {
    print ("    <OPTION>(not specified)</OPTION>\n");
  }

  if (isset($errors)) {
    $data = htmlentities($_POST[$field] ?? '', ENT_QUOTES, 'UTF-8');
  }

  foreach ($array as $key => $value) {
    print ("    <OPTION ");
    if (isset($data) && !strcmp($data,$key)) {
      print ("SELECTED ");
    }
    print ("VALUE=\"$key\">$value</OPTION>\n");
  }

  print ("    </select></td>\n");

  if (isset($errors) && in_array($field, $errors)) {
    print ("    <td class=\"field-error-label\">");
  } else {
    print ("    <td class=\"form-field-label\">");
  }

  print ("$caption");
  if (in_array($field, $required)) {
    print (" (<strong>required</strong>)");
  }
  print ("</td>\n");
  print ("</tr>\n\n");

  return;
}

function isCallsign($callsign) {
  if (strlen($callsign) < 3) {
    return FALSE;
  } else if (ctype_alpha($callsign)) {
    return FALSE;
  } else if (ctype_digit($callsign)) {
    return FALSE;
  } else {
    return preg_match('|^[A-Z0-9\/-]+$|i',$callsign);
  }
}

//  http://www.webtoolkit.info/
function isValidEmail($email) {
  return preg_match("/^[_A-Z0-9-]+(\.[_A-Z0-9-]+)*@[A-Z0-9-]+(\.[A-Z0-9-]+)*(\.[A-Z]{2,4})$/i", $email);
}

// http://www.daniweb.com/forums/thread65872.html
function isValidURL($url) {
  return preg_match('|^http(s)?://[a-z0-9-]+(.[a-z0-9-]+)*(:[0-9]+)?(/.*)?$|i', $url);
}

function isValidGrid($grid) {
  switch (strlen($grid)) {
  case 0:
    return TRUE;
  case 4:
    return preg_match('|[A-R][A-R][0-9][0-9]|i',$grid);
  case 6:
    return preg_match('|[A-R][A-R][0-9][0-9][a-x][a-x]|i',$grid);
  default:
    return FALSE;
  }
}

function isValidTelnet($address)
{
  return preg_match('|^[a-z0-9_-]+(\.[a-z0-9_-]+)*$|i', $address);
}

if (array_key_exists('submit',$_POST)) {

  // Initialize array for errors
  $errors = array();

  // https://html.form.guide/contact-form/html-contact-form-captcha/
  if (empty($_SESSION['6_letters_code']) ||
      (strcasecmp($_SESSION['6_letters_code'], $_POST['6_letters_code']) != 0))
  {
    // Note: the captcha code is compared case insensitively.
    // If you want case sensitive match, update the check above to strcmp()
    $captcha_error = true;
    array_push($errors, "\n The captcha code does not match!");
  }
  else {

  foreach ($_POST as $field => $value) {
    // Assign to $temp and trim spaces if not array
    $temp = is_array($value) ? $value : trim($value);

    // If field is empty and required, tag onto $errors array
    if (empty($temp) && in_array($field, $required)) {
      array_push($errors, $field);
    }
    else switch ($field) {

      case 'Node':
        if (!isCallsign($temp)) {
          array_push($errors, $field);
        }
        break;

      case 'Address':
        if (strpos($temp,':') != FALSE) {
          array_push($errors, $field);
        }
        break;

      case 'Port':
        if (!empty($temp) && !ctype_digit($temp)) {
          array_push($errors, $field);
        }
        break;

      case 'Grid':
        if (!empty($temp) && !isValidGrid($temp)) {
          array_push($errors, $field);
        }
        break;

      case 'ADIF':
        if (!strcmp($temp,"(not specified)")) {
          array_push($errors, $field);
        }
        break;

      case 'Sysop':
        if (!isCallsign($temp)) {
          array_push($errors, $field);
        }
        break;

      case 'Email':
        if (!empty($temp) && !isValidEmail($temp)) {
          array_push($errors, $field);
        }
        break;

      case 'Software':
        if (!strcmp($temp,"(not specified)")) {
          array_push($errors, $field);
        }
        break;

      case 'Skimmer':
        if (($_POST['Software'] == 'CW Skimmer') && ($temp != 'Only')) {
          array_push($errors, $field);
        }
        break;

      case 'Login':
        if (!empty($temp) && !isValidURL($temp)) {
          array_push($errors, $field);
        }
        break;

      case 'Club':
        if (empty($temp) && !empty($_POST['URL'])) {
          array_push($errors, $field);
        }
        break;

      case 'URL':
        if (!empty($temp) && !isValidURL($temp)) {
          array_push($errors, $field);
        }
        break;
      }
  }
  }

  // If good to go, save the submission and redirect to results.php.
  // Post/Redirect/Get prevents browser refresh/back from replaying the POST.
  if (empty($errors)) {
    unset($errors);
    $submission = array();
    foreach ($expected as $field) {
      $submission[$field] = isset($_POST[$field]) && !is_array($_POST[$field])
          ? trim($_POST[$field])
          : '';
    }
    $submission['id'] = $_POST['id'] ?? 'null';

    // Keep one copy for correction and a single-use copy for processing.
    $_SESSION['submission_recall'] = $submission;
    $token = bin2hex(random_bytes(16));
    $_SESSION['pending_submission'] = array('token' => $token, 'data' => $submission);
    unset($_SESSION['6_letters_code']);

    header('Location: results.php?token=' . urlencode($token), true, 303);
    exit();
  }
}

if ((array_key_exists('recall',$_POST)) || isset($_GET['node'])) {

  if (isset($_POST['Node']) || isset($_GET['node'])) {

    $dbh = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if (!$dbh) {
        http_response_code(500);
        error_log('Software statistics: database connection failed: ' . mysqli_connect_error());
        exit('Unable to retrieve node statistics at this time.');
    }

    if (isset($_POST['Node'])) {
      $node = strtoupper($_POST['Node']);
    }
    elseif (isset($_GET['node'])) {
      $node = strtoupper($_GET['node']);
    }

    $stmt = mysqli_prepare(
        $dbh,
        "SELECT * FROM dxcluster WHERE Node = ?"
    );

    if (!$stmt) {
        error_log("Recall query preparation failed: " . mysqli_error($dbh));
    }
    else {
        if (!mysqli_stmt_bind_param($stmt, "s", $node)) {
            error_log("Recall query bind failed: " . mysqli_stmt_error($stmt));
        }
        elseif (!mysqli_stmt_execute($stmt)) {
            error_log("Recall query execution failed: " . mysqli_stmt_error($stmt));
        }
        else {
            $result = mysqli_stmt_get_result($stmt);

            if (!$result) {
                error_log("Recall query result failed: " . mysqli_stmt_error($stmt));
            }
            else {
                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);

                if ($row) {
                    $node      = $row['Node'];
                    $address   = $row['Address'];
                    $port      = $row['Port'];
                    $active    = $row['Active'];

                    $software  = $row['Software'];
                    $version   = $row['Version'];
                    $skimmer   = $row['Skimmer'];
                    $login     = $row['Login'];
                    $rf        = $row['RF'];

                    $grid      = $row['Grid'];
                    $city      = $row['City'];
                    $state     = $row['State'];
                    $adif      = $row['ADIF'];

                    $sysop     = $row['Sysop'];
                    $name      = $row['Name'];
                    $email     = $row['Email'];
                    $publish   = $row['Publish'];
                    $reflector = $row['Reflector'];

                    $club      = $row['Club'];
                    $url       = $row['URL'];
                    $notes     = $row['Notes'];
                }
                else {
                    error_log("Recall requested for unknown node: " . $node);
                    $recall_error = "Node not found: " . $node;
                }

                mysqli_free_result($result);
            }
        }

        mysqli_stmt_close($stmt);
    }

    mysqli_close($dbh);
  }
}

if (array_key_exists('clear',$_POST)) {
  unset($errors);
  unset($node);
  unset($address);
  unset($port);
  unset($active);
  unset($grid);
  unset($city);
  unset($state);
  unset($adif);
  unset($sysop);
  unset($name);
  unset($email);
  unset($publish);
  unset($reflector);
  unset($login);
  unset($software);
  unset($version);
  unset($skimmer);
  unset($rf);
  unset($club);
  unset($url);
  unset($notes);
}
?>

<?php
$site_page_title = 'SUBMIT A NODE';
$site_current_page = 'submit';
$site_page_css = 'css/submit.css';
include __DIR__ . '/../page_start.php';
?>
<main class="submit-content site-content">
<?php if (!empty($captcha_error)): ?>
<div class="captcha-error" role="alert">The CAPTCHA code does not match!</div>
<?php endif; ?>
<section class="submit-instructions">

<p class="form-instruction">Please use this form to add or change a node.
  To change a node, type in the node callsign (including -ssid)
  and click on the "Recall" button at the bottom of the page.
  If the node is already in the database, when you submit,
  the new information you entered will
  replace the old. Any fields left empty in the submission form
  will be empty in the database.</p>

<p class="form-instruction">To add a new node at the same QTH,
  RECALL the information from your other node, then change the
  node callsign and any other parameters that are different,
  then SUBMIT.</p>

<p class="form-instruction">Submitting the form does some error checking.
  If there is an error, the text next to the entry box will be
  highlighted in <span class="error-highlight">RED</span>. You must
  correct all errors before you can submit the form. If you don't
  believe the error is real, send E-mail to the webmaster.</p>

<p class="form-instruction">You can also use the NOTES field if you can't
  find the correct drop-down box choice.</p>

<p class="form-instruction">There is no way to delete a node that is already
    in the database. Send E-mail to the webmaster telling him the
    node you want to remove.</p>

<form class="node-submit-form" name="form" method="post" action="submit.php">
<input type="hidden" name="id" value="null">
<table class="node-submit-table">
<?php
   form_input("Node", "Node Callsign, including -SSID", $node);
   form_input("Address", "Node IP address, without the port #", $address);
   form_input("Port", "Node IP port #", $port);

   print ("<tr><td colspan=2>&nbsp;</td></tr>\n\n");

   option_input("Software", "Node software", $node_types, $software);
   form_input("Version", "Software version", $version);
   option_input("Skimmer", "Reverse Beacon Network [RBN] (choose <b>Also</b> if the node has both DX Cluster and RBN spots)", $skim_types, $skimmer);
   form_input("Login", "Web client (<b>include http:// or https://</b>)", $login);
   form_input("RF", "RF port(s) in MHz", $rf);

   print ("<tr><td colspan=2>&nbsp;</td></tr>\n\n");

   form_input("Grid", "Maidenhead Grid Locator (i.e. DM79nx)", $grid);
   form_input("City", "City/Town", $city);
   form_input("State", "State or Province or County or Department or Oblast or Prefecture or Region", $state);

   option_input("ADIF", "DXCC entity prefix", $dxcc, $adif);

   print ("<tr><td colspan=2>&nbsp;</td></tr>\n\n");

   form_input("Sysop", "Sysop Callsign", $sysop);
   form_input("Name", "Sysop (first) Name", $name);
   form_input("Email", "Sysop Email", $email);

   option_input("Publish", "Publish link to E-mail on web", $yes_no, $publish);
   option_input("Reflector", "Subscribe to SYSOPs reflector", $yes_no, $reflector);

   print ("<tr><td colspan=2>&nbsp;</td></tr>\n\n");

   form_input("Club", "Club/Organization Name. If it's your home page, type the words \"<b>Home Page</b>\"", $club);
   form_input("URL", "Club/Organization/Home Page URL (<b>include http://</b>)", $url);
   form_input("Notes", "Notes (notes will be shown only if Club/Organization is blank)", $notes);
?>

   <tr><td colspan=2>&nbsp;</td></tr>

   <!-- // https://html.form.guide/contact-form/html-contact-form-captcha/ -->

   <tr>
     <td><img src="captcha_code_file.php?rand=<?php echo rand(); ?>" id="captchaimg" ></td>
   </tr>

   <tr>
     <td><input id="6_letters_code" name="6_letters_code" type="text"></td>
     <td class="form-field-label">Type in the code you see above</td>
   </tr>

</table>

<p>

<input name="recall" id="recall" type="submit" value="Recall">&nbsp;&nbsp;&nbsp;&nbsp;
<input name="clear"  id="clear"  type="submit" value="Clear">&nbsp;&nbsp;&nbsp;&nbsp;
<input name="submit" id="submit" type="submit" value="Submit">

</form>
</main>
<?php include __DIR__ . '/../page_end.php'; ?>
