param(
    [Parameter(Mandatory = $true)]
    [string]$SourcePath,

    [Parameter(Mandatory = $true)]
    [string]$OutputPath,

    [string]$Vendor = 'The House Of Books LB'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Get-TrimmedValue {
    param([AllowNull()][string]$Value)

    if ($null -eq $Value) {
        return ''
    }

    return $Value.Trim()
}

function Convert-ToDecimalString {
    param([AllowNull()][string]$Value)

    $text = Get-TrimmedValue $Value
    if ([string]::IsNullOrWhiteSpace($text)) {
        return ''
    }

    $number = 0.0
    if ([double]::TryParse($text, [System.Globalization.NumberStyles]::Any, [System.Globalization.CultureInfo]::InvariantCulture, [ref]$number)) {
        return $number.ToString('0.00', [System.Globalization.CultureInfo]::InvariantCulture)
    }

    return ''
}

function Convert-ToInventoryQty {
    param([AllowNull()][string]$Value)

    $text = Get-TrimmedValue $Value
    if ([string]::IsNullOrWhiteSpace($text)) {
        return '0'
    }

    $number = 0
    if ([int]::TryParse($text, [ref]$number)) {
        return $number.ToString([System.Globalization.CultureInfo]::InvariantCulture)
    }

    $decimalNumber = 0.0
    if ([double]::TryParse($text, [System.Globalization.NumberStyles]::Any, [System.Globalization.CultureInfo]::InvariantCulture, [ref]$decimalNumber)) {
        return ([int][math]::Round($decimalNumber, 0)).ToString([System.Globalization.CultureInfo]::InvariantCulture)
    }

    return '0'
}

function Convert-ToGrams {
    param([AllowNull()][string]$Value)

    $text = Get-TrimmedValue $Value
    if ([string]::IsNullOrWhiteSpace($text)) {
        return '0'
    }

    $number = 0.0
    if ([double]::TryParse($text, [System.Globalization.NumberStyles]::Any, [System.Globalization.CultureInfo]::InvariantCulture, [ref]$number)) {
        return ([int][math]::Round($number * 1000, 0)).ToString([System.Globalization.CultureInfo]::InvariantCulture)
    }

    return '0'
}

function Remove-Html {
    param([AllowNull()][string]$Value)

    $text = Get-TrimmedValue $Value
    if ([string]::IsNullOrWhiteSpace($text)) {
        return ''
    }

    $withoutTags = [System.Text.RegularExpressions.Regex]::Replace($text, '<[^>]+>', ' ')
    $decoded = [System.Net.WebUtility]::HtmlDecode($withoutTags)
    $normalized = [System.Text.RegularExpressions.Regex]::Replace($decoded, '\s+', ' ').Trim()

    return $normalized
}

function Get-BaseHandle {
    param($Row)

    $sourceSlug = ''
    $productUrl = Get-TrimmedValue $Row.product_url
    if (-not [string]::IsNullOrWhiteSpace($productUrl) -and $productUrl -match '/products/([^/?#]+)') {
        $sourceSlug = $Matches[1]
        $sourceSlug = $sourceSlug -replace '-p\d+$', ''
    }

    if ([string]::IsNullOrWhiteSpace($sourceSlug)) {
        $sourceSlug = Get-TrimmedValue $Row.name
    }

    $sourceSlug = $sourceSlug.ToLowerInvariant()
    $sourceSlug = $sourceSlug.Replace('&', ' and ')
    $sourceSlug = $sourceSlug.Replace("'", '')
    $sourceSlug = $sourceSlug.Replace([string][char]0x2019, '')
    $sourceSlug = [System.Text.RegularExpressions.Regex]::Replace($sourceSlug, '[^0-9\p{L}\p{M}\- ]+', ' ')
    $sourceSlug = [System.Text.RegularExpressions.Regex]::Replace($sourceSlug, '[\s\-]+', '-')
    $sourceSlug = $sourceSlug.Trim('-')

    if ([string]::IsNullOrWhiteSpace($sourceSlug)) {
        $sourceSlug = 'product'
    }

    return $sourceSlug
}

function Get-UniqueHandle {
    param(
        [string]$BaseHandle,
        [string]$Sku,
        [string]$ProductId,
        [hashtable]$UsedHandles
    )

    $candidate = $BaseHandle
    if (-not $UsedHandles.ContainsKey($candidate)) {
        $UsedHandles[$candidate] = $true
        return $candidate
    }

    foreach ($suffix in @($Sku, $ProductId)) {
        $cleanSuffix = Get-TrimmedValue $suffix
        if ([string]::IsNullOrWhiteSpace($cleanSuffix)) {
            continue
        }

        $candidate = "$BaseHandle-$cleanSuffix".ToLowerInvariant()
        $candidate = [System.Text.RegularExpressions.Regex]::Replace($candidate, '[^0-9\p{L}\p{M}\-]+', '-').Trim('-')
        if (-not $UsedHandles.ContainsKey($candidate)) {
            $UsedHandles[$candidate] = $true
            return $candidate
        }
    }

    $index = 2
    do {
        $candidate = "$BaseHandle-$index"
        $index++
    } while ($UsedHandles.ContainsKey($candidate))

    $UsedHandles[$candidate] = $true
    return $candidate
}

function Get-Tags {
    param($Row)

    $values = @(
        Get-TrimmedValue $Row.category1
        Get-TrimmedValue $Row.category2
        Get-TrimmedValue $Row.category3
        Get-TrimmedValue $Row.ribbon
    ) | Where-Object { -not [string]::IsNullOrWhiteSpace($_) }

    $distinct = [System.Collections.Generic.List[string]]::new()
    $seen = @{}
    foreach ($value in $values) {
        if (-not $seen.ContainsKey($value)) {
            $distinct.Add($value)
            $seen[$value] = $true
        }
    }

    return ($distinct -join ', ')
}

$rows = Import-Csv $SourcePath -Delimiter ';' -Encoding UTF8
$usedHandles = @{}
$shopifyRows = [System.Collections.Generic.List[object]]::new()

foreach ($row in $rows) {
    $title = Get-TrimmedValue $row.name
    if ([string]::IsNullOrWhiteSpace($title)) {
        continue
    }

    $bodyHtml = Get-TrimmedValue $row.description
    $plainDescription = Remove-Html $bodyHtml
    $seoTitle = Get-TrimmedValue $row.seo_title
    if ([string]::IsNullOrWhiteSpace($seoTitle)) {
        $seoTitle = $title
    }

    $seoDescription = Get-TrimmedValue $row.seo_description
    if ([string]::IsNullOrWhiteSpace($seoDescription)) {
        $seoDescription = $plainDescription
    }

    if ($seoDescription.Length -gt 320) {
        $seoDescription = $seoDescription.Substring(0, 320).Trim()
    }

    $type = Get-TrimmedValue $row.category1
    $tags = Get-Tags $row
    $price = Convert-ToDecimalString $row.price
    if ([string]::IsNullOrWhiteSpace($price)) {
        $price = '0.00'
    }

    $compareAt = Convert-ToDecimalString $row.recommended_price
    if (-not [string]::IsNullOrWhiteSpace($compareAt)) {
        $priceNumber = [double]::Parse($price, [System.Globalization.CultureInfo]::InvariantCulture)
        $compareNumber = [double]::Parse($compareAt, [System.Globalization.CultureInfo]::InvariantCulture)
        if ($compareNumber -le $priceNumber) {
            $compareAt = ''
        }
    }

    $published = 'FALSE'
    $status = 'draft'
    if ((Get-TrimmedValue $row.enabled).ToLowerInvariant() -in @('yes', 'true', '1')) {
        $published = 'TRUE'
        $status = 'active'
    }

    $baseHandle = Get-BaseHandle $row
    $handle = Get-UniqueHandle -BaseHandle $baseHandle -Sku (Get-TrimmedValue $row.sku) -ProductId (Get-TrimmedValue $row.product_id) -UsedHandles $usedHandles

    $imageSrc = Get-TrimmedValue $row.image
    if ($imageSrc -and $imageSrc -notmatch '^https?://') {
        $imageSrc = ''
    }

    $shopifyRows.Add([pscustomobject]@{
        'Handle'                      = $handle
        'Title'                       = $title
        'Body (HTML)'                 = $bodyHtml
        'Vendor'                      = $Vendor
        'Type'                        = $type
        'Tags'                        = $tags
        'Published'                   = $published
        'Option1 Name'                = 'Title'
        'Option1 Value'               = 'Default Title'
        'Option2 Name'                = ''
        'Option2 Value'               = ''
        'Option3 Name'                = ''
        'Option3 Value'               = ''
        'Variant SKU'                 = Get-TrimmedValue $row.sku
        'Variant Grams'               = Convert-ToGrams $row.weight
        'Variant Inventory Tracker'   = 'shopify'
        'Variant Inventory Qty'       = Convert-ToInventoryQty $row.quantity
        'Variant Inventory Policy'    = 'deny'
        'Variant Fulfillment Service' = 'manual'
        'Variant Price'               = $price
        'Variant Compare-at Price'    = $compareAt
        'Variant Requires Shipping'   = 'TRUE'
        'Variant Taxable'             = 'TRUE'
        'Variant Barcode'             = ''
        'Image Src'                   = $imageSrc
        'Image Alt Text'              = $title
        'Status'                      = $status
        'SEO Title'                   = $seoTitle
        'SEO Description'             = $seoDescription
    })
}

$outputDir = Split-Path -Parent $OutputPath
if (-not [string]::IsNullOrWhiteSpace($outputDir) -and -not (Test-Path $outputDir)) {
    New-Item -ItemType Directory -Path $outputDir | Out-Null
}

$shopifyRows | Export-Csv $OutputPath -NoTypeInformation -Encoding UTF8

[pscustomobject]@{
    SourceRows    = $rows.Count
    OutputRows    = $shopifyRows.Count
    UniqueHandles = @($shopifyRows | Group-Object Handle).Count
    OutputPath    = $OutputPath
} | Format-List
