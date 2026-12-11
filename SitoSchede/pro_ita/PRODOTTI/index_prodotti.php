<?php
// ============================================================================
// Preparazione dati prodotti e rilevamento automatico lingue (PHP 7.4+)
// ============================================================================
$dir_path = '/var/www/html/SitoSchede/pro_ita/PRODOTTI/';

function detectPdfLang($filename) {
    $stem = preg_replace('/\.pdf$/i', '', $filename);
    $rest = preg_replace('/^(ST|SDS|CER)\s*-\s*/i', '', $stem);

    $italian_codes = ['IT', 'ITA'];
    $foreign_codes = [
        'EN', 'ES', 'FR', 'NL', 'PL', 'RM', 'CZ', 'DE', 'PT',
        'RO', 'CS', 'HR', 'SL', 'SK', 'HU', 'BG', 'EL', 'GR',
        'SV', 'DA', 'FI', 'NO', 'LT', 'LV', 'ET', 'SR', 'BS',
        'SQ', 'TR', 'RU', 'UK', 'AR', 'ZH', 'JA',
    ];
    $all_codes = array_merge($italian_codes, $foreign_codes);
    usort($all_codes, function ($a, $b) {
        return strlen($b) - strlen($a);
    });
    $alt = implode('|', $all_codes);

    if (preg_match('/^(' . $alt . ')\s*-\s*/i', $rest, $m)) {
        $code = strtoupper($m[1]);
        return in_array($code, $italian_codes, true) ? 'IT' : $code;
    }
    if (preg_match('/ - (' . $alt . ')(?:\s*-|\s+Rev\.|\s*$)/i', $rest, $m)) {
        $code = strtoupper($m[1]);
        return in_array($code, $italian_codes, true) ? 'IT' : $code;
    }
    return 'IT';
}

function getLangName($code) {
    $names = [
        'IT' => 'Italiano',
        'CZ' => 'Ceco',
        'CS' => 'Ceco',
        'DE' => 'Tedesco',
        'EN' => 'Inglese',
        'ES' => 'Spagnolo',
        'FR' => 'Francese',
        'NL' => 'Olandese',
        'PL' => 'Polacco',
        'PT' => 'Portoghese',
        'RM' => 'Rumeno',
        'RO' => 'Rumeno',
        'HR' => 'Croato',
        'SL' => 'Sloveno',
        'SK' => 'Slovacco',
        'HU' => 'Ungherese',
        'BG' => 'Bulgaro',
        'EL' => 'Greco',
        'GR' => 'Greco',
    ];
    return isset($names[$code]) ? $names[$code] : $code;
}

function getLangFlagSvg($code) {
    switch ($code) {
        case 'IT':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="6" height="12" fill="#009246"/><rect x="6" width="6" height="12" fill="#ffffff"/><rect x="12" width="6" height="12" fill="#ce2b37"/></svg>';
        case 'EN':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="12" fill="#012169"/><path d="M0,0 L18,12 M18,0 L0,12" stroke="#ffffff" stroke-width="2.4"/><path d="M0,0 L18,12 M18,0 L0,12" stroke="#C8102E" stroke-width="1.2"/><path d="M9,0 V12 M0,6 H18" stroke="#ffffff" stroke-width="3.6"/><path d="M9,0 V12 M0,6 H18" stroke="#C8102E" stroke-width="2"/></svg>';
        case 'FR':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="6" height="12" fill="#002395"/><rect x="6" width="6" height="12" fill="#ffffff"/><rect x="12" width="6" height="12" fill="#ed2939"/></svg>';
        case 'DE':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="4" fill="#000000"/><rect y="4" width="18" height="4" fill="#dd0000"/><rect y="8" width="18" height="4" fill="#ffce00"/></svg>';
        case 'ES':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="3" fill="#aa151b"/><rect y="3" width="18" height="6" fill="#f1bf00"/><rect y="9" width="18" height="3" fill="#aa151b"/></svg>';
        case 'NL':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="4" fill="#ae1c28"/><rect y="4" width="18" height="4" fill="#ffffff"/><rect y="8" width="18" height="4" fill="#21468b"/></svg>';
        case 'PL':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="6" fill="#ffffff"/><rect y="6" width="18" height="6" fill="#dc143c"/></svg>';
        case 'PT':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="7" height="12" fill="#006600"/><rect x="7" width="11" height="12" fill="#ff0000"/><circle cx="7" cy="6" r="2.3" fill="#ffcc00"/></svg>';
        case 'RM':
        case 'RO':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="6" height="12" fill="#002b7f"/><rect x="6" width="6" height="12" fill="#fcd116"/><rect x="12" width="6" height="12" fill="#ce1126"/></svg>';
        case 'CZ':
        case 'CS':
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="6" fill="#ffffff"/><rect y="6" width="18" height="6" fill="#d7141a"/><polygon points="0,0 9,6 0,12" fill="#11457e"/></svg>';
        default:
            return '<svg class="flag-svg" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="12" rx="2" fill="#334155"/><circle cx="9" cy="6" r="4" fill="none" stroke="#94a3b8" stroke-width="1"/></svg>';
    }
}

