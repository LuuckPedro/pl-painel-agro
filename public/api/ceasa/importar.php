
<?php

set_time_limit(300);
header("Content-Type: text/html; charset=UTF-8");

require_once __DIR__ . '/../conexao.php';

// ==================================================
// 1. CONFIGURAÇÕES
// ==================================================

$base = "https://minas1.ceasa.mg.gov.br";

$pagina = $base . "/detec/filtro_boletim_produto/filtro_boletim_produto.php";

$endpointExportacao = $base . "/detec/boletim_produto/boletim_produto_export_ctrl.php";

$codigoMercado = 214;
$origem = "CEASAMINAS - CEAMG";

$cookieFile = tempnam(sys_get_temp_dir(), "ceasa_");

$idAtualizacao = null;

// ==================================================
// 2. PRODUTOS OFICIAIS
// ==================================================

$produtos = [
    'ABO' => [
        'nome' => 'Abóbora',
        'variedades' => [
            'ABOBORA JACAREZINHO',
            'ABOBORA GOIANINHA',
            'ABOBORA JERIMUM',
            'ABOBORA MOGANGA'
        ]
    ],

    'ABR' => [
        'nome' => 'Abobrinha',
        'variedades' => [
            'ABOBRINHA MARIMBA',
            'ABOBRINHA ITALIANA EXTRA',
            'ABOBRINHA ITALIANA ESPECIAL',
            'ABOBRINHA MENINA EXTRA',
            'ABOBRINHA MENINA ESPECIAL'
        ]
    ],

    'BER' => [
        'nome' => 'Berinjela',
        'variedades' => [
            'BERINJELA EXTRA'
        ]
    ],

    'JIL' => [
        'nome' => 'Jiló',
        'variedades' => [
            'JILO COMPRIDO EXTRA',
            'JILO COMPRIDO ESPECIAL'
        ]
    ],

    'MIV' => [
        'nome' => 'Milho verde',
        'variedades' => [
            'MILHO VERDE MINEIRO'
        ]
    ],

    'PEP' => [
        'nome' => 'Pepino',
        'variedades' => [
            'PEPINO CAIPIRA',
            'PEPINO JAPONES',
            'PEPINO AODAI EXTRA A'
        ]
    ],

    'PIM' => [
        'nome' => 'Pimentão',
        'variedades' => [
            'PIMENTAO AMARELO',
            'PIMENTAO VERMELHO',
            'PIMENTAO VERDE EXTRA A',
            'PIMENTAO VERDE EXTRA'
        ]
    ],

    'TOM' => [
        'nome' => 'Tomate',
        'variedades' => [
            'TOMATE CEREJA',
            'TOMATE SWEET GRAPE',
            'TOMATE ITALIANO EXTRA AA',
            'TOMATE ITALIANO EXTRA A',
            'TOMATE LONGA VIDA EXTRA AA',
            'TOMATE LONGA VIDA EXTRA A',
            'TOMATE MACA EXTRA A',
            'TOMATE MACA EXTRA'
        ]
    ],

    'MAJ' => [
        'nome' => 'Maracujá',
        'variedades' => [
            'MARACUJA DOCE',
            'MARACUJA AZEDO EXTRA AAAA',
            'MARACUJA AZEDO EXTRA AA'
        ]
    ],

    'MAN' => [
        'nome' => 'Mandioca',
        'variedades' => [
            'MANDIOCA AMARELA EXTRA',
            'MANDIOCA BRANCA EXTRA'
        ]
    ]
];

// ==================================================
// 3. FUNÇÕES AUXILIARES
// ==================================================

function mostrar($titulo, $valor)
{
    echo "<h3>" . htmlspecialchars($titulo) . "</h3>";
    echo "<pre style='white-space:pre-wrap;background:#f4f4f4;padding:12px;border-radius:6px'>";
    echo htmlspecialchars((string)$valor);
    echo "</pre>";
}

