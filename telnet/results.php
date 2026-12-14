<!--$Id: results.php,v 1.10 2011-05-11 14:21:37 Jim Reisert Exp $-->

<?php
   session_start();

   // Accept only the one-time submission placed in the session by submit.php.
   $pending = $_SESSION['pending_submission'] ?? null;
   $token = $_GET['token'] ?? '';

   if (!is_array($pending) || empty($pending['token']) ||
       empty($pending['data']) || !is_string($token) ||
       !hash_equals($pending['token'], $token)) {
       http_response_code(410);
       $site_page_title = 'NODE SUBMISSION RESULTS';
       $site_current_page = 'telnet';
       $site_page_css = 'css/results.css';
       include __DIR__ . '/../page_start.php';
       ?>
       <main class="results-content site-content">
         <p class="results-intro">This submission has already been processed or the results page has expired.
         Use the navigation menu to continue.</p>
       </main>
       <?php include __DIR__ . '/../page_end.php'; ?>
       <?php
       exit();
   }

   // Consume before database work so refreshing results cannot repeat the update.
   unset($_SESSION['pending_submission']);
   $submission = $pending['data'];
   $expected = array('Node', 'Address', 'Port', 'Active', 'Software', 'Version',
                     'Skimmer', 'Login', 'RF', 'Grid', 'City', 'State', 'ADIF',
                     'Sysop', 'Name', 'Email', 'Publish', 'Reflector', 'Club',
                     'URL', 'Notes');
   $_REQUEST = $submission;

   require_once('/home/ad1ccus1/db_config.php');

   $dbh = mysqli_connect(
       DB_HOST,
       DB_USER,
       DB_PASS,
       DB_NAME
   );

   if (!$dbh) {
       error_log('Database connection failed: ' . mysqli_connect_error());
       http_response_code(500);
       exit('Unable to connect to the database.');
   }

   include(__DIR__ . "/adif.php");

   $id = $_REQUEST['id'] ?? 'null';
   $date = date("Y-m-d");

   $node = strtoupper(trim($_REQUEST['Node']," ."));
   $_REQUEST['Node'] = $node;

   $address = trim($_REQUEST['Address']," .");
   $_REQUEST['Address'] = $address;

   $port = trim($_REQUEST['Port']," .");
   $_REQUEST['Port'] = $port;

   $active = "Yes";
   $_REQUEST['Active'] = $active;

   $grid = trim($_REQUEST['Grid']," .");

   if (strlen($grid) == 4) {
     $grid = strtoupper($grid);
   } else if (strlen($grid) == 6) {
     $grid = substr_replace(strtoupper($grid),strtolower(substr($grid,4)),4);
   }

   $_REQUEST['Grid'] = $grid;

   $adif = $_REQUEST['ADIF'];

   $city = trim($_REQUEST['City']," .");
   $_REQUEST['City'] = $city;

   $state = trim($_REQUEST['State']," .");

   if (strlen($state) == 2) {
     $state = strtoupper($state);
   }

   $_REQUEST['State'] = $state;

   $sysop = strtoupper(trim($_REQUEST['Sysop']," ."));
   $_REQUEST['Sysop'] = $sysop;

   $name = trim($_REQUEST['Name']," .");
   $_REQUEST['Name'] = $name;

   $email = trim($_REQUEST['Email']," .");
   $_REQUEST['Email'] = $email;

   $publish = $_REQUEST['Publish'];
   $reflector = $_REQUEST['Reflector'];

   $login = trim($_REQUEST['Login']," .");
   $_REQUEST['Login'] = $login;

   $software = $_REQUEST['Software'];

   $version = trim($_REQUEST['Version']," .");
   $_REQUEST['Version'] = $version;

   $skimmer = $_REQUEST['Skimmer'];

   $rf = trim($_REQUEST['RF']," .");
   $_REQUEST['RF'] = $rf;

   $club = trim($_REQUEST['Club']," .");
   $_REQUEST['Club'] = $club;

   $url = trim($_REQUEST['URL']," .");
   $_REQUEST['URL'] = $url;

   $notes = trim($_REQUEST['Notes']," .");
   $_REQUEST['Notes'] = $notes;

   if (strlen($notes) > 64) {
       print "<html><body>";
       print "<h2>Error</h2>";
       print "<p>The Notes field is too long. ";
       print "It is limited to 64 characters.</p>";
       print "<p>Your Notes field contains " . strlen($notes) . " characters.</p>";
       print "<p><a href='javascript:history.back()'>Go back and correct the entry</a></p>";
       print "</body></html>";
       mysqli_close($dbh);
       exit;
   }

   $lastactive = date("Y-m-d");
   $_REQUEST['LastActive'] = $lastactive;

   $daysinactive = 0;
   $_REQUEST['DaysInactive'] = $daysinactive;

   $change = 0;

   if (!empty($node)) {

     // test if this is a change or a new node
     $query = "SELECT * FROM dxcluster WHERE Node = ?";

     $stmt = mysqli_prepare($dbh, $query);

     if (!$stmt) {
         error_log('Database SELECT prepare failed: ' . mysqli_error($dbh));
         http_response_code(500);
         mysqli_close($dbh);
         exit('Unable to retrieve the database record.');
     }

     if (!mysqli_stmt_bind_param($stmt, 's', $node)) {
         error_log('Database SELECT bind failed: ' . mysqli_stmt_error($stmt));
         http_response_code(500);
         mysqli_stmt_close($stmt);
         mysqli_close($dbh);
         exit('Unable to retrieve the database record.');
     }

     if (!mysqli_stmt_execute($stmt)) {
         error_log('Database SELECT execute failed: ' . mysqli_stmt_error($stmt));
         http_response_code(500);
         mysqli_stmt_close($stmt);
         mysqli_close($dbh);
         exit('Unable to retrieve the database record.');
     }

     $result = mysqli_stmt_get_result($stmt);

     if (!$result) {
         error_log('Database SELECT result failed: ' . mysqli_stmt_error($stmt));
         http_response_code(500);
         mysqli_stmt_close($stmt);
         mysqli_close($dbh);
         exit('Unable to retrieve the database record.');
     }

     if (mysqli_num_rows($result) != 0) {
         $change = 1;
         $old_row = mysqli_fetch_array($result, MYSQLI_ASSOC);
         $old_email = $old_row['Email'];
     }

     mysqli_free_result($result);
     mysqli_stmt_close($stmt);

     $from    = 'webmaster@dxcluster.info';
     $options = "-r $from";

     // insert the new record into the database
     // $query = "REPLACE INTO dxcluster VALUES('$id','$date','$node','$address','$port','$active','$grid','$city','$state','$adif','$sysop','$name','$email','$publish','$reflector','$login','$software','$version','$skimmer','$rf','$club','$url','$notes','$lastactive','$daysinactive')";

     // $result = mysqli_query($dbh, $query);

      // insert the new record into the database

      $data = [
          '`Index`'      => $id,
          'Date'         => $date,
          'Node'         => $node,
          'Address'      => $address,
          'Port'         => $port,
          'Active'       => $active,
          'Grid'         => $grid,
          'City'         => $city,
          'State'        => $state,
          'ADIF'         => $adif,
          'Sysop'        => $sysop,
          'Name'         => $name,
          'Email'        => $email,
          'Publish'      => $publish,
          'Reflector'    => $reflector,
          'Login'        => $login,
          'Software'     => $software,
          'Version'      => $version,
          'Skimmer'      => $skimmer,
          'RF'           => $rf,
          'Club'         => $club,
          'URL'          => $url,
          'Notes'        => $notes,
          'LastActive'   => $lastactive,
          'DaysInactive' => $daysinactive
      ];

      $columns = implode(',', array_keys($data));
      $placeholders = implode(',', array_fill(0, count($data), '?'));

      $query = "REPLACE INTO dxcluster ($columns) VALUES ($placeholders)";

      $stmt = mysqli_prepare($dbh, $query);

      if (!$stmt) {
          error_log('Database prepare failed: ' . mysqli_error($dbh));
          http_response_code(500);
          mysqli_close($dbh);
          exit('Unable to update the database.');
      }

      $types = str_repeat('s', count($data));
      $values = array_values($data);

      if ( !mysqli_stmt_bind_param($stmt, $types, ...$values) ) {
          error_log('Database bind failed: ' . mysqli_stmt_error($stmt));
          http_response_code(500);
          mysqli_stmt_close($stmt);
          mysqli_close($dbh);
          exit('Unable to update the database.');
      }

      if ( !mysqli_stmt_execute($stmt) ) {
          error_log('Database execute failed: ' . mysqli_stmt_error($stmt));
          http_response_code(500);
          mysqli_stmt_close($stmt);
          mysqli_close($dbh);
          exit('Unable to update the database.');
      }

      mysqli_stmt_close($stmt);

     if (!empty($email)) {
       if ($reflector == 'Yes') {
         if (empty($sysop) && empty($name)) {
           $email_plus = $email;
         }
         elseif (empty($sysop) && !empty($name)) {
           $email_plus = "\"".$name."\" <".$email.">";
         }
         elseif (!empty($sysop) && empty($name)) {
           $email_plus = "\"".$sysop."\" <".$email.">";
         } else {
           $email_plus = "\"".$name." ".$sysop."\" <".$email.">";
         }
         mail('sysops-request@dxcluster.info','subscribe','subscribe',"From: $email_plus",$options);
       }
       else {
         mail('sysops-request@dxcluster.info','unsubscribe','unsubscribe',"From: $email",$options);
       }
     }

     if ($change) {
       $subject = "$software node $node was updated";
     } else {
       $subject = "$software node $node was added";
     }

     $headers = "From: $from\r\n" .
                "Cc:   $from,ea3cv@cronux.net";

     $message = "$subject. Your listing is here:\n";
     $message .= "\n";
     $message .= "    https://www.dxcluster.info/telnet/index.php?node=$node\n";
     $message .= "\n";
     $message .= "You can make corrections at:\n";
     $message .= "\n";
     $message .= "    https://www.dxcluster.info/telnet/submit.php?node=$node\n";
     $message .= "\n";
     $message .= "If the E-mail address changed, this message was also sent to the old address.\n";
     $message .= "\n";

     $message .= "Node = $node\n";

     $message .= "Address = $address";

     if ( $change && ($address != $old_row['Address']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Port = $port";

     if ( $change && ($port != $old_row['Port']) ) {
       $message .= " (change)";
     }

     $message .= "\n";
     $message .= "\n";

     $message .= "Software = $software";

     if ( $change && ($software != $old_row['Software']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Version = $version";

     if ( $change && ($version != $old_row['Version']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Reverse Beacon Network = $skimmer";

     if ( $change && ($skimmer != $old_row['Skimmer']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "RF = $rf";

     if ( $change && ($rf != $old_row['RF']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Login = $login";

     if ( $change && ($login != $old_row['Login']) ) {
       $message .= " (change)";
     }

     $message .= "\n";
     $message .= "\n";

     $message .= "Grid = $grid";

     if ( $change && ($grid != $old_row['Grid']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "City = $city";

     if ( $change && ($city != $old_row['City']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "State = $state";

     if ( $change && ($state != $old_row['State']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Prefix = $dxcc[$adif]";

     if ( $change && ($adif != $old_row['ADIF']) ) {
       $message .= " (change)";
     }

     $message .= "\n";
     $message .= "\n";

     $message .= "Sysop = $sysop";

     if ( $change && ($sysop != $old_row['Sysop']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Name = $name";

     if ( $change && ($name != $old_row['Name']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Email = $email";

     if ( $change && ($email != $old_row['Email']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Publish = $publish";

     if ( $change && ($publish != $old_row['Publish']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Reflector = $reflector";

     if ( $change && ($reflector != $old_row['Reflector']) ) {
       $message .= " (change)";
     }

     $message .= "\n";
     $message .= "\n";

     $message .= "Club = $club";

     if ( $change && ($club != $old_row['Club']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "URL = $url";

     if ( $change && ($url != $old_row['URL']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     $message .= "Notes = $notes";

     if ( $change && ($notes != $old_row['Notes']) ) {
       $message .= " (change)";
     }

     $message .= "\n";

     mail($email,$subject,$message,$headers,$options);

     // notify old E-mail address also
     if ($change && isset($old_email) && ($email != $old_email)) {
       mail($old_email,$subject,$message,"From: $from",$options);
       mail('sysops-request@dxcluster.info','unsubscribe','unsubscribe',"From: $old_email",$options);
     }
   }

   $labels = array('Node'      => 'Node',
                   'Address'   => 'Address',
                   'Port'      => 'Port',
                   'Active'    => 'Active',

                   'Software'  => 'Node Software',
                   'Version'   => 'Software Version',
                   'Skimmer'   => 'Reverse Beacon Network',
                   'Login'     => 'Web Login',
                   'RF'        => 'RF Port(s)',

                   'Grid'      => 'Grid',
                   'City'      => 'City',
                   'State'     => 'State',
                   'ADIF'      => 'DXCC Prefix',

                   'Sysop'     => 'Sysop Callsign',
                   'Name'      => 'Sysop Name',
                   'Email'     => 'Sysop Email',
                   'Publish'   => 'Link to E-mail',
                   'Reflector' => 'Reflector',

                   'Club'      => 'Club/Organization Name',
                   'URL'       => 'Club/Organization URL',
                   'Notes'     => 'Notes');

      // create DX4WIN.TCP, DX4WIN.KCP, DXCLUSTERS.DAT, and TRCLUSTER.DAT

// Generate the downloadable lists without showing the routines' status messages
// in the browser response. Any other output is retained.
ob_start();
include (__DIR__ . "/generate_files.php");
include (__DIR__ . "/export.php");
$generation_output = ob_get_clean();

$generation_output = preg_replace(
    '/(?:^|<br\\s*\\/?\\s*>|\\r?\\n)\\s*(?:Generating files in:|Exported nodes to:)[^\\r\\n]*(?:<br\\s*\\/?\\s*>)?/i',
    '',
    $generation_output
);
echo $generation_output;

     mysqli_close($dbh);
$site_page_title = 'NODE SUBMISSION RESULTS';
$site_current_page = 'telnet';
$site_page_css = 'css/results.css';
include __DIR__ . '/../page_start.php';
?>
<main class="results-content site-content">
  <p class="results-intro">You just <strong><?php if ($change) { print ('changed'); } else { print ('added'); } ?></strong> this record.
<?php
  if ($change) { print ("Changed values are highlighted in <strong>bold</strong>.\n"); }
?>
  If there is a mistake, use <a href="submit.php?restore=1">Correct this submission</a> to return to the form with your entries preserved.
  When you are satisfied with the results, use the navigation menu to return to the directory.</p>

  <div class="results-table-wrap">
    <table class="results-table">
<?php
    foreach ( $expected as $field ) {
      print ("<tr>\n");
      print ("    <th scope=\"row\">$labels[$field]</th>\n");
      print ("    <td>");

      if ($change && ($old_row[$field] != $_REQUEST[$field])) {
        print ("<strong>");
      }

      if ($field == 'ADIF') {
        $entity = $dxcc[$_REQUEST[$field]];
        print ("$entity");
      } else {
        print ("$_REQUEST[$field]");
      }

      if ($change && ($old_row[$field] != $_REQUEST[$field])) {
        print ("</strong>");
      }

      print ("</td>\n");
      print ("</tr>\n");
    }
?>
    </table>
  </div>
</main>
<?php include __DIR__ . '/../page_end.php'; ?>