$rows = [];
$found_langs = [];
$subdirs = array_filter(glob($dir_path . '*'), 'is_dir');

foreach ($subdirs as $subdir) {
    $subdir_name = basename($subdir);
    $pdf_files = glob($subdir . '/*.{pdf,PDF}', GLOB_BRACE);
    if ($pdf_files === false) $pdf_files = [];
    $php_files = glob($subdir . '/*.php');
    if ($php_files === false) $php_files = [];

    $pdf_files_st = array_values(array_filter($pdf_files, function ($file) {
        return strpos(basename($file), 'ST -') === 0;
    }));
    $pdf_files_sds = array_values(array_filter($pdf_files, function ($file) {
        return strpos(basename($file), 'SDS -') === 0;
    }));
    $php_files_php = array_values(array_filter($php_files, function ($file) {
        return strpos(basename($file), 'HTML -') === 0;
    }));

    $descrizione = 'N/A';
    $csv_file_path = $subdir . '/SCHEDA.csv';
    $csv_exists = file_exists($csv_file_path);

    if ($csv_exists) {
        $csv_file = fopen($csv_file_path, 'r');
        if ($csv_file !== false) {
            $row_count = 0;
            while (($data = fgetcsv($csv_file)) !== false) {
                $row_count++;
                if ($row_count == 3) {
                    $descrizione = isset($data[0]) ? $data[0] : 'N/A';
                    break;
                }
            }
            fclose($csv_file);
        }
    } else {
        $descrizione = "<span class='warning-text'>SCHEDA INCOMPLETA O DISMESSA</span>";
    }

    if (!empty($pdf_files) || !empty($php_files)) {
        $st_items = [];
        $sds_items = [];

        if ($csv_exists) {
            foreach ($pdf_files_st as $pdf_file) {
                $bn = basename($pdf_file);
                $lang = detectPdfLang($bn);
                $found_langs[$lang] = true;
                $st_items[] = [
                    'path'     => $pdf_file,
                    'basename' => $bn,
                    'label'    => str_replace('ST - ', '', pathinfo($bn, PATHINFO_FILENAME)),
                    'lang'     => $lang,
                ];
            }
            foreach ($pdf_files_sds as $pdf_file) {
                $bn = basename($pdf_file);
                $lang = detectPdfLang($bn);
                $found_langs[$lang] = true;
                $sds_items[] = [
                    'path'     => $pdf_file,
                    'basename' => $bn,
                    'label'    => str_replace('SDS - ', '', pathinfo($bn, PATHINFO_FILENAME)),
                    'lang'     => $lang,
                ];
            }
        }

        $rows[] = [
            'subdir_name' => $subdir_name,
            'descrizione' => $descrizione,
            'csv_exists'  => $csv_exists,
            'st_items'    => $st_items,
            'sds_items'   => $sds_items,
            'php_files'   => $php_files_php,
        ];
    }
}

