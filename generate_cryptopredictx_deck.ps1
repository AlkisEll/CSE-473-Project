$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.Drawing

$Root = $PSScriptRoot
$OutputDir = Join-Path $Root 'output'
$AssetDir = Join-Path $OutputDir 'deck_assets'
$DeckPath = Join-Path $OutputDir 'CryptoPredictX_DataScience_Project_Deck.pptx'

if (!(Test-Path $OutputDir)) {
    New-Item -ItemType Directory -Path $OutputDir | Out-Null
}

$Colors = @{
    Bg     = '#F8FAFC'
    Title  = '#111827'
    Body   = '#374151'
    Muted  = '#6B7280'
    Purple = '#5B4BFF'
    Navy   = '#111827'
    Card   = '#FFFFFF'
    Border = '#E5E7EB'
    Soft   = '#EEF2FF'
    Green  = '#10B981'
    Gold   = '#F59E0B'
}

function Get-OleColor([string]$Hex) {
    return [System.Drawing.ColorTranslator]::ToOle(
        [System.Drawing.ColorTranslator]::FromHtml($Hex)
    )
}

function Set-SlideBackground($Slide) {
    $Slide.FollowMasterBackground = 0
    $Slide.Background.Fill.Visible = -1
    $Slide.Background.Fill.ForeColor.RGB = Get-OleColor $Colors.Bg
}

function Add-TextBox($Slide, [double]$X, [double]$Y, [double]$W, [double]$H, [string]$Text,
    [double]$Size = 16, [string]$Color = '#374151', [bool]$Bold = $false, [int]$Align = 1) {
    $Shape = $Slide.Shapes.AddTextbox(1, $X, $Y, $W, $H)
    $Shape.Line.Visible = 0
    $Shape.Fill.Visible = 0
    $Shape.TextFrame.MarginLeft = 0
    $Shape.TextFrame.MarginRight = 0
    $Shape.TextFrame.MarginTop = 0
    $Shape.TextFrame.MarginBottom = 0
    $Shape.TextFrame.TextRange.Text = $Text
    $Shape.TextFrame.TextRange.Font.Name = 'Aptos'
    $Shape.TextFrame.TextRange.Font.Size = $Size
    $Shape.TextFrame.TextRange.Font.Color.RGB = Get-OleColor $Color
    $Shape.TextFrame.TextRange.Font.Bold = $(if ($Bold) { -1 } else { 0 })
    $Shape.TextFrame.TextRange.ParagraphFormat.Alignment = $Align
    return $Shape
}

function Add-ShapeBox($Slide, [double]$X, [double]$Y, [double]$W, [double]$H,
    [string]$Fill = '#FFFFFF', [string]$Line = '#E5E7EB', [int]$ShapeType = 5, [double]$Transparency = 0) {
    $Shape = $Slide.Shapes.AddShape($ShapeType, $X, $Y, $W, $H)
    $Shape.Fill.Visible = -1
    $Shape.Fill.ForeColor.RGB = Get-OleColor $Fill
    $Shape.Fill.Transparency = $Transparency
    if ($Line) {
        $Shape.Line.Visible = -1
        $Shape.Line.ForeColor.RGB = Get-OleColor $Line
        $Shape.Line.Weight = 1
    }
    else {
        $Shape.Line.Visible = 0
    }
    return $Shape
}

function Set-SoftShadow($Shape) {
    try {
        $Shape.Shadow.Visible = -1
        $Shape.Shadow.ForeColor.RGB = Get-OleColor '#000000'
        $Shape.Shadow.Transparency = 0.88
        $Shape.Shadow.Blur = 8
        $Shape.Shadow.OffsetX = 0
        $Shape.Shadow.OffsetY = 2
    }
    catch {
        # Shadow support varies slightly between Office builds.
    }
}

