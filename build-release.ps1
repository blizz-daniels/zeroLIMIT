$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$release = Join-Path $PSScriptRoot 'joam-collection-release.zip'
$temporary = Join-Path $PSScriptRoot ('.joam-release-' + [guid]::NewGuid().ToString('N') + '.zip')
$publicFiles = @(
    '.htaccess', 'bootstrap.php', 'index.php', 'admin.php', 'setup.php', 'pay.php',
    'paystack_callback.php', 'paystack_webhook.php', 'payment_quote.php', 'payment_cart_quote.php'
)
$privateFiles = @(
    'config.php', 'settings.example.php', 'install.php', 'database.sql', 'index.legacy.php',
    'admin.presentation.php', 'admin.legacy.php', 'cart.php', 'checkout.php', 'payments.php',
    'payments_flow.php', 'payment_admin.php', 'payment_recipients.php', 'payment_transactions.php'
)
$assetFiles = @('app.js', 'style.css', 'style.joam.css', 'admin.css', 'admin.recipient-ui-v1.css', 'payment-pricing.js')

try {
    $archive = [IO.Compression.ZipFile]::Open($temporary, [IO.Compression.ZipArchiveMode]::Create)
    try {
        foreach ($file in $publicFiles) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $PSScriptRoot $file), "site/$file")
        }
        foreach ($file in $privateFiles) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $PSScriptRoot $file), "joam-private/$file")
        }
        $assets = Join-Path $PSScriptRoot 'assets'
        foreach ($file in $assetFiles) {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $assets $file), "site/assets/$file")
        }
        foreach ($image in Get-ChildItem -LiteralPath $assets -File -Filter '*.jpeg') {
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $image.FullName, "site/assets/$($image.Name)")
        }
        [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $assets 'uploads.htaccess'), 'site/assets/uploads/.htaccess')
        $privateRules = $archive.CreateEntry('joam-private/.htaccess')
        $writer = [IO.StreamWriter]::new($privateRules.Open())
        try { $writer.WriteLine('Require all denied') } finally { $writer.Dispose() }
    } finally {
        $archive.Dispose()
    }
    Move-Item -LiteralPath $temporary -Destination $release -Force
    Get-Item -LiteralPath $release
} finally {
    if (Test-Path -LiteralPath $temporary) { Remove-Item -LiteralPath $temporary }
}
