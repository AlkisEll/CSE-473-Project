CryptoPredict – Saved Model Directory
======================================

This folder stores trained model artefacts saved by python/predict_model.py.

Files created here automatically:
  rf_model.pkl    – trained Random Forest model (joblib format)
  scaler.pkl      – feature scaler (if normalisation is added later)

These files are generated at runtime – do not edit them manually.
To retrain the model, simply re-run:

  python python/predict_model.py --json
