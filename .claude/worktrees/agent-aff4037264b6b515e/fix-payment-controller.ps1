$filePath = "app\Http\Controllers\SaleController.php"
$content = Get-Content $filePath -Raw -Encoding UTF8

# Tìm và thay thế đoạn code
$oldCode = @"
            // Cập nhật paid_amount và payment_status của sale
            `$sale->updatePaymentStatus();
"@

$newCode = @"
            // Cập nhật paid_amount và payment_status của sale
            `$totalPaid = `$sale->payments()
                ->where('status', 'valid')
                ->sum('amount');
            
            `$sale->paid_amount = `$totalPaid;
            `$sale->balance = `$sale->total - `$totalPaid;
            `$sale->save();
            
            `$sale->updatePaymentStatus();
"@

$content = $content -replace [regex]::Escape($oldCode), $newCode

# Lưu lại file
$content | Out-File -FilePath $filePath -Encoding UTF8 -NoNewline

Write-Host "Fixed SaleController.php successfully!"