function Add-Card($Slide, [double]$X, [double]$Y, [double]$W, [double]$H,
    [string]$Title, [string]$Body = '', [string[]]$Items = @(), [string]$Accent = '#5B4BFF') {
    $Card = Add-ShapeBox $Slide $X $Y $W $H $Colors.Card $Colors.Border 5 0
    Set-SoftShadow $Card
    Add-ShapeBox $Slide ($X + 14) ($Y + 16) 5 28 $Accent $null 5 0 | Out-Null
    Add-TextBox $Slide ($X + 28) ($Y + 14) ($W - 42) 22 $Title 14 $Colors.Title $true 1 | Out-Null
    $CursorY = $Y + 48
    if ($Body -ne '') {
        Add-TextBox $Slide ($X + 28) $CursorY ($W - 48) 44 $Body 13 $Colors.Body $false 1 | Out-Null
        $CursorY += 48
    }
    if ($Items.Count -gt 0) {
        Add-BulletList $Slide ($X + 30) $CursorY ($W - 48) ($Y + $H - $CursorY - 14) $Items 11.5 $Colors.Body | Out-Null
    }
    return $Card
}

function Add-BulletList($Slide, [double]$X, [double]$Y, [double]$W, [double]$H,
    [string[]]$Items, [double]$Size = 13, [string]$Color = '#374151') {
    $Text = $Items -join "`r"
    $Shape = Add-TextBox $Slide $X $Y $W $H $Text $Size $Color $false 1
    $Range = $Shape.TextFrame.TextRange
    $Range.ParagraphFormat.Bullet.Visible = -1
    $Range.ParagraphFormat.SpaceAfter = 5
    return $Shape
}

function Add-Chip($Slide, [double]$X, [double]$Y, [double]$W, [double]$H, [string]$Text,
    [string]$Fill = '#EEF2FF', [string]$TextColor = '#5B4BFF') {
    Add-ShapeBox $Slide $X $Y $W $H $Fill '#D8DDFE' 5 0 | Out-Null
    Add-TextBox $Slide ($X + 8) ($Y + 5) ($W - 16) ($H - 8) $Text 10.5 $TextColor $true 2 | Out-Null
}

function Add-IconBubble($Slide, [double]$X, [double]$Y, [string]$Text, [string]$Fill = '#EEF2FF', [string]$TextColor = '#5B4BFF') {
    Add-ShapeBox $Slide $X $Y 30 30 $Fill $null 9 0 | Out-Null
    Add-TextBox $Slide ($X + 2) ($Y + 6) 26 18 $Text 9.5 $TextColor $true 2 | Out-Null
}

function Add-Arrow($Slide, [double]$X1, [double]$Y1, [double]$X2, [double]$Y2, [string]$Color = '#5B4BFF', [double]$Weight = 2) {
    $Line = $Slide.Shapes.AddLine($X1, $Y1, $X2, $Y2)
    $Line.Line.ForeColor.RGB = Get-OleColor $Color
    $Line.Line.Weight = $Weight
    $Line.Line.EndArrowheadStyle = 3
    return $Line
}

function Add-SlideChrome($Slide, [string]$Title, [int]$Page) {
    Add-TextBox $Slide 40 18 160 16 'CryptoPredictX' 10.5 $Colors.Purple $true 1 | Out-Null
    Add-TextBox $Slide 40 50 620 38 $Title 29 $Colors.Title $true 1 | Out-Null
    Add-ShapeBox $Slide 40 92 58 4 $Colors.Purple $null 1 0 | Out-Null
    Add-TextBox $Slide 884 510 36 14 "$Page" 9 $Colors.Muted $false 3 | Out-Null
}

function Add-Placeholder($Slide, [double]$X, [double]$Y, [double]$W, [double]$H, [string]$Label) {
    $Box = Add-ShapeBox $Slide $X $Y $W $H '#FFFFFF' '#94A3B8' 5 0
    $Box.Line.DashStyle = 4
    $Box.Line.Weight = 1.5
    Add-ShapeBox $Slide ($X + 12) ($Y + 12) ($W - 24) ($H - 24) '#F8FAFC' '#E5E7EB' 5 0 | Out-Null
    Add-TextBox $Slide ($X + 22) ($Y + ($H / 2) - 14) ($W - 44) 32 $Label 13 $Colors.Muted $true 2 | Out-Null
    return $Box
}

function Add-PictureFit($Slide, [string]$Path, [double]$X, [double]$Y, [double]$W, [double]$H) {
    if (!(Test-Path $Path)) {
        Add-Placeholder $Slide $X $Y $W $H "Missing image: $(Split-Path $Path -Leaf)" | Out-Null
        return $null
    }
    $Image = [System.Drawing.Image]::FromFile($Path)
    $Ratio = $Image.Width / $Image.Height
    $Image.Dispose()
    if (($W / $H) -gt $Ratio) {
        $NewH = $H
        $NewW = $H * $Ratio
    }
    else {
        $NewW = $W
        $NewH = $W / $Ratio
    }
    $NewX = $X + (($W - $NewW) / 2)
    $NewY = $Y + (($H - $NewH) / 2)
    return $Slide.Shapes.AddPicture($Path, 0, -1, $NewX, $NewY, $NewW, $NewH)
}

function Add-LineChartVisual($Slide, [double]$X, [double]$Y, [double]$W, [double]$H) {
    Add-ShapeBox $Slide $X $Y $W $H '#FFFFFF' $Colors.Border 5 0 | Out-Null
    Add-TextBox $Slide ($X + 18) ($Y + 14) ($W - 36) 20 'Next-day signal trend' 12 $Colors.Title $true 1 | Out-Null
    $ChartX = $X + 28
    $ChartY = $Y + 52
    $ChartW = $W - 56
    $ChartH = $H - 76
    $Slide.Shapes.AddLine($ChartX, ($ChartY + $ChartH), ($ChartX + $ChartW), ($ChartY + $ChartH)).Line.ForeColor.RGB = Get-OleColor '#CBD5E1'
    $Slide.Shapes.AddLine($ChartX, $ChartY, $ChartX, ($ChartY + $ChartH)).Line.ForeColor.RGB = Get-OleColor '#CBD5E1'
    $Points = @(
        @($ChartX, ($ChartY + 78)),
        @(($ChartX + 48), ($ChartY + 62)),
        @(($ChartX + 96), ($ChartY + 70)),
        @(($ChartX + 144), ($ChartY + 38)),
        @(($ChartX + 192), ($ChartY + 50)),
        @(($ChartX + 240), ($ChartY + 18))
    )
    for ($i = 0; $i -lt ($Points.Count - 1); $i++) {
        $Line = $Slide.Shapes.AddLine($Points[$i][0], $Points[$i][1], $Points[$i + 1][0], $Points[$i + 1][1])
        $Line.Line.ForeColor.RGB = Get-OleColor $Colors.Purple
        $Line.Line.Weight = 2.2
    }
    foreach ($Point in $Points) {
        Add-ShapeBox $Slide ($Point[0] - 3.5) ($Point[1] - 3.5) 7 7 $Colors.Purple '#FFFFFF' 9 0 | Out-Null
    }
}

function Add-SparklineVisual($Slide, [double]$X, [double]$Y, [double]$W, [double]$H) {
    Add-TextBox $Slide $X ($Y - 18) $W 16 'Predictive signal' 10.5 $Colors.Muted $true 2 | Out-Null
    $BaseY = $Y + $H - 6
    $Slide.Shapes.AddLine($X, $BaseY, ($X + $W), $BaseY).Line.ForeColor.RGB = Get-OleColor '#CBD5E1'
    $Points = @(
        @($X, ($BaseY - 8)),
        @(($X + ($W * 0.18)), ($BaseY - 22)),
        @(($X + ($W * 0.36)), ($BaseY - 14)),
        @(($X + ($W * 0.54)), ($BaseY - 36)),
        @(($X + ($W * 0.72)), ($BaseY - 26)),
        @(($X + $W), ($BaseY - 44))
    )
    for ($i = 0; $i -lt ($Points.Count - 1); $i++) {
        $Line = $Slide.Shapes.AddLine($Points[$i][0], $Points[$i][1], $Points[$i + 1][0], $Points[$i + 1][1])
        $Line.Line.ForeColor.RGB = Get-OleColor $Colors.Purple
        $Line.Line.Weight = 2.2
    }
    foreach ($Point in $Points) {
        Add-ShapeBox $Slide ($Point[0] - 3) ($Point[1] - 3) 6 6 $Colors.Purple '#FFFFFF' 9 0 | Out-Null
    }
}

