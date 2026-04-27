@echo off
cd /d "C:\xampp\htdocs\CryptoPredictX"

if not exist logs mkdir logs

echo [%date% %time%] Starting BTC / ETH / GOLD update... >> logs\update_log.txt
py -3 python\update_market_data.py >> logs\update_log.txt 2>&1
echo [%date% %time%] Update finished. >> logs\update_log.txt
echo. >> logs\update_log.txt

exit