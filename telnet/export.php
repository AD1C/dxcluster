<?php

/*
$dbh = mysqli_connect(
    'localhost',
    'ad1ccus1_ad1c',
    'ad1c',
    'ad1ccus1_db'
) or die(
    'I cannot connect to the database because: ' . mysqli_connect_error()
);
*/

date_default_timezone_set('UTC');

/* only ACTIVE nodes */
$query = "SELECT * FROM dxcluster WHERE Active = 'Yes' ORDER BY Node";
$result = mysqli_query($dbh, $query);

if (!$result) {
    die('Database query failed: ' . mysqli_error($dbh));
}

/* Open CSV output file */

$filename = __DIR__ . "/DXCLUSTER_NODES.CSV";

$handle = fopen($filename, "w");

if ($handle === false) {
    mysqli_free_result($result);
    mysqli_close($dbh);
    die("Unable to create $filename");
}

/* Write timestamp */

if (fwrite($handle, date("Y-m-d H:i:s") . "\n") === false) {
    die("Unable to write timestamp to CSV file");
}

/* Write column headings */

$csv_header = array();

foreach (mysqli_fetch_fields($result) as $field) {
    $csv_header[] = $field->name;
}

if (fputcsv($handle, $csv_header, ',', '"', '') === false) {
    die("Unable to write CSV header");
}

/* Write data rows */

while ($row = mysqli_fetch_row($result)) {
    if (fputcsv($handle, $row, ',', '"', '') === false) {
        die("Unable to write CSV data");
    }
}

/* Cleanup */

fclose($handle);
mysqli_free_result($result);

/*
mysqli_close($dbh);
*/

print "Exported nodes to: " . __DIR__ . "<br>\n";

?>
