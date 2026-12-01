# Kinotower: запуск админ-панели одной командой (PHP + MySQL лежат внутри папки)
$ErrorActionPreference = 'Continue'
try { [Console]::OutputEncoding = [System.Text.Encoding]::UTF8 } catch {}

$root = $PSScriptRoot
Set-Location $root

$phpDir    = Join-Path $root 'runtime\php'
$php       = Join-Path $phpDir 'php.exe'
$env:PHPRC = $phpDir
$env:PATH  = "$phpDir;$env:PATH"

$port      = 3307
$webPort   = 8000
$dataRoot  = Join-Path $root 'data'
New-Item -ItemType Directory -Force -Path $dataRoot | Out-Null

function Test-Port([int]$p) {
    try {
        $c = New-Object System.Net.Sockets.TcpClient
        $c.Connect('127.0.0.1', $p)
        $c.Close()
        return $true
    } catch { return $false }
}

function Q([string]$s) { return '"' + $s + '"' }

if (-not (Test-Path $php)) {
    Write-Host 'Не найден runtime\php\php.exe. Распакуйте архив целиком и запустите снова.' -ForegroundColor Red
    exit 1
}

Write-Host ''
Write-Host '=== Kinotower ===' -ForegroundColor Cyan
Write-Host ('PHP: ' + ((& $php -r 'echo PHP_VERSION;')))

# ---------- Путь для MySQL: если в пути есть кириллица, делаем ASCII-ссылку ----------
$mroot = $root
if ($root -match '[^\u0000-\u007F]') {
    $link = Join-Path $env:SystemDrive 'kinotower_link'
    try {
        if (-not (Test-Path $link)) { New-Item -ItemType Junction -Path $link -Target $root | Out-Null }
        $mroot = $link
    } catch { $mroot = $root }
}

$mysqlBase = Join-Path $mroot 'runtime\mysql\Library'
$mysqld    = Join-Path $mysqlBase 'bin\mysqld.exe'
$mysqlData = Join-Path $mroot 'data\mysql'
$initMark  = Join-Path $dataRoot 'mysql_initialized'

$mode      = 'sqlite'
$mysqlProc = $null
$mysqlOk   = $false

