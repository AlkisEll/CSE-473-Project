<?php
// =============================================================================
// CryptoPredictX - PHP-Python Bridge  (Dual LSTM Edition)
// Endpoint : GET/POST api/predict_api.php
//
// Runs python/predict_model.py which trains two LSTM pipelines and returns
// a single JSON object containing both BTC and ETH next-day predictions.
//
// Success response (passed through from Python):
//   success         - true
//   status          - "ok"
//   btc_prediction  - { predicted_next_day_btc_close, last_known_btc_close,
//                       rmse, r2, confidence, last_updated }
//   eth_prediction  - { predicted_next_day_eth_close, last_known_eth_close,
//                       rmse, r2, confidence, last_updated }
//   last_updated    - date string
//   message         - human-readable status
//
// Error response: success=false + debug fields
//
// Query params:
//   ?cached=1 - serve cached output/prediction.json (skip Python subprocess)
//   ?debug=1  - return resolved paths for diagnostics
// =============================================================================

// TensorFlow training can take 30-90 seconds — extend PHP execution limit
set_time_limit(180);

header('Content-Type: application/json; charset=utf-8');

// --------------------------------------------------------------------------
// Absolute paths — all derived from __DIR__ (= .../api/)
// Changing the api/ folder location is the only thing that ever needs updating
// --------------------------------------------------------------------------
$BASE_DIR    = realpath(__DIR__ . '/..');            // CryptoPredictX/
$SCRIPT      = $BASE_DIR . '/python/predict_model.py';  // ONLY python/ script
$BTC_CSV     = $BASE_DIR . '/data/btc-usd-max.csv';
$ETH_CSV     = $BASE_DIR . '/data/eth-usd-max.csv';
$OUTPUT_JSON = $BASE_DIR . '/output/prediction.json';
$MODEL_DIR   = $BASE_DIR . '/model/';

// --------------------------------------------------------------------------
// Helper: return a JSON error and exit
// --------------------------------------------------------------------------
function json_error(string $message, string $raw = ''): void {
    echo json_encode([
        'status'  => 'error',
        'message' => $message,
        'raw'     => $raw,
    ]);
    exit;
}

// --------------------------------------------------------------------------
// Helper: extract JSON from potentially-polluted output
//
// Python's print_json() always outputs json.dumps(obj, indent=2) which starts
// with '{'. TensorFlow/Python warnings printed before this via 2>&1 redirect
// contaminate the output. We find the first '{' and attempt to decode from
// there, giving us the actual JSON payload regardless of prefix noise.
// --------------------------------------------------------------------------
function extract_json_from_output(string $raw): ?array {
    // Attempt A: the whole output is clean JSON
    $decoded = json_decode($raw, true);
    if ($decoded !== null) {
        return $decoded;
    }

    // Attempt B: strip everything before the first '{' (TF warning prefix)
    $start = strpos($raw, '{');
    if ($start !== false) {
        $decoded = json_decode(substr($raw, $start), true);
        if ($decoded !== null) {
            return $decoded;
        }
    }

    // Attempt C: Python error path uses print() then sys.exit(1);
    // the JSON block may be on the last line starting with '{'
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

// --------------------------------------------------------------------------
// ?debug=1 — return all resolved paths without running anything
// --------------------------------------------------------------------------
if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    echo json_encode([
        'status'       => 'debug',
        'base_dir'     => $BASE_DIR,
        'python_script'=> $SCRIPT,
        'btc_csv'      => $BTC_CSV,
        'eth_csv'      => $ETH_CSV,
        'output_json'  => $OUTPUT_JSON,
        'model_dir'    => $MODEL_DIR,
        'script_exists'=> file_exists($SCRIPT),
        'btc_exists'   => file_exists($BTC_CSV),
        'eth_exists'   => file_exists($ETH_CSV),
        'output_exists'=> file_exists($OUTPUT_JSON),
        'model_exists' => is_dir($MODEL_DIR),
    ], JSON_PRETTY_PRINT);
    exit;
}

// --------------------------------------------------------------------------
// ?cached=1 — serve cached result from output/prediction.json
// PHP reads the file Python already wrote – no subprocess needed
// --------------------------------------------------------------------------
if (isset($_GET['cached']) && $_GET['cached'] === '1') {
    if (!file_exists($OUTPUT_JSON)) {
        json_error('No cached prediction found. Run the model first.');
    }
    $age     = time() - filemtime($OUTPUT_JSON);
    $payload = json_decode(file_get_contents($OUTPUT_JSON), true);
    if ($payload === null) {
        json_error('Cached prediction.json is not valid JSON.');
    }
    $payload['cached']      = true;
    $payload['cache_age_s'] = $age;
    echo json_encode($payload, JSON_PRETTY_PRINT);
    exit;
}

