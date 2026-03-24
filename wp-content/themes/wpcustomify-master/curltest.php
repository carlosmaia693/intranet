<?php
$url = 'https://intranet.cultura.local/wp-content/themes/wpcustomify-master/forminator-webhook.php';

$response = wp_remote_post($url, [
    'body' => ['teste' => 'ok'],
    'timeout' => 10,
    'sslverify' => false, // ignora certificado interno
]);

if (is_wp_error($response)) {
    echo "Erro: " . $response->get_error_message();
} else {
    echo "Código HTTP: " . wp_remote_retrieve_response_code($response);
}

