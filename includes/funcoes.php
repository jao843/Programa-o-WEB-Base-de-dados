<?php
// Preço por noite de cada tipo de quarto (a base de dados não guarda preços)
function precoDiaria($tipo_quarto_id)
{
    if ($tipo_quarto_id == 1) {
        return 50;
    }
    if ($tipo_quarto_id == 2) {
        return 80;
    }
    if ($tipo_quarto_id == 3) {
        return 120;
    }
    return 150;
}

// Mostra o valor em euros
function euros($valor)
{
    return number_format($valor, 2, ',', ' ') . ' €';
}

// Mostra os erros numa página e pára o programa
function mostrarErros($erros)
{
    $titulo = 'Erro';
    include 'includes/cabecalho.php';

    echo '<section class="caixa">';
    echo '<h2>Há um problema</h2>';
    echo '<ul class="erros">';
    foreach ($erros as $erro) {
        echo '<li>' . htmlspecialchars($erro) . '</li>';
    }
    echo '</ul>';
    echo '<a href="javascript:history.back()" class="botao">Voltar</a>';
    echo '</section>';

    include 'includes/rodape.php';
    exit;
}