function requisicao($url, $post = null, $referer = "")
{
    global $cookieFile;

    $ch = curl_init($url);

    $headers = [
        "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
        "Accept-Language: pt-BR,pt;q=0.9,en;q=0.8",
        "Cache-Control: no-cache"
    ];

    $opcoes = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_USERAGENT => "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36",
        CURLOPT_CONNECTTIMEOUT => 25,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_ENCODING => "",
        CURLOPT_HTTPHEADER => $headers
    ];

    if ($referer !== "") {
        $opcoes[CURLOPT_REFERER] = $referer;
    }

    if ($post !== null) {
        $opcoes[CURLOPT_POST] = true;
        $opcoes[CURLOPT_POSTFIELDS] = is_array($post)
            ? http_build_query($post)
            : $post;

        $opcoes[CURLOPT_HTTPHEADER][] =
            "Content-Type: application/x-www-form-urlencoded";
    }

    curl_setopt_array($ch, $opcoes);

    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);

    curl_close($ch);

    if ($body === false) {
        throw new Exception("Erro cURL: " . $erro);
    }

    return [
        "status" => $status,
        "body" => $body
    ];
}

function campoInput($html, $nome)
{
    $nomeSeguro = preg_quote($nome, "/");

    if (preg_match(
        '/<input\b(?=[^>]*\bname=["\']' . $nomeSeguro . '["\'])([^>]*)>/is',
        $html,
        $m
    )) {
        if (preg_match('/\bvalue=["\']([^"\']*)["\']/i', $m[1], $v)) {
            return html_entity_decode($v[1], ENT_QUOTES, "UTF-8");
        }
    }

    return "";
}

function normalizar($texto)
{
    $texto = html_entity_decode(
        strip_tags($texto),
        ENT_QUOTES,
        "UTF-8"
    );

    if (function_exists("iconv")) {
        $convertido = iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $texto);

        if ($convertido !== false) {
            $texto = $convertido;
        }
    }

    return strtoupper(preg_replace("/[^A-Z0-9]/", "", $texto));
}

function encontrarProdutos($html)
{
    $esperados = [
        "ABOBORA" => "ABO",
        "ABOBRINHA" => "ABR",
        "BERINJELA" => "BER",
        "JILO" => "JIL",
        "MILHOVERDE" => "MIV",
        "PEPINO" => "PEP",
        "PIMENTAO" => "PIM",
        "TOMATE" => "TOM",
        "MARACUJA" => "MAJ",
        "MANDIOCA" => "MAN"
    ];

    $encontrados = [];

    preg_match_all(
        '/<input\b([^>]*)name=["\']produto\[\]["\']([^>]*)>\s*<label\b[^>]*>(.*?)<\/label>/is',
        $html,
        $matches,
        PREG_SET_ORDER
    );

    foreach ($matches as $m) {
        $atributos = $m[1] . " " . $m[2];
        $rotulo = normalizar($m[3]);

        if (preg_match('/\bvalue=["\']([^"\']+)["\']/i', $atributos, $v)) {
            $codigo = html_entity_decode($v[1], ENT_QUOTES, "UTF-8");

            foreach ($esperados as $nome => $codigoEsperado) {
                if (
                    $codigo === $codigoEsperado ||
                    strpos($rotulo, $nome) !== false
                ) {
                    $encontrados[$codigoEsperado] = $codigoEsperado;
                }
            }
        }
    }

    if (count($encontrados) < 10) {
        preg_match_all(
            '/<input\b([^>]*)name=["\']produto\[\]["\']([^>]*)>/is',
            $html,
            $inputs,
            PREG_SET_ORDER
        );

        foreach ($inputs as $m) {
            $atributos = $m[1] . " " . $m[2];

            if (preg_match('/\bvalue=["\']([^"\']+)["\']/i', $atributos, $v)) {
                $codigo = html_entity_decode($v[1], ENT_QUOTES, "UTF-8");

                if (in_array($codigo, array_values($esperados), true)) {
                    $encontrados[$codigo] = $codigo;
                }
            }
        }
    }

    return array_values($encontrados);
}

function resolverUrl($baseUrl, $caminho)
{
    $caminho = html_entity_decode($caminho, ENT_QUOTES, "UTF-8");

    if (preg_match('/^https?:\/\//i', $caminho)) {
        return $caminho;
    }

    if (strpos($caminho, "//") === 0) {
        return "https:" . $caminho;
    }

    if (strpos($caminho, "/") === 0) {
        return "https://minas1.ceasa.mg.gov.br" . $caminho;
    }

    return rtrim($baseUrl, "/") . "/" . ltrim($caminho, "/");
}

