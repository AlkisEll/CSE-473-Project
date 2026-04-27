$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.Drawing

$Global:ScaleX = 0.56
$Global:ScaleY = 0.60
$Global:FontScale = 0.58

function Get-OleColor([string]$hex) {
    return [System.Drawing.ColorTranslator]::ToOle(
        [System.Drawing.ColorTranslator]::FromHtml($hex)
    )
}

function Add-Rect($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$fill, [double]$transparency = 0, [string]$line = $null, [single]$radiusShape = 5) {
    $shape = $slide.Shapes.AddShape($radiusShape, ($x * $Global:ScaleX), ($y * $Global:ScaleY), ($w * $Global:ScaleX), ($h * $Global:ScaleY))
    $shape.Fill.Visible = -1
    $shape.Fill.ForeColor.RGB = Get-OleColor $fill
    $shape.Fill.Transparency = $transparency
    if ($line) {
        $shape.Line.Visible = -1
        $shape.Line.ForeColor.RGB = Get-OleColor $line
    } else {
        $shape.Line.Visible = 0
    }
    return $shape
}

function Add-Oval($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$fill, [double]$transparency = 0.4) {
    $shape = $slide.Shapes.AddShape(9, ($x * $Global:ScaleX), ($y * $Global:ScaleY), ($w * $Global:ScaleX), ($h * $Global:ScaleY))
    $shape.Fill.Visible = -1
    $shape.Fill.ForeColor.RGB = Get-OleColor $fill
    $shape.Fill.Transparency = $transparency
    $shape.Line.Visible = 0
    return $shape
}

function Add-Line($slide, [single]$x1, [single]$y1, [single]$x2, [single]$y2, [string]$color, [single]$weight = 1.5) {
    $shape = $slide.Shapes.AddLine(($x1 * $Global:ScaleX), ($y1 * $Global:ScaleY), ($x2 * $Global:ScaleX), ($y2 * $Global:ScaleY))
    $shape.Line.ForeColor.RGB = Get-OleColor $color
    $shape.Line.Weight = ($weight * $Global:FontScale)
    return $shape
}

function Add-Text($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$text, [int]$size = 20, [string]$font = 'Inter', [string]$color = '#E5F0FF', [bool]$bold = $false, [int]$align = 1) {
    $shape = $slide.Shapes.AddTextbox(1, ($x * $Global:ScaleX), ($y * $Global:ScaleY), ($w * $Global:ScaleX), ($h * $Global:ScaleY))
    $shape.Line.Visible = 0
    $shape.Fill.Visible = 0
    $shape.TextFrame.TextRange.Text = $text
    $shape.TextFrame.TextRange.Font.Name = $font
    $shape.TextFrame.TextRange.Font.Size = ($size * $Global:FontScale)
    $shape.TextFrame.TextRange.Font.Color.RGB = Get-OleColor $color
    $shape.TextFrame.TextRange.Font.Bold = $(if ($bold) { -1 } else { 0 })
    $shape.TextFrame.TextRange.ParagraphFormat.Alignment = $align
    return $shape
}

function Add-Bullets($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string[]]$lines, [int]$size = 19) {
    $text = ($lines | ForEach-Object { [char]0x2022 + " $_" }) -join "`r"
    $shape = Add-Text $slide $x $y $w $h $text $size 'Inter' '#D7E4FF' $false 1
    $shape.TextFrame.TextRange.ParagraphFormat.SpaceAfter = 8
    return $shape
}

function Add-SectionTitle($slide, [string]$eyebrow, [string]$title, [string]$accent = '#38BDF8') {
    Add-Text $slide 40 22 220 24 $eyebrow.ToUpper() 12 'Inter' $accent $true 1 | Out-Null
    Add-Text $slide 40 42 780 42 $title 28 'Poppins' '#F8FBFF' $true 1 | Out-Null
    Add-Line $slide 40 88 1260 88 '#1E293B' 1 | Out-Null
}

