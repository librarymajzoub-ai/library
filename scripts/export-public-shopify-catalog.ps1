param(
    [Parameter(Mandatory = $true)]
    [string]$StoreBaseUrl,

    [Parameter(Mandatory = $true)]
    [string]$OutputPath
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Get-TrimmedValue {
    param([AllowNull()][string]$Value)

    if ($null -eq $Value) {
        return ''
    }

    return $Value.Trim()
}

function Convert-ToDecimalString {
    param($Value)

    if ($null -eq $Value) {
        return ''
    }

    $number = 0.0
    if ([double]::TryParse($Value.ToString(), [System.Globalization.NumberStyles]::Any, [System.Globalization.CultureInfo]::InvariantCulture, [ref]$number)) {
        return $number.ToString('0.00', [System.Globalization.CultureInfo]::InvariantCulture)
    }

    return ''
}

function Remove-Html {
    param([AllowNull()][string]$Value)

    $text = Get-TrimmedValue $Value
    if ([string]::IsNullOrWhiteSpace($text)) {
        return ''
    }

    $withoutTags = [System.Text.RegularExpressions.Regex]::Replace($text, '<[^>]+>', ' ')
    $decoded = [System.Net.WebUtility]::HtmlDecode($withoutTags)
    return [System.Text.RegularExpressions.Regex]::Replace($decoded, '\s+', ' ').Trim()
}

function Get-ItemCount {
    param($Value)

    if ($null -eq $Value) {
        return 0
    }

    if ($Value -is [System.Array]) {
        return [int]$Value.Length
    }

    if ($Value -is [System.Collections.ICollection]) {
        return [int]$Value.Count
    }

    if ($Value.PSObject.Properties.Name -contains 'Count') {
        return [int]$Value.Count
    }

    if ($Value.PSObject.Properties.Name -contains 'Length') {
        return [int]$Value.Length
    }

    return 1
}

function Get-ProductsPage {
    param(
        [string]$BaseUrl,
        [int]$Page
    )

    $url = '{0}/products.json?limit=250&page={1}' -f $BaseUrl.TrimEnd('/'), $Page
    $response = Invoke-WebRequest -UseBasicParsing $url -TimeoutSec 60
    $payload = $response.Content | ConvertFrom-Json
    return @($payload.products)
}

function Get-OptionalPropertyText {
    param(
        $Object,
        [string]$PropertyName
    )

    if ($null -eq $Object) {
        return ''
    }

    if ($Object.PSObject.Properties.Name -contains $PropertyName) {
        $value = $Object.$PropertyName
        if ($null -eq $value) {
            return ''
        }

        return Get-TrimmedValue $value.ToString()
    }

    return ''
}

function Get-OptionalPropertyBool {
    param(
        $Object,
        [string]$PropertyName,
        [bool]$DefaultValue = $false
    )

    if ($null -eq $Object) {
        return $DefaultValue
    }

    if ($Object.PSObject.Properties.Name -contains $PropertyName) {
        $value = $Object.$PropertyName
        if ($null -eq $value) {
            return $DefaultValue
        }

        return [bool]$value
    }

    return $DefaultValue
}

$allProducts = [System.Collections.Generic.List[object]]::new()
$page = 1
do {
    $products = Get-ProductsPage -BaseUrl $StoreBaseUrl -Page $page
    foreach ($product in $products) {
        $allProducts.Add($product)
    }
    $page++
} while ((Get-ItemCount $products) -gt 0)

$rows = [System.Collections.Generic.List[object]]::new()

foreach ($product in $allProducts) {
    $handle = Get-TrimmedValue $product.handle
    if ([string]::IsNullOrWhiteSpace($handle)) {
        continue
    }

    $title = Get-TrimmedValue $product.title
    $bodyHtml = Get-TrimmedValue $product.body_html
    $vendor = Get-TrimmedValue $product.vendor
    $type = Get-TrimmedValue $product.product_type
    $tags = ''
    if ($product.tags) {
        if ($product.tags -is [System.Array]) {
            $tags = ($product.tags | ForEach-Object { $_.ToString().Trim() } | Where-Object { $_ } | Select-Object -Unique) -join ', '
        }
        else {
            $tags = Get-TrimmedValue $product.tags.ToString()
        }
    }

    $seoTitle = $title
    $seoDescription = Remove-Html $bodyHtml
    if ($seoDescription.Length -gt 320) {
        $seoDescription = $seoDescription.Substring(0, 320).Trim()
    }

    $productImages = @($product.images)
    $productVariants = @($product.variants)
    $productOptions = @($product.options)

    $productImageCount = Get-ItemCount $productImages
    $productVariantCount = Get-ItemCount $productVariants
    $productOptionCount = Get-ItemCount $productOptions

    if ($productVariantCount -eq 0) {
        $productVariants = @([pscustomobject]@{
            title              = 'Default Title'
            option1            = 'Default Title'
            option2            = $null
            option3            = $null
            sku                = ''
            grams              = 0
            price              = ''
            compare_at_price   = ''
            requires_shipping  = $true
            taxable            = $true
            barcode            = ''
            available          = $true
        })
        $productVariantCount = 1
    }

    for ($variantIndex = 0; $variantIndex -lt $productVariantCount; $variantIndex++) {
        $variant = $productVariants[$variantIndex]
        $rowImage = ''
        $rowImageAlt = ''
        if ($variantIndex -lt $productImageCount) {
            $rowImage = Get-TrimmedValue $productImages[$variantIndex].src
            $rowImageAlt = $title
        }

        $published = 'TRUE'
        $status = 'active'
        $statusText = Get-OptionalPropertyText -Object $product -PropertyName 'status'
        if (-not [string]::IsNullOrWhiteSpace($statusText) -and $statusText.ToLowerInvariant() -ne 'active') {
            $status = $statusText.ToLowerInvariant()
            $published = if ($status -eq 'active') { 'TRUE' } else { 'FALSE' }
        }

        $row = [ordered]@{
            'Handle'                      = $handle
            'Title'                       = $title
            'Body (HTML)'                 = $bodyHtml
            'Vendor'                      = $vendor
            'Type'                        = $type
            'Tags'                        = $tags
            'Published'                   = $published
            'Option1 Name'                = if ($productOptionCount -ge 1) { Get-TrimmedValue $productOptions[0].name } else { 'Title' }
            'Option1 Value'               = if (-not [string]::IsNullOrWhiteSpace((Get-OptionalPropertyText -Object $variant -PropertyName 'option1'))) { Get-OptionalPropertyText -Object $variant -PropertyName 'option1' } else { 'Default Title' }
            'Option2 Name'                = if ($productOptionCount -ge 2) { Get-TrimmedValue $productOptions[1].name } else { '' }
            'Option2 Value'               = Get-OptionalPropertyText -Object $variant -PropertyName 'option2'
            'Option3 Name'                = if ($productOptionCount -ge 3) { Get-TrimmedValue $productOptions[2].name } else { '' }
            'Option3 Value'               = Get-OptionalPropertyText -Object $variant -PropertyName 'option3'
            'Variant SKU'                 = Get-OptionalPropertyText -Object $variant -PropertyName 'sku'
            'Variant Grams'               = if (-not [string]::IsNullOrWhiteSpace((Get-OptionalPropertyText -Object $variant -PropertyName 'grams'))) { Get-OptionalPropertyText -Object $variant -PropertyName 'grams' } else { '0' }
            'Variant Inventory Tracker'   = ''
            'Variant Inventory Qty'       = ''
            'Variant Inventory Policy'    = 'deny'
            'Variant Fulfillment Service' = 'manual'
            'Variant Price'               = Convert-ToDecimalString (Get-OptionalPropertyText -Object $variant -PropertyName 'price')
            'Variant Compare-at Price'    = Convert-ToDecimalString (Get-OptionalPropertyText -Object $variant -PropertyName 'compare_at_price')
            'Variant Requires Shipping'   = if (Get-OptionalPropertyBool -Object $variant -PropertyName 'requires_shipping' -DefaultValue $true) { 'TRUE' } else { 'FALSE' }
            'Variant Taxable'             = if (Get-OptionalPropertyBool -Object $variant -PropertyName 'taxable' -DefaultValue $true) { 'TRUE' } else { 'FALSE' }
            'Variant Barcode'             = Get-OptionalPropertyText -Object $variant -PropertyName 'barcode'
            'Image Src'                   = $rowImage
            'Image Alt Text'              = $rowImageAlt
            'Status'                      = $status
            'SEO Title'                   = $seoTitle
            'SEO Description'             = $seoDescription
        }

        $rows.Add([pscustomobject]$row)
    }

    if ($productImageCount -gt $productVariantCount) {
        for ($imageIndex = $productVariantCount; $imageIndex -lt $productImageCount; $imageIndex++) {
            $rows.Add([pscustomobject][ordered]@{
                'Handle'                      = $handle
                'Title'                       = ''
                'Body (HTML)'                 = ''
                'Vendor'                      = ''
                'Type'                        = ''
                'Tags'                        = ''
                'Published'                   = ''
                'Option1 Name'                = ''
                'Option1 Value'               = ''
                'Option2 Name'                = ''
                'Option2 Value'               = ''
                'Option3 Name'                = ''
                'Option3 Value'               = ''
                'Variant SKU'                 = ''
                'Variant Grams'               = ''
                'Variant Inventory Tracker'   = ''
                'Variant Inventory Qty'       = ''
                'Variant Inventory Policy'    = ''
                'Variant Fulfillment Service' = ''
                'Variant Price'               = ''
                'Variant Compare-at Price'    = ''
                'Variant Requires Shipping'   = ''
                'Variant Taxable'             = ''
                'Variant Barcode'             = ''
                'Image Src'                   = Get-TrimmedValue $productImages[$imageIndex].src
                'Image Alt Text'              = $title
                'Status'                      = ''
                'SEO Title'                   = ''
                'SEO Description'             = ''
            })
        }
    }
}

$outputDir = Split-Path -Parent $OutputPath
if (-not [string]::IsNullOrWhiteSpace($outputDir) -and -not (Test-Path $outputDir)) {
    New-Item -ItemType Directory -Path $outputDir | Out-Null
}

$rows | Export-Csv $OutputPath -NoTypeInformation -Encoding UTF8

[pscustomobject]@{
    Products   = $allProducts.Count
    CsvRows    = $rows.Count
    OutputPath = $OutputPath
} | Format-List
