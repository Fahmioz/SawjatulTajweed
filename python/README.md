# Standalone memorization checker

The Laravel application no longer uses a Python analyzer for Tajweed feedback.
Assignment and practice feedback comes from the Quran Lab TajweedFormer Web SDK
in the learner's browser; its current calibration is unverified and is never a
teacher grade.

`memorization_checker.py` remains as a separate, optional command-line utility
for memorization practice. It transcribes audio and compares the recognized
words with the supplied memorization text. That text check is not used to judge
Tajweed.

## Optional installation

Python 3.9+ and pip are required only to run the standalone utility:

```powershell
cd python
python -m pip install -r requirements.txt
python memorization_checker.py "recording.wav" "target text"
```

The default setup uses Hugging Face Transformers and PyTorch. The utility can
also use `whisper-timestamped` or `openai-whisper` if installed separately.
Models are downloaded by their respective runtime on first use.

This utility is not called by Laravel submission or practice flows.
