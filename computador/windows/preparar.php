<?php

/*
 * Prepara a cópia da agenda no computador (Windows) antes de abrir.
 *
 *   php preparar.php            primeira vez: cria .env, chave, senha de teste e banco com dados de exemplo
 *   php preparar.php recomecar  apaga os dados e cria de novo os dados de exemplo
 *
 * Códigos de saída: 0 = pronto para abrir; 2 = a agenda já está aberta; 3 = erro.
 */

const PORTA = 8765;

$app = __DIR__.DIRECTORY_SEPARATOR.'app';
$recomecar = ($argv[1] ?? '') === 'recomecar';

// Já está aberta? (outra janela preta rodando)
$conexao = @fsockopen('127.0.0.1', PORTA, $erro, $mensagem, 0.5);
if ($conexao) {
    fclose($conexao);
    if ($recomecar) {
        fwrite(STDERR, "\n  A agenda está aberta. Feche a janela preta da agenda e tente de novo.\n\n");
        exit(3);
    }
    exit(2);
}

chdir($app);

function artisan(string ...$argumentos): void
{
    $processo = proc_open(array_merge([PHP_BINARY, 'artisan', '--no-interaction'], $argumentos), [STDIN, STDOUT, STDERR], $tubos);
    if (! is_resource($processo) || proc_close($processo) !== 0) {
        fwrite(STDERR, "\n  Não foi possível concluir: artisan ".implode(' ', $argumentos)."\n");
        fwrite(STDERR, "  Detalhes em sistema\\app\\storage\\logs\n\n");
        exit(3);
    }
}

$banco = $app.'/database/database.sqlite';
$primeiraVez = ! file_exists($app.'/.env');

if ($primeiraVez) {
    echo "  Preparando a agenda pela primeira vez (leva menos de um minuto)...\n";
    $env = file_get_contents(__DIR__.'/ambiente.env');
    $senha = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz'), 0, 4).random_int(1000, 9999);
    $env = preg_replace('/^DEMO_SENHA=.*$/m', 'DEMO_SENHA='.$senha, $env);
    file_put_contents($app.'/.env', $env);
    artisan('key:generate', '--force');
}

if ($primeiraVez || $recomecar || ! file_exists($banco)) {
    if ($recomecar) {
        echo "  Apagando os dados e criando de novo os dados de exemplo...\n";
    }
    // Remove os caches de configuração e rotas (sem usar o banco, que pode ainda não existir).
    foreach (array_merge(glob($app.'/bootstrap/cache/config.php') ?: [], glob($app.'/bootstrap/cache/events.php') ?: [], glob($app.'/bootstrap/cache/routes-*.php') ?: []) as $cache) {
        unlink($cache);
    }
    if (file_exists($banco)) {
        unlink($banco);
    }
    touch($banco);
    artisan('migrate', '--seed', '--force');
    artisan('optimize');
}

exit(0);
