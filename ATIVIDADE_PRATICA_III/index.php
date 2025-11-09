<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorador de Países</title>
    <link rel="stylesheet" href="index.css"> </head>
<body>

<main class="caixa-principal"> <header>
        <h1>Explorar País</h1>
    </header>

    <section class="area-busca">
        <form method="GET" action="">
            <input type="text" name="termo_busca" placeholder="Nome do país (em inglês)" required> <button type="submit">Pesquisar</button>
        </form>
    </section>

    <?php
    // Verifica se o parâmetro 'termo_busca' foi enviado na URL
    if (isset($_GET['termo_busca']) && !empty(trim($_GET['termo_busca']))) {
        
        // Prepara o termo para uso seguro na URL (substitui espaços por %20, etc.)
        $paisProcurado = urlencode(trim($_GET['termo_busca']));
        
        // URL da API REST Countries (v3.1) filtrando pelo nome
        $endpointApi = "https://restcountries.com/v3.1/name/{$paisProcurado}?fullText=false";

        // Configuração do contexto HTTP para a requisição
        // 'ignore_errors' permite capturar o conteúdo mesmo se der erro 404 (não encontrado)
        $configuracaoHttp = [
            "http" => [
                "ignore_errors" => true,
                "method" => "GET",
                "header" => "User-Agent: ExploradorPaises/1.0\r\n" // Boa prática identificar quem faz a requisição
            ]
        ];
        $contexto = stream_context_create($configuracaoHttp);

        // Faz a requisição à API e obtém a resposta bruta (JSON ou erro)
        $respostaBruta = @file_get_contents($endpointApi, false, $contexto);

        // Obtém o código de status HTTP da última requisição (ex: 200, 404)
        // $http_response_header é uma variável mágica preenchida pelo file_get_contents
        $linhaStatus = $http_response_header[0] ?? '';
        preg_match('{HTTP\/\S*\s(\d{3})}', $linhaStatus, $coincidencias);
        $codigoStatus = $coincidencias[1] ?? '500';

        // Se o status for 200 (OK), processa os dados
        if ($codigoStatus === '200' && $respostaBruta) {
            // Decodifica o JSON para um array associativo PHP
            $listaPaises = json_decode($respostaBruta, true);
            
            // Pega apenas o primeiro país da lista de resultados
            $dadosPais = $listaPaises[0] ?? null;

            if ($dadosPais) {
                // --- Extração e tratamento dos dados ---
                
                // Nome comum do país
                $nome = $dadosPais['name']['common'] ?? 'Desconhecido';
                
                // Capitais: pode ser um array, então juntamos com vírgula. Se não existir, usa 'N/A'
                $capitais = isset($dadosPais['capital']) ? implode(", ", $dadosPais['capital']) : 'N/A';
                
                // Região geográfica (continente)
                $continente = $dadosPais['region'] ?? 'Indefinido';
                
                // População formatada com separador de milhar (ponto)
                $habitantes = number_format(($dadosPais['population'] ?? 0), 0, ',', '.');
                
                // URL da bandeira (formato PNG) e seu texto alternativo
                $imgBandeira = $dadosPais['flags']['png'] ?? '';
                $txtBandeira = $dadosPais['flags']['alt'] ?? "Bandeira de $nome";
                ?>

                <section class="resultado-busca">
                    <h2>Dados de: <strong><?php echo htmlspecialchars($nome); ?></strong></h2>
                    
                    <ul class="lista-detalhes">
                        <li><span class="rotulo">Capital:</span> <?php echo htmlspecialchars($capitais); ?></li>
                        <li><span class="rotulo">Continente:</span> <?php echo htmlspecialchars($continente); ?></li>
                        <li><span class="rotulo">População:</span> <?php echo $habitantes; ?> pessoas</li>
                    </ul>

                    <?php if ($imgBandeira): ?>
                        <figure class="area-bandeira">
                            <img src="<?php echo $imgBandeira; ?>" alt="<?php echo htmlspecialchars($txtBandeira); ?>" class="imagem-bandeira">
                        </figure>
                    <?php endif; ?>
                </section>

                <?php
            }
        } elseif ($codigoStatus === '404') {
            // Mensagem específica para erro 404 (Não encontrado)
            echo "<div class='aviso-erro'>
                    <h3>Ops! País não localizado.</h3>
                    <p>Tente usar o nome em inglês (ex: 'Brazil' em vez de 'Brasil').</p>
                  </div>";
        } else {
            // Mensagem genérica para outros erros de API (ex: 500, timeout)
            echo "<div class='aviso-erro'>
                    <h3>Erro na comunicação.</h3>
                    <p>Não foi possível conectar à API no momento. Tente novamente.</p>
                  </div>";
        }
    }
    ?>
</main>

</body>
</html>