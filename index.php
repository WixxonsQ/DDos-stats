<?php
// === REJESTROWANIE RUCHU ===
$logFile = 'stats.json';
$stats = ['total' => 0, 'daily' => [], 'rps_history' => [], 'ips' => []];

if (file_exists($logFile)) {
    $stats = json_decode(file_get_contents($logFile), true);
}

// Zwiększ liczniki
$stats['total']++;
$today = date('Y-m-d');
$stats['daily'][$today] = ($stats['daily'][$today] ?? 0) + 1;

// Zapisz IP
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$stats['ips'][$ip] = ($stats['ips'][$ip] ?? 0) + 1;

// Historia RPS (ostatnie 20 sekund)
$timestamp = time();
$stats['rps_history'][$timestamp] = ($stats['rps_history'][$timestamp] ?? 0) + 1;
if (count($stats['rps_history']) > 30) {
    $stats['rps_history'] = array_slice($stats['rps_history'], -30, null, true);
}

file_put_contents($logFile, json_encode($stats));
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>⚡ CEL Z GRAFEM • MHDDoS ⚡</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #03050a;
            background-image: radial-gradient(circle at 30% 40%, #0ff1 0%, transparent 30%),
                              radial-gradient(circle at 80% 70%, #f0f1 0%, transparent 35%);
            font-family: 'Courier New', monospace;
            color: #b0fff0;
            padding: 16px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .terminal {
            max-width: 1100px;
            width: 100%;
            background: rgba(0, 10, 20, 0.92);
            backdrop-filter: blur(5px);
            border: 3px solid #0ff;
            box-shadow: 0 0 30px #0ff, 0 0 60px #0ff3, inset 0 0 20px #0ff2;
            padding: 25px 20px;
            border-radius: 30px;
        }

        .glitch {
            font-size: 2.3em;
            font-weight: 900;
            text-align: center;
            letter-spacing: 6px;
            text-transform: uppercase;
            color: #0ff;
            text-shadow: 3px 0 0 red, -2px -1px 0 cyan, -1px 2px 0 lime;
            animation: glitch 3s infinite;
        }

        @keyframes glitch {
            0% { text-shadow: 3px 0 0 red, -2px -1px 0 cyan, -1px 2px 0 lime; }
            20% { text-shadow: -3px 2px 0 red, 3px -1px 0 cyan, 2px 1px 0 lime; }
            40% { text-shadow: 2px -2px 0 red, -3px 2px 0 cyan, -2px 1px 0 lime; }
            60% { text-shadow: -2px 2px 0 red, 2px 1px 0 cyan, 3px -1px 0 lime; }
            100% { text-shadow: 3px 0 0 red, -2px -1px 0 cyan, -1px 2px 0 lime; }
        }

        .target-row {
            background: #0a121e;
            border: 2px solid #0ff;
            padding: 18px;
            margin: 25px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: inset 0 0 15px #0ff3;
        }

        .ip {
            font-size: 1.8em;
            font-weight: bold;
            color: #ffffa0;
            text-shadow: 0 0 10px #ff0, 0 0 20px #fa0;
            letter-spacing: 2px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin: 25px 0;
        }

        .stat-card {
            background: #0c1420;
            border: 2px solid #0ff;
            padding: 18px 8px;
            text-align: center;
            box-shadow: 0 0 20px #0ff2, inset 0 0 10px #0ff2;
        }

        .stat-num {
            font-size: 2.6em;
            font-weight: 800;
            color: white;
            text-shadow: 0 0 20px #0ff, 0 0 40px #0ff;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 0.8em;
            color: #8ff;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        .chart-container {
            background: #0a0e14;
            padding: 20px 10px;
            border: 2px solid #f0f;
            margin: 25px 0;
            box-shadow: 0 0 30px #f0f3, inset 0 0 15px #f0f2;
        }

        .attack-log {
            background: #040a0e;
            border: 2px solid #0ff;
            height: 200px;
            overflow-y: scroll;
            padding: 15px;
            font-size: 0.9em;
            color: #a0f0e0;
            margin-top: 25px;
        }

        .log-entry {
            border-bottom: 1px solid #1a4a4a;
            padding: 6px 0;
            font-family: monospace;
        }

        .ip-addr {
            color: #ffaa88;
            font-weight: bold;
        }

        .cmd-box {
            background: #0a0a0a;
            padding: 15px;
            border-left: 10px solid #0ff;
            margin: 20px 0;
            font-size: 1.1em;
            word-break: break-all;
            border-radius: 0 12px 12px 0;
        }

        @media (max-width: 700px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .glitch { font-size: 1.6em; }
            .ip { font-size: 1.2em; }
        }
    </style>
</head>
<body>
<?php
$serverIp = $_SERVER['SERVER_ADDR'] ?? $_SERVER['HTTP_HOST'] ?? 'twoje-ip';
$todayCount = $stats['daily'][$today] ?? 0;
$uniqueIps = count($stats['ips']);
?>
<div class="terminal">
    <div class="glitch">⚡ ARMAGEDDON TARGET ⚡</div>
    <div style="text-align:center; color:#8ff; margin-bottom:10px;">▶ LEGALNY CEL • TYLKO WŁASNY SERWER ◀</div>

    <div class="target-row">
        <span style="color:#0ff;">🎯 CEL (TO TWOJE IP):</span>
        <span class="ip"><?php echo $serverIp; ?></span>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-num"><?php echo number_format($stats['total']); ?></div><div class="stat-label">TOTAL</div></div>
        <div class="stat-card"><div class="stat-num"><?php echo number_format($todayCount); ?></div><div class="stat-label">TODAY</div></div>
        <div class="stat-card"><div class="stat-num"><?php echo $uniqueIps; ?></div><div class="stat-label">IP ATTACKERS</div></div>
        <div class="stat-card"><div class="stat-num" id="rps-live">0</div><div class="stat-label">REQ/S</div></div>
    </div>

    <div class="cmd-box">
        <span style="color:#0ff;">▶ MHDDoS KOMENDA (200 wątków):</span><br>
        <code style="color:#ff0; background:#111; padding:6px; display:block; margin-top:8px;">
            python3 runner.py http http://<?php echo $serverIp; ?> 200 0
        </code>
    </div>

    <div class="chart-container">
        <canvas id="rpsChart" width="400" height="200"></canvas>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; margin:15px 0 5px;">
        <span style="color:#f0f; font-size:1.4em;">📋 OSTATNIE ŻĄDANIA</span>
        <span style="color:#0ff; border:1px solid cyan; padding:5px 12px;">LIVE ⚡</span>
    </div>

    <div class="attack-log" id="logPanel">
        <?php
        $logEntries = array_slice($stats['rps_history'], -15, null, true);
        $times = array_keys($logEntries);
        $reqs = array_values($logEntries);
        ?>
    </div>
</div>

<script>
    // Dane do wykresu
    const timeLabels = <?php echo json_encode(array_map(function($t) { return date('H:i:s', $t); }, array_slice(array_keys($stats['rps_history']), -20))); ?>;
    const requestData = <?php echo json_encode(array_slice(array_values($stats['rps_history']), -20)); ?>;

    const ctx = document.getElementById('rpsChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: timeLabels,
            datasets: [{
                label: 'Zapytania/sek',
                data: requestData,
                backgroundColor: 'rgba(0, 255, 255, 0.8)',
                borderColor: '#0ff',
                borderWidth: 2,
                borderRadius: 6,
                barPercentage: 0.7,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            animation: { duration: 300 },
            scales: {
                y: { beginAtZero: true, grid: { color: '#0ff3' }, ticks: { color: '#0ff' } },
                x: { ticks: { color: '#0ff', maxRotation: 25 } }
            },
            plugins: {
                legend: { labels: { color: '#0ff', font: { size: 14 } } }
            }
        }
    });

    // Auto-odświeżanie statystyk co 2 sekundy (AJAX bez przeładowania strony)
    setInterval(() => {
        fetch('?ajax=1')
            .then(res => res.json())
            .then(data => {
                document.querySelector('.stat-card:nth-child(1) .stat-num').innerText = data.total;
                document.querySelector('.stat-card:nth-child(2) .stat-num').innerText = data.today;
                document.querySelector('.stat-card:nth-child(3) .stat-num').innerText = data.uniqueIps;
                document.getElementById('rps-live').innerText = data.rps;
                // Tutaj można też zaktualizować wykres, logi – rozszerzymy jak chcesz
            });
    }, 2000);
</script>

</body>
</html>
<?php
// === OBSŁUGA AJAX ===
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'total' => number_format($stats['total']),
        'today' => number_format($stats['daily'][$today] ?? 0),
        'uniqueIps' => count($stats['ips']),
        'rps' => $stats['rps_history'][time()] ?? 0
    ]);
    exit;
}
?> 
