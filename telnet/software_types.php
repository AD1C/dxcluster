<?php
/*
 * DX Cluster nodes by software type
 *
 * Counts ACTIVE nodes only. Software categories are discovered automatically.
 *
 * Database connection settings are read from:
 *   /home/ad1ccus1/db_config.php
 */

// Combine categories with fewer than this many nodes into "Other".
$other_threshold = 5;

// Database connection settings.
require_once('/home/ad1ccus1/db_config.php');

$dbh = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$dbh) {
    http_response_code(500);
    error_log('Software statistics: database connection failed: ' . mysqli_connect_error());
    exit('Unable to retrieve node statistics at this time.');
}

mysqli_set_charset($dbh, 'utf8mb4');

/*
 * One aggregate query: no individual node records are fetched.
 * NULL and blank Software values are grouped as "(Unknown)".
 */
$sql = "
    SELECT
        COALESCE(NULLIF(TRIM(Software), ''), '(Unknown)') AS software,
        COUNT(*) AS node_count
    FROM dxcluster
    WHERE Active = 'Yes'
    GROUP BY COALESCE(NULLIF(TRIM(Software), ''), '(Unknown)')
    ORDER BY node_count DESC, software
";

$result = mysqli_query($dbh, $sql);

if (!$result) {
    error_log('Software statistics: query failed: ' . mysqli_error($dbh));
    mysqli_close($dbh);
    http_response_code(500);
    exit('Unable to retrieve node statistics at this time.');
}

$labels = [];
$counts = [];
$legend_labels = [];
$legend_counts = [];
$other_count = 0;
$total_nodes = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $software = $row['software'];
    $count = (int) $row['node_count'];

    $legend_labels[] = $software;
    $legend_counts[] = $count;

    $total_nodes += $count;

    if ($count < $other_threshold) {
        $other_count += $count;
    } else {
        $labels[] = $software;
        $counts[] = $count;
    }
}

mysqli_free_result($result);
mysqli_close($dbh);

if ($other_count > 0) {
    $labels[] = 'Other';
    $counts[] = $other_count;
}

$chart_labels = json_encode(
    $labels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$chart_counts = json_encode($counts);

$legend_labels_json = json_encode(
    $legend_labels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$legend_counts_json = json_encode($legend_counts);

$updated = gmdate('d-M-Y H:i') . ' UTC';
?>

<?php
$site_page_title = 'DX CLUSTER NODES BY SOFTWARE TYPE';
$site_current_page = 'telnet';
$site_extra_head = <<<'HTML'
<meta name="robots" content="noindex, nofollow">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
<style>
        .software-summary {
            text-align: center;
            margin: 0 12px 1.5rem;
        }
        .software-chart-container {
            position: relative;
            width: 100%;
            max-width: 760px;
            height: 560px;
            margin: 0 auto;
        }
        .software-empty {
            text-align: center;
            padding: 2rem;
        }
        @media (max-width: 600px) {
            .software-chart-container { height: 460px; }
        }
</style>
HTML;
include __DIR__ . '/../page_start.php';
?>
<main class="site-content">
    <p class="software-summary">
        <strong><?php echo number_format($total_nodes); ?></strong>
        active nodes
        &nbsp;|&nbsp;
        Updated <?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <?php if ($total_nodes === 0): ?>
        <p class="software-empty">No active nodes were found.</p>
    <?php else: ?>
        <div class="software-chart-container">
            <canvas id="softwareChart"
                    role="img"
                    aria-label="Pie chart showing active DX Cluster nodes by software type">
                Active DX Cluster nodes by software type.
            </canvas>
        </div>

        <script>

            const labels = <?php echo $chart_labels; ?>;
            const counts = <?php echo $chart_counts; ?>;
            const legendLabels = <?php echo $legend_labels_json; ?>;
            const legendCounts = <?php echo $legend_counts_json; ?>;
            const total = counts.reduce((sum, value) => sum + value, 0);

            // Color palette inspired by the reference image.
            const palette = [
                '#24699A',  // Blue
                '#21A6AD',  // Teal
                '#F6A92E',  // Orange
                '#9B59B6',  // Purple
                '#2EAD82',  // Green
                '#8293A0'   // Slate gray
            ];

            // Assign colors to the pie slices.
            const sliceColors = counts.map(
                (value, index) => palette[index % palette.length]
            );

            Chart.register(ChartDataLabels);

            new Chart(document.getElementById('softwareChart'), {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        data: counts,
                        backgroundColor: sliceColors,
                        borderColor: '#ffffff',
                        borderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {

                        legend: {
                            position: 'right',
                            onClick: function() {},
                            labels: {
                                generateLabels: function(chart) {
                                    const otherIndex = chart.data.labels.indexOf('Other');

                                    const items = legendLabels.map(function(label, index) {
                                        let chartIndex = chart.data.labels.indexOf(label);

                                        // Small categories use the Other slice color.
                                        if (chartIndex === -1) {
                                            chartIndex = otherIndex;
                                        }

                                        const style = chart.getDatasetMeta(0)
                                            .controller.getStyle(chartIndex);

                                        return {
                                            text: label + ' (' +
                                                legendCounts[index].toLocaleString() + ')',
                                            fillStyle: style.backgroundColor,
                                            strokeStyle: style.borderColor,
                                            lineWidth: style.borderWidth,
                                            hidden: false,
                                            index: chartIndex
                                        };
                                    });

                                    // Show the combined Other total.
                                    if (otherIndex !== -1) {
                                        const style = chart.getDatasetMeta(0)
                                            .controller.getStyle(otherIndex);

                                        items.push({
                                            text: 'Other total (' +
                                                chart.data.datasets[0].data[otherIndex]
                                                    .toLocaleString() + ')',
                                            fillStyle: style.backgroundColor,
                                            strokeStyle: style.borderColor,
                                            lineWidth: style.borderWidth,
                                            hidden: false,
                                            index: otherIndex
                                        });
                                    }

                                    return items;
                                }
                            }
                        },

                        datalabels: {
                            color: '#ffffff',
                            font: {
                                weight: 'bold',
                                size: 12
                            },
                            formatter: function(value) {
                                const percent = 100 * value / total;
                                return percent >= 2 ? percent.toFixed(1) + '%' : '';
                            }
                        },

                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const value = context.parsed;
                                    const percent = total
                                        ? (100 * value / total).toFixed(1)
                                        : '0.0';

                                    return context.label + ': ' +
                                        value.toLocaleString() + ' (' +
                                        percent + '%)';
                                }
                            }
                        }
                    }
                }
            });

        </script>
    <?php endif; ?>

</main>
<?php include __DIR__ . '/../page_end.php'; ?>