function converterDataCotacao($data)
{
    $data = trim($data);

    $formatos = [
        'd/m/Y',
        'Y-m-d',
        'Ymd',
        'd-m-Y'
    ];

    foreach ($formatos as $formato) {
        $dataObj = DateTime::createFromFormat('!' . $formato, $data);

        if ($dataObj && $dataObj->format($formato) === $data) {
            return $dataObj->format('Y-m-d');
        }
    }

    throw new Exception("Formato de data CEASA não reconhecido: " . $data);
}

function converterPreco($valor)
{
    $valor = trim(str_replace(',', '.', $valor));

    if ($valor === '' || !is_numeric($valor)) {
        throw new Exception("Preço inválido recebido da CEASA: " . $valor);
    }

    return number_format((float)$valor, 2, '.', '');
}

function identificarCodigoProduto($nome)
{
    $nome = normalizar($nome);

    // Abobrinha deve ser identificada separadamente de Abóbora.

    $prefixos = [
        'ABOBRINHA' => 'ABR',
        'ABOBORA' => 'ABO',
        'BERINJELA' => 'BER',
        'JILO' => 'JIL',
        'MILHOVERDE' => 'MIV',
        'PEPINO' => 'PEP',
        'PIMENTAO' => 'PIM',
        'TOMATE' => 'TOM',
        'MARACUJA' => 'MAJ',
        'MANDIOCA' => 'MAN'
    ];

    foreach ($prefixos as $prefixo => $codigo) {
        if (strpos($nome, $prefixo) === 0) {
            return $codigo;
        }
    }

    return false;
}

// ==================================================
// 4. PREPARAÇÃO DO REGISTRO DE ATUALIZAÇÃO
// ==================================================