function Add-AccentChip($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$label, [string]$fill, [string]$color = '#F8FBFF') {
    $chip = Add-Rect $slide $x $y $w $h $fill 0.18 '#2B3653' 5
    $chip.Fill.TwoColorGradient(1, 1)
    $chip.Fill.BackColor.RGB = Get-OleColor '#1A2440'
    Add-Text $slide ($x + 8) ($y + 5) ($w - 16) ($h - 10) $label 12 'Inter' $color $true 2 | Out-Null
}

function Add-PanelTitle($slide, [single]$x, [single]$y, [string]$title) {
    Add-Text $slide $x $y 420 26 $title 15 'Poppins' '#F8FBFF' $true 1 | Out-Null
}

function Add-Card($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$title, [string]$value, [string]$accent, [string[]]$rows) {
    $panel = Add-Rect $slide $x $y $w $h '#101827' 0 '#24314B' 5
    Add-Rect $slide ($x + 16) ($y + 16) 10 10 '#0F172A' 0 $null 9 | Out-Null
    Add-Rect $slide ($x + 15) ($y + 15) 12 12 $accent 0.05 $null 9 | Out-Null
    Add-Text $slide ($x + 34) ($y + 12) ($w - 48) 24 $title 14 'Inter' '#9FB6D9' $true 1 | Out-Null
    Add-Text $slide ($x + 16) ($y + 38) ($w - 32) 36 $value 24 'Poppins' '#F8FBFF' $true 1 | Out-Null
    if ($rows.Count -gt 0) {
        Add-Bullets $slide ($x + 16) ($y + 78) ($w - 28) ($h - 90) $rows 13 | Out-Null
    }
    return $panel
}

function Add-Stage($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$title, [string]$subtitle, [string]$accent) {
    Add-Rect $slide $x $y $w $h '#0E1628' 0 '#2B3653' 5 | Out-Null
    Add-Rect $slide ($x + 12) ($y + 10) 30 30 $accent 0.05 $null 9 | Out-Null
    Add-Text $slide ($x + 12) ($y + 12) 30 24 ([string][char]0x25CF) 16 'Inter' $accent $true 2 | Out-Null
    Add-Text $slide ($x + 50) ($y + 10) ($w - 60) 22 $title 16 'Poppins' '#F8FBFF' $true 1 | Out-Null
    Add-Text $slide ($x + 50) ($y + 34) ($w - 60) 28 $subtitle 11 'Inter' '#94A3B8' $false 1 | Out-Null
}

function Set-Background($slide) {
    $slide.FollowMasterBackground = 0
    $slide.Background.Fill.Visible = -1
    $slide.Background.Fill.ForeColor.RGB = Get-OleColor '#050816'
    $slide.Background.Fill.BackColor.RGB = Get-OleColor '#0E1630'
    $slide.Background.Fill.TwoColorGradient(1, 1)
}

function Add-MockupFrame($slide, [single]$x, [single]$y, [single]$w, [single]$h, [string]$label) {
    $frame = Add-Rect $slide $x $y $w $h '#0B1220' 0 '#2B3653' 5
    Add-Rect $slide ($x + 16) ($y + 16) ($w - 32) 30 '#0F172A' 0 '#1F2A44' 5 | Out-Null
    Add-Rect $slide ($x + 28) ($y + 24) 8 8 '#F43F5E' 0 $null 9 | Out-Null
    Add-Rect $slide ($x + 42) ($y + 24) 8 8 '#F59E0B' 0 $null 9 | Out-Null
    Add-Rect $slide ($x + 56) ($y + 24) 8 8 '#22C55E' 0 $null 9 | Out-Null
    Add-Text $slide ($x + 86) ($y + 19) 220 18 $label 11 'Inter' '#8FA5C7' $false 1 | Out-Null
    return $frame
}

$outputDir = Join-Path $PSScriptRoot 'output'
if (!(Test-Path $outputDir)) {
    New-Item -ItemType Directory -Path $outputDir | Out-Null
}
$pptxPath = Join-Path $outputDir 'CryptoPredictX_Final_Presentation_WidthFixed_ThemeBg.pptx'

$powerPoint = New-Object -ComObject PowerPoint.Application
$powerPoint.Visible = -1
$presentation = $powerPoint.Presentations.Add()
$presentation.PageSetup.SlideSize = 16