// --------------------------------------------------------------------------
// Default: run python/predict_model.py live and parse its stdout
// --------------------------------------------------------------------------
if (!file_exists($SCRIPT)) {
    echo json_encode([
        'success'        => false,
        'error'          => 'Python script not found.',
        'btc_prediction' => null,
        'eth_prediction' => null,
        'python_script_path' => $SCRIPT,
        'raw_output'     => null,
        'command_used'   => null,
    ], JSON_PRETTY_PRINT);
    exit;
}

// --------------------------------------------------------------------------
// Python executable detection — Windows XAMPP safe
//
// We track THREE separate values so the command is built correctly:
//   $py_exe   — the binary to run  (e.g. "py"  or  "C:\...\python.exe")
//   $py_args  — arguments for that binary before the script  (e.g. "-3" or "")
//   $py_mode  — human label for debug output
//
// Keeping exe and args separate avoids the "py -3" quoted-as-one-token bug
// where escapeshellarg("py -3") produces '"py -3"' which Windows rejects.
//
// Detection order:
//   1. Hardcoded path ($py_override) — fastest, most reliable when set
//   2. py launcher  — covers any standard Python 3 install on Windows
//   3. where python / python3 scan — skips all WindowsApps Store stubs
// --------------------------------------------------------------------------

// ── Optional: hardcode your python.exe path here to skip detection entirely.
//    Leave as '' to use automatic detection.
$py_override = '';   // e.g. 'C:\\Users\\alkis\\AppData\\Local\\Programs\\Python\\Python313\\python.exe'

$py_exe    = '';
$py_args   = '';
$py_mode   = '';
$py_source = '';

// ── Step 1: hardcoded override (most reliable when set) ───────────────────
if ($py_override !== '' && file_exists($py_override)) {
    $py_exe    = $py_override;
    $py_args   = '';
    $py_mode   = 'python.exe';
    $py_source = 'hardcoded override';
}

// ── Step 2: py launcher  ──────────────────────────────────────────────────
// Check with `where py` first so we only attempt a known-present binary.
if (empty($py_exe)) {
    $py_path = trim(shell_exec('where py 2>NUL') ?? '');
    if (!empty($py_path)) {
        // Verify it actually speaks Python 3
        $py_ver = trim(shell_exec('py -3 --version 2>NUL') ?? '');
        if (stripos($py_ver, 'Python 3') !== false) {
            $py_exe    = 'py';     // just the executable — NOT "py -3"
            $py_args   = '-3';    // separate version switch
            $py_mode   = 'py launcher';
            $py_source = 'py launcher (py -3)';
        }
    }
}

// ── Step 3: scan PATH, skip all WindowsApps Store stubs ───────────────────
if (empty($py_exe)) {
    $candidates = array_merge(
        explode("\n", trim(shell_exec('where python  2>NUL') ?? '')),
        explode("\n", trim(shell_exec('where python3 2>NUL') ?? ''))
    );
    foreach ($candidates as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (stripos($line, 'WindowsApps') !== false) continue;  // skip Store alias
        if (file_exists($line)) {
            $py_exe    = $line;
            $py_args   = '';
            $py_mode   = 'python.exe';
            $py_source = 'where (PATH scan)';
            break;
        }
    }
}

// ── Step 4: well-known fallback path ──────────────────────────────────────
if (empty($py_exe)) {
    $fallback = 'C:\\Users\\alkis\\AppData\\Local\\Programs\\Python\\Python313\\python.exe';
    if (file_exists($fallback)) {
        $py_exe    = $fallback;
        $py_args   = '';
        $py_mode   = 'python.exe';
        $py_source = 'hardcoded fallback';
    }
}

if (empty($py_exe)) {
    echo json_encode([
        'success'        => false,
        'error'          => 'No usable Python executable found. '
                         . 'The Windows Store alias was skipped. '
                         . 'Install Python from python.org and add it to PATH, '
                         . 'or set $py_override in api/predict_api.php.',
        'btc_prediction' => null,
        'eth_prediction'  => null,
        'python_mode'     => null,
        'python_executable' => null,
        'python_args'     => null,
        'python_source'   => null,
        'python_script_path' => $SCRIPT,
        'command_used'    => null,
        'raw_output'      => null,
    ], JSON_PRETTY_PRINT);
    exit;
}

// --------------------------------------------------------------------------
// Build the command safely
//
// "py -3"  must become:   py -3 "C:\...\script.py" --json 2>&1
//                     NOT: "py -3" "C:\...\script.py" --json 2>&1
//
// We achieve this by quoting ONLY the executable (if it contains spaces)
// and keeping $py_args as a raw token.
// --------------------------------------------------------------------------

// Quote the executable only when it contains spaces (i.e. a full path)
$exe_part  = (strpos($py_exe, ' ') !== false) ? escapeshellarg($py_exe) : $py_exe;
// $py_args is always a simple flag like "-3" or "" — no quoting needed
$args_part = ($py_args !== '') ? ' ' . $py_args : '';

// Validate mode parameter (whitelist to prevent injection)
$valid_modes  = ['btc', 'eth', 'eth_from_btc', 'both'];
$req_mode_raw = isset($_GET['mode'])  ? (string)$_GET['mode']  :
               (isset($_POST['mode']) ? (string)$_POST['mode'] : 'both');
$req_mode     = strtolower(trim($req_mode_raw));
$mode         = in_array($req_mode, $valid_modes, true) ? $req_mode : 'both';
$mode_was_sanitised = ($mode !== $req_mode);   // true if input was invalid and fell back to 'both'

// Determine which predictions are expected for this mode
$expect_btc = in_array($mode, ['btc', 'both'], true);
$expect_eth = in_array($mode, ['eth', 'eth_from_btc', 'both'], true);

// Build command — pass selected mode to Python
$cmd = $exe_part . $args_part . ' ' . escapeshellarg($SCRIPT) . ' --json --mode ' . escapeshellarg($mode) . ' 2>&1';

// Keep a single $python variable so the rest of the file compiles unchanged
$python        = $py_exe . ($py_args !== '' ? ' ' . $py_args : '');
$python_source = $py_source;

// exec() fills $lines array and $exit_code; easier to diagnose than shell_exec()
exec($cmd, $lines, $exit_code);
$output = trim(implode("\n", $lines));

// --------------------------------------------------------------------------
// Debug fields attached to every response so the frontend always has full
// visibility — selected mode, command sent to Python, exit code, raw stdout.
// --------------------------------------------------------------------------
$debug_fields = [
    'mode_received'      => $req_mode_raw,          // exact string from GET/POST
    'mode_used'          => $mode,                  // after whitelist validation
    'mode_was_sanitised' => $mode_was_sanitised,    // true if input was invalid
    'expect_btc'         => $expect_btc,
    'expect_eth'         => $expect_eth,
    'command_used'       => $cmd,
    'exit_code'          => $exit_code,
    'python_mode'        => $py_mode,
    'python_executable'  => $py_exe,
    'python_args'        => $py_args,
    'python_source'      => $py_source,
    'python_script_path' => $SCRIPT,
    'raw_output'         => $output ?: '(empty — Python produced no output)',
];

// ── Extract JSON from Python stdout (robust: strips TF-warning prefix) ────
$payload = extract_json_from_output($output);

if ($payload !== null) {
    // Preserve Python's own success/status values — do NOT force-overwrite them.
    // Only fill success if Python somehow omitted it.
    if (!array_key_exists('success', $payload)) {
        $payload['success'] = ($exit_code === 0);
    }
    $payload['cached'] = false;

    // Attach debug fields to every response (success and failure alike)
    foreach ($debug_fields as $k => $v) {
        $payload[$k] = $v;
    }

    // If a prediction block was expected but came back null, annotate why
    $notes = [];
    if ($expect_btc && empty($payload['btc_prediction'])) {
        $notes[] = 'btc_prediction is null even though mode="' . $mode . '" should produce it — '
                 . 'check raw_output for a Python-side error.';
    }
    if ($expect_eth && empty($payload['eth_prediction'])) {
        $notes[] = 'eth_prediction is null even though mode="' . $mode . '" should produce it — '
                 . 'check raw_output for a Python-side error.';
    }
    if (!empty($notes)) {
        $payload['debug_notes'] = $notes;
    }

    echo json_encode($payload, JSON_PRETTY_PRINT);
    exit;
}

// -- JSON extraction failed entirely: return everything for diagnosis ----------
echo json_encode(array_merge([
    'success'        => false,
    'status'         => 'error',
    'error'          => 'Could not parse Python output as JSON. '
                      . 'Check raw_output for the full Python error.',
    'btc_prediction' => null,
    'eth_prediction' => null,
], $debug_fields), JSON_PRETTY_PRINT);