try {

    echo "<h2>Integração CEASA - Importação de preços</h2>";

    $stmtAtualizacao = $pdo->prepare("
        INSERT INTO ceasa_atualizacoes
        (data_inicio, status, registros_recebidos, registros_inseridos)
        VALUES (NOW(), 'iniciada', 0, 0)
    ");

    $stmtAtualizacao->execute();

    $idAtualizacao = $pdo->lastInsertId();

    // ==================================================
    // 5. INICIAR SESSÃO CEASA
    // ==================================================

    $inicio = requisicao($pagina);

    if ($inicio["status"] !== 200) {
        throw new Exception("Não foi possível iniciar a sessão CEASA.");
    }

    $htmlInicial = $inicio["body"];

    echo "<p>1. Sessão iniciada.</p>";

    // ==================================================
    // 6. CAPTURAR IDENTIFICADOR E TOKEN
    // ==================================================

    $scriptCase = campoInput($htmlInicial, "script_case_init");

    if ($scriptCase === "" && preg_match(
        '/script_case_init[=\\x22\\x27\s:]+([0-9]+)/i',
        $htmlInicial,
        $m
    )) {
        $scriptCase = $m[1];
    }

    $csrf = campoInput($htmlInicial, "csrf_token");

    if ($csrf === "" && preg_match(
        '/name=["\\x27]csrf_token["\\x27][^>]*value=["\\x27]([^"\\x27]*)/i',
        $htmlInicial,
        $m
    )) {
        $csrf = html_entity_decode($m[1], ENT_QUOTES, "UTF-8");
    }

    if ($scriptCase === "" || $csrf === "") {
        throw new Exception("Identificador ou token não localizado.");
    }

    echo "<p>2. Identificador e token capturados.</p>";

    // ==================================================
    // 7. CARREGAR MERCADO GRANDE BH
    // ==================================================

    $dadosRecarga = [
        "nm_form_submit" => "1",
        "nmgp_idioma_novo" => "",
        "nmgp_schema_f" => "",
        "nmgp_url_saida" => "",
        "bok" => "OK",
        "nmgp_opcao" => "recarga",
        "nmgp_ancora" => "0",
        "nmgp_num_form" => "",
        "nmgp_parms" => "",
        "script_case_init" => $scriptCase,
        "NM_cancel_return_new" => "",
        "csrf_token" => $csrf,
        "_sc_force_mobile" => "",
        "mercado" => "214",
        "datas" => ""
    ];

    $recarga = requisicao($pagina, $dadosRecarga, $pagina);

    if ($recarga["status"] !== 200) {
        throw new Exception("Falha ao carregar mercado Grande BH.");
    }

    $htmlFiltro = $recarga["body"];

    echo "<p>3. Mercado Grande BH carregado.</p>";

    // ==================================================
    // 8. SELECIONAR DATA MAIS RECENTE
    // ==================================================

    if (!preg_match(
        '/<select\b[^>]*name=["\']datas["\'][^>]*>(.*?)<\/select>/is',
        $htmlFiltro,
        $selectDatas
    )) {
        throw new Exception("Lista de datas não encontrada.");
    }

    preg_match_all(
        '/<option\b([^>]*)>(.*?)<\/option>/is',
        $selectDatas[1],
        $opcoes,
        PREG_SET_ORDER
    );

    $dataSelecionada = "";

    foreach ($opcoes as $opcao) {
        if (preg_match('/\bvalue=["\']([^"\']+)["\']/i', $opcao[1], $v)) {
            $valor = html_entity_decode($v[1], ENT_QUOTES, "UTF-8");

            if (trim($valor) !== "") {
                $dataSelecionada = $valor;
                break;
            }
        }
    }

    if ($dataSelecionada === "") {
        throw new Exception("Nenhuma data de cotação disponível.");
    }

    $dataBanco = converterDataCotacao($dataSelecionada);

    mostrar("4. Data selecionada", $dataSelecionada);

    // ==================================================
    // 9. IDENTIFICAR OS DEZ PRODUTOS
    // ==================================================

    $codigos = encontrarProdutos($htmlFiltro);

    $esperados = [
        "ABO", "ABR", "BER", "JIL", "MIV",
        "PEP", "PIM", "TOM", "MAJ", "MAN"
    ];

    $faltantes = array_diff($esperados, $codigos);

    if (count($faltantes) > 0) {
        throw new Exception(
            "Produtos não identificados: " . implode(", ", $faltantes)
        );
    }

    $codigos = $esperados;

    mostrar("5. Produtos selecionados", implode("; ", $codigos));

    // ==================================================
    // 10. ENVIAR FILTROS AJAX
    // ==================================================

    $argumentos = [
        "214",
        $dataSelecionada,
        implode(";", $codigos),
        "1",
        "",
        "",
        "",
        "",
        "",
        $scriptCase,
        $csrf
    ];

    $corpoAjax = "rs=" .
        rawurlencode("ajax_filtro_boletim_produto_submit_form") .
        "&rst=&rsrnd=" . time();

    foreach ($argumentos as $argumento) {
        $corpoAjax .= "&rsargs%5B%5D=" . rawurlencode($argumento);
    }

    $ajax = requisicao($pagina, $corpoAjax, $pagina);

    if ($ajax["status"] !== 200) {
        throw new Exception("Falha no envio dos filtros AJAX.");
    }

    echo "<p>6. Filtros AJAX enviados.</p>";

    // ==================================================
    // 11. INTERPRETAR RESPOSTA AJAX
    // ==================================================

    if (!preg_match(
        "/var\s+res\s*=\s*'((?:\\\\.|[^'])*)'\s*;\s*res\s*;/s",
        $ajax["body"],
        $captura
    )) {
        throw new Exception("Resposta AJAX não reconhecida.");
    }

    $jsonTexto = stripcslashes($captura[1]);
    $objeto = json_decode($jsonTexto, true);

    if (!is_array($objeto)) {
        throw new Exception("JSON inválido: " . json_last_error_msg());
    }

    if (($objeto["result"] ?? "") !== "OK") {
        throw new Exception("CEASA não confirmou os filtros.");
    }

    echo "<p>7. Filtros confirmados pela CEASA.</p>";

    // ==================================================
    // 12. OBTER REDIRECIONAMENTO
    // ==================================================

    $redir = $objeto["redirInfo"] ?? [];

    if (empty($redir["action"]) || !isset($redir["nmgp_parms"])) {
        throw new Exception("Parâmetros de redirecionamento ausentes.");
    }

    $urlBoletim = resolverUrl($base, $redir["action"]);

    $scriptCaseBoletim = $redir["script_case_init"] ?? $scriptCase;

    $dadosBoletim = [
        "nmgp_parms" => $redir["nmgp_parms"],
        "nmgp_url_saida" => $redir["nmgp_url_saida"] ?? "",
        "script_case_init" => $scriptCaseBoletim ];

    // ==================================================
    // 13. ABRIR BOLETIM FILTRADO
    // ==================================================

$htmlBoletim = $boletim["body"];

echo '<h3>Diagnóstico do conteúdo do boletim</h3>';

$termos = [
    'ABOBORA',
    'ABOBRINHA',
    'BERINJELA',
    'TOMATE',
    'MARACUJA',
    'MANDIOCA'
];

foreach ($termos as $termo) {
    echo '<p>' . htmlspecialchars($termo) . ': ' .
        (stripos($htmlBoletim, $termo) !== false ? 'ENCONTRADO' : 'NÃO ENCONTRADO') .
        '</p>';
}

echo '<p>Tamanho do HTML: ' . strlen($htmlBoletim) . ' bytes</p>';

    $boletim = requisicao(
        $urlBoletim,
        $dadosBoletim,
        $pagina
    );

   echo '<h3>Resposta real da abertura do boletim</h3>';

echo '<p>HTTP: ' . (int)$boletim['status'] . '</p>';

echo '<p>Bytes recebidos: ' .
    strlen($boletim['body']) . '</p>';

echo '<pre>' .
    htmlspecialchars(substr($boletim['body'], 0, 1500)) .
    '</pre>';

exit;

    echo "<p>8. Boletim filtrado aberto: HTTP 200.</p>";

    // ==================================================
    // 14. SOLICITAR EXPORTAÇÃO XML
    // ==================================================

    $dadosExportacao = [
        "nmgp_opcao" => "xml",
        "SC_module_export" => "grid",
        "nm_xml_tag" => "tag",
        "nm_xml_label" => "N",
        "script_case_init" => $scriptCaseBoletim
    ];

echo '<h3>Diagnóstico da exportação</h3>';

echo '<pre>';

print_r([
    'url_boletim' => $urlBoletim,
    'script_case_original' => $scriptCase,
    'script_case_boletim' => $scriptCaseBoletim,
    'tamanho_html_boletim' => strlen($htmlBoletim)
]);

echo '</pre>';

    $exportacao = requisicao(
        $endpointExportacao,
        $dadosExportacao,
        $urlBoletim
    );

    if ($exportacao["status"] !== 200) {
        throw new Exception("A solicitação de exportação falhou.");
    }

    mostrar("9. Solicitação de exportação", "HTTP " . $exportacao["status"]);

    $htmlExportacao = $exportacao["body"];

    // ==================================================
    // 15. LOCALIZAR IDENTIFICADOR DA EXPORTAÇÃO
    // ==================================================

    if (!preg_match(
        '/sc_pb_([a-zA-Z0-9]+)\.txt/i',
        $htmlExportacao,
        $hashEncontrado
    )) {
        throw new Exception(
            "A CEASA não retornou o identificador do processamento XML."
        );
    }

    $hash = $hashEncontrado[1];

    mostrar("10. Identificador da exportação", $hash);

    // ==================================================
    // 16. EXECUTAR IFRAME
    // ==================================================

    if (!preg_match(
        '/<iframe\b[^>]*src=["\']([^"\']+)["\']/i',
        $htmlExportacao,
        $iframeEncontrado
    )) {
        throw new Exception("Iframe de exportação não encontrado.");
    }

    $urlIframe = resolverUrl(
        dirname($urlBoletim),
        html_entity_decode($iframeEncontrado[1], ENT_QUOTES, "UTF-8")
    );

    $iframe = requisicao(
        $urlIframe,
        null,
        $endpointExportacao
    );

    mostrar("11. Execução do iframe", "HTTP " . $iframe["status"]);

    if ($iframe["status"] !== 200) {
        throw new Exception("Falha na execução do iframe.");
    }

    // ==================================================
    // 17. ACOMPANHAR EXPORTAÇÃO
    // ==================================================

    $urlStatus = $base . "/detec/_lib/tmp/sc_pb_" . $hash . ".txt";

    $concluido = false;
    $statusFinal = null;

    echo "<h3>12. Acompanhamento da exportação</h3>";

    for ($tentativa = 1; $tentativa <= 35; $tentativa++) {

        $urlConsulta = $urlStatus . "?_=" . time() . $tentativa;

        $consulta = requisicao(
            $urlConsulta,
            null,
            $urlIframe
        );

        if ($consulta["status"] !== 200) {
            sleep(2);
            continue;
        }

        $statusExportacao = json_decode($consulta["body"], true);

        if (!is_array($statusExportacao)) {
            sleep(2);
            continue;
        }

        $statusFinal = $statusExportacao;

        echo "<p>Tentativa " . $tentativa .
            " - etapas: " . (int)($statusExportacao["steps"] ?? 0) .
            " - registros: " . (int)($statusExportacao["count"] ?? 0) .
            " - concluído: " .
            (!empty($statusExportacao["complete"]) ? "SIM" : "NÃO") .
            "</p>";

        if (!empty($statusExportacao["complete"])) {
            $concluido = true;
            break;
        }

        sleep(2);
    }

    if (!$concluido) {
        throw new Exception(
            "A exportação não foi concluída dentro do limite de consultas."
        );
    }

    mostrar(
        "13. Resultado da exportação",
        $statusFinal["message"] ?? "Processamento concluído."
    );

    // ==================================================
    // 18. BAIXAR XML
    // ==================================================

    if (empty($statusFinal["link"])) {
        throw new Exception("A CEASA não informou o link XML.");
    }

    $urlXml = resolverUrl($base, $statusFinal["link"]);

    $downloadXml = requisicao(
        $urlXml,
        null,
        $urlStatus
    );

    if ($downloadXml["status"] !== 200) {
        throw new Exception(
            "Não foi possível baixar o XML. HTTP " . $downloadXml["status"]
        );
    }

    $conteudoXml = $downloadXml["body"];

    if (
        stripos($conteudoXml, "<?xml") === false &&
        stripos($conteudoXml, "<boletim_produto") === false
    ) {
        throw new Exception("O arquivo recebido não parece ser XML.");
    }

    // ==================================================
    // 19. INTERPRETAR XML
    // ==================================================

    libxml_use_internal_errors(true);
    
    $xml = simplexml_load_string($conteudoXml);

    if ($xml === false) {
        $erros = [];

        foreach (libxml_get_errors() as $erro) {
            $erros[] = trim($erro->message);
        }

        throw new Exception(
            "Erro ao interpretar XML: " . implode(" | ", $erros)
        );
    }

    $registros = [];

    // Localiza os registros em qualquer nível da estrutura XML.
    $itensXml = $xml->xpath('//boletim_produto');

    if ($itensXml === false || count($itensXml) === 0) {
        $resumoXml = substr(preg_replace('/\\s+/', ' ', $conteudoXml), 0, 1200);
        throw new Exception(
            "A CEASA concluiu a exportação, mas o XML veio sem registros. " .
            "Conteúdo recebido: " . $resumoXml
        );
    }

    foreach ($itensXml as $item) {
        $registros[] = [
            "produto" => trim((string)$item->prdnom),
            "unidade" => trim((string)$item->embdesresu),
            "minimo" => trim((string)$item->pboprcmin),
            "comum" => trim((string)$item->pboprccomum),
            "maximo" => trim((string)$item->pboprcmax),
            "mercado" => trim((string)$item->mersit)
        ];
    }

    mostrar(
        "14. XML recebido",
        "HTTP 200 - " . strlen($conteudoXml) . " bytes"
    );

    mostrar("15. Quantidade de registros recebidos", count($registros));

    if (count($registros) === 0) {
        throw new Exception("O XML não contém produtos.");
    }

    // ==================================================
    // 20. PREPARAR CONSULTAS AO BANCO
    // ==================================================

    $sqlProduto = "
        INSERT IGNORE INTO ceasa_produtos
        (codigo, nome)
        VALUES (:codigo, :nome)
    ";

    $sqlBuscarProduto = "
        SELECT id
        FROM ceasa_produtos
        WHERE codigo = :codigo
    ";

    $sqlVariedade = "
        INSERT IGNORE INTO ceasa_variedades
        (produto_id, nome, unidade)
        VALUES (:produto_id, :nome, :unidade)
    ";

    $sqlBuscarVariedade = "
        SELECT id
        FROM ceasa_variedades
        WHERE produto_id = :produto_id
        AND nome = :nome
        AND unidade = :unidade
    ";

    $sqlCotacao = "
        INSERT IGNORE INTO ceasa_cotacoes
        (
            variedade_id,
            data_cotacao,
            preco_minimo,
            preco_comum,
            preco_maximo,
            codigo_mercado,
            codigo_setor,
            origem
        )
        VALUES
        (
            :variedade_id,
            :data_cotacao,
            :preco_minimo,
            :preco_comum,
            :preco_maximo,
            :codigo_mercado,
            :codigo_setor,
            :origem
        )
    ";

    $stmtProduto = $pdo->prepare($sqlProduto);
    $stmtBuscarProduto = $pdo->prepare($sqlBuscarProduto);
    $stmtVariedade = $pdo->prepare($sqlVariedade);
    $stmtBuscarVariedade = $pdo->prepare($sqlBuscarVariedade);
    $stmtCotacao = $pdo->prepare($sqlCotacao);

    // ==================================================
    // 21. GRAVAR PRODUTOS, VARIEDADES E COTAÇÕES
    // ==================================================

    $variedadesNovas = 0;
    $cotacoesInseridas = 0;
    $cotacoesIgnoradas = 0;

    $pdo->beginTransaction();

    // Primeiro garante os produtos oficiais.

    foreach ($produtos as $codigo => $produto) {

        $stmtProduto->execute([
            ':codigo' => $codigo,
            ':nome' => $produto['nome']
        ]);

        $stmtBuscarProduto->execute([
            ':codigo' => $codigo
        ]);

        if (!$stmtBuscarProduto->fetch()) {
            throw new Exception("Produto oficial não encontrado: " . $codigo);
        }
    }

    // Agora processa os registros reais da CEASA.

    foreach ($registros as $registro) {

        $nome = trim($registro["produto"]);
        $unidade = strtoupper(trim($registro["unidade"]));

        if ($nome === '') {
            throw new Exception("A CEASA retornou uma variedade sem nome.");
        }

        if ($unidade === '') {
            throw new Exception("Unidade não informada para " . $nome);
        }

        $codigo = identificarCodigoProduto($nome);

        if (!$codigo || !isset($produtos[$codigo])) {
            throw new Exception(
                "Não foi possível identificar o produto oficial de: " . $nome
            );
        }

        // Localiza o produto principal.

        $stmtBuscarProduto->execute([
            ':codigo' => $codigo
        ]);

        $produtoBanco = $stmtBuscarProduto->fetch();

        if (!$produtoBanco) {
            throw new Exception("Produto não localizado: " . $codigo);
        }

        // Cadastra a variedade, se ainda não existir.

        $stmtVariedade->execute([
            ':produto_id' => $produtoBanco['id'],
            ':nome' => $nome,
            ':unidade' => $unidade
        ]);

        $variedadesNovas += $stmtVariedade->rowCount();

        // Recupera o ID da variedade.

        $stmtBuscarVariedade->execute([
            ':produto_id' => $produtoBanco['id'],
            ':nome' => $nome,
            ':unidade' => $unidade
        ]);

        $variedadeBanco = $stmtBuscarVariedade->fetch();

        if (!$variedadeBanco) {
            throw new Exception(
                "Não foi possível recuperar o ID da variedade: " . $nome
            );
        }

        // Converte os preços para formato decimal.

        $precoMinimo = converterPreco($registro["minimo"]);
        $precoComum = converterPreco($registro["comum"]);
        $precoMaximo = converterPreco($registro["maximo"]);

        // Preserva o código de setor exatamente como recebido.

        $codigoSetor = trim($registro["mercado"]);

        // Grava a cotação sem duplicar.

        $stmtCotacao->execute([
            ':variedade_id' => $variedadeBanco['id'],
            ':data_cotacao' => $dataBanco,
            ':preco_minimo' => $precoMinimo,
            ':preco_comum' => $precoComum,
            ':preco_maximo' => $precoMaximo,
            ':codigo_mercado' => $codigoMercado,
            ':codigo_setor' => $codigoSetor,
            ':origem' => $origem
        ]);

        if ($stmtCotacao->rowCount() === 1) {
            $cotacoesInseridas++;
        } else {
            $cotacoesIgnoradas++;
        }
    }

    // ==================================================
    // 22. FINALIZAR TRANSAÇÃO
    // ==================================================

    $pdo->commit();

    // Atualiza o histórico de execuções.

    $stmtFinalizar = $pdo->prepare("
        UPDATE ceasa_atualizacoes
        SET
            data_fim = NOW(),
            data_cotacao = :data_cotacao,
            status = 'concluida',
            registros_recebidos = :recebidos,
            registros_inseridos = :inseridos,
            mensagem = :mensagem
        WHERE id = :id
    ");

    $mensagem =
        "Importação concluída. Novas variedades: " .
        $variedadesNovas .
        ". Novas cotações: " .
        $cotacoesInseridas .
        ". Cotações já existentes: " .
        $cotacoesIgnoradas . ".";

    $stmtFinalizar->execute([
        ':data_cotacao' => $dataBanco,
        ':recebidos' => count($registros),
        ':inseridos' => $cotacoesInseridas,
        ':mensagem' => $mensagem,
        ':id' => $idAtualizacao
    ]);

    // ==================================================
    // 23. RELATÓRIO FINAL
    // ==================================================

    echo "<h2>Importação CEASA concluída!</h2>";

    echo "<p>Data da cotação: " .
        htmlspecialchars($dataBanco) . "</p>";

    echo "<p>Produtos oficiais: 10</p>";

    echo "<p>Registros recebidos: " .
        count($registros) . "</p>";

    echo "<p>Novas variedades cadastradas: " .
        $variedadesNovas . "</p>";

    echo "<p>Novas cotações inseridas: " .
        $cotacoesInseridas . "</p>";

    echo "<p>Cotações já existentes e ignoradas: " .
        $cotacoesIgnoradas . "</p>";

    echo "<p>Atualização registrada: " .
        (int)$idAtualizacao . "</p>";

    echo "<h3>Preços importados</h3>";

    echo "<table border='1' cellpadding='7' cellspacing='0' style='border-collapse:collapse;width:100%'>";
    echo "<tr>
            <th>Variedade</th>
            <th>Unidade</th>
            <th>Mínimo</th>
            <th>Comum</th>
            <th>Máximo</th>
            <th>Código recebido</th>
          </tr>";

    foreach ($registros as $registro) {

        echo "<tr>";

        echo "<td>" . htmlspecialchars($registro["produto"]) . "</td>";
        echo "<td>" . htmlspecialchars($registro["unidade"]) . "</td>";
        echo "<td>R$ " . htmlspecialchars($registro["minimo"]) . "</td>";
        echo "<td>R$ " . htmlspecialchars($registro["comum"]) . "</td>";
        echo "<td>R$ " . htmlspecialchars($registro["maximo"]) . "</td>";
        echo "<td>" . htmlspecialchars($registro["mercado"]) . "</td>";

        echo "</tr>";
    }

    echo "</table>";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($idAtualizacao !== null) {

        try {
            $stmtErro = $pdo->prepare("
                UPDATE ceasa_atualizacoes
                SET
                    data_fim = NOW(),
                    status = 'erro',
                    mensagem = :mensagem
                WHERE id = :id
            ");

            $stmtErro->execute([
                ':mensagem' => substr($e->getMessage(), 0, 60000),
                ':id' => $idAtualizacao
            ]);

        } catch (Throwable $erroRegistro) {
            error_log(
                'Falha ao registrar erro CEASA: ' .
                $erroRegistro->getMessage()
            );
        }
    }

    error_log("Erro na integração CEASA: " . $e->getMessage());

    http_response_code(500);

    echo "<h2 style='color:#b00020'>Erro na integração CEASA</h2>";

    echo "<pre>" .
        htmlspecialchars($e->getMessage()) .
        "</pre>";

} finally {

    if (file_exists($cookieFile)) {
        unlink($cookieFile);
    }
}