# Slide 1 - Title / homepage hero mockup
$slide = $presentation.Slides.Add(1, 12)
Set-Background $slide
Add-AccentChip $slide 44 38 116 28 'FINAL YEAR PROJECT' '#7C3AED'
Add-Text $slide 44 98 540 118 'CryptoPredictX' 28 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Text $slide 44 186 520 66 'Web-based LSTM system for next-day BTC and ETH closing price prediction' 19 'Inter' '#A9BAD6' $false 1 | Out-Null
Add-Bullets $slide 44 282 430 220 @(
    'Machine Learning Project Presentation',
    'PHP, JavaScript, Python, TensorFlow, MySQL',
    'Focus: prediction workflow, features, model, and deployment'
) 18 | Out-Null
Add-AccentChip $slide 44 500 110 28 'BTC + ETH' '#0EA5E9'
Add-AccentChip $slide 164 500 130 28 '30-DAY LOOKBACK' '#7C3AED'
Add-AccentChip $slide 304 500 126 28 '13 FEATURES' '#22D3EE'
Add-Rect $slide 44 546 390 96 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Text $slide 62 560 160 18 'Presenter Details' 13 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Text $slide 62 588 300 18 'Name: ____________________' 12 'Inter' '#B9CAE8' $false 1 | Out-Null
Add-Text $slide 62 610 300 18 'Student ID: ______________' 12 'Inter' '#B9CAE8' $false 1 | Out-Null
Add-Text $slide 62 632 300 18 'Supervisor: ______________' 12 'Inter' '#B9CAE8' $false 1 | Out-Null
$frame = Add-MockupFrame $slide 640 92 574 500 'cryptopredictx.ai / dashboard'
Add-Rect $slide 668 150 180 120 '#0F172A' 0 '#24314B' 5 | Out-Null
Add-Text $slide 684 165 160 20 'Market Overview' 13 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Text $slide 684 198 160 22 'BTC' 11 'Inter' '#8FA5C7' $true 1 | Out-Null
Add-Text $slide 684 222 160 30 '$66,010.93' 20 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Text $slide 684 257 140 18 '+0.37% next-day signal' 10 'Inter' '#22D3EE' $true 1 | Out-Null
Add-Rect $slide 862 150 324 120 '#10192C' 0 '#24314B' 5 | Out-Null
Add-Text $slide 884 166 280 18 'Prediction Pipeline' 13 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Line $slide 886 206 1160 206 '#24314B' 1 | Out-Null
Add-Text $slide 886 214 260 62 'Frontend -> PHP API -> Python LSTM -> JSON' 14 'Inter' '#B9CAE8' $false 1 | Out-Null
Add-Rect $slide 668 300 518 220 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Text $slide 688 320 240 18 'Prediction Dashboard' 13 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Card $slide 688 356 214 132 'Bitcoin' '$66,251.84' '#F59E0B' @('Confidence: 61.12%', 'RMSE: $10,814.72') | Out-Null
Add-Card $slide 920 356 214 132 'Ethereum' 'Mode-ready' '#8B5CF6' @('BTC-only', 'ETH-only', 'Both') | Out-Null
Add-Text $slide 44 670 420 24 'University ML Project • 10-minute presentation' 12 'Inter' '#7F95B7' $false 1 | Out-Null

