# CryptoPredictX

AI-based prediction of Bitcoin (BTC) and Ethereum (ETH) next-day closing prices using LSTM neural networks.

---

## Overview

CryptoPredictX is a web-based machine learning application that predicts cryptocurrency prices using historical time-series data. The system integrates a PHP frontend, a Python backend, and a MySQL database.

The predictive models are based on Long Short-Term Memory (LSTM) networks, which are designed to capture temporal dependencies in sequential financial data.

---

## Features

* Next-day BTC and ETH price prediction
* LSTM-based deep learning models
* 13 engineered time-series features
* 30-day lookback window
* Multiple prediction modes
* PHP–Python integration via API
* Model persistence using trained `.keras` and `.pkl` files

---

## Project Structure

```
CryptoPredictX/
│
├── api/
│   └── predict_api.php
│
├── includes/
│   └── navbar.php
│
├── model/
│   ├── btc_lstm.keras
│   ├── eth_lstm.keras
│   ├── eth_from_btc_lstm.keras
│   ├── btc_model.pkl
│   ├── eth_model.pkl
│   ├── btc_only_model.pkl
│   ├── eth_only_model.pkl
│   ├── btc_predicting_eth_model.pkl
│   ├── rf_model.pkl
│   └── readme.txt
│
├── output/
│   ├── prediction.json
│   └── predict.log
│
├── python/
│   ├── predict_model.py
│   ├── update_market_data.py
│   └── requirements.txt
│
├── index.php
├── predict.php
├── project_work.php
├── script.js
└── style.css
```

---

## Database

The system uses two tables:

* `bitcoin_prices`
* `ethereum_prices`

Each table stores daily historical data with the following structure:

* id (primary key)
* date
* close_price

---

## Feature Engineering

The model uses 13 features derived from raw price data:

* Price: btc_close, eth_close
* Returns: btc_return, eth_return
* Volatility: btc_vol7d, eth_vol7d
* Moving averages: btc_ma7, btc_ma14, btc_ma30, eth_ma7, eth_ma14, eth_ma30
* Cross-asset: btc_eth_ratio

These features capture trend, momentum, volatility, and inter-asset relationships.

---

## Machine Learning Model

### Input

* 30-day sequence (lookback window)
* 13 features per timestep

### Architecture

* LSTM layer (64 units)
* Dropout
* LSTM layer (32 units)
* Dropout
* Dense layer (1 output)

### Output

* Predicted next-day closing price

---

## Prediction Modes

* `btc` — Predict Bitcoin only
* `eth` — Predict Ethereum only
* `both` — Predict both assets
* `eth_from_btc` — Predict Ethereum using Bitcoin-derived features

---

## Installation

### Requirements

* PHP 7.4 or higher
* Python 3.9
* MySQL
* XAMPP or equivalent

---

### Install Python Dependencies

```bash
pip install -r python/requirements.txt
```

---

### Database Setup

```sql
CREATE DATABASE cryptopredict;
```

Import historical data into:

* bitcoin_prices
* ethereum_prices

---

### Configure Python

Edit:

```
python/predict_model.py
```

```python
DB_HOST = 'localhost'
DB_USER = 'root'
DB_PASSWORD = ''
DB_NAME = 'cryptopredict'
```

---

### Run the Application

1. Start Apache and MySQL
2. Place the project in the server root (e.g. htdocs/)
3. Open:

```
http://localhost/CryptoPredictX/
```

4. Navigate to the prediction page and run the model

---

## API

Endpoint:

```
/api/predict_api.php
```

Example:

```
?mode=both
```

---

## Evaluation Metrics

* RMSE (Root Mean Squared Error)
* R² Score

---

## Limitations

* Uses only historical price data
* Does not include external market factors
* Performance depends on market conditions

---

## Future Work
Future improvements focus on incorporating additional external signals that influence cryptocurrency markets:

* Gold and Oil Prices
These assets reflect global economic conditions. Gold is typically associated with market uncertainty, while oil prices are linked to global economic activity.
* US Dollar Index (DXY)
Since cryptocurrencies are priced in USD, changes in dollar strength can directly affect crypto valuations. Including DXY could improve model sensitivity to macroeconomic shifts.
* News and Market Sentiment
Financial news and public sentiment can significantly influence price movements. Incorporating sentiment analysis could allow the model to capture sudden market reactions.

---

## License

This project is developed for academic purposes.