function Add-DataTableCard($Slide, [double]$X, [double]$Y, [double]$W, [double]$H, [string]$Name, [string[]]$Fields) {
    Add-Card $Slide $X $Y $W $H $Name '' $Fields $Colors.Purple | Out-Null
    Add-IconBubble $Slide ($X + $W - 48) ($Y + 14) 'DB' '#EEF2FF' $Colors.Purple
}

function Add-ArchitectureBox($Slide, [double]$X, [double]$Y, [double]$W, [double]$H, [string]$Icon, [string]$Label) {
    Add-ShapeBox $Slide $X $Y $W $H '#FFFFFF' $Colors.Border 5 0 | Out-Null
    Add-IconBubble $Slide ($X + 12) ($Y + 10) $Icon '#EEF2FF' $Colors.Purple
    Add-TextBox $Slide ($X + 54) ($Y + 14) ($W - 66) 22 $Label 13 $Colors.Title $true 1 | Out-Null
}

function Add-SourceCard($Slide, [double]$X, [double]$Y, [double]$W, [double]$H,
    [string]$Icon, [string]$Title, [string[]]$Items, [string]$Accent = '#5B4BFF') {
    Add-ShapeBox $Slide $X $Y $W $H '#FFFFFF' $Colors.Border 5 0 | Out-Null
    Add-IconBubble $Slide ($X + 14) ($Y + 16) $Icon '#EEF2FF' $Accent
    Add-TextBox $Slide ($X + 58) ($Y + 13) 190 22 $Title 14 $Colors.Title $true 1 | Out-Null
    Add-BulletList $Slide ($X + 244) ($Y + 15) ($W - 260) ($H - 20) $Items 11.5 $Colors.Body | Out-Null
}

$beforePowerPoint = @(Get-Process POWERPNT -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Id)
$powerPoint = New-Object -ComObject PowerPoint.Application
$powerPoint.Visible = -1
$powerPoint.DisplayAlerts = 1
$presentation = $powerPoint.Presentations.Add()
$presentation.PageSetup.SlideSize = 16
$presentation.PageSetup.SlideWidth = 960
$presentation.PageSetup.SlideHeight = 540

# Slide 1
$slide = $presentation.Slides.Add(1, 12)
Set-SlideBackground $slide
Add-TextBox $slide 40 24 160 16 'CryptoPredictX' 10.5 $Colors.Purple $true 1 | Out-Null
Add-TextBox $slide 50 96 430 62 'CryptoPredictX' 52 $Colors.Title $true 1 | Out-Null
Add-ShapeBox $slide 52 164 120 5 $Colors.Purple $null 1 0 | Out-Null
Add-TextBox $slide 52 190 470 56 'Next-Day Bitcoin & Ethereum Price Prediction using Machine Learning' 20 $Colors.Body $false 1 | Out-Null
Add-Chip $slide 54 276 72 28 'LSTM'
Add-Chip $slide 136 276 92 28 'XGBoost'
Add-Chip $slide 238 276 142 28 'USD News + Gold'
Add-Card $slide 52 398 205 70 'Team Members' 'Name(s): __________________' @() $Colors.Purple | Out-Null
Add-Card $slide 272 398 205 70 'Course' 'Course: ___________________' @() $Colors.Purple | Out-Null
Add-ShapeBox $slide 560 82 320 360 '#FFFFFF' $Colors.Border 5 0 | Out-Null
Set-SoftShadow ($slide.Shapes.Item($slide.Shapes.Count))
Add-PictureFit $slide (Join-Path $AssetDir 'predictive-analytics_6gsu_flat.jpg') 604 104 232 310 | Out-Null
Add-TextBox $slide 820 510 100 14 '1' 9 $Colors.Muted $false 3 | Out-Null