# Slide 2 - Project Overview
$slide = $presentation.Slides.Add(2, 12)
Set-Background $slide
Add-SectionTitle $slide 'Overview' 'Project Overview'
Add-Rect $slide 46 122 556 510 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-PanelTitle $slide 70 146 'What the system does'
Add-Bullets $slide 70 184 500 300 @(
    'Web application for next-day cryptocurrency price prediction',
    'Supports Bitcoin and Ethereum as target assets',
    'Combines frontend interface, PHP API, Python model, and MySQL data storage',
    'Delivers prediction output in a dashboard-style UI'
) 19 | Out-Null
Add-Rect $slide 640 122 594 510 '#0B1220' 0 '#24314B' 5 | Out-Null
Add-PanelTitle $slide 664 146 'Core project snapshot'
Add-Card $slide 664 188 170 122 'Assets' 'BTC / ETH' '#F59E0B' @('Daily closes', 'Next-day forecast') | Out-Null
Add-Card $slide 852 188 170 122 'Stack' 'PHP + Python' '#0EA5E9' @('Frontend + API', 'TensorFlow / Keras') | Out-Null
Add-Card $slide 1040 188 170 122 'Storage' 'MySQL' '#22D3EE' @('Historical data', 'Closed candles only') | Out-Null
Add-Card $slide 664 336 546 212 'Prediction modes' '4 modes' '#8B5CF6' @(
    'BTC only',
    'ETH only',
    'Both assets',
    'ETH from BTC features'
) | Out-Null

# Slide 3 - Problem Statement
$slide = $presentation.Slides.Add(3, 12)
Set-Background $slide
Add-SectionTitle $slide 'Need' 'Problem Statement'
Add-Rect $slide 46 132 1188 490 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Card $slide 72 176 358 390 'Market challenge' 'High volatility' '#F43F5E' @(
    'Crypto prices change quickly',
    'Manual analysis is slow',
    'Short-term movement is difficult to estimate'
) | Out-Null
Add-Card $slide 458 176 358 390 'Technical challenge' 'Sequential data' '#0EA5E9' @(
    'Price history is time dependent',
    'Simple static models miss temporal patterns',
    'Data leakage must be avoided'
) | Out-Null
Add-Card $slide 844 176 358 390 'Project response' 'Predict next day' '#8B5CF6' @(
    'Use LSTM for time-series learning',
    'Engineer features from BTC and ETH market data',
    'Return predictions in a web application'
) | Out-Null

# Slide 4 - Objectives
$slide = $presentation.Slides.Add(4, 12)
Set-Background $slide
Add-SectionTitle $slide 'Goals' 'Project Objectives'
Add-Rect $slide 46 132 1188 490 '#0B1220' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 76 178 528 360 @(
    'Build a web-based machine learning platform for crypto forecasting',
    'Predict next-day BTC and ETH closing prices from historical data',
    'Design a reusable PHP to Python prediction pipeline',
    'Compare multiple prediction modes in one application',
    'Present results with clear metrics and confidence values'
) 21 | Out-Null
Add-Card $slide 688 176 228 168 'Objective 1' 'Reliable data flow' '#22D3EE' @('Binance API', 'MySQL storage', 'Closed candles only') | Out-Null
Add-Card $slide 942 176 228 168 'Objective 2' 'Model quality' '#8B5CF6' @('LSTM architecture', 'RMSE / R^2', 'Confidence score') | Out-Null
Add-Card $slide 688 372 482 172 'Objective 3' 'Usable interface' '#0EA5E9' @('Run Prediction button', 'Dashboard cards', 'JSON to frontend rendering') | Out-Null

# Slide 5 - System Architecture
$slide = $presentation.Slides.Add(5, 12)
Set-Background $slide
Add-SectionTitle $slide 'Flow' 'System Architecture'
Add-Bullets $slide 50 112 1180 72 @(
    'Complete flow from user interaction to prediction result display'
) 18 | Out-Null
$stages = @(
    @{ X = 44;  Title = 'User';         Sub = 'Clicks Run Prediction'; Accent = '#22D3EE' },
    @{ X = 218; Title = 'Frontend';     Sub = 'PHP / HTML / CSS / JS'; Accent = '#0EA5E9' },
    @{ X = 392; Title = 'PHP API';      Sub = 'api/predict_api.php'; Accent = '#8B5CF6' },
    @{ X = 566; Title = 'Python';       Sub = 'predict_model.py'; Accent = '#A855F7' },
    @{ X = 740; Title = 'MySQL';        Sub = 'BTC + ETH tables'; Accent = '#06B6D4' },
    @{ X = 914; Title = 'Prediction';   Sub = 'LSTM output + metrics'; Accent = '#38BDF8' },
    @{ X = 1088; Title = 'UI';          Sub = 'JSON rendered to cards'; Accent = '#22D3EE' }
)
foreach ($item in $stages) {
    Add-Stage $slide $item.X 280 148 84 $item.Title $item.Sub $item.Accent
}
for ($i = 0; $i -lt ($stages.Count - 1); $i++) {
    $x1 = [single]($stages[$i].X + 148)
    $x2 = [single]($stages[($i + 1)].X)
    Add-Line $slide $x1 322 $x2 322 '#4F46E5' 2.2 | Out-Null
    Add-Text $slide ($x1 + 2) 304 ($x2 - $x1 - 4) 16 '->' 14 'Inter' '#7DD3FC' $true 2 | Out-Null
}
Add-Rect $slide 194 436 894 124 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 218 464 846 74 @(
    'JavaScript sends request to PHP API, PHP executes Python, Python loads MySQL data, predicts next-day close, and returns JSON to the frontend'
) 17 | Out-Null

