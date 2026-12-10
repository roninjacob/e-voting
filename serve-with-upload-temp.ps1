$ErrorActionPreference = 'Stop'

$php = (Get-Command php.exe -ErrorAction Stop).Source
$uploadTemp = Join-Path $env:LOCALAPPDATA 'Temp'
$publicPath = Join-Path $PSScriptRoot 'public'
$routerPath = Join-Path $PSScriptRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'

if (-not (Test-Path -LiteralPath $uploadTemp -PathType Container)) {
    New-Item -ItemType Directory -Path $uploadTemp -Force | Out-Null
}

if (-not (Test-Path -LiteralPath $publicPath -PathType Container)) {
    throw "Laravel public directory was not found: $publicPath"
}

if (-not (Test-Path -LiteralPath $routerPath -PathType Leaf)) {
    throw "Laravel development server router was not found: $routerPath"
}

$env:TEMP = $uploadTemp
$env:TMP = $uploadTemp
Push-Location $publicPath
try {
    & $php -d "upload_tmp_dir=$uploadTemp" -S 127.0.0.1:8000 $routerPath
}
finally {
    Pop-Location
}
