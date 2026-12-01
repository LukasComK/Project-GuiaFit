<?php
// =============================================================
// SUGERIDOR DE PREFERENCIAS PARA RECETAS ANTIGUAS (solo lectura)
// -------------------------------------------------------------
// Detecta receitas que ficaram SEM preferencias (por culpa del bug
// de SHOW COLUMNS ... LIKE ?) e SUGIERE etiquetas a partir de
// palavras-chave do título, descrição, ingredientes e modo de preparo.
//
// IMPORTANTE:
//  - Este script NÃO modifica nada. Sólo imprime sugestões.
//  - As sugestões são automáticas e aproximadas: revise antes.
//
// COMO USAR:
//  1) Suba este arquivo à mesma carpeta:
//     app/receitas/nutricionista/sugerir_preferencias.php
//  2) Abra no navegador (logado como nutricionista):
//     https://SUA_URL/app/receitas/nutricionista/sugerir_preferencias.php
// =============================================================
session_start();
$root = dirname(__DIR__, 3);
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

if (!isset($_SESSION['logado']) || $_SESSION['usuario_tipo'] !== 'nutricionista') {
    echo '<p>Acceso restringido. Faça login como nutricionista.</p>';
    exit;
}
if (!isset($conn) || !($conn instanceof PDO)) {
    echo '<p>Erro: não foi possível conectar à base de dados.</p>';
    exit;
}

// Palabras-chave por preferência (multiidioma es/pt). AÑADE las que quieras.
$patrones = [
    'Rico em Proteína' => 'carne|pollo|pechuga|res|cerdo|pavo|frango|pescado|salmón|salmon|atún|atun|huevo|huevos|ovos|queso|requesón|jogurt|yogur|yogurt|lenteja|garbanzo|frijol|feijão|tofu|muslo|bistec|chuleta|camarón|camaron|tilapia|pierna|pollo',
    'Sobremesas Fit' => 'postre|sobremesa|dulce|mousse|tarta|pastel|galleta|brownie|chocolate|helado|crepe|flan|pudín|pudim|torra|muffin|panqueque|pancake',
    'Pouco Carboidrato (Low Carb)' => 'low carb|bajo en carbohidratos|bajos en carbohidratos|keto|ketog|calabacín|calabacin|coliflor|aguacate|palta|almendra|harina de almendra|harina de coco|espinaca|brócoli|brócoli',
    'Culinária Rápida (até 30 min)' => 'rápida|rapida|30 min|20 min|15 min|10 min|exprés|expres|rápido|rapido|pronto en|lista en|apronta',
    'Para Diabéticos' => 'diabético|diabetes|sin azúcar|sin azucar|sin azùcar|bajo índice glucémico|poco índice glucémico|apto diabéticos',
    'Sem Glúten' => 'sin gluten|gluten free|gluten-free|sem glúten|sem gluten|libre de gluten',
    'Sem Lactosa' => 'sin lactosa|sin lactosa|libre de lactosa|sem lactose|sem lactosa|apto lactosa',
    'Baixo Sódio' => 'bajo en sal|bajo en sodio|sin sal|poca sal|sem sal|poco sodio',
    'Comida Conforto' => 'comfort food|reconfortante|casero|casera|abrante|guiso|estofado|cremoso|cremosa',
    'Receitas Económicas' => 'económico|economico|económica|economica|barato|barata|presupuesto|orçamiento|economia',
    'Sem Oleaginosas' => 'sin frutos secos|sin cacahuetes|sin maní|sin mani|sin nueces|sin oleaginosas|apto nueces'
];

// Palabras que indican que la receta CONTIENE carne/pescado (para "Vegetariano")
$patron_carne = 'carne|pollo|pechuga|res|cerdo|pavo|pescado|salmón|salmon|atún|atun|huevo|huevos|ovos|camarón|camaron|cordero|jamón|jamon|panceta|tocino|pollo';

$stmt = $conn->prepare("SELECT id, titulo, descricao, ingredientes, modo_preparo, preferencias FROM receitas WHERE preferencias IS NULL OR preferencias = '' OR preferencias = 'Sem preferencias' ORDER BY id DESC");
$stmt->execute();
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Sugerencias de Preferencias</title>';
echo '<style>body{font-family:sans-serif;margin:20px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:8px;text-align:left;vertical-align:top}th{background:#eee}</style></head><body>';
echo '<h1>Sugerencias de Preferencias (SOLO LECTURA)</h1>';
echo '<p><b>Recetas sin preferencias:</b> ' . count($receitas) . '</p>';
echo '<p style="color:#b33">⚠ Estas etiquetas son AUTOMÁTICAS y aproximadas. Revísa cada una antes de aplicarla (edita la receta en el formulario, que já salva las preferencias).</p>';

if (count($receitas) === 0) {
    echo '<p>Não hay recetas sin preferencias. Nada que fazer. ✅</p>';
} else {
    echo '<table><tr><th>ID</th><th>Título</th><th>Evidencia (ingredientes/preparo)</th><th>Sugerencias</th></tr>';
    foreach ($receitas as $r) {
        $texto = strtolower(($r['titulo'] ?? '') . ' ' . ($r['descricao'] ?? '') . ' ' . ($r['ingredientes'] ?? '') . ' ' . ($r['modo_preparo'] ?? ''));
        $sug = [];

        // "Vegetariano" se suma SOLO si NO hay carne/pescado ni huevos
        if (!preg_match('/' . $patron_carne . '/', $texto)) {
            $sug[] = 'Vegetariano *';
        }

        foreach ($patrones as $nome => $regex) {
            if (preg_match('/' . $regex . '/i', $texto)) {
                $sug[] = $nome;
            }
        }

        if (empty($sug)) $sug[] = '<i>(sin pista — revisa manualmente)</i>';

        $evid = trim($r['ingredientes'] ?? '');
        if (strlen($evid) > 180) $evid = substr($evid, 0, 180) . '…';

        echo '<tr><td>' . $r['id'] . '</td><td>' . htmlspecialchars($r['titulo'] ?? '') . '</td><td>' . htmlspecialchars($evid) . '</td><td>' . implode('<br>', $sug) . '</td></tr>';
    }
    echo '</table>';
}
echo '<p>* "Vegetariano" se sugere solo porque no aparecen palabras de carne/pescado/huevo; confirma manualmente.</p>';
echo '</body></html>';
?>