# Slide 6 - Data Collection
$slide = $presentation.Slides.Add(6, 12)
Set-Background $slide
Add-SectionTitle $slide 'Data' 'Data Collection'
Add-Rect $slide 46 128 560 500 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-PanelTitle $slide 72 154 'Source and storage'
Add-Bullets $slide 72 194 500 300 @(
    'Source: Binance API',
    'Daily historical price data stored in MySQL',
    'Two tables: bitcoin_prices and ethereum_prices',
    'Date-aligned records merged before modeling',
    'Only closed daily candles are used'
) 20 | Out-Null
Add-Rect $slide 654 128 580 500 '#0B1220' 0 '#24314B' 5 | Out-Null
Add-PanelTitle $slide 680 154 'Data quality rules'
Add-Card $slide 680 194 250 154 'Leakage control' 'Current day excluded' '#F43F5E' @(
    'Avoid incomplete candles',
    'Use historical information only'
) | Out-Null
Add-Card $slide 954 194 250 154 'Time ordering' 'Chronological split' '#22D3EE' @(
    'No random shuffle',
    'Train first, test last'
) | Out-Null
Add-Card $slide 680 374 524 176 'Prepared dataset' 'Merged BTC + ETH timeline' '#8B5CF6' @(
    'Rolling moving averages and volatility added',
    'Rows with missing engineered values removed',
    'Final sequences built from 30-day windows'
) | Out-Null

# Slide 7 - Feature Engineering
$slide = $presentation.Slides.Add(7, 12)
Set-Background $slide
Add-SectionTitle $slide 'Features' 'Feature Engineering'
Add-Rect $slide 46 126 1188 510 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Card $slide 70 168 262 408 'BTC Features' '6 inputs' '#F59E0B' @(
    'close',
    'return',
    'volatility',
    'MA7',
    'MA14',
    'MA30'
) | Out-Null
Add-Card $slide 356 168 262 408 'ETH Features' '6 inputs' '#627EEA' @(
    'close',
    'return',
    'volatility',
    'MA7',
    'MA14',
    'MA30'
) | Out-Null
Add-Card $slide 642 168 262 408 'Cross Feature' '1 input' '#22D3EE' @(
    'BTC / ETH ratio',
    'Captures cross-asset relationship'
) | Out-Null
Add-Card $slide 928 168 282 408 'What they represent' '13 total features' '#8B5CF6' @(
    'Trend: moving averages',
    'Momentum: returns',
    'Volatility: rolling standard deviation',
    'Cross-asset relationship: BTC/ETH ratio'
) | Out-Null

# Slide 8 - Why LSTM / model explanation
$slide = $presentation.Slides.Add(8, 12)
Set-Background $slide
Add-SectionTitle $slide 'Model' 'Why LSTM Is Used'
Add-Rect $slide 46 128 1188 510 '#0B1220' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 72 182 530 300 @(
    'Designed for time-series and sequential data',
    'Learns dependencies across previous timesteps',
    'Handles 30-day input windows effectively',
    'More suitable than traditional static models for price sequences',
    'Supports non-linear relationships in financial data'
) 21 | Out-Null
Add-Card $slide 708 176 460 148 'Input format' '30 x 13 sequence' '#22D3EE' @(
    '30-day lookback window',
    '13 features per timestep'
) | Out-Null
Add-Card $slide 708 346 460 198 'Architecture' '2-layer LSTM' '#8B5CF6' @(
    'LSTM(64) -> Dropout',
    'LSTM(32) -> Dropout',
    'Dense(1) output',
    'Dropout helps reduce overfitting'
) | Out-Null

