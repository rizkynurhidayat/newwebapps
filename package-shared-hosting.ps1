<#
.SYNOPSIS
    Membuat paket file ZIP bersih yang siap diunggah ke cPanel File Manager
    untuk update shared hosting tanpa akses terminal (struktur folder terpisah).

.DESCRIPTION
    Menghasilkan arsip terpisah pada folder dist-hosting/:
      1. 1_update_core.zip        -> Ekstrak ke folder core Laravel (di luar public_html)
      2. 2_update_public_html.zip -> Ekstrak ke public_html (atau folder subdomain tempat index.php berada)
      3. 3_update_vendor.zip      -> Opsional (hanya dibuat bila menjalankan dengan -IncludeVendor)

    Script ini otomatis menghapus public/hot & public/fonts-manifest.dev.json,
    menjalankan npm.cmd run build, serta mengecualikan .env, storage/, vendor/ dev,
    bootstrap/cache/*.php, index.php, dan .htaccess agar konfigurasi hosting tetap aman.

.EXAMPLE
    .\package-shared-hosting.ps1

.EXAMPLE
    .\package-shared-hosting.ps1 -IncludeVendor
#>

[CmdletBinding()]
param(
    [switch]$SkipBuild,
    [switch]$IncludeVendor
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

function Write-Step {
    param([string]$Message)
    Write-Host ""
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function New-PosixZipFromDirectory {
    param(
        [Parameter(Mandatory)][string]$SourceDir,
        [Parameter(Mandatory)][string]$DestinationZip
    )

    if (Test-Path -LiteralPath $DestinationZip) {
        Remove-Item -LiteralPath $DestinationZip -Force
    }

    $resolvedSource = (Resolve-Path -LiteralPath $SourceDir).Path.TrimEnd('\', '/')
    $archive = [System.IO.Compression.ZipFile]::Open(
        $DestinationZip,
        [System.IO.Compression.ZipArchiveMode]::Create
    )

    try {
        $files = Get-ChildItem -LiteralPath $resolvedSource -Recurse -File -Force
        foreach ($file in $files) {
            $relativePath = $file.FullName.Substring($resolvedSource.Length + 1).Replace('\', '/')
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $archive,
                $file.FullName,
                $relativePath,
                [System.IO.Compression.CompressionLevel]::Optimal
            )
        }
    }
    finally {
        $archive.Dispose()
    }
}

$projectRoot = $PSScriptRoot
$outputDir = Join-Path $projectRoot 'dist-hosting'
$tempRoot = Join-Path ([System.IO.Path]::GetTempPath()) ("tmu-hosting-pack-" + [Guid]::NewGuid().ToString('N'))

try {
    Push-Location $projectRoot

    Write-Step "1/4 Membersihkan file sisa Vite dev server (public/hot & fonts-manifest.dev.json)"
    foreach ($devFile in @('public\hot', 'public\fonts-manifest.dev.json')) {
        $target = Join-Path $projectRoot $devFile
        if (Test-Path -LiteralPath $target) {
            Remove-Item -LiteralPath $target -Force
            Write-Host "    Dihapus: $devFile" -ForegroundColor Yellow
        }
    }

    if (-not $SkipBuild) {
        Write-Step "2/4 Menjalankan build aset frontend production (npm.cmd run build)"
        & npm.cmd run build
        if ($LASTEXITCODE -ne 0) {
            throw "Build Vite gagal dengan exit code $LASTEXITCODE."
        }
    }
    else {
        Write-Step "2/4 Melewati npm build sesuai flag -SkipBuild (pastikan public/build/ sudah terbaru)"
    }

    $manifestPath = Join-Path $projectRoot 'public\build\manifest.json'
    if (-not (Test-Path -LiteralPath $manifestPath)) {
        throw "File public/build/manifest.json tidak ditemukan. Jalankan npm.cmd run build terlebih dahulu."
    }

    if (-not (Test-Path -LiteralPath $outputDir)) {
        New-Item -ItemType Directory -Path $outputDir -Force | Out-Null
    }

    Write-Step "3/4 Menyiapkan paket 1_update_core.zip (tanpa .env, storage, cache lokal, & public)"
    $coreStaging = Join-Path $tempRoot 'core'
    New-Item -ItemType Directory -Path $coreStaging -Force | Out-Null

    foreach ($dirName in @('app', 'config', 'resources', 'routes')) {
        $src = Join-Path $projectRoot $dirName
        $dst = Join-Path $coreStaging $dirName
        Copy-Item -LiteralPath $src -Destination $dst -Recurse -Force
    }

    # Salin database/ tanpa file SQLite dev bila ada
    $dbSrc = Join-Path $projectRoot 'database'
    $dbDst = Join-Path $coreStaging 'database'
    Copy-Item -LiteralPath $dbSrc -Destination $dbDst -Recurse -Force
    Get-ChildItem -LiteralPath $dbDst -Recurse -File -Force |
        Where-Object { $_.Extension -in @('.sqlite', '.sqlite-journal', '.db') } |
        Remove-Item -Force

    # Salin bootstrap/ secara selektif tanpa file cache *.php lokal
    $bootstrapDst = Join-Path $coreStaging 'bootstrap'
    $bootstrapCacheDst = Join-Path $bootstrapDst 'cache'
    New-Item -ItemType Directory -Path $bootstrapCacheDst -Force | Out-Null
    foreach ($bootstrapFile in @('app.php', 'providers.php')) {
        $srcFile = Join-Path $projectRoot "bootstrap\$bootstrapFile"
        if (Test-Path -LiteralPath $srcFile) {
            Copy-Item -LiteralPath $srcFile -Destination (Join-Path $bootstrapDst $bootstrapFile) -Force
        }
    }
    $cacheGitignore = Join-Path $projectRoot 'bootstrap\cache\.gitignore'
    if (Test-Path -LiteralPath $cacheGitignore) {
        Copy-Item -LiteralPath $cacheGitignore -Destination (Join-Path $bootstrapCacheDst '.gitignore') -Force
    }

    foreach ($rootFile in @('artisan', 'composer.json', 'composer.lock')) {
        $srcFile = Join-Path $projectRoot $rootFile
        if (Test-Path -LiteralPath $srcFile) {
            Copy-Item -LiteralPath $srcFile -Destination (Join-Path $coreStaging $rootFile) -Force
        }
    }

    $coreZip = Join-Path $outputDir '1_update_core.zip'
    New-PosixZipFromDirectory -SourceDir $coreStaging -DestinationZip $coreZip

    Write-Step "4/4 Menyiapkan paket 2_update_public_html.zip (build/ & images/, tanpa index.php & .htaccess)"
    $publicStaging = Join-Path $tempRoot 'public_html'
    New-Item -ItemType Directory -Path $publicStaging -Force | Out-Null

    foreach ($pubFolder in @('build', 'images')) {
        $src = Join-Path $projectRoot "public\$pubFolder"
        if (Test-Path -LiteralPath $src) {
            Copy-Item -LiteralPath $src -Destination (Join-Path $publicStaging $pubFolder) -Recurse -Force
        }
    }

    $publicZip = Join-Path $outputDir '2_update_public_html.zip'
    New-PosixZipFromDirectory -SourceDir $publicStaging -DestinationZip $publicZip

    $vendorZip = $null
    if ($IncludeVendor) {
        Write-Step "Tambahan: Membuat 3_update_vendor.zip (--no-dev --optimize-autoloader di folder sementara)"
        $vendorStaging = Join-Path $tempRoot 'vendor_stage'
        New-Item -ItemType Directory -Path $vendorStaging -Force | Out-Null

        Copy-Item -LiteralPath (Join-Path $projectRoot 'composer.json') -Destination (Join-Path $vendorStaging 'composer.json') -Force
        Copy-Item -LiteralPath (Join-Path $projectRoot 'composer.lock') -Destination (Join-Path $vendorStaging 'composer.lock') -Force

        Push-Location $vendorStaging
        try {
            & composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
            if ($LASTEXITCODE -ne 0) {
                throw "composer install --no-dev gagal dengan exit code $LASTEXITCODE."
            }
        }
        finally {
            Pop-Location
        }

        $vendorZipStaging = Join-Path $tempRoot 'vendor_zip_root'
        New-Item -ItemType Directory -Path $vendorZipStaging -Force | Out-Null
        Move-Item -LiteralPath (Join-Path $vendorStaging 'vendor') -Destination (Join-Path $vendorZipStaging 'vendor')

        $vendorZip = Join-Path $outputDir '3_update_vendor.zip'
        New-PosixZipFromDirectory -SourceDir $vendorZipStaging -DestinationZip $vendorZip
    }

    Write-Host ""
    Write-Host "Paket update berhasil dibuat di folder: $outputDir" -ForegroundColor Green
    Get-ChildItem -LiteralPath $outputDir -Filter '*.zip' | ForEach-Object {
        $sizeMb = [Math]::Round($_.Length / 1MB, 2)
        Write-Host ("  - {0} ({1} MB)" -f $_.Name, $sizeMb) -ForegroundColor White
    }
    Write-Host ""
    Write-Host "Ikuti langkah upload & pembersihan cache pada file PANDUAN_DEPLOY_SHARED_HOSTING.md." -ForegroundColor Gray
}
finally {
    Pop-Location
    if (Test-Path -LiteralPath $tempRoot) {
        Remove-Item -LiteralPath $tempRoot -Recurse -Force -ErrorAction SilentlyContinue
    }
}
