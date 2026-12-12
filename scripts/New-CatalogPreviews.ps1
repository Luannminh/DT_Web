param([string] $CatalogUrl = 'http://127.0.0.1:8000/api/san-pham')

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$publicRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../public'))
$destination = Join-Path $publicRoot 'image/catalog-previews'
New-Item -ItemType Directory -Path $destination -Force | Out-Null
$catalog = Invoke-RestMethod $CatalogUrl
$urls = @($catalog | ForEach-Object { $_.image_url; $_.category.image_url } |
    Where-Object { $_ -like '/image/*' } | Sort-Object -Unique)
$orientations = @{
    2 = 'RotateNoneFlipX'; 3 = 'Rotate180FlipNone'; 4 = 'Rotate180FlipX'
    5 = 'Rotate90FlipX'; 6 = 'Rotate90FlipNone'; 7 = 'Rotate270FlipX'; 8 = 'Rotate270FlipNone'
}
$jpeg = [Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object MimeType -eq 'image/jpeg'
$encoding = [Drawing.Imaging.EncoderParameters]::new(1)
$encoding.Param[0] = [Drawing.Imaging.EncoderParameter]::new([Drawing.Imaging.Encoder]::Quality, [long] 78)

try {
    foreach ($url in $urls) {
        $relative = [uri]::UnescapeDataString($url.TrimStart('/'))
        $path = [IO.Path]::GetFullPath((Join-Path $publicRoot $relative))
        if (!$path.StartsWith($publicRoot + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase) -or
            !(Test-Path -LiteralPath $path -PathType Leaf)) {
            Write-Warning "Skipping unavailable local image: $url"
            continue
        }

        $hash = [Convert]::ToHexString([Security.Cryptography.SHA256]::HashData([Text.Encoding]::UTF8.GetBytes($url))).ToLowerInvariant()
        $image = [Drawing.Image]::FromFile($path)
        try {
            if ($image.PropertyIdList -contains 274) {
                $orientation = [BitConverter]::ToUInt16($image.GetPropertyItem(274).Value, 0)
                if ($orientations.ContainsKey([int] $orientation)) {
                    $image.RotateFlip([Drawing.RotateFlipType] $orientations[[int] $orientation])
                }
            }

            $scale = [math]::Min(1.0, 640.0 / [math]::Max($image.Width, $image.Height))
            $width = [math]::Max(1, [int] [math]::Round($image.Width * $scale))
            $height = [math]::Max(1, [int] [math]::Round($image.Height * $scale))
            $preview = [Drawing.Bitmap]::new($width, $height)
            try {
                $graphics = [Drawing.Graphics]::FromImage($preview)
                try {
                    $graphics.Clear([Drawing.Color]::White)
                    $graphics.InterpolationMode = [Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
                    $graphics.DrawImage($image, 0, 0, $width, $height)
                } finally {
                    $graphics.Dispose()
                }
                $preview.Save((Join-Path $destination "$hash.jpg"), $jpeg, $encoding)
            } finally {
                $preview.Dispose()
            }
        } finally {
            $image.Dispose()
        }
    }
} finally {
    $encoding.Dispose()
}
