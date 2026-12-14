<?php

// create DX4WIN.TCP, DX4WIN.KCP, DXCLUSTERS.DAT, and TRCLUSTER.DAT

$tcp = fopen(__DIR__ . "/DX4WIN.TCP",     "w");
$kcp = fopen(__DIR__ . "/DX4WIN.KCP",     "w");
$dat = fopen(__DIR__ . "/DXCLUSTERS.DAT", "w");
$tr4 = fopen(__DIR__ . "/TRCLUSTER.DAT",  "w");

print "Generating files in: " . __DIR__ . "<br>\n";

if (!$tcp || !$kcp || !$dat || !$tr4) {
    die("Unable to create one or more output files.");
}

fwrite($tcp, "RBN>Reverse Beacon Network,telnet.reversebeacon.net:7000\r\n");
fwrite($tcp, "LOCAL>CC User,localhost:7300\r\n");

fwrite($kcp, "RBN>Reverse Beacon Network,telnet.reversebeacon.net:7000\r\n");
fwrite($kcp, "LOCAL>CC User,localhost:7300\r\n");

fwrite($tr4, "telnet.reversebeacon.net:7000\r\n");
fwrite($tr4, "foc.dj1yfk.de:7300\r\n");

$query = mysqli_query($dbh, "SELECT * FROM dxcluster ORDER BY Node")
    or die("Database query failed: " . mysqli_error($dbh));

$date = 0;

while ($row = mysqli_fetch_array($query, MYSQLI_ASSOC))
{
    $node = $row['Node'];

    if (empty($node)) {
        continue;
    }

    $active = $row['Active'];

    if ($active == "No") {
        continue;
    }

    $city     = $row['City'];
    $state    = $row['State'];
    $adif     = $row['ADIF'];
    $address  = $row['Address'];
    $port     = $row['Port'];
    $software = $row['Software'];

    fwrite($dat, "\"$node\",\"$address\",\"$port\",\"$software\"\r\n");

    fwrite($tcp, "$node>");
    fwrite($kcp, "$node>");

    /*
     * Verify that the database contains a valid ADIF value.
     */
    if (!isset($dxcc[$adif])) {
        die("Unknown ADIF value $adif for node $node");
    }

    /*
     * The DXCC entry is expected to have the form:
     *
     *     PREFIX - Entity
     *
     * Split it into those two parts.
     */

    $keywords = preg_split("/-/", $dxcc[$adif], 2);

    if (count($keywords) != 2) {
        die("Invalid DXCC entry for ADIF $adif for node $node: " . $dxcc[$adif]);
    }

    $prefix = trim($keywords[0]);
    $entity = strtoupper(trim($keywords[1]));

    switch ($adif) {
    case 1:   // Canada
    case 150: // Australia
    case 291: // USA
    case 202: // Puerto Rico
    case 285: // Virgin Islands
        fwrite($tcp, "$city-$state");
        fwrite($kcp, "$city-$state");
        break;

    default:
        fwrite($tcp, "$city-$entity");
        fwrite($kcp, "$city-$entity");
        break;
    }

    fwrite($tcp, ",$address");
    fwrite($kcp, ",$address");
    fwrite($tr4, "$address");

    if ($port != "23") {
        fwrite($tcp, ":$port");
        fwrite($kcp, ":$port");
        fwrite($tr4, ":$port");
    }

    // keep-alive
    fwrite($kcp, "|3\r\n");

    fwrite($tcp, "\r\n");
    fwrite($tr4, "\r\n");

    if (strcmp($row['Date'], $date) > 0) {
        $date = $row['Date'];
    }
}

if ($date == 0) {
    die("No active DX Cluster nodes found.");
}

$keywords = preg_split("/-/", $date);

$yyy     = $keywords[0] % 100;
$century = ($keywords[0] - $yyy) / 100;

fwrite($tcp, "VERSION,$century.$yyy.$keywords[1].$keywords[2]\r\n");
fwrite($kcp, "VERSION,$century.$yyy.$keywords[1].$keywords[2]\r\n");
fwrite($dat, "\"VERSION\",\"$century.$yyy.$keywords[1].$keywords[2]\",\"23\"\r\n");

fclose($tcp);
fclose($kcp);
fclose($dat);
fclose($tr4);

?>
