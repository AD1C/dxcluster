<?php

// Database connection settings.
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
include(__DIR__ . "/generate_files.php");
include(__DIR__ . "/export.php");

mysqli_close($dbh);

print "Files regenerated successfully.<br>\n";
print "DX4WIN.TCP<br>\n";
print "DX4WIN.KCP<br>\n";
print "DXCLUSTERS.DAT<br>\n";
print "TRCLUSTER.DAT<br>\n";
print "DXCLUSTER_NODES.CSV<br>\n";

?>
