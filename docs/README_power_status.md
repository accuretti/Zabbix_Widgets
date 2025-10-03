# Zabbix Widget: Power Status

## Instalación
1. Copia `zbx_widget_power_status` a `<ruta_frontend_zabbix>/ui/modules/`.
2. En Zabbix: Administración → General → Módulos → Escanear directorio → Activar.

## Uso
- Añade el widget al tablero.
- Filtros opcionales: `groupids` / `hostids`.
  - Si tu frontend soporta `CMultiSelect` (Zabbix 6.4/7.x), verás selectores visuales de grupos y hosts.
  - Si no, se muestran inputs de texto (IDs separados por coma).
- Método:
  - `ICMP (icmpping)` (por defecto): ENCENDIDO si `lastvalue==1` con dato reciente.
  - `Disponibilidad del host`: usa `host.available`.
- Frescura ICMP: segundos máximos desde `lastclock` (por defecto 300s).

## Detalles técnicos
- ICMP vía `API::Item()->get(filter: { key_: 'icmpping' })` y mapa por `hostid`.
- Fallback a disponibilidad si no existe item `icmpping` en un host.

## Compatibilidad
- Probado con Zabbix 7.x (frontend moderno). Fallback para entornos sin `CMultiSelect`.

## Troubleshooting
- Si no ves hosts, verifica permisos del usuario y filtros.
- Si un host aparece "SIN DATOS RECIENTES (ICMP)", aumenta `fresh_seconds` o revisa el plan de chequeo.
