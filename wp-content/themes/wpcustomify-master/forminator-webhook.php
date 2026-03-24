<?php
// Local fixo para log (arquivo no mesmo diretório do webhook)
$log_file = __DIR__ . '/forminator_webhook_recovery_log.txt';

// Recebe o payload cru
$payload = file_get_contents('php://input');

// Tenta decodificar JSON (se houver)
$data = json_decode($payload, true);

file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] HEADERS: ".print_r(getallheaders(), true)."\n", FILE_APPEND);
file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] FILES: ".print_r($_FILES, true)."\n", FILE_APPEND);

file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] WEBHOOK INVOKED\n", FILE_APPEND);
file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Payload raw: ".print_r($payload, true)."\n", FILE_APPEND);
file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Data array: ".print_r($data, true)."\n", FILE_APPEND);


//add_filter('https_ssl_verify', '__return_false');
// Apenas aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // registra tentativa inválida
    file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Método não permitido\n", FILE_APPEND);
    echo json_encode(['error' => 'Método não permitido']);
    exit;
}

// Salva log do payload cru e do array decodificado (para inspeção)
file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Payload recebido (cru): ".print_r($payload, true)."\n", FILE_APPEND);
file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Payload decodificado: ".print_r($data, true)."\n", FILE_APPEND);

$nome = $data['name_1'] ?? '';
$categoria = $data['checkbox_1'] ?? '';
$arquivo = '';

// Mapeamento dos valores enviados para slugs desejados
/*$mapCategoria = [
    'one'   => 'regimentos',
    'two'   => 'formularios',
    'three' => 'rh',
    'four'  => 'pedagogico',
    'five'  => 'pedagogico',
    'six'   => 'comunicados',
];

if (isset($mapCategoria[$categoria])) {
    $categoria = $mapCategoria[$categoria];
}*/

// Trata upload que pode ser array ou string
if (isset($data['upload_1'])) {
    if (is_array($data['upload_1'])) {
        $arquivo = $data['upload_1']['file_url'] ?? '';
    } else {
        $arquivo = $data['upload_1'];
    }
}

// Log dos campos capturados — esta é a saída que confirmamos que funciona
file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Campos extraídos -> Nome: {$nome}; Categoria: {$categoria}; Arquivo: {$arquivo}\n", FILE_APPEND);
// Verifica se há upload no formulário
if (empty($arquivo) || $arquivo === 'https://intranet.cultura.local') {
    file_put_contents(
        $log_file,
        "[".date('Y-m-d H:i:s')."] [Bloqueio fantasma] Nenhum arquivo válido enviado. Operação cancelada. Nome='{$nome}' | Arquivo='{$arquivo}'\n",
        FILE_APPEND
    );
    echo json_encode(['success' => false, 'error' => 'Nenhum arquivo enviado']);
    exit;
}
$test_path = __DIR__ . '/../../../wp-load.php';
if (!file_exists($test_path)) {
    file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] ERRO: wp-load.php não encontrado em {$test_path}\n", FILE_APPEND);
    echo json_encode(['error' => 'Falha ao localizar wp-load.php']);
    exit;
}else{
	echo json_encode(['Deu bom' => 'wp-load.php localizado']);
}

require_once __DIR__ . '/../../../wp-load.php';

if ($arquivo) {
    // Tipo de post do Document Library
    $post_type = 'dlp_document';
    $title = $nome ?: basename($arquivo);

    // Cria o post
    $postarr = [
        'post_title'  => wp_strip_all_tags($title),
        'post_status' => 'publish',
        'post_type'   => $post_type,
    ];

    $post_id = wp_insert_post($postarr, true);

    if (is_wp_error($post_id) || !$post_id) {
        file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] ERRO ao criar dlp_document: " . (is_wp_error($post_id) ? $post_id->get_error_message() : 'no id returned') . "\n", FILE_APPEND);
    } else {
        file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Documento criado com ID={$post_id} e título='{$title}'\n", FILE_APPEND);

        // --- Vincula o arquivo corretamente (compatível com Document Library Lite) ---
	$attachment_id = attachment_url_to_postid($arquivo);

	if ($attachment_id) {
		// Define o tipo de link como 'file' e associa o attachment
		update_post_meta($post_id, '_dlp_document_link_type', 'file');
		update_post_meta($post_id, '_dlp_attached_file_id', $attachment_id);
		file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Documento vinculado ao attachment ID={$attachment_id} (type=file)\n", FILE_APPEND);
	} else {
		// Define como link externo se não houver ID de attachment
		update_post_meta($post_id, '_dlp_document_link_type', 'url');
		update_post_meta($post_id, '_dlp_document_link', $arquivo);
		file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Documento vinculado como URL externa={$arquivo}\n", FILE_APPEND);
	}


        // --- Atribui categoria ---
        if (!empty($categoria)) {
            $categoria_slug = sanitize_title($categoria);
            $tax = 'doc_categories';
            if (taxonomy_exists($tax)) {
                $term = term_exists($categoria_slug, $tax);
                if (!$term) {
                    $newt = wp_insert_term($categoria_slug, $tax);
                    if (!is_wp_error($newt) && isset($newt['term_id'])) {
                        wp_set_post_terms($post_id, [$newt['term_id']], $tax);
                    }
                } else {
                    $term_id = is_array($term) ? $term['term_id'] : $term;
                    wp_set_post_terms($post_id, [$term_id], $tax);
                }
                file_put_contents($log_file, "[".date('Y-m-d H:i:s')."] Categoria '{$categoria_slug}' atribuída ao documento ID={$post_id}\n", FILE_APPEND);
            }
        }
    }
}
// Retorna resposta simples para o Forminator
echo json_encode(['success' => true]);
exit;
