<?php

// =============================================================================
// CryptoPredictX - PHP-Python Bridge
// Endpoint : GET/POST api/predict_api.php
//
// What this file does:
// 1. Detects Python dynamically (portable across PCs)
// 2. Checks whether market data is outdated in MySQL
// 3. Runs python/update_market_data.py automatically if DB is behind yesterday UTC
// 4. Runs python/predict_model.py
// 5. Returns clean JSON to the frontend
//
// Query params:
//   ?cached=1 - serve cached output/prediction.json
//   ?debug=1  - return resolved paths / environment info only
// =============================================================================

set_time_limit(300);
header('Content-Type: application/json; charset=utf-8');

// Optional during debugging only:
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Capture accidental output so warnings/notices do not break JSON
ob_start();

// -----------------------------------------------------------------------------
// Config
// -----------------------------------------------------------------------------
$BASE_DIR       = realpath(__DIR__ . '/..'); // CryptoPredictX/
$SCRIPT         = $BASE_DIR . '/python/predict_model.py';
$UPDATER_SCRIPT = $BASE_DIR . '/python/update_market_data.py';
$OUTPUT_JSON    = $BASE_DIR . '/output/prediction.json';
$MODEL_DIR      = $BASE_DIR . '/model/';

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'cryptopredict';

// -----------------------------------------------------------------------------
// Fatal-error guard: always try to return JSON
// -----------------------------------------------------------------------------
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err !== null && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $buffer = ob_get_contents();
        if ($buffer !== false && $buffer !== '') {
            @ob_clean();
        }

        echo json_encode([
            'success' => false,
            'status'  => 'error',
            'error'   => 'PHP fatal error.',
            'details' => $err['message'],
            'file'    => $err['file'],
            'line'    => $err['line'],
        ], JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
    }
});

// -----------------------------------------------------------------------------
// Helpers
// -----------------------------------------------------------------------------
function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);

    $buffer = ob_get_contents();
    if ($buffer !== false && trim($buffer) !== '') {
        @ob_clean();
        $data['_php_buffer'] = $buffer;
    } else {
        @ob_clean();
    }

    // JSON_INVALID_UTF8_SUBSTITUTE prevents json_encode from returning false
    // when raw_output contains non-UTF-8 bytes (e.g. Windows-encoded TF stderr).
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

    if ($encoded === false) {
        // Fallback: sanitize strings and retry
        array_walk_recursive($data, static function (&$v): void {
            if (is_string($v)) {
                $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
            }
        });
        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    if ($encoded === false) {
        // Last resort: return a minimal error payload
        $encoded = json_encode([
            'success' => false,
            'status'  => 'error',
            'error'   => 'JSON encoding failed: ' . json_last_error_msg(),
        ]);
    }

    echo $encoded;
    exit;
}

function json_error(string $message, array $extra = [], int $statusCode = 200): void
{
    json_response(array_merge([
        'success' => false,
        'status'  => 'error',
        'error'   => $message,
    ], $extra), $statusCode);
}

function extract_json_from_output(string $raw): ?array
{
    $decoded = json_decode($raw, true);
    if ($decoded !== null) {
        return $decoded;
    }

    $start = strpos($raw, '{');
    if ($start !== false) {
        $decoded = json_decode(substr($raw, $start), true);
        if ($decoded !== null) {
            return $decoded;
        }
    }

    $lines = array_reverse(explode("\n", $raw));
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] !== '{') {
            continue;
        }
        $decoded = json_decode($line, true);
        if ($decoded !== null) {
            return $decoded;
        }
    }

    return null;
}

function get_yesterday_utc(): string
{
    return (new DateTime('now', new DateTimeZone('UTC')))
        ->modify('-1 day')
        ->format('Y-m-d');
}

/**
 * Query forexfactory_events for tomorrow's HIGH-impact USD events.
 * Returns a structured block ready to be embedded in the API response.
 */
function get_tomorrow_usd_events(
    string $host, string $user, string $pass, string $db
): array {
    $tomorrow = (new DateTime('now', new DateTimeZone('UTC')))
        ->modify('+1 day')
        ->format('Y-m-d');

    $default = [
        'date'                => $tomorrow,
        'has_major_usd_event' => false,
        'events'              => [],
        'message'             => 'No major USD event affects the market tomorrow.',
    ];

    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($host, $user, $pass, $db);
    if ($conn->connect_error) {
        return $default; // DB unavailable — degrade gracefully
    }
    $conn->set_charset('utf8mb4');

    $stmt = $conn->prepare(
        "SELECT event_time, currency, impact, event_name
         FROM forexfactory_events
         WHERE event_date = ?
           AND UPPER(TRIM(currency)) = 'USD'
           AND LOWER(TRIM(impact))  = 'high'
         ORDER BY event_time ASC"
    );

    if (!$stmt) {
        $conn->close();
        return $default;
    }

    $stmt->bind_param('s', $tomorrow);
    $stmt->execute();
    $res = $stmt->get_result();

    $events = [];
    while ($row = $res->fetch_assoc()) {
        $events[] = [
            'time'       => htmlspecialchars((string)($row['event_time'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'currency'   => 'USD',
            'impact'     => 'High',
            'event_name' => htmlspecialchars((string)($row['event_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
        ];
    }

    $stmt->close();
    $conn->close();

    if (empty($events)) {
        return $default;
    }

    $names = array_map(fn($e) => $e['event_name'], $events);
    return [
        'date'                => $tomorrow,
        'has_major_usd_event' => true,
        'events'              => $events,
        'message'             => 'Major USD events tomorrow: ' . implode(', ', $names),
    ];
}

function db_connect(string $host, string $user, string $pass, string $db): mysqli
{
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($host, $user, $pass, $db);

    if ($conn->connect_error) {
        throw new RuntimeException('MySQL connection failed: ' . $conn->connect_error);
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

function get_latest_db_date(mysqli $conn, string $table): ?string
{
    $sql = "SELECT MAX(date) AS latest_date FROM `$table`";
    $res = $conn->query($sql);

    if (!$res) {
        throw new RuntimeException("Query failed for table {$table}: " . $conn->error);
    }

    $row = $res->fetch_assoc();
    $res->free();

    return !empty($row['latest_date']) ? $row['latest_date'] : null;
}

function should_run_market_update(mysqli $conn): array
{
    $targetLastDate = get_yesterday_utc();
    $latestBtcDate  = get_latest_db_date($conn, 'bitcoin_prices');

    if ($latestBtcDate === null) {
        return [
            'run'                   => true,
            'last_db_date'          => null,
            'target_last_date'      => $targetLastDate,
            'update_trigger_reason' => 'empty_table',
        ];
    }

    if ($latestBtcDate < $targetLastDate) {
        return [
            'run'                   => true,
            'last_db_date'          => $latestBtcDate,
            'target_last_date'      => $targetLastDate,
            'update_trigger_reason' => 'outdated',
        ];
    }

    return [
        'run'                   => false,
        'last_db_date'          => $latestBtcDate,
        'target_last_date'      => $targetLastDate,
        'update_trigger_reason' => 'up_to_date',
    ];
}

function detect_python(): array
{
    $py_override = ''; // Leave blank normally. Use only if you explicitly want an override.

    $py_exe    = '';
    $py_args   = '';
    $py_mode   = '';
    $py_source = '';

    // Step 1: manual override
    if ($py_override !== '' && file_exists($py_override)) {
        $py_exe    = $py_override;
        $py_args   = '';
        $py_mode   = 'python.exe';
        $py_source = 'hardcoded override';
    }

    // Step 2: Windows py launcher
    if ($py_exe === '') {
        $py_path = trim(shell_exec('where py 2>NUL') ?? '');
        if ($py_path !== '') {
            $py_ver = trim(shell_exec('py -3 --version 2>NUL') ?? '');
            if (stripos($py_ver, 'Python 3') !== false) {
                $py_exe    = 'py';
                $py_args   = '-3';
                $py_mode   = 'py launcher';
                $py_source = 'py launcher (py -3)';
            }
        }
    }

    // Step 3: scan PATH for python/python3
    if ($py_exe === '') {
        $candidates = array_merge(
            explode("\n", trim(shell_exec('where python 2>NUL') ?? '')),
            explode("\n", trim(shell_exec('where python3 2>NUL') ?? ''))
        );

        foreach ($candidates as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (stripos($line, 'WindowsApps') !== false) {
                continue; // skip Microsoft Store shims
            }
            if (file_exists($line)) {
                $py_exe    = $line;
                $py_args   = '';
                $py_mode   = 'python.exe';
                $py_source = 'where (PATH scan)';
                break;
            }
        }
    }

    if ($py_exe === '') {
        throw new RuntimeException(
            'No usable Python executable found. Install Python and add it to PATH.'
        );
    }

    return [
        'py_exe'    => $py_exe,
        'py_args'   => $py_args,
        'py_mode'   => $py_mode,
        'py_source' => $py_source,
    ];
}

function build_python_command(array $py, string $script, array $args = []): string
{
    $parts = [];

    if ($py['py_exe'] === 'py') {
        $parts[] = 'py';
        if ($py['py_args'] !== '') {
            $parts[] = $py['py_args'];
        }
    } else {
        $parts[] = escapeshellarg($py['py_exe']);
        if ($py['py_args'] !== '') {
            $parts[] = $py['py_args'];
        }
    }

    $parts[] = escapeshellarg($script);

    foreach ($args as $arg) {
        $parts[] = escapeshellarg((string)$arg);
    }

    $inner = implode(' ', $parts);

    if (PHP_OS_FAMILY === 'Windows') {
        // Running through cmd fixes common Apache/PHP environment issues with `py`.
        return 'cmd /d /s /c "' . $inner . ' 2>&1"';
    }

    return $inner . ' 2>&1';
}

function run_command(string $cmd): array
{
    $lines = [];
    $exitCode = 0;

    exec($cmd, $lines, $exitCode);

    return [
        'command'    => $cmd,
        'exit_code'  => $exitCode,
        'raw_output' => trim(implode("\n", $lines)),
    ];
}

// -----------------------------------------------------------------------------
// Validate mode
// -----------------------------------------------------------------------------
$valid_modes  = ['btc', 'eth', 'eth_from_btc', 'both'];
$req_mode_raw = isset($_GET['mode']) ? (string) $_GET['mode']
              : (isset($_POST['mode']) ? (string) $_POST['mode'] : 'both');
$req_mode     = strtolower(trim($req_mode_raw));
$mode         = in_array($req_mode, $valid_modes, true) ? $req_mode : 'both';
$mode_was_sanitised = ($mode !== $req_mode);

$expect_btc = in_array($mode, ['btc', 'both'], true);
$expect_eth = in_array($mode, ['eth', 'eth_from_btc', 'both'], true);

// -----------------------------------------------------------------------------
// Basic file checks
// -----------------------------------------------------------------------------
if (!file_exists($SCRIPT)) {
    json_error('Prediction script not found.', [
        'python_script_path' => $SCRIPT,
    ]);
}

if (!file_exists($UPDATER_SCRIPT)) {
    json_error('Updater script not found.', [
        'updater_script_path' => $UPDATER_SCRIPT,
    ]);
}

// -----------------------------------------------------------------------------
// Python detection
// -----------------------------------------------------------------------------
try {
    $py = detect_python();
} catch (Throwable $e) {
    json_error($e->getMessage(), [
        'python_script_path'  => $SCRIPT,
        'updater_script_path' => $UPDATER_SCRIPT,
    ]);
}

// -----------------------------------------------------------------------------
// Debug mode
// -----------------------------------------------------------------------------
if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    json_response([
        'success'            => true,
        'status'             => 'debug',
        'base_dir'           => $BASE_DIR,
        'python_script'      => $SCRIPT,
        'updater_script'     => $UPDATER_SCRIPT,
        'output_json'        => $OUTPUT_JSON,
        'model_dir'          => $MODEL_DIR,
        'script_exists'      => file_exists($SCRIPT),
        'updater_exists'     => file_exists($UPDATER_SCRIPT),
        'output_exists'      => file_exists($OUTPUT_JSON),
        'model_exists'       => is_dir($MODEL_DIR),
        'db_host'            => $DB_HOST,
        'db_name'            => $DB_NAME,
        'mode_received'      => $req_mode_raw,
        'mode_used'          => $mode,
        'mode_was_sanitised' => $mode_was_sanitised,
        'python_mode'        => $py['py_mode'],
        'python_executable'  => $py['py_exe'],
        'python_args'        => $py['py_args'],
        'python_source'      => $py['py_source'],
    ]);
}

// -----------------------------------------------------------------------------
// Cached mode
// -----------------------------------------------------------------------------
if (isset($_GET['cached']) && $_GET['cached'] === '1') {
    if (!file_exists($OUTPUT_JSON)) {
        json_error('No cached prediction found. Run the model first.');
    }

    $payload = json_decode(file_get_contents($OUTPUT_JSON), true);
    if ($payload === null) {
        json_error('Cached prediction.json is not valid JSON.');
    }

    $payload['cached'] = true;
    $payload['cache_age_s'] = time() - filemtime($OUTPUT_JSON);

    json_response($payload);
}

// -----------------------------------------------------------------------------
// 1) Decide whether updater must run
// -----------------------------------------------------------------------------
try {
    $conn = db_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $updateCheck = should_run_market_update($conn);
    $conn->close();
} catch (Throwable $e) {
    json_error('Database pre-check failed.', [
        'details'         => $e->getMessage(),
        'db_host'         => $DB_HOST,
        'db_name'         => $DB_NAME,
        'data_update_run' => false,
    ]);
}

$dataUpdateRun     = false;
$updateCommandUsed = null;
$updateRawOutput   = null;

// -----------------------------------------------------------------------------
// 2) Run updater if needed
// -----------------------------------------------------------------------------
if ($updateCheck['run'] === true) {
    $dataUpdateRun = true;

    $updateCmd = build_python_command($py, $UPDATER_SCRIPT);

    $updateResult      = run_command($updateCmd);
    $updateCommandUsed = $updateResult['command'];
    $updateRawOutput   = $updateResult['raw_output'];

    if ($updateResult['exit_code'] !== 0) {
        json_error('Market data updater failed.', [
            'data_update_run'        => true,
            'last_db_date'           => $updateCheck['last_db_date'],
            'target_last_date'       => $updateCheck['target_last_date'],
            'update_trigger_reason'  => $updateCheck['update_trigger_reason'],
            'update_command_used'    => $updateCommandUsed,
            'update_raw_output'      => $updateRawOutput,
            'updater_exit_code'      => $updateResult['exit_code'],
        ]);
    }

    // Re-check DB after updater
    try {
        $conn = db_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
        $latestAfterUpdate = get_latest_db_date($conn, 'bitcoin_prices');
        $conn->close();
        $updateCheck['last_db_date_after_update'] = $latestAfterUpdate;
    } catch (Throwable $e) {
        $updateCheck['last_db_date_after_update'] = null;
        $updateCheck['post_update_db_error'] = $e->getMessage();
    }
}

// -----------------------------------------------------------------------------
// 3) Run prediction model
// -----------------------------------------------------------------------------
$use_gold = (isset($_GET['use_gold']) && $_GET['use_gold'] === '1') ? '1' : '0';
$use_news = (isset($_GET['use_news']) && $_GET['use_news'] === '1') ? '1' : '0';

$predictCmd = build_python_command($py, $SCRIPT, [
    '--json', '--mode', $mode,
    '--use_gold', $use_gold,
    '--use_news', $use_news,
]);

$predictResult = run_command($predictCmd);
$output        = $predictResult['raw_output'];
$exit_code     = $predictResult['exit_code'];

$debugFields = [
    'mode_received'            => $req_mode_raw,
    'mode_used'                => $mode,
    'mode_was_sanitised'       => $mode_was_sanitised,
    'expect_btc'               => $expect_btc,
    'expect_eth'               => $expect_eth,
    'command_used'             => $predictResult['command'],
    'exit_code'                => $exit_code,
    'python_mode'              => $py['py_mode'],
    'python_executable'        => $py['py_exe'],
    'python_args'              => $py['py_args'],
    'python_source'            => $py['py_source'],
    'python_script_path'       => $SCRIPT,
    'raw_output'               => $output !== '' ? $output : '(empty — Python produced no output)',
    'data_update_run'          => $dataUpdateRun,
    'last_db_date'             => $updateCheck['last_db_date'],
    'target_last_date'         => $updateCheck['target_last_date'],
    'update_trigger_reason'    => $updateCheck['update_trigger_reason'],
    'update_command_used'      => $updateCommandUsed,
    'update_raw_output'        => $updateRawOutput,
];

if (isset($updateCheck['last_db_date_after_update'])) {
    $debugFields['last_db_date_after_update'] = $updateCheck['last_db_date_after_update'];
}
if (isset($updateCheck['post_update_db_error'])) {
    $debugFields['post_update_db_error'] = $updateCheck['post_update_db_error'];
}

// -----------------------------------------------------------------------------
// 4) Parse Python JSON output
// -----------------------------------------------------------------------------
$payload = extract_json_from_output($output);

if ($payload !== null) {
    if (!array_key_exists('success', $payload)) {
        $payload['success'] = ($exit_code === 0);
    }

    $payload['cached'] = false;

    foreach ($debugFields as $k => $v) {
        $payload[$k] = $v;
    }

    $notes = [];
    if ($expect_btc && empty($payload['btc_prediction'])) {
        $notes[] = 'btc_prediction is null even though mode="' . $mode . '" should produce it.';
    }
    if ($expect_eth && empty($payload['eth_prediction'])) {
        $notes[] = 'eth_prediction is null even though mode="' . $mode . '" should produce it.';
    }
    if (!empty($notes)) {
        $payload['notes'] = $notes;
    }

    // Inject tomorrow's high-impact USD events (best-effort)
    $payload['tomorrow_events'] = get_tomorrow_usd_events($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

    json_response($payload);
}

// -----------------------------------------------------------------------------
// 5) Could not parse Python output
// -----------------------------------------------------------------------------
json_error('Could not parse Python output as JSON. Check raw_output for the full Python error.', $debugFields);