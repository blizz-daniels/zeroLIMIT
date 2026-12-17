param(
    [switch]$ProductionFix,
    [switch]$CommerceUpdate,
    [string]$OutputDirectory = $PSScriptRoot
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$isUpdate = $ProductionFix -or $CommerceUpdate
$releaseName = if ($CommerceUpdate) {
    'joam-collection-commerce-update.zip'
} elseif ($ProductionFix) {
    'joam-collection-production-fix.zip'
} else {
    'joam-collection-release.zip'
}
$release = Join-Path $OutputDirectory $releaseName
$temporary = Join-Path $OutputDirectory ('.joam-release-' + [guid]::NewGuid().ToString('N') + '.zip')
$publicFiles = @(
    '.htaccess', 'bootstrap.php', 'index.php', 'admin.php', 'setup.php', 'pay.php',
    'paystack_callback.php', 'paystack_webhook.php', 'payment_quote.php', 'payment_cart_quote.php'
)
$privateFiles = @(
    'config.php', 'settings.example.php', 'install.php', 'database.sql', 'index.legacy.php',
    'admin.presentation.php', 'admin.legacy.php', 'cart.php', 'checkout.php', 'payments.php',
    'payments_flow.php', 'payment_admin.php', 'payment_recipients.php', 'payment_transactions.php',
    'promotions.php', 'promotions_admin.php', 'receipt.php', 'promotion-upgrade.sql'
)
$homepagePartials = @('partials/joam-refresh/campaign.php', 'partials/joam-refresh/editorial.php')
$stylesheets = @('fonts.css', 'style.css', 'admin.css')
$assets = Join-Path $PSScriptRoot 'assets'
$fontFiles = @(Get-ChildItem -LiteralPath (Join-Path $assets 'fonts') -File |
    Where-Object { $_.Name -cmatch '\.woff2$|-OFL\.txt$' } |
    Sort-Object Name | ForEach-Object { "fonts/$($_.Name)" })
$assetFiles = @('app.js') + $stylesheets + $fontFiles
$images = @(Get-ChildItem -LiteralPath $assets -File -Filter '*.jpeg')
$available = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::Ordinal)
foreach ($file in ($assetFiles + @($images.Name))) { [void]$available.Add($file) }
foreach ($stylesheet in $stylesheets) {
    $css = Get-Content -Raw -LiteralPath (Join-Path $assets $stylesheet)
    if ($css -match '@import\b') { throw "$stylesheet must not use CSS imports." }
    foreach ($reference in [regex]::Matches($css, 'url\(\s*[''"](?<path>.*?)[''"]\s*\)|url\(\s*(?<path>[^)]+?)\s*\)')) {
        $file = [uri]::UnescapeDataString($reference.Groups['path'].Value)
        if (!$available.Contains($file)) { throw "$stylesheet references an unpackaged asset: $file" }
    }
}

$publicPrefix = 'site'
if ($isUpdate) {
    $updatePrefix = 'joam-collection-commerce-update'
    $publicPrefix = "$updatePrefix/public_html"
    $privatePrefix = "$updatePrefix/joam-private"
    $publicFiles = @('index.php', 'admin.php', 'payment_cart_quote.php', 'payment_quote.php')
    $privateFiles = @('promotions.php', 'promotions_admin.php', 'receipt.php', 'config.php', 'index.legacy.php',
        'admin.legacy.php', 'cart.php', 'checkout.php', 'payments.php', 'payments_flow.php', 'payment_admin.php')
} else {
    $privatePrefix = 'joam-private'
}
$privateFiles += $homepagePartials
$assetFiles += 'payment-pricing.js'
$assetFiles += @(Get-ChildItem -LiteralPath (Join-Path $assets 'joam-refresh') -File |
    Where-Object { $_.Name -cmatch '\.(css|webp)$' } |
    Sort-Object Name | ForEach-Object { "joam-refresh/$($_.Name)" })

try {
    $archive = [IO.Compression.ZipFile]::Open($temporary, [IO.Compression.ZipArchiveMode]::Create)
    try {
        foreach ($file in $publicFiles) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $PSScriptRoot $file), "$publicPrefix/$file")
        }
        foreach ($file in $privateFiles) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $PSScriptRoot $file), "$privatePrefix/$file")
        }
        foreach ($file in $assetFiles) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $assets $file), "$publicPrefix/assets/$file")
        }
        if ($isUpdate) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $PSScriptRoot 'promotion-upgrade.sql'), "$updatePrefix/database/promotion-upgrade.sql")
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $PSScriptRoot 'COMMERCE_UPDATE_GUIDE.md'), "$updatePrefix/COMMERCE_UPDATE_GUIDE.md")
        } else {
            foreach ($image in $images) {
                [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $image.FullName, "site/assets/$($image.Name)")
            }
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $assets 'uploads.htaccess'), 'site/assets/uploads/.htaccess')
            $privateRules = $archive.CreateEntry('joam-private/.htaccess')
            $writer = [IO.StreamWriter]::new($privateRules.Open())
            try { $writer.WriteLine('Require all denied') } finally { $writer.Dispose() }
        }
    } finally {
        $archive.Dispose()
    }
    Move-Item -LiteralPath $temporary -Destination $release -Force
    Get-Item -LiteralPath $release
} finally {
    if (Test-Path -LiteralPath $temporary) { Remove-Item -LiteralPath $temporary }
}
