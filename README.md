# CryptoPredictX

### Next-Day Cryptocurrency Price Prediction System

CryptoPredictX is a full-stack data science web application that predicts the next-day closing price of Bitcoin (BTC) and Ethereum (ETH) using a combination of machine learning models and external market data.

---

## Overview

The system implements a complete data science pipeline, including:

* Data collection from external APIs
* Data storage in MySQL
* Data preprocessing and feature engineering
* Machine learning modeling
* API integration between PHP and Python
* Visualization through a web interface

---

## Key Features

* Prediction of next-day BTC and ETH closing prices
* Ensemble model combining LSTM and XGBoost
* Integration of gold price data as a macroeconomic feature
* Integration of ForexFactory economic calendar (USD events)
* Display of model evaluation metrics (RMSE, R², confidence)
* Interactive web interface with filters and timezone support
* Automated data update scripts

---

## System Architecture

```text
User (Browser)
      ↓
PHP Frontend (index.php / predict.php)
      ↓
API Layer (api/predict_api.php)
      ↓
Python Model (predict_model.py)
      ↓
MySQL Database (cryptopredict)
      ↓
JSON Response → UI Visualization
```

---

## Project Structure

```text
CryptoPredictX/
│
├── api/
│   └── predict_api.php
│
├── includes/
│   └── navbar.php
│
├── python/
│   ├── predict_model.py
│   ├── update_market_data.py
│   ├── update_forexfactory_data.py
│   └── requirements.txt
│
├── logs/
├── model/
│
├── calendar_news.php
├── predict.php
├── index.php
├── project_work.php
│
├── style.css
├── script.js
│
├── run_update.bat
├── run_forexfactory_update.bat
│
├── cryptopredict.sql
├── database_erd.puml
│
└── README.md
```

---

## Database Design

The system uses the following tables:

* `bitcoin_prices`
* `ethereum_prices`
* `gold_prices`
* `forexfactory_events`

Tables are logically connected through date fields rather than foreign keys.

---

## Setup Instructions

### 1. Clone the repository

```bash
git clone https://github.com/your-username/CryptoPredictX.git
cd CryptoPredictX
```

---

### 2. Create the database

In phpMyAdmin:

```sql
CREATE DATABASE cryptopredict;
```

Import the file:

```
cryptopredict.sql
```

---

### 3. Install Python dependencies

```bash
pip install -r python/requirements.txt
```

---

### 4. Update data

Run the update scripts:

```bash
run_update.bat
run_forexfactory_update.bat
```

---

### 5. Run the application

Open in browser:

```
http://localhost/CryptoPredictX/predict.php
```

---

## Machine Learning Model

The system uses an ensemble approach:

### LSTM

* Captures time-series dependencies
* Uses a rolling window of historical data

### XGBoost

* Captures nonlinear relationships between features
* Works on engineered features

### Ensemble

* Combines both models
* Improves prediction stability and accuracy

---

## Features Used

* BTC and ETH prices
* Gold prices
* Moving averages (7, 14, 30 days)
* Volatility (rolling window)
* Daily returns
* USD economic events

---

## Economic Calendar

* Data is sourced from ForexFactory XML
* Stored in `forexfactory_events`
* Supports filtering, search, and timezone conversion

---

## Challenges

* Limited availability of free historical data for DXY and oil
* API restrictions and data access limitations
* Ensuring consistent time-series data (removing incomplete candles)
* Integration between PHP and Python
* Avoiding noisy or unreliable features

---

## Results

The system evolved from a basic LSTM model to a more advanced ensemble model incorporating:

* Multiple assets (BTC, ETH, gold)
* External macroeconomic signals
* Structured event-based features

This resulted in more stable and context-aware predictions.

---

## Future Improvements

* Sentiment analysis on news data
* Integration of additional macroeconomic indicators
* Real-time data streaming
* Further model tuning and optimization

---

## Technologies Used

* PHP (frontend and API layer)
* Python (machine learning and data processing)
* MySQL (database)
* TensorFlow / Keras (LSTM)
* XGBoost
* JavaScript (frontend interaction)

---

## License

This project was developed for academic purposes.