# Slide 9 - Prediction system connection / methodology page mockup
$slide = $presentation.Slides.Add(9, 12)
Set-Background $slide
Add-SectionTitle $slide 'Integration' 'Prediction System'
Add-Rect $slide 46 126 540 512 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 72 176 490 360 @(
    'User clicks Run Prediction',
    'JavaScript sends mode selection to predict_api.php',
    'PHP validates mode and executes predict_model.py',
    'Python loads data, engineers features, trains LSTM, predicts output',
    'JSON response is returned and rendered in the frontend'
) 20 | Out-Null
$frame = Add-MockupFrame $slide 626 126 590 512 'cryptopredictx.ai / methodology'
Add-Rect $slide 650 176 544 76 '#10192C' 0 '#24314B' 5 | Out-Null
Add-Text $slide 674 192 280 20 'Methodology Pipeline' 15 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-AccentChip $slide 962 190 96 24 'STEP 01' '#0EA5E9'
Add-AccentChip $slide 1068 190 102 24 'STEP 02' '#8B5CF6'
Add-Card $slide 650 276 160 164 '1. Collect' 'Binance API' '#22D3EE' @('Daily closes', 'Store in MySQL') | Out-Null
Add-Card $slide 824 276 160 164 '2. Engineer' '13 features' '#8B5CF6' @('Returns', 'MAs', 'Volatility') | Out-Null
Add-Card $slide 998 276 160 164 '3. Train' 'LSTM' '#0EA5E9' @('30-day windows', 'Chronological split') | Out-Null
Add-Rect $slide 650 466 508 134 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 674 494 462 74 @(
    'Pipeline view matches the web app style and explains the backend flow clearly'
) 15 | Out-Null

# Slide 10 - Results and metrics / prediction dashboard mockup
$slide = $presentation.Slides.Add(10, 12)
Set-Background $slide
Add-SectionTitle $slide 'Output' 'Results and Metrics'
Add-Rect $slide 46 126 472 512 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 72 176 420 280 @(
    'Evaluation metrics: RMSE, R^2 score, and confidence',
    'RMSE shows prediction error in dollars',
    'R^2 shows how well the model explains price variation',
    'Confidence is derived from RMSE / model performance'
) 20 | Out-Null
Add-Card $slide 72 462 186 136 'Live BTC run' '$66,251.84' '#F59E0B' @('Last close: $66,010.93', 'Date: 2026-03-29') | Out-Null
Add-Card $slide 278 462 186 136 'BTC metrics' 'R^2 0.6112' '#22D3EE' @('RMSE: $10,814.72', 'Confidence: 61.12%') | Out-Null
$frame = Add-MockupFrame $slide 556 126 660 512 'cryptopredictx.ai / prediction'
Add-Rect $slide 580 174 610 82 '#10192C' 0 '#24314B' 5 | Out-Null
Add-Text $slide 604 190 260 18 'Prediction Dashboard' 15 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-AccentChip $slide 948 188 92 24 'MODE: BTC' '#0EA5E9'
Add-AccentChip $slide 1050 188 116 24 'LSTM ACTIVE' '#8B5CF6'
Add-Card $slide 580 278 288 182 'Bitcoin Card' '$66,251.84' '#F59E0B' @(
    'RMSE: $10,814.72',
    'R^2: 0.6112',
    'Confidence: 61.12%'
) | Out-Null
Add-Card $slide 884 278 288 182 'Ethereum Card' 'Mode selectable' '#627EEA' @(
    'ETH only',
    'Both',
    'ETH from BTC'
) | Out-Null
Add-Rect $slide 580 484 592 94 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Text $slide 604 506 190 18 'Metric strip' 12 'Poppins' '#F8FBFF' $true 1 | Out-Null
Add-Bullets $slide 604 532 546 30 @(
    'Cards display predicted close, latest known close, and model confidence'
) 13 | Out-Null

