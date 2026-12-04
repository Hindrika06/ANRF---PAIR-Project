<?php
// Executable prefix prevents direct HTTP disclosure of the persisted state.
function spokeLoginStates($change = null) {
    $path = __DIR__ . '/spoke_login_state_data.php';
    $file = fopen($path, 'c+');
    if (!$file || !flock($file, LOCK_EX)) {
        throw new RuntimeException('Login controls are temporarily unavailable.');
    }
    try {
        $raw = stream_get_contents($file);
        $prefix = "<?php http_response_code(404); exit; ?>\n";
        $states = [];
        if ($raw !== '') {
            if (substr($raw, 0, strlen($prefix)) !== $prefix) throw new RuntimeException('Invalid login control storage.');
            $states = json_decode(substr($raw, strlen($prefix)), true);
            if (!is_array($states)) throw new RuntimeException('Invalid login control storage.');
        }
        if ($change !== null) {
            $id = (string)$change['id'];
            $previous = $states[$id] ?? ['active' => 1, 'version' => 0];
            if ((int)$previous['active'] !== (int)$change['active']) {
                $states[$id] = ['active' => (int)$change['active'], 'version' => (int)$previous['version'] + 1, 'changed_by' => (int)$change['by'], 'changed_at' => gmdate('c')];
            }
        }
        if ($change !== null || $raw === '') {
            $payload = $prefix . json_encode($states, JSON_THROW_ON_ERROR);
            rewind($file);
            if (fwrite($file, $payload) !== strlen($payload)) throw new RuntimeException('Could not save login status.');
            ftruncate($file, strlen($payload));
            fflush($file);
        }
        return $states;
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
}
function spokeLoginState($id) {
    $states = spokeLoginStates();
    return $states[(string)$id] ?? ['active' => 1, 'version' => 0];
}
