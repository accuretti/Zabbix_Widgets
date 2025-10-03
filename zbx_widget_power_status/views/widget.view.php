<?php

$groupids = [];
$hostids = [];

// groupids: aceptar array o CSV
if (isset($_REQUEST['groupids'])) {
    if (is_array($_REQUEST['groupids'])) {
        $groupids = array_values(array_filter(array_map('strval', $_REQUEST['groupids'])));
    }
    else if ($_REQUEST['groupids'] !== '') {
        $groupids = array_values(array_filter(array_map('trim', explode(',', (string)$_REQUEST['groupids']))));
    }
}

// hostids: aceptar array o CSV
if (isset($_REQUEST['hostids'])) {
    if (is_array($_REQUEST['hostids'])) {
        $hostids = array_values(array_filter(array_map('strval', $_REQUEST['hostids'])));
    }
    else if ($_REQUEST['hostids'] !== '') {
        $hostids = array_values(array_filter(array_map('trim', explode(',', (string)$_REQUEST['hostids']))));
    }
}

$method = isset($_REQUEST['method']) ? (string)$_REQUEST['method'] : 'icmp';
$method = in_array($method, ['icmp', 'availability'], true) ? $method : 'icmp';
$fresh_seconds = isset($_REQUEST['fresh_seconds']) && (int)$_REQUEST['fresh_seconds'] > 0
    ? (int)$_REQUEST['fresh_seconds']
    : 300;

$params = [
    'output' => ['hostid', 'name', 'available'],
    'monitored_hosts' => true
];

if ($groupids) {
    $params['groupids'] = $groupids;
}

if ($hostids) {
    $params['hostids'] = $hostids;
}

$hosts = [];

try {
    $hosts = API::Host()->get($params);
} catch (\Throwable $e) {
    echo '<div style="color:#b00">Error API Host.get: ' . htmlspecialchars($e->getMessage()) . '</div>';
    return;
}

$now = time();
$icmpByHost = [];

if ($method === 'icmp' && $hosts) {
    $hids = array_map(static function ($h) { return (int)$h['hostid']; }, $hosts);
    try {
        $items = API::Item()->get([
            'output' => ['itemid', 'hostid', 'key_', 'lastvalue', 'lastclock'],
            'hostids' => $hids,
            'monitored' => true,
            'filter' => ['key_' => 'icmpping']
        ]);
        foreach ($items as $it) {
            $hid = (int)$it['hostid'];
            if (!isset($icmpByHost[$hid])) {
                $icmpByHost[$hid] = $it;
            }
        }
    } catch (\Throwable $e) {
        echo '<div style="color:#b00">Error API Item.get (ICMP): ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

echo '<style>'
    . '.zps-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px}'
    . '.zps-card{border-radius:6px;padding:12px;color:#fff;font-family:Segoe UI, Arial, sans-serif}'
    . '.zps-on{background:#2e7d32}.zps-off{background:#c62828}.zps-unk{background:#616161}'
    . '.zps-title{font-weight:600;font-size:14px;margin-bottom:6px}'
    . '.zps-state{font-size:12px;opacity:.9}'
    . '</style>';

echo '<div class="zps-grid">';

foreach ($hosts as $h) {
    $name = htmlspecialchars($h['name'] ?? (string)$h['hostid']);
    $cls = 'zps-unk';
    $label = 'DESCONOCIDO';

    if ($method === 'icmp') {
        $hid = (int)$h['hostid'];
        if (isset($icmpByHost[$hid])) {
            $it = $icmpByHost[$hid];
            $lastvalue = isset($it['lastvalue']) ? (int)$it['lastvalue'] : null;
            $lastclock = isset($it['lastclock']) ? (int)$it['lastclock'] : null;
            $is_fresh = $lastclock ? ($now - $lastclock) <= $fresh_seconds : false;

            if ($is_fresh && $lastvalue !== null) {
                if ($lastvalue === 1) {
                    $cls = 'zps-on';
                    $label = 'ENCENDIDO (ICMP OK)';
                } else {
                    $cls = 'zps-off';
                    $label = 'APAGADO/NO RESP (ICMP)';
                }
            } else {
                $cls = 'zps-unk';
                $label = 'SIN DATOS RECIENTES (ICMP)';
            }
        } else {
            $state = (int)($h['available'] ?? 0);
            $cls = $state === 1 ? 'zps-on' : ($state === 2 ? 'zps-off' : 'zps-unk');
            $label = $state === 1 ? 'ENCENDIDO' : ($state === 2 ? 'APAGADO/NO DISP' : 'DESCONOCIDO');
        }
    } else {
        $state = (int)($h['available'] ?? 0);
        $cls = $state === 1 ? 'zps-on' : ($state === 2 ? 'zps-off' : 'zps-unk');
        $label = $state === 1 ? 'ENCENDIDO' : ($state === 2 ? 'APAGADO/NO DISP' : 'DESCONOCIDO');
    }

    echo '<div class="zps-card ' . $cls . '">'
        . '<div class="zps-title">' . $name . '</div>'
        . '<div class="zps-state">' . $label . '</div>'
        . '</div>';
}

echo '</div>';