# Slide 11 - Limitations
$slide = $presentation.Slides.Add(11, 12)
Set-Background $slide
Add-SectionTitle $slide 'Limits' 'Current Limitations'
Add-Rect $slide 46 132 1188 492 '#0B1220' 0 '#24314B' 5 | Out-Null
Add-Card $slide 72 176 264 388 'Data scope' 'Limited inputs' '#F43F5E' @(
    'Uses historical price data only',
    'No news or social sentiment',
    'No macroeconomic variables'
) | Out-Null
Add-Card $slide 358 176 264 388 'Market behavior' 'High uncertainty' '#0EA5E9' @(
    'Crypto markets are highly volatile',
    'Sudden events can break patterns',
    'Model performance changes over time'
) | Out-Null
Add-Card $slide 644 176 264 388 'Computation' 'Training cost' '#8B5CF6' @(
    'TensorFlow training adds runtime',
    'Live prediction is not instant',
    'Performance depends on hardware'
) | Out-Null
Add-Card $slide 930 176 264 388 'Model scope' 'Short horizon' '#22D3EE' @(
    'Focused on next-day prediction only',
    'Longer horizons need separate tuning',
    'Generalization must be monitored'
) | Out-Null

# Slide 12 - Future Improvements
$slide = $presentation.Slides.Add(12, 12)
Set-Background $slide
Add-SectionTitle $slide 'Next' 'Future Improvements'
Add-Rect $slide 46 132 1188 492 '#0E1628' 0 '#24314B' 5 | Out-Null
Add-Card $slide 72 176 254 170 'External signals' 'Macro inputs' '#F59E0B' @(
    'Gold prices',
    'US Dollar Index'
) | Out-Null
Add-Card $slide 350 176 254 170 'Sentiment' 'Text signals' '#8B5CF6' @(
    'News analysis',
    'Social sentiment'
) | Out-Null
Add-Card $slide 628 176 254 170 'Modeling' 'Advanced experiments' '#0EA5E9' @(
    'Hyperparameter tuning',
    'Model comparison'
) | Out-Null
Add-Card $slide 906 176 254 170 'Deployment' 'System upgrades' '#22D3EE' @(
    'Scheduled retraining',
    'Real-time refresh'
) | Out-Null
Add-Bullets $slide 92 402 1090 120 @(
    'Add more explanatory variables to improve robustness',
    'Evaluate alternative deep learning and ensemble models',
    'Improve automation, monitoring, and response speed in production'
) 20 | Out-Null

# Slide 13 - Conclusion
$slide = $presentation.Slides.Add(13, 12)
Set-Background $slide
Add-SectionTitle $slide 'End' 'Conclusion'
Add-Rect $slide 46 132 1188 492 '#0B1220' 0 '#24314B' 5 | Out-Null
Add-Bullets $slide 76 184 560 260 @(
    'CryptoPredictX combines web development and machine learning in one system',
    'The project predicts next-day BTC and ETH closing prices using LSTM',
    'Feature engineering improves trend, momentum, volatility, and cross-asset learning',
    'The final system demonstrates practical ML deployment through a web interface'
) 21 | Out-Null
Add-Card $slide 736 184 420 130 'Key takeaway' 'End-to-end ML web application' '#8B5CF6' @(
    'Frontend + API + Python + MySQL'
) | Out-Null
Add-Card $slide 736 338 200 132 'Lookback' '30 days' '#22D3EE' @('Sequential learning') | Out-Null
Add-Card $slide 956 338 200 132 'Features' '13 inputs' '#0EA5E9' @('BTC + ETH + ratio') | Out-Null
Add-Text $slide 76 610 520 24 'CryptoPredictX • Final-year university machine learning project' 12 'Inter' '#7F95B7' $false 1 | Out-Null

$presentation.SaveAs($pptxPath)
$presentation.Close()
$powerPoint.Quit()

Write-Output "Created: $pptxPath"