# ---------- MySQL ----------
if (Test-Path $mysqld) {
    $common = @('--no-defaults', ('--basedir=' + (Q $mysqlBase)), ('--datadir=' + (Q $mysqlData)),
                ('--lc-messages-dir=' + (Q (Join-Path $mysqlBase 'share\mysql'))))

    $initOk = Test-Path $initMark
    if (-not $initOk) {
        Write-Host 'Первый запуск: инициализация MySQL (1-2 минуты), подождите...' -ForegroundColor Yellow
        if (Test-Path $mysqlData) { Remove-Item -Recurse -Force $mysqlData -ErrorAction SilentlyContinue }
        New-Item -ItemType Directory -Force -Path $mysqlData | Out-Null
        $initLog = Join-Path $dataRoot 'mysql-init.log'
        $p = Start-Process -FilePath $mysqld -ArgumentList ($common + @('--initialize-insecure', '--console')) `
             -WindowStyle Hidden -PassThru -Wait -RedirectStandardError $initLog
        if ($p.ExitCode -eq 0) {
            New-Item -ItemType File -Force -Path $initMark | Out-Null
            $initOk = $true
        } else {
            Write-Host ('MySQL не удалось инициализировать, лог: ' + $initLog) -ForegroundColor Yellow
        }
    }

    if ($initOk) {
        if (Test-Port $port) {
            $mysqlOk = $true   # уже запущен с прошлого раза
        } else {
            Write-Host 'Запуск MySQL...'
            $runLog = Join-Path $dataRoot 'mysql-run.log'
            $mysqlProc = Start-Process -FilePath $mysqld `
                -ArgumentList ($common + @(('--plugin-dir=' + (Q (Join-Path $mysqlBase 'lib\plugin'))),
                    "--port=$port", '--bind-address=127.0.0.1', '--mysqlx=OFF', '--console')) `
                -WindowStyle Hidden -PassThru -RedirectStandardError $runLog
            for ($i = 0; $i -lt 60; $i++) {
                if ($mysqlProc.HasExited) { break }
                if (Test-Port $port) { $mysqlOk = $true; break }
                Start-Sleep -Seconds 1
            }
        }
        if ($mysqlOk) {
            & $php (Join-Path $root 'tools\create-db.php') $port 'kinotower' | Out-Null
            if ($LASTEXITCODE -ne 0) { $mysqlOk = $false }
        }
    }
}

if ($mysqlOk) {
    $mode = 'mysql'
    Write-Host "База данных: MySQL 8.4 (127.0.0.1:$port, БД kinotower)" -ForegroundColor Green
} else {
    if ($mysqlProc -and -not $mysqlProc.HasExited) { Stop-Process -Id $mysqlProc.Id -Force -ErrorAction SilentlyContinue }
    $mysqlProc = $null
    $sqlite = Join-Path $dataRoot 'database.sqlite'
    if (-not (Test-Path $sqlite)) { New-Item -ItemType File -Path $sqlite | Out-Null }
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE   = $sqlite
    Write-Host 'MySQL запустить не удалось - использую запасной вариант: SQLite (data\database.sqlite)' -ForegroundColor Yellow
}

# ---------- Миграции и сиды ----------
$marker = Join-Path $dataRoot "installed_$mode"
if (-not (Test-Path $marker)) {
    Write-Host 'Создаю таблицы и заполняю данными (миграции + сиды)...'
    & $php artisan migrate:fresh --seed --force
    if ($LASTEXITCODE -ne 0) {
        Write-Host 'Ошибка при выполнении миграций.' -ForegroundColor Red
        if ($mysqlProc) { & $php (Join-Path $root 'tools\stop-db.php') $port }
        exit 1
    }
    New-Item -ItemType File -Force -Path $marker | Out-Null
} else {
    & $php artisan migrate --force | Out-Null
}

# ---------- Сервер ----------
# Свободный порт для сайта (8000, если занят - следующий)
while ((Test-Port $webPort) -and $webPort -lt 8020) { $webPort++ }

$serverPhp = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
if (-not (Test-Path $serverPhp)) {
    Write-Host 'Не найден vendor\laravel\framework... Папка vendor неполная, распакуйте архив заново.' -ForegroundColor Red
    if ($mysqlProc) { & $php (Join-Path $root 'tools\stop-db.php') $port }
    exit 1
}

Write-Host ''
Write-Host "Админка:  http://127.0.0.1:$webPort/admin" -ForegroundColor Green
Write-Host 'Логин:    admin@kinotower.local'
Write-Host 'Пароль:   password'
Write-Host 'Остановить: Ctrl+C' -ForegroundColor DarkGray
Write-Host ''

Start-Process -FilePath 'cmd.exe' -ArgumentList '/c', "ping -n 5 127.0.0.1 >nul & start http://127.0.0.1:$webPort/admin" -WindowStyle Hidden

$exitCode = 0
Push-Location (Join-Path $root 'public')
try {
    # Встроенный сервер PHP (то же, что делает artisan serve, но напрямую)
    & $php -S "127.0.0.1:$webPort" $serverPhp
    $exitCode = $LASTEXITCODE
} finally {
    Pop-Location
    if ($mysqlProc -and -not $mysqlProc.HasExited) {
        Write-Host 'Останавливаю MySQL...'
        & $php (Join-Path $root 'tools\stop-db.php') $port
        if (-not $mysqlProc.WaitForExit(15000)) { Stop-Process -Id $mysqlProc.Id -Force -ErrorAction SilentlyContinue }
    }
}
if ($exitCode -ne 0) {
    Write-Host "Веб-сервер завершился с кодом $exitCode. Пришлите этот экран разработчику." -ForegroundColor Red
}
