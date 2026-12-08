# Monta os arquivos para enviar a Hostinger.
#   Primeira instalacao:  .\empacotar-hostinger.ps1
#   Atualizar o codigo:   .\empacotar-hostinger.ps1 -Atualizacao   (nao leva dados nem .env)
param([switch]$Atualizacao)

$ErrorActionPreference = 'Stop'
$raiz = $PSScriptRoot
$saida = Join-Path $raiz 'storage\app\hostinger'
$obra = Join-Path ([IO.Path]::GetTempPath()) ('nossas-contas-' + [guid]::NewGuid().ToString('N'))
$app = Join-Path $obra 'financeiro_app'
$site = Join-Path $obra 'public_html'
$semBom = New-Object Text.UTF8Encoding($false)

function Write-Arquivo([string]$caminho, [string]$texto) {
    [IO.File]::WriteAllText($caminho, ($texto -replace "`r`n", "`n"), $semBom)
}

function Assert-Sucesso([string]$etapa) {
    if ($LASTEXITCODE -ne 0) { throw "Falhou: $etapa" }
}

function Get-Aleatorio([int]$tamanho) {
    $bytes = New-Object byte[] $tamanho
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return $bytes
}

Push-Location $raiz
try {
    Write-Host 'Gerando CSS e JS...'
    npm run build
    Assert-Sucesso 'npm run build'

    New-Item -ItemType Directory -Force $app, $site, $saida | Out-Null

    Write-Host 'Copiando o sistema...'
    foreach ($pasta in 'app', 'config', 'lang', 'resources', 'routes') {
        Copy-Item (Join-Path $raiz $pasta) (Join-Path $app $pasta) -Recurse
    }
    foreach ($pasta in 'database\migrations', 'database\factories', 'database\seeders') {
        New-Item -ItemType Directory -Force (Join-Path $app $pasta) | Out-Null
        Copy-Item (Join-Path $raiz "$pasta\*") (Join-Path $app $pasta) -Recurse
    }
    New-Item -ItemType Directory -Force (Join-Path $app 'bootstrap\cache') | Out-Null
    Copy-Item (Join-Path $raiz 'bootstrap\app.php'), (Join-Path $raiz 'bootstrap\providers.php') (Join-Path $app 'bootstrap')
    Copy-Item (Join-Path $raiz 'artisan'), (Join-Path $raiz 'composer.json'), (Join-Path $raiz 'composer.lock') $app

    # Pastas em que o servidor escreve.
    foreach ($pasta in 'storage\app\private', 'storage\app\public', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache') {
        New-Item -ItemType Directory -Force (Join-Path $app $pasta) | Out-Null
        Write-Arquivo (Join-Path $app "$pasta\.gitignore") "*`n!.gitignore`n"
    }

    # Garante que o servidor recompile as telas depois de uma atualizacao.
    Get-ChildItem (Join-Path $app 'resources\views') -Recurse -File | ForEach-Object { $_.LastWriteTime = Get-Date }

    Write-Host 'Instalando dependencias de producao...'
    composer install --working-dir="$app" --no-dev --optimize-autoloader --no-interaction --no-scripts --quiet
    Assert-Sucesso 'composer install'
    php (Join-Path $app 'artisan') package:discover --quiet
    Assert-Sucesso 'package:discover'

    # Segunda protecao, caso a pasta va parar num lugar publico.
    Write-Arquivo (Join-Path $app '.htaccess') "Require all denied`n"

    Write-Host 'Montando a public_html...'
    foreach ($item in 'build', 'favicon.ico', 'robots.txt') {
        Copy-Item (Join-Path $raiz "public\$item") (Join-Path $site $item) -Recurse
    }

    Write-Arquivo (Join-Path $site 'index.php') @'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// A pasta financeiro_app fica acima da public_html, fora do alcance do navegador.
$base = null;

for ($level = 1; $level <= 5; $level++) {
    if (@is_file(dirname(__DIR__, $level).'/financeiro_app/vendor/autoload.php')) {
        $base = dirname(__DIR__, $level).'/financeiro_app';
        break;
    }
}

if ($base === null) {
    http_response_code(500);
    exit('Pasta financeiro_app nao encontrada.');
}

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
'@

    $https = @'
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} !=on
    RewriteCond %{HTTP:X-Forwarded-Proto} !https
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>

<IfModule mod_headers.c>
    Header set X-Robots-Tag "noindex, nofollow"
    Header set X-Frame-Options "DENY"
    Header set X-Content-Type-Options "nosniff"
    Header set Referrer-Policy "same-origin"
</IfModule>


'@
    Write-Arquivo (Join-Path $site '.htaccess') ($https + [IO.File]::ReadAllText((Join-Path $raiz 'public\.htaccess')))

    if (-not $Atualizacao) {
        Write-Host 'Exportando os dados para MySQL e criando o .env...'

        php artisan app:export-mysql-dump (Join-Path $saida '3-banco.sql')
        Assert-Sucesso 'exportacao do banco'

        $letras = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'
        $codigo = -join (Get-Aleatorio 10 | ForEach-Object { $letras[$_ % $letras.Length] })
        $chave = 'base64:' + [Convert]::ToBase64String((Get-Aleatorio 32))

        Write-Arquivo (Join-Path $app '.env') @"
APP_NAME="Nossas Contas"
APP_ENV=production
APP_KEY=$chave
APP_DEBUG=false
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=America/Sao_Paulo
APP_SETUP_CODE=$codigo

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
# Preencha com os dados do banco criado no hPanel. Mantenha a senha entre aspas simples.
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=''

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
"@
        Write-Arquivo (Join-Path $saida 'codigo-de-primeiro-acesso.txt') "$codigo`n"
        $zipApp = Join-Path $saida '1-app.zip'
        $zipSite = Join-Path $saida '2-public_html.zip'
    } else {
        $zipApp = Join-Path $saida 'atualizar-app.zip'
        $zipSite = Join-Path $saida 'atualizar-public_html.zip'
    }

    Write-Host 'Compactando...'
    $tar = Join-Path $env:SystemRoot 'System32\tar.exe'
    Remove-Item $zipApp, $zipSite -ErrorAction SilentlyContinue
    & $tar -a -c -f $zipApp -C $obra financeiro_app
    Assert-Sucesso 'zip do sistema'
    $itens = (Get-ChildItem -Force $site).Name
    & $tar -a -c -f $zipSite -C $site @itens
    Assert-Sucesso 'zip da public_html'

    Write-Host ''
    Write-Host "Pronto. Arquivos em $saida"
} finally {
    Pop-Location
    if (Test-Path $obra) { Remove-Item -Recurse -Force $obra }
}