# Slide 2
$slide = $presentation.Slides.Add(2, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Problem & Objective' 2
Add-Card $slide 54 128 390 142 'Problem' 'Cryptocurrency markets are volatile, noisy, and difficult to forecast.' @() $Colors.Purple | Out-Null
Add-Card $slide 486 128 390 142 'Objective' 'Predict the next-day closing price of BTC and ETH using historical and external market signals.' @() $Colors.Purple | Out-Null
Add-SparklineVisual $slide 356 294 248 54
Add-Card $slide 72 354 220 96 'Volatility' 'Short-term price movement is unstable.' @() '#EF4444' | Out-Null
Add-IconBubble $slide 244 376 'VOL' '#FEE2E2' '#EF4444'
Add-Card $slide 340 354 220 96 'Decision Support' 'Forecasts help users compare likely outcomes.' @() $Colors.Purple | Out-Null
Add-IconBubble $slide 512 376 'DS' '#EEF2FF' $Colors.Purple
Add-Card $slide 608 354 220 96 'Next-Day Forecasting' 'The model focuses on tomorrow close price.' @() '#10B981' | Out-Null
Add-IconBubble $slide 780 376 'T+1' '#DCFCE7' '#10B981'

# Slide 3
$slide = $presentation.Slides.Add(3, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Data Sources' 3
Add-SourceCard $slide 68 120 700 70 'COIN' 'Binance API' @('BTC daily close', 'ETH daily close') $Colors.Purple
Add-SourceCard $slide 68 205 700 70 'AU' 'Gold / PAXG' @('macro market signal', 'safe-haven asset proxy') $Colors.Gold
Add-SourceCard $slide 68 290 700 70 'CAL' 'ForexFactory XML' @('weekly USD economic calendar', 'high-impact events') '#10B981'
Add-SourceCard $slide 68 375 700 70 'SQL' 'MySQL' @('persistent historical storage') $Colors.Navy
Add-Arrow $slide 798 155 858 155 $Colors.Purple 2.5 | Out-Null
Add-Arrow $slide 798 240 858 240 $Colors.Purple 2.5 | Out-Null
Add-Arrow $slide 798 325 858 325 $Colors.Purple 2.5 | Out-Null
Add-ShapeBox $slide 850 127 70 252 '#EEF2FF' '#D8DDFE' 5 0 | Out-Null
Add-TextBox $slide 864 154 42 28 'API' 16 $Colors.Purple $true 2 | Out-Null
Add-TextBox $slide 858 219 54 20 'sources' 10 $Colors.Body $false 2 | Out-Null
Add-Arrow $slide 885 380 885 420 $Colors.Purple 2.5 | Out-Null
Add-ShapeBox $slide 818 424 132 50 $Colors.Navy $null 5 0 | Out-Null
Add-TextBox $slide 836 438 96 20 'MySQL database' 12 '#FFFFFF' $true 2 | Out-Null

# Slide 4
$slide = $presentation.Slides.Add(4, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'System Architecture' 4
$boxX = 78
$boxW = 390
$boxH = 44
$startY = 116
$gap = 54
$arch = @(
    @('UI', 'User Interface'),
    @('WEB', 'PHP / JavaScript Frontend'),
    @('API', 'predict_api.php'),
    @('PY', 'Python ML Layer'),
    @('SQL', 'MySQL Database'),
    @('JSON', 'JSON Response'),
    @('OUT', 'Prediction Output Card')
)
for ($i = 0; $i -lt $arch.Count; $i++) {
    $y = $startY + ($i * $gap)
    Add-ArchitectureBox $slide $boxX $y $boxW $boxH $arch[$i][0] $arch[$i][1]
    if ($i -lt ($arch.Count - 1)) {
        Add-Arrow $slide ($boxX + ($boxW / 2)) ($y + $boxH + 4) ($boxX + ($boxW / 2)) ($y + $gap - 5) $Colors.Purple 2 | Out-Null
    }
}
Add-Placeholder $slide 575 145 315 260 'Insert screenshot: Predict page / Run Prediction UI' | Out-Null

# Slide 5
$slide = $presentation.Slides.Add(5, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Database Design' 5
Add-DataTableCard $slide 58 122 390 132 'bitcoin_prices' @('date', 'close_price')
Add-DataTableCard $slide 500 122 390 132 'ethereum_prices' @('date', 'close_price')
Add-DataTableCard $slide 58 286 390 132 'gold_prices' @('date', 'close_price')
Add-DataTableCard $slide 500 286 390 132 'forexfactory_events' @('event_date', 'currency', 'impact', 'event_name', 'actual / forecast / previous')
Add-Arrow $slide 448 188 500 188 '#CBD5E1' 1.5 | Out-Null
Add-Arrow $slide 448 352 500 352 '#CBD5E1' 1.5 | Out-Null
Add-ShapeBox $slide 310 250 330 34 '#EEF2FF' '#D8DDFE' 5 0 | Out-Null
Add-TextBox $slide 326 258 298 18 'Unique date constraints prevent duplicate records' 11.5 $Colors.Purple $true 2 | Out-Null
Add-TextBox $slide 116 468 728 22 'Historical storage enables retraining, monitoring, and reproducible predictions.' 13 $Colors.Body $false 2 | Out-Null

# Slide 6
$slide = $presentation.Slides.Add(6, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Data Processing & Feature Engineering' 6
Add-Card $slide 56 122 360 310 'Processing Pipeline' '' @(
    'Fetch daily closed candles',
    "Remove today's incomplete candle",
    'Merge BTC, ETH, Gold, and USD news by date',
    'Create model-ready features'
) $Colors.Purple | Out-Null
$featureX = 454
$featureY = 132
Add-Card $slide $featureX $featureY 200 82 'Price' 'btc_close, eth_close, gold_close' @() $Colors.Purple | Out-Null
Add-Card $slide ($featureX + 222) $featureY 200 82 'Momentum' 'daily returns' @() '#10B981' | Out-Null
Add-Card $slide $featureX ($featureY + 100) 200 82 'Trend' 'MA7, MA14, MA30' @() $Colors.Navy | Out-Null
Add-Card $slide ($featureX + 222) ($featureY + 100) 200 82 'Volatility' '7-day rolling volatility' @() '#EF4444' | Out-Null
Add-Card $slide $featureX ($featureY + 200) 422 82 'News' 'USD high-impact count, CPI/NFP/FOMC flags' @() $Colors.Gold | Out-Null
Add-PictureFit $slide (Join-Path $AssetDir 'data-processing_ohfw_flat.jpg') 92 350 270 120 | Out-Null

# Slide 7
$slide = $presentation.Slides.Add(7, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Machine Learning Model' 7
Add-ShapeBox $slide 54 238 170 76 '#FFFFFF' $Colors.Border 5 0 | Out-Null
Set-SoftShadow ($slide.Shapes.Item($slide.Shapes.Count))
Add-TextBox $slide 76 254 126 20 'Input Features' 14 $Colors.Title $true 2 | Out-Null
Add-TextBox $slide 76 282 126 16 '30-day windows' 10.5 $Colors.Muted $false 2 | Out-Null
Add-ShapeBox $slide 315 134 220 128 $Colors.Purple $null 5 0 | Out-Null
Add-TextBox $slide 338 154 174 26 'LSTM' 20 '#FFFFFF' $true 2 | Out-Null
Add-BulletList $slide 346 190 150 54 @('learns sequential time-series patterns', '30-day lookback window') 10.5 '#FFFFFF' | Out-Null
Add-ShapeBox $slide 315 328 220 128 $Colors.Navy $null 5 0 | Out-Null
Add-TextBox $slide 338 348 174 26 'XGBoost' 20 '#FFFFFF' $true 2 | Out-Null
Add-BulletList $slide 346 384 150 54 @('learns nonlinear feature relationships', 'uses flattened feature windows') 10.5 '#FFFFFF' | Out-Null
Add-ShapeBox $slide 670 238 220 116 '#FFFFFF' $Colors.Purple 5 0 | Out-Null
Set-SoftShadow ($slide.Shapes.Item($slide.Shapes.Count))
Add-TextBox $slide 696 258 168 24 'Ensemble Output' 18 $Colors.Title $true 2 | Out-Null
Add-BulletList $slide 706 292 146 44 @('combines both predictions', 'improves robustness') 10.5 $Colors.Body | Out-Null
Add-Arrow $slide 224 260 315 198 $Colors.Purple 2.3 | Out-Null
Add-Arrow $slide 224 292 315 392 $Colors.Purple 2.3 | Out-Null
Add-Arrow $slide 535 198 670 276 $Colors.Purple 2.3 | Out-Null
Add-Arrow $slide 535 392 670 316 $Colors.Purple 2.3 | Out-Null
Add-ShapeBox $slide 300 476 360 34 '#EEF2FF' '#D8DDFE' 5 0 | Out-Null
Add-TextBox $slide 320 484 320 18 'Final output: next-day BTC/ETH closing price' 12 $Colors.Purple $true 2 | Out-Null

# Slide 8
$slide = $presentation.Slides.Add(8, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Results & Improvement' 8
Add-Card $slide 58 124 360 112 'Before' 'Initial model: LSTM only, crypto features only' @() '#EF4444' | Out-Null
Add-Card $slide 542 124 360 112 'After' 'LSTM + XGBoost ensemble with BTC, ETH, Gold, and USD news features' @() $Colors.Purple | Out-Null
Add-ShapeBox $slide 250 260 460 58 '#EEF2FF' '#D8DDFE' 5 0 | Out-Null
Add-TextBox $slide 282 275 396 20 'More contextual and stable predictions than the initial baseline.' 14 $Colors.Purple $true 2 | Out-Null
Add-Card $slide 70 350 132 68 'RMSE' '[insert value]' @() $Colors.Purple | Out-Null
Add-Card $slide 220 350 132 68 ("R$([char]0x00B2)") '[insert value]' @() $Colors.Purple | Out-Null
Add-Card $slide 370 350 132 68 'Confidence' '[insert value]' @() $Colors.Purple | Out-Null
Add-Placeholder $slide 548 342 328 120 'Insert screenshot: BTC/ETH prediction output card' | Out-Null

# Slide 9
$slide = $presentation.Slides.Add(9, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Web Application & Visualization' 9
Add-Placeholder $slide 138 124 684 286 'Insert screenshot: CryptoPredictX website' | Out-Null
Add-Chip $slide 58 154 162 28 'Live BTC/ETH price display' '#FFFFFF' $Colors.Purple
Add-Chip $slide 64 230 122 28 'Prediction cards' '#FFFFFF' $Colors.Purple
Add-Chip $slide 76 306 110 28 'Model metrics' '#FFFFFF' $Colors.Purple
Add-Chip $slide 742 176 136 28 'Calendar News page' '#FFFFFF' $Colors.Purple
Add-Chip $slide 736 284 162 28 'Filters + timezone support' '#FFFFFF' $Colors.Purple
Add-TextBox $slide 212 445 536 22 'The interface makes model results understandable and interactive.' 13 $Colors.Body $false 2 | Out-Null
Add-PictureFit $slide (Join-Path $AssetDir 'dashboard_p93p_flat.jpg') 718 405 160 80 | Out-Null

# Slide 10
$slide = $presentation.Slides.Add(10, 12)
Set-SlideBackground $slide
Add-SlideChrome $slide 'Challenges & Conclusion' 10
Add-Card $slide 62 122 390 280 'Challenges' '' @(
    'DXY and Oil data required paid/restricted sources',
    'Some APIs blocked historical data or required captcha/login',
    'Daily candles required strict filtering to avoid data leakage',
    'PHP-to-Python execution required careful JSON handling'
) '#EF4444' | Out-Null
Add-Card $slide 508 122 390 280 'Conclusion' '' @(
    'Built full data science pipeline',
    'Automated data collection',
    'MySQL historical storage',
    'LSTM + XGBoost prediction model',
    'Interactive web prototype'
) $Colors.Purple | Out-Null
Add-ShapeBox $slide 62 438 836 52 $Colors.Purple $null 5 0 | Out-Null
Add-TextBox $slide 92 454 776 20 'CryptoPredictX demonstrates an end-to-end working Data Science system.' 16 '#FFFFFF' $true 2 | Out-Null

if (Test-Path $DeckPath) {
    Remove-Item $DeckPath -Force
}

$presentation.SaveAs($DeckPath, 24)
$presentation.Close()

[System.Runtime.InteropServices.Marshal]::ReleaseComObject($presentation) | Out-Null
[System.Runtime.InteropServices.Marshal]::ReleaseComObject($powerPoint) | Out-Null
[GC]::Collect()
[GC]::WaitForPendingFinalizers()

$newPowerPoint = @(Get-Process POWERPNT -ErrorAction SilentlyContinue | Where-Object { $beforePowerPoint -notcontains $_.Id })
foreach ($process in $newPowerPoint) {
    Stop-Process -Id $process.Id -Force
}

Get-Item $DeckPath