// Ordine lingue: IT prima, poi tutte le altre in ordine alfabetico
$ordered_langs = [];
if (isset($found_langs['IT'])) {
    $ordered_langs[] = 'IT';
    unset($found_langs['IT']);
}
$other_langs = array_keys($found_langs);
sort($other_langs, SORT_STRING);
$ordered_langs = array_merge($ordered_langs, $other_langs);
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Elenco dei file PDF e HTML</title>
<style>
    :root {
        --dark-green: #004d00;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: Arial, sans-serif;
        margin: 0;
        min-height: 100vh;
        background: linear-gradient(to bottom, #003000, #003f00 15%, #FFFFFF 38%, #FFFFFF 62%, #630000 85%, #630000);
        color: white;
        text-align: center;
        padding: 12px 16px 24px 16px;
    }

    /* Intestazione compatta */
    .header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
        width: 100%;
    }
    .header-title {
        flex-grow: 1;
        text-align: center;
        color: white;
        margin: 0;
        font-size: 1.45rem;
        letter-spacing: 0.02em;
    }
    .search-input-container {
        width: 240px;
        text-align: left;
    }
    .search-box {
        margin-bottom: 0;
        padding: 7px 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
        width: 100%;
        background-color: #e0e0e0;
        color: var(--dark-green);
        font-weight: bold;
        font-size: 0.9rem;
    }
    .date-button {
        padding: 8px 13px;
        background-color: #e0e0e0;
        color: var(--dark-green);
        border: none;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        font-weight: bold;
        font-size: 0.88rem;
        white-space: nowrap;
    }
    .date-button:hover {
        background-color: #d0d0d0;
    }

    /* Barra filtro lingue centrata in alto */
    .lang-bar-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 6px;
        margin: 0 auto 12px auto;
        padding: 8px 12px;
        background: rgba(10, 15, 25, 0.78);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 10px;
        backdrop-filter: blur(4px);
    }
    .lang-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 7px;
        border: 1px solid rgba(255, 255, 255, 0.22);
        background: rgba(30, 41, 59, 0.75);
        color: #cbd5e1;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.14s ease;
        user-select: none;
    }
    .lang-btn:hover {
        background: rgba(51, 65, 85, 0.95);
        color: #ffffff;
        border-color: rgba(125, 211, 252, 0.65);
    }
    .lang-btn.active {
        background: linear-gradient(135deg, #0ea5e9, #2563eb);
        color: #ffffff;
        border-color: #7dd3fc;
        box-shadow: 0 2px 10px rgba(14, 165, 233, 0.45);
    }
    .lang-btn.btn-all.active {
        background: linear-gradient(135deg, #16a34a, #15803d);
        border-color: #86efac;
        box-shadow: 0 2px 10px rgba(34, 197, 94, 0.45);
    }
    .lang-divider {
        width: 1px;
        height: 22px;
        background: rgba(255, 255, 255, 0.25);
        margin: 0 3px;
    }
    .flag-svg {
        width: 18px;
        height: 12px;
        border-radius: 2px;
        box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.35);
        flex-shrink: 0;
        display: block;
    }
    .globe-svg {
        width: 14px;
        height: 14px;
        display: block;
        flex-shrink: 0;
    }
    .filter-counter {
        font-size: 0.78rem;
        color: #e2e8f0;
        background: rgba(255, 255, 255, 0.1);
        padding: 4px 10px;
        border-radius: 999px;
        margin-left: 6px;
        white-space: nowrap;
    }

    /* Tabella compatta */
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    th, td {
        border: 1px solid rgba(255, 255, 255, 0.08);
        padding: 5px 8px;
        vertical-align: top;
    }
    th {
        background-color: rgba(1, 1, 1, 0.85);
        color: rgba(255, 255, 255, 0.95);
        padding: 7px 8px;
        font-size: 12.5px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    thead {
        position: sticky;
        top: 0;
        background-color: rgb(60, 60, 60);
        z-index: 10;
    }
    tr:nth-child(even) {
        background-color: rgba(52, 52, 52, 0.82);
    }
    tr:nth-child(odd) {
        background-color: rgba(88, 88, 88, 0.82);
    }
    td.col-num {
        width: 70px;
        font-weight: bold;
        text-align: center;
        white-space: nowrap;
    }
    td.col-desc {
        text-align: left;
        width: 22%;
        font-weight: 600;
    }
    td.col-files {
        text-align: left;
    }
    td.col-analitica {
        width: 110px;
        text-align: center;
        white-space: nowrap;
    }

    .file-link {
        color: white;
        text-decoration: none;
        line-height: 1.25;
    }
    .file-link:hover {
        color: #fde047;
    }
    .warning-text {
        font-style: italic;
        color: #ffcc00;
    }

    /* Lista compatta PDF (senza <br> inutili) */
    .pdf-list {
        display: flex;
        flex-direction: column;
        gap: 3px;
        align-items: flex-start;
    }
    .pdf-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .email-send-btn {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 23px;
        height: 23px;
        padding: 0;
        border: 1px solid rgba(56, 189, 248, 0.45);
        border-radius: 6px;
        background: linear-gradient(135deg, rgba(14, 165, 233, 0.25), rgba(37, 99, 235, 0.35));
        color: #e0f2fe;
        cursor: pointer;
        flex-shrink: 0;
        transition: transform 0.14s ease, background 0.14s ease, border-color 0.14s ease, box-shadow 0.14s ease;
    }
    .email-send-btn svg {
        width: 13px;
        height: 13px;
        display: block;
    }
    .email-send-btn:hover {
        transform: translateY(-1px) scale(1.06);
        background: linear-gradient(135deg, #0ea5e9, #2563eb);
        border-color: #7dd3fc;
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(14, 165, 233, 0.45);
    }
    .email-send-btn::after {
        content: attr(data-tooltip);
        position: absolute;
        bottom: calc(100% + 7px);
        left: 50%;
        transform: translateX(-50%) translateY(4px);
        background: #0f172a;
        color: #f8fafc;
        border: 1px solid rgba(125, 211, 252, 0.45);
        padding: 4px 9px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.14s ease, transform 0.14s ease;
        z-index: 2000;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.45);
    }
    .email-send-btn:hover::after,
    .email-send-btn:focus-visible::after {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }

    /* Messaggi di stato invio email */
    #status-container {
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        padding: 12px 22px;
        border-radius: 10px;
        font-weight: bold;
        display: none;
        z-index: 3000;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
    }
    .status-success {
        background-color: #dcfce7;
        color: #14532d;
        border: 1px solid #4ade80;
    }
    .status-error {
        background-color: #fee2e2;
        color: #7f1d1d;
        border: 1px solid #f87171;
    }
</style>
</head>
<body>

<div id="status-container"></div>

<div class="header-row">
    <div class="search-input-container">
        <input type="text" id="searchInput" class="search-box" placeholder="Cerca per codice, prodotto o file...">
    </div>

    <h1 class="header-title">ELENCO DELLE SCHEDE DEI PRODOTTI ITALMONT</h1>

    <a href="http://schede/SitoSchede/pro_ita/PRODOTTI/tutto.html" id="dateButton" class="date-button" target="_blank">
        Caricamento...
    </a>
</div>

<!-- Barra pulsanti lingue centrata in alto -->
<div class="lang-bar-wrap" id="langFilterBar" role="toolbar" aria-label="Filtro lingue schede PDF">
    <button type="button" class="lang-btn btn-all active" id="btnLangAll" data-lang="ALL" title="Mostra tutte le lingue">
        <svg class="globe-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        <span>TUTTE</span>
    </button>
    <span class="lang-divider" aria-hidden="true"></span>
    <?php foreach ($ordered_langs as $lang_code): ?>
        <button type="button"
                class="lang-btn active"
                data-lang="<?php echo htmlspecialchars($lang_code, ENT_QUOTES, 'UTF-8'); ?>"
                title="Filtra lingua: <?php echo htmlspecialchars(getLangName($lang_code) . ' (' . $lang_code . ')', ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo getLangFlagSvg($lang_code); ?>
            <span><?php echo htmlspecialchars($lang_code, ENT_QUOTES, 'UTF-8'); ?></span>
        </button>
    <?php endforeach; ?>
    <span class="filter-counter" id="filterCounter"></span>
</div>

<table>
    <thead>
        <tr>
            <th>SCHEDA N°</th>
            <th>DESCRIZIONE</th>
            <th>Schede Tecniche</th>
            <th>Schede di sicurezza</th>
            <th>Analitica</th>
        </tr>
    </thead>
    <tbody id="productsBody">
    <?php foreach ($rows as $row):
        $subdir_name = $row['subdir_name'];
    ?>
        <tr class="product-row">
            <td class="col-num">
                <a href="explore_directory.php?dir=<?php echo urlencode($subdir_name); ?>" class="file-link" target="_blank">
                    <?php echo htmlspecialchars($subdir_name, ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </td>
            <td class="col-desc"><?php echo $row['descrizione']; ?></td>

            <?php if (!$row['csv_exists']): ?>
                <td class="col-files">-</td>
                <td class="col-files">-</td>
                <td class="col-analitica">-</td>
            <?php else: ?>
                <td class="col-files">
                    <div class="pdf-list">
                    <?php foreach ($row['st_items'] as $item):
                        $href = '/SitoSchede/pro_ita/PRODOTTI/' . rawurlencode($subdir_name) . '/' . rawurlencode($item['basename']);
                        $attr_path = htmlspecialchars($item['path'], ENT_QUOTES, 'UTF-8');
                        $attr_name = htmlspecialchars($item['basename'], ENT_QUOTES, 'UTF-8');
                        $label = htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8');
                        $lang = htmlspecialchars($item['lang'], ENT_QUOTES, 'UTF-8');
                    ?>
                        <div class="pdf-item" data-lang="<?php echo $lang; ?>">
                            <a href="<?php echo $href; ?>" class="file-link" target="_blank"><?php echo $label; ?></a>
                            <button type="button" class="email-send-btn" title="Invia scheda per email" data-tooltip="Invia scheda per email" aria-label="Invia scheda per email" data-path="<?php echo $attr_path; ?>" data-filename="<?php echo $attr_name; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2L15 22L11 13L2 9L22 2Z"/></svg>
                            </button>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </td>

                <td class="col-files">
                    <div class="pdf-list">
                    <?php foreach ($row['sds_items'] as $item):
                        $href = '/SitoSchede/pro_ita/PRODOTTI/' . rawurlencode($subdir_name) . '/' . rawurlencode($item['basename']);
                        $attr_path = htmlspecialchars($item['path'], ENT_QUOTES, 'UTF-8');
                        $attr_name = htmlspecialchars($item['basename'], ENT_QUOTES, 'UTF-8');
                        $label = htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8');
                        $lang = htmlspecialchars($item['lang'], ENT_QUOTES, 'UTF-8');
                    ?>
                        <div class="pdf-item" data-lang="<?php echo $lang; ?>">
                            <a href="<?php echo $href; ?>" class="file-link" target="_blank"><?php echo $label; ?></a>
                            <button type="button" class="email-send-btn" title="Invia scheda per email" data-tooltip="Invia scheda per email" aria-label="Invia scheda per email" data-path="<?php echo $attr_path; ?>" data-filename="<?php echo $attr_name; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2L15 22L11 13L2 9L22 2Z"/></svg>
                            </button>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </td>

                <td class="col-analitica">
                    <?php foreach ($row['php_files'] as $php_file):
                        $php_bn = basename($php_file);
                        $php_label = str_replace('HTML - ', '', pathinfo($php_bn, PATHINFO_FILENAME));
                        $php_href = '/SitoSchede/pro_ita/PRODOTTI/' . rawurlencode($subdir_name) . '/' . rawurlencode($php_bn);
                    ?>
                        <div><a href="<?php echo $php_href; ?>" class="file-link" target="_blank"><?php echo htmlspecialchars($php_label, ENT_QUOTES, 'UTF-8'); ?></a></div>
                    <?php endforeach; ?>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<script>
(function() {
    // ------------------------------------------------------------------------
    // 1. FILTRO LINGUE + RICERCA TESTUALE COMBINATI
    // ------------------------------------------------------------------------
    var btnAll = document.getElementById('btnLangAll');
    var langButtons = Array.prototype.slice.call(document.querySelectorAll('#langFilterBar .lang-btn[data-lang]:not([data-lang="ALL"])'));
    var allLangs = langButtons.map(function(b) { return b.dataset.lang; });
    var searchInput = document.getElementById('searchInput');
    var filterCounter = document.getElementById('filterCounter');
    var productRows = Array.prototype.slice.call(document.querySelectorAll('#productsBody tr.product-row'));

    var allSelected = true;
    var selectedLangs = new Set(allLangs);

    function syncButtonUI() {
        btnAll.classList.toggle('active', allSelected);
        langButtons.forEach(function(b) {
            b.classList.toggle('active', selectedLangs.has(b.dataset.lang));
        });
    }

    function applyFilters() {
        var query = (searchInput.value || '').trim().toUpperCase();
        var visibleRows = 0;
        var visiblePdfs = 0;

        productRows.forEach(function(tr) {
            var pdfItems = tr.querySelectorAll('.pdf-item');
            var rowVisiblePdfs = 0;
            var visibleTextParts = [];

            pdfItems.forEach(function(item) {
                var lang = item.dataset.lang;
                var showItem = allSelected || selectedLangs.has(lang);
                item.style.display = showItem ? '' : 'none';
                if (showItem) {
                    rowVisiblePdfs++;
                    visibleTextParts.push(item.textContent || '');
                }
            });

            // Se si filtra per una o più lingue specifiche, nascondi la riga se resta senza PDF visibili
            var langOk = allSelected ? true : (rowVisiblePdfs > 0);

            var searchOk = true;
            if (query !== '') {
                var tds = tr.children;
                var baseText = ((tds[0] ? tds[0].textContent : '') + ' ' +
                                (tds[1] ? tds[1].textContent : '') + ' ' +
                                (tds[4] ? tds[4].textContent : '') + ' ' +
                                visibleTextParts.join(' ')).toUpperCase();
                searchOk = baseText.indexOf(query) > -1;
            }

            if (langOk && searchOk) {
                tr.style.display = '';
                visibleRows++;
                visiblePdfs += rowVisiblePdfs;
            } else {
                tr.style.display = 'none';
            }
        });

        filterCounter.textContent = 'Visibili: ' + visibleRows + ' prodotti \u00B7 ' + visiblePdfs + ' PDF';
    }

    // Clic su "TUTTE": seleziona tutti i tasti e mostra tutto
    btnAll.addEventListener('click', function() {
        allSelected = true;
        selectedLangs = new Set(allLangs);
        syncButtonUI();
        applyFilters();
    });

    // Clic su una lingua specifica
    langButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var lang = btn.dataset.lang;
            if (allSelected) {
                // Da TUTTE -> seleziona SOLO la lingua cliccata
                allSelected = false;
                selectedLangs = new Set([lang]);
            } else {
                if (selectedLangs.has(lang)) {
                    selectedLangs.delete(lang);
                    if (selectedLangs.size === 0) {
                        // Se deselezionata anche l'ultima lingua -> torna a TUTTE
                        allSelected = true;
                        selectedLangs = new Set(allLangs);
                    }
                } else {
                    selectedLangs.add(lang);
                    if (selectedLangs.size === allLangs.length) {
                        // Se selezionate tutte una alla volta -> attiva TUTTE
                        allSelected = true;
                    }
                }
            }
            syncButtonUI();
            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);

    // Applicazione iniziale (TUTTE selezionato)
    syncButtonUI();
    applyFilters();

    // ------------------------------------------------------------------------
    // 2. DATA / ORA IN TEMPO REALE
    // ------------------------------------------------------------------------
    function updateDateTimeButton() {
        var now = new Date();
        document.getElementById('dateButton').textContent =
            now.toLocaleDateString('it-IT') + ' ' + now.toLocaleTimeString('it-IT');
    }
    updateDateTimeButton();
    setInterval(updateDateTimeButton, 1000);

    // ------------------------------------------------------------------------
    // 3. INVIO EMAIL VIA AJAX
    // ------------------------------------------------------------------------
    var statusTimer = null;
    function showStatusMessage(message, type) {
        var statusContainer = document.getElementById('status-container');
        statusContainer.textContent = message;
        statusContainer.className = (type === 'success') ? 'status-success' : 'status-error';
        statusContainer.style.display = 'block';
        if (statusTimer) clearTimeout(statusTimer);
        statusTimer = setTimeout(function() {
            statusContainer.style.display = 'none';
        }, 5000);
    }

    function sendEmail(filePath, fileName) {
        var recipient = prompt("Inserisci l'indirizzo email del destinatario per inviare:\n" + fileName, "");
        if (recipient && recipient.trim() !== "") {
            showStatusMessage("Invio dell'email in corso...", 'success');

            var formData = new FormData();
            formData.append('to', recipient.trim());
            formData.append('path', filePath);
            formData.append('filename', fileName);

            fetch('/SitoSchede/pro_ita/PRODOTTI/invia_email_server.php', {
                method: 'POST',
                body: formData
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (data.status === 'success') {
                    showStatusMessage(data.message, 'success');
                } else {
                    var errorMessage = data.details ? (data.message + ' Dettagli: ' + data.details) : data.message;
                    showStatusMessage(errorMessage, 'error');
                }
            })
            .catch(function(error) {
                console.error('Errore nella richiesta fetch:', error);
                showStatusMessage('Errore di comunicazione con il server.', 'error');
            });
        }
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.email-send-btn');
        if (!btn) return;
        sendEmail(btn.dataset.path, btn.dataset.filename);
    });
})();
</script>

</body>
</html>
