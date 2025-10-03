<?php

// Detectar si CMultiSelect está disponible en el entorno
$hasMulti = class_exists('CMultiSelect');

echo '<div style="font-family:Segoe UI, Arial, sans-serif">';

if ($hasMulti) {
    // Multiselect de grupos
    echo '<div style="margin:6px 0">';
    echo '<label style="display:block;margin:0 0 4px">Grupos:</label>';
    echo (string) new CMultiSelect([
        'name' => 'groupids[]',
        'objectName' => 'hostGroup',
        'multiple' => true,
        'removable' => true,
        'placeholder' => _('Selecciona grupos'),
        'data' => []
    ]);
    echo '</div>';

    // Multiselect de hosts
    echo '<div style="margin:6px 0">';
    echo '<label style="display:block;margin:0 0 4px">Hosts:</label>';
    echo (string) new CMultiSelect([
        'name' => 'hostids[]',
        'objectName' => 'host',
        'multiple' => true,
        'removable' => true,
        'placeholder' => _('Selecciona hosts'),
        'data' => []
    ]);
    echo '</div>';
}
else {
    // Fallback a inputs de texto CSV
    echo '<label style="display:block;margin:6px 0">Group IDs (coma): <input name="groupids" style="width:100%" /></label>';
    echo '<label style="display:block;margin:6px 0">Host IDs (coma): <input name="hostids" style="width:100%" /></label>';
}

$method = isset($_REQUEST['method']) ? (string)$_REQUEST['method'] : 'icmp';
$method = in_array($method, ['icmp','availability'], true) ? $method : 'icmp';

echo '<label style="display:block;margin:6px 0">Método: '
    . '<select name="method" style="width:100%">'
    . '<option value="icmp"' . ($method==='icmp' ? ' selected' : '') . '>ICMP (icmpping)</option>'
    . '<option value="availability"' . ($method==='availability' ? ' selected' : '') . '>Disponibilidad del host</option>'
    . '</select>'
    . '</label>';

$fresh_seconds = isset($_REQUEST['fresh_seconds']) && (int)$_REQUEST['fresh_seconds'] > 0
    ? (int)$_REQUEST['fresh_seconds']
    : 300;

echo '<label style="display:block;margin:6px 0">Frescura de datos ICMP (segundos): '
    . '<input name="fresh_seconds" type="number" min="1" value="' . (int)$fresh_seconds . '" style="width:100%" />'
    . '</label>';


echo '<small>Compatible con Zabbix 7.x. Si no se cargan selectores, usa los inputs de texto.</small>';

echo '</div>';
