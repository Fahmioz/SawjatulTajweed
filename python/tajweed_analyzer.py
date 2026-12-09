"""
Advanced Tajweed Analyzer for Quran Recitation
Uses Tarteel AI's Whisper model for accurate Arabic Quran transcription
Analyzes 3 specific Tajweed rules using ACTUAL AUDIO ANALYSIS:
1. Madd (Elongation) - Pitch stability + duration measurement
2. Idgham Bila Ghunnah (Merging without nasalization - ر ل) - Formant analysis
3. Idgham Bi Ghunnah (Merging with nasalization - و م ن ي) - Nasal formant detection
Uses OpenAI for intelligent feedback generation
Uses Parselmouth (Praat) for professional phonetic analysis
"""

# CRITICAL: Limit OpenBLAS threads for shared hosting environments
# Must be set BEFORE importing numpy/scipy to prevent threading errors
import os
os.environ['OPENBLAS_NUM_THREADS'] = '1'
os.environ['MKL_NUM_THREADS'] = '1'
os.environ['OMP_NUM_THREADS'] = '1'
os.environ['NUMEXPR_NUM_THREADS'] = '1'

import sys
import json
import platform
import librosa
import soundfile as sf
import numpy as np
from scipy.signal import find_peaks
import warnings
import re
import html
import tempfile
from difflib import SequenceMatcher
warnings.filterwarnings('ignore')

MUQATTAAT_LETTER_NAMES = {
    'ا': 'الف',
    'ل': 'لام',
    'م': 'ميم',
    'ح': 'حا',
    'ي': 'يا',
    'ط': 'طا',
    'س': 'سين',
    'ك': 'كاف',
    'ه': 'ها',
    'ع': 'عين',
    'ر': 'را',
    'ص': 'صاد',
    'ق': 'قاف',
    'ن': 'نون',
}

MUQATTAAT_SEQUENCES = (
    'الم', 'المص', 'الر', 'المر', 'كهيعص', 'طه', 'طسم', 'طس',
    'يس', 'ص', 'حم', 'عسق', 'حمعسق', 'ق', 'ن'
)

MUQATTAAT_CANONICAL = set(MUQATTAAT_LETTER_NAMES.values())


def _muqattaat_sequence_to_phrase(sequence):
    return ' '.join(MUQATTAAT_LETTER_NAMES[ch] for ch in sequence if ch in MUQATTAAT_LETTER_NAMES)


def _build_muqattaat_phrase_patterns():
    patterns = []
    for sequence in MUQATTAAT_SEQUENCES:
        phrase = _muqattaat_sequence_to_phrase(sequence)
        if not phrase:
            continue

        compact_phrase = phrase.replace(' ', '')
        patterns.append((rf'(?<!\S){re.escape(sequence)}(?!\S)', phrase))
        patterns.append((rf'(?<!\S){re.escape(compact_phrase)}(?!\S)', phrase))

    return patterns


MUQATTAAT_PHRASE_PATTERNS = _build_muqattaat_phrase_patterns()

# Import Parselmouth for advanced phonetic analysis
try:
    import parselmouth
    from parselmouth.praat import call
    PARSELMOUTH_AVAILABLE = True
except ImportError:
    PARSELMOUTH_AVAILABLE = False
    print(json.dumps({
        "warning": "Parselmouth not installed. Install with: pip install praat-parselmouth",
        "fallback": "Using basic librosa analysis"
    }), file=sys.stderr)

# Setup FFmpeg path
def setup_ffmpeg():
    """Setup FFmpeg path based on operating system"""
    env_ffmpeg_path = os.environ.get('FFMPEG_PATH', '')
    if env_ffmpeg_path and os.path.exists(env_ffmpeg_path):
        if env_ffmpeg_path not in os.environ.get('PATH', ''):
            os.environ['PATH'] = env_ffmpeg_path + os.pathsep + os.environ.get('PATH', '')
        return
    
    system = platform.system()
    
    if system == 'Windows':
        windows_paths = [
            r"C:\ffmpeg\bin",
            r"C:\ffmpeg\ffmpeg-master-latest-win64-gpl\bin",
            r"C:\Program Files\ffmpeg\bin",
        ]
        for path in windows_paths:
            if os.path.exists(path) and path not in os.environ.get('PATH', ''):
                os.environ['PATH'] = path + os.pathsep + os.environ.get('PATH', '')
                return
    
    elif system in ['Linux', 'Darwin']:
        unix_paths = ["/usr/bin", "/usr/local/bin", "/opt/homebrew/bin"]
        for path in unix_paths:
            if os.path.exists(path) and path not in os.environ.get('PATH', ''):
                os.environ['PATH'] = path + os.pathsep + os.environ.get('PATH', '')
                return

setup_ffmpeg()

class TajweedAnalyzer:
    def __init__(self, audio_path, expected_text="", use_whisper=True, use_openai=True, reference_audio_path=None, tajweed_html=""):
        """Initialize with audio file path and expected Quranic text"""
        self.audio_path = audio_path
        self.expected_text = expected_text
        self.tajweed_html = tajweed_html or ''
        self._last_transcription = ''
        # Word/token timings (seconds, global to the recording). Populated when
        # the chosen Whisper candidate exposes token timestamps. This is what
        # lets us measure how long a madd / harakah was actually held.
        self.word_timings = []
        self._timing_words = []
        self.recitation_unit = None
        self.use_whisper = use_whisper
        self.use_openai = use_openai
        self.reference_audio_path = reference_audio_path
        
        # Convert webm to wav if needed (for Parselmouth compatibility)
        self.converted_audio_path = None
        if audio_path.lower().endswith('.webm'):
            self.converted_audio_path = self.convert_webm_to_wav(audio_path)
            audio_for_analysis = self.converted_audio_path
        else:
            audio_for_analysis = audio_path
        
        self.y, self.sr = librosa.load(audio_for_analysis, sr=16000)  # 16kHz for Whisper
        self.duration = librosa.get_duration(y=self.y, sr=self.sr)
        
        # Validate that the audio contains actual sound content
        # RMS energy threshold: below this is considered silent
        rms_energy = float(np.sqrt(np.mean(self.y ** 2)))
        self.is_silent = rms_energy < 0.005 or self.duration < 0.5
        if self.is_silent:
            print(json.dumps({
                "warning": "Audio appears to be silent or too short",
                "duration": round(self.duration, 2),
                "rms_energy": round(rms_energy, 6)
            }), file=sys.stderr)
        
        # Load reference audio if provided
        self.y_ref, self.sr_ref = None, None
        self.duration_ref = 0
        if reference_audio_path and os.path.exists(reference_audio_path):
            try:
                self.y_ref, self.sr_ref = librosa.load(reference_audio_path, sr=16000)
                self.duration_ref = librosa.get_duration(y=self.y_ref, sr=self.sr_ref)
                print(json.dumps({
                    "status": "reference_loaded",
                    "message": f"Reference audio loaded: {self.duration_ref:.2f}s"
                }), file=sys.stderr)
            except Exception as e:
                print(json.dumps({"warning": f"Failed to load reference audio: {str(e)}"}), file=sys.stderr)
        
        # Load Whisper model if requested
        self.whisper_model = None
        self.whisper_processor = None
        self.whisper_tokenizer_std = None
        if self.use_whisper:
            self.load_whisper_model()
        
        # Detect which rules apply to this verse
        self.has_madd = self.detect_madd_in_text()
        self.has_idgham_bila = self.detect_idgham_bila_in_text()
        self.has_idgham_bi = self.detect_idgham_bi_in_text()
        self.has_muqattaat = self.detect_muqattaat_in_expected_text()
    
    def load_whisper_model(self):
        """Load Tarteel AI's Whisper model for Arabic Quran ASR"""
        try:
            from transformers import WhisperProcessor, WhisperForConditionalGeneration
            import torch
            
            model_name = "tarteel-ai/whisper-base-ar-quran"
            
            # Check if model is cached, if not, show loading message
            cache_dir = os.path.expanduser("~/.cache/huggingface/transformers")
            model_cache = os.path.join(cache_dir, "models--tarteel-ai--whisper-base-ar-quran")
            
            if not os.path.exists(model_cache):
                print(json.dumps({
                    "status": "downloading_model",
                    "message": "First time setup: Downloading Tarteel Whisper model (~290MB)..."
                }), file=sys.stderr)
            
            self.whisper_processor = WhisperProcessor.from_pretrained(model_name)
            self.whisper_model = WhisperForConditionalGeneration.from_pretrained(model_name)

            # The Tarteel text tokenizer trims the Whisper timestamp tokens, so
            # token-level timing cannot be decoded from it. The model itself was
            # trained with the standard Whisper vocabulary (its config vocab is
            # 51865), so we load the standard tokenizer + generation config to
            # unlock `return_token_timestamps` without changing the text ids.
            self.whisper_tokenizer_std = None
            try:
                from transformers import WhisperTokenizer, GenerationConfig

                self.whisper_tokenizer_std = WhisperTokenizer.from_pretrained("openai/whisper-base")
                self.whisper_model.generation_config = GenerationConfig.from_pretrained("openai/whisper-base")
            except Exception as tokenizer_error:
                print(json.dumps({
                    "status": "timestamp_tokenizer_unavailable",
                    "error": str(tokenizer_error),
                    "fallback": "Timing-based madd measurement disabled"
                }), file=sys.stderr)

            # Use GPU if available
            device = "cuda" if torch.cuda.is_available() else "cpu"
            self.whisper_model = self.whisper_model.to(device)

            print(json.dumps({
                "status": "model_loaded",
                "device": device
            }), file=sys.stderr)
            
        except Exception as e:
            print(json.dumps({
                "status": "model_load_failed",
                "error": str(e),
                "fallback": "Using MFCC-based analysis only"
            }), file=sys.stderr)
            self.whisper_model = None
            self.whisper_processor = None
    
    def convert_webm_to_wav(self, webm_path):
        """Convert webm to wav for Parselmouth compatibility"""
        try:
            import subprocess

            # Create temp wav file
            wav_path = webm_path.rsplit('.', 1)[0] + '_converted.wav'

            # Convert using ffmpeg. -fflags +genpts +avoid_negative_ts handle
            # MediaRecorder webm files that lack duration metadata, which can
            # otherwise cause decoders to read only part of the recording.
            cmd = [
                'ffmpeg', '-fflags', '+genpts', '-avoid_negative_ts', 'make_zero',
                '-i', webm_path, '-ar', '16000', '-ac', '1', '-y', wav_path,
            ]
            subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=True)

            return wav_path
        except Exception as e:
            print(json.dumps({
                "warning": f"Failed to convert webm to wav: {str(e)}",
                "fallback": "Will attempt analysis with original file"
            }), file=sys.stderr)
            return webm_path
    
    def transcribe_with_whisper(self):
        """Transcribe audio using Tarteel AI's Whisper model, with OpenAI API fallback."""
        # Do not attempt transcription on silent or near-silent audio.
        if self.is_silent:
            print(json.dumps({
                "status": "transcription_skipped",
                "reason": "Audio is silent or too short - skipping Whisper to avoid hallucination"
            }), file=sys.stderr)
            return None

        # 1) Try the local Tarteel Whisper model first.
        transcription = self._transcribe_local_whisper()
        if transcription:
            return transcription

        # 2) Fallback to OpenAI Whisper API if the local model is unavailable.
        print(json.dumps({
            "status": "transcription_fallback",
            "message": "Local Whisper model unavailable or empty - falling back to OpenAI Whisper API"
        }), file=sys.stderr)
        return self._transcribe_with_openai_api()

    def _transcribe_segment(self, segment, sr, offset=0.0, want_timing=False):
        """Transcribe a single audio segment with the local Whisper model.

        Returns ``(text, words)``. ``words`` is a list of word timing dicts
        (``text``, ``start``, ``end``, ``tokens``) in absolute seconds when
        token timestamps are available, otherwise an empty list.
        """
        try:
            import torch

            input_features = self.whisper_processor(
                segment,
                sampling_rate=sr,
                return_tensors="pt",
                return_attention_mask=True,
            )
            features = input_features.input_features
            attention_mask = getattr(input_features, "attention_mask", None)

            device = next(self.whisper_model.parameters()).device
            features = features.to(device)
            if attention_mask is not None:
                attention_mask = attention_mask.to(device)

            wants_tokens = want_timing and self.whisper_tokenizer_std is not None

            with torch.no_grad():
                predicted = self._generate_tokens(
                    features,
                    attention_mask,
                    want_token_timestamps=wants_tokens,
                )

            if isinstance(predicted, dict):
                sequences = predicted["sequences"]
                token_timestamps = predicted.get("token_timestamps")
                predicted_ids = sequences
            else:
                sequences = predicted
                token_timestamps = None
                predicted_ids = predicted

            transcription = self.whisper_processor.batch_decode(
                predicted_ids,
                skip_special_tokens=True
            )[0].strip()

            # Some Whisper/transformers versions emit decoder prompt tokens as
            # literal text (e.g. <|ar|><|transcribe|>). Strip them so they never
            # pollute scoring, display or AI feedback.
            transcription = re.sub(r'<\|[^|>]*\|>', '', transcription).strip()

            # Muqatta'at-heavy verses benefit from lexical canonicalization.
            if transcription and self.has_muqattaat:
                transcription = self.normalize_muqattaat_text(transcription)

            words = []
            if wants_tokens and token_timestamps is not None:
                words = self._build_word_timings(
                    sequences[0].tolist(),
                    token_timestamps[0].tolist(),
                    offset,
                    offset + (len(segment) / float(sr)),
                )

            return (transcription if transcription else None), words

        except Exception as e:
            print(json.dumps({
                "status": "transcription_segment_failed",
                "error": str(e)
            }), file=sys.stderr)
            return None, []

    def _generate_tokens(self, features, attention_mask, want_token_timestamps=False):
        """Call the model with the best argument set available for this version."""
        base_kwargs = {}
        if attention_mask is not None:
            base_kwargs["attention_mask"] = attention_mask

        if want_token_timestamps:
            try:
                return self.whisper_model.generate(
                    features,
                    num_beams=1,
                    do_sample=False,
                    language='ar',
                    task='transcribe',
                    return_timestamps=True,
                    return_segments=True,
                    return_token_timestamps=True,
                    **base_kwargs,
                )
            except Exception as timing_error:
                print(json.dumps({
                    "status": "token_timestamps_failed",
                    "error": str(timing_error),
                    "fallback": "Plain transcription without timing"
                }), file=sys.stderr)

        try:
            return self.whisper_model.generate(
                features,
                num_beams=3,
                do_sample=False,
                **base_kwargs,
            )
        except Exception:
            # Older generation configs are incompatible with the `language`
            # argument on newer transformers; retry without it.
            return self.whisper_model.generate(
                features,
                num_beams=3,
                do_sample=False,
            )

    def _build_word_timings(self, token_ids, token_times, offset, segment_end):
        """Group decoder tokens into words using leading-space boundaries.

        Whisper emits Arabic letters and diacritics as separate tokens (often
        with single leading spaces marking a new word), each carrying a
        timestamp. Word durations and per-letter gaps let us measure how long a
        vowel/madd was actually held.
        """
        tokenizer = self.whisper_tokenizer_std
        if tokenizer is None:
            return []

        words = []
        current = None
        for token_id, token_time in zip(token_ids, token_times):
            piece = tokenizer.convert_ids_to_tokens(int(token_id))
            if piece is None:
                continue
            piece = str(piece)
            if piece.startswith('<|') or piece.strip() == '':
                continue
            try:
                text_piece = tokenizer.decode([int(token_id)], skip_special_tokens=True)
            except Exception:
                text_piece = ''
            if not text_piece:
                continue

            is_new_word = bool(text_piece[:1].isspace()) or current is None
            if is_new_word:
                if current and current['tokens']:
                    words.append(current)
                current = {
                    'tokens': [],
                    'start': float(token_time) + offset,
                }
            current['tokens'].append({
                'text': text_piece,
                'start': float(token_time) + offset,
            })

        if current and current['tokens']:
            words.append(current)

        for index, word in enumerate(words):
            word['text'] = ''.join(t['text'] for t in word['tokens']).strip()
            if not word['text']:
                word['end'] = word['start']
                continue
            if index + 1 < len(words):
                word['end'] = words[index + 1]['start']
            else:
                word['end'] = min(segment_end, word['start'] + 2.5)

        return [w for w in words if w.get('text')]

    def _transcribe_silence_segments(self):
        """Transcribe pause-separated speech and merge it in recitation order.

        Quran recitations often pause between verses.  Feeding the whole short
        recording as one generation can make Whisper stop after an inner verse;
        pause-separated segments give it a cleaner acoustic unit per verse.

        Returns ``(text, words)`` where ``words`` carries absolute timings.
        """
        try:
            intervals = librosa.effects.split(self.y, top_db=35)
        except Exception as e:
            print(json.dumps({
                "status": "silence_segmentation_failed",
                "error": str(e),
                "fallback": "Whole-audio transcription"
            }), file=sys.stderr)
            return None, []

        if len(intervals) < 2:
            return None, []

        sr = self.sr
        merged = []
        merge_gap_samples = int(0.45 * sr)
        for interval in intervals:
            start = int(interval[0])
            end = int(interval[1])
            if merged and start - merged[-1][1] <= merge_gap_samples:
                merged[-1][1] = end
            else:
                merged.append([start, end])

        pad = int(0.15 * sr)
        total = len(self.y)
        pieces = []
        words = []
        for start, end in merged:
            seg_start = max(0, start - pad)
            seg_end = min(total, end + pad)
            segment = self.y[seg_start:seg_end]
            if len(segment) == 0:
                continue
            transcription, seg_words = self._transcribe_segment(
                segment, sr, offset=(seg_start / float(sr)), want_timing=True
            )
            if transcription:
                pieces.append(transcription)
                words.extend(seg_words)

        return (' '.join(pieces) if pieces else None), words

    def _best_transcription_candidate(self, candidates):
        """Choose the candidate that best matches the expected text.

        ``candidates`` is a list of dicts with ``text`` and ``words``. The
        winning candidate's word timings are stored so acoustic measurements use
        the same transcript that is shown and scored.
        """
        unique = []
        seen = set()
        for candidate in candidates:
            if not candidate:
                continue
            text = (candidate.get('text') or '').strip()
            if not text:
                continue
            key = text
            if key in seen:
                continue
            seen.add(key)
            unique.append({
                'text': text,
                'words': candidate.get('words') or [],
            })

        if not unique:
            return None
        if len(unique) == 1:
            self._timing_words = unique[0]['words']
            return unique[0]['text']
        if not self.expected_text:
            self._timing_words = unique[0]['words']
            return unique[0]['text']

        def score(candidate):
            try:
                return self.calculate_word_accuracy(candidate['text'], self.expected_text)[1]
            except Exception:
                return 0.0

        best = max(unique, key=score)
        self._timing_words = best['words']
        return best['text']

    def _transcribe_local_whisper(self):
        """Transcribe using the locally loaded Tarteel Whisper model."""
        if not self.whisper_model or not self.whisper_processor:
            return None

        try:
            # Chunk long audio into ~28s segments to avoid the model's
            # token-length limit truncating multi-ayah recitations.
            chunk_sec = 28.0
            sr = self.sr
            step = int(chunk_sec * sr)
            overlap = int(0.5 * sr)  # small overlap so words aren't cut mid-way

            if self.duration <= chunk_sec:
                full_text, full_words = self._transcribe_segment(
                    self.y, sr, offset=0.0, want_timing=True
                )
                paused_text, paused_words = self._transcribe_silence_segments()
                # `_transcribe_silence_segments` returns None when no useful
                # internal pauses exist; retain the original whole-audio path.
                if paused_text:
                    return self._best_transcription_candidate([
                        {'text': paused_text, 'words': paused_words},
                        {'text': full_text, 'words': full_words},
                    ])
                self._timing_words = full_words
                return full_text

            chunks = []
            chunk_words = []
            start = 0
            total = len(self.y)
            while start < total:
                seg_start = max(0, start - overlap)
                seg_end = min(start + step, total)
                seg = self.y[seg_start:seg_end]
                text, words = self._transcribe_segment(
                    seg, sr, offset=(seg_start / float(sr)), want_timing=True
                )
                if text:
                    chunks.append(text)
                    chunk_words.extend(words)
                if seg_end >= total:
                    break
                start = seg_end

            self._timing_words = chunk_words
            return ' '.join(chunks) if chunks else None

        except Exception as e:
            print(json.dumps({
                "status": "transcription_failed",
                "error": str(e)
            }), file=sys.stderr)
            return None

    def _transcribe_with_openai_api(self):
        """Transcribe using OpenAI's hosted Whisper API (whisper-1)."""
        try:
            api_key = os.environ.get('OPENAI_API_KEY')
            if not api_key:
                print(json.dumps({
                    "status": "openai_transcription_skipped",
                    "reason": "OPENAI_API_KEY not set - cannot use Whisper API fallback"
                }), file=sys.stderr)
                return None

            # Gemini's OpenAI-compatible endpoint has no audio transcription API.
            # Local Whisper is the primary transcriber; skip this fallback when a
            # custom base URL is configured.
            if os.environ.get('OPENAI_BASE_URL'):
                print(json.dumps({
                    "status": "openai_transcription_skipped",
                    "reason": "Custom OpenAI-compatible base URL does not support audio transcription"
                }), file=sys.stderr)
                return None

            from openai import OpenAI

            client = OpenAI(api_key=api_key, base_url=os.environ.get('OPENAI_BASE_URL') or None)
            audio_file = self.converted_audio_path if self.converted_audio_path else self.audio_path

            with open(audio_file, 'rb') as f:
                response = client.audio.transcriptions.create(
                    model='whisper-1',
                    file=f,
                    language='ar',
                    response_format='verbose_json',
                    temperature=0,
                )

            transcription = (response.text or '').strip()

            if transcription and self.has_muqattaat:
                transcription = self.normalize_muqattaat_text(transcription)

            print(json.dumps({
                "status": "openai_transcription_success",
                "length": len(transcription)
            }), file=sys.stderr)

            return transcription if transcription else None

        except Exception as e:
            print(json.dumps({
                "status": "openai_transcription_failed",
                "error": str(e)
            }), file=sys.stderr)
            return None

    def detect_pause_segments(self, min_pause_seconds=1.8, top_db=35):
        """Detect long silence segments to mark recitation pauses."""
        pauses = []

        try:
            intervals = librosa.effects.split(self.y, top_db=top_db)
            if len(intervals) < 2:
                return pauses

            for idx in range(len(intervals) - 1):
                end_current = intervals[idx][1]
                start_next = intervals[idx + 1][0]
                pause_duration = (start_next - end_current) / float(self.sr)

                if pause_duration >= min_pause_seconds:
                    pause_midpoint = ((end_current + start_next) / 2.0) / float(self.sr)
                    pauses.append({
                        'time': round(float(pause_midpoint), 2),
                        'duration': round(float(pause_duration), 2),
                    })
        except Exception as e:
            print(json.dumps({
                "status": "pause_detection_failed",
                "error": str(e)
            }), file=sys.stderr)

        return pauses

    def add_pause_markers_to_transcription(self, transcription, pause_segments):
        """Insert ۝ between words at detected long pause positions."""
        if not transcription:
            return transcription

        words = transcription.split()
        if len(words) < 2 or not pause_segments or self.duration <= 0:
            return transcription

        boundaries = len(words) - 1
        marker_positions = set()

        for pause in pause_segments:
            pause_time = float(pause.get('time', 0) or 0)
            ratio = max(0.0, min(1.0, pause_time / float(self.duration)))
            position = int(round(ratio * boundaries))
            position = max(1, min(boundaries, position))
            marker_positions.add(position)

        if not marker_positions:
            return transcription

        rebuilt = []
        for idx, word in enumerate(words):
            if idx in marker_positions:
                rebuilt.append('۝')
            rebuilt.append(word)

        return ' '.join(rebuilt)

    def detect_muqattaat_in_expected_text(self):
        """Detect genuine opening letters (Muqatta'at) at the start of a surah.

        A normal word such as أَلَمْ in Ash-Sharh becomes "الم" once hamza is
        flattened and vowels are removed. That must NOT be confused with the
        opening letters الٓمٓ of Al-Baqarah. Genuine opening letters start with
        a bare alif (not أ/إ/آ) and carry their own dagger-alef marks.
        """
        if not self.expected_text:
            return False

        probe = html.unescape(str(self.expected_text))
        probe = re.sub(r'[\u0000-\u007F]+', ' ', probe)
        probe = re.sub(r'<\|[^|]+\|>', ' ', probe)
        probe = re.sub(r'<[^>]+>', ' ', probe)
        probe = probe.replace('۝', ' ')
        probe = re.sub(r'[\u064B-\u065F\u0670\u06D6-\u06ED]', '', probe)
        probe = probe.replace('ـ', '')
        probe = re.sub(r'[^\u0600-\u06FF\s]', ' ', probe)
        probe = re.sub(r'\s+', ' ', probe).strip()

        tokens = probe.split()
        if not tokens:
            return False

        # A Bismillah prefix may precede the opening letters.
        bismillah = ('بسم', 'الله', 'الرحمن', 'الرحيم')
        start = 0
        while start < len(tokens) and tokens[start] in bismillah:
            start += 1

        for token in tokens[start:start + 2]:
            # Skip ordinary words beginning with a hamza (ألم, إلم, آلم, ...).
            if token[:1] in ('أ', 'إ', 'آ', 'ٱ'):
                continue
            core = token.replace('أ', 'ا').replace('إ', 'ا').replace('آ', 'ا').replace('ٱ', 'ا')
            if core in MUQATTAAT_SEQUENCES:
                return True

        return False

    def expand_compact_muqattaat_token(self, token):
        """Expand compact Muqatta'at forms such as الم or كهيعص into letter names."""
        if not token:
            return None

        compact = re.sub(r'(.)\1{1,}', r'\1', token)
        if compact in MUQATTAAT_SEQUENCES:
            return [MUQATTAAT_LETTER_NAMES[ch] for ch in compact if ch in MUQATTAAT_LETTER_NAMES]

        return None

    def canonicalize_muqattaat_word(self, word):
        """Map stretched/variant Muqatta'at letter names to canonical names."""
        if not word:
            return word

        if word in MUQATTAAT_CANONICAL:
            return word

        condensed = re.sub(r'(.)\1{1,}', r'\1', word)
        if condensed in MUQATTAAT_CANONICAL:
            return condensed

        # Guard against over-normalizing regular words.
        if len(condensed) < 2 or len(condensed) > 5:
            return condensed

        best_match = None
        best_ratio = 0.0
        for candidate in MUQATTAAT_CANONICAL:
            ratio = SequenceMatcher(None, condensed, candidate).ratio()
            if ratio > best_ratio:
                best_ratio = ratio
                best_match = candidate

        if best_match and best_ratio >= 0.80:
            return best_match

        return condensed

    def normalize_muqattaat_text(self, text):
        """Normalize Muqatta'at phrases for fair comparison in ASR scoring."""
        if not text:
            return ''

        text = html.unescape(str(text))
        text = re.sub(r'[\u064B-\u065F\u0670\u06D6-\u06ED]', '', text)
        text = text.replace('ـ', '')
        # Remember hamza-initial words before flattening them to alif, so a
        # normal word like أَلَمْ is never expanded into "الف لام ميم".
        raw_tokens = text.split()
        had_hamza = [t[:1] in ('أ', 'إ', 'آ', 'ٱ') for t in raw_tokens]
        text = text.replace('أ', 'ا').replace('إ', 'ا').replace('آ', 'ا').replace('ٱ', 'ا')
        text = re.sub(r'[^\u0600-\u06FF\s]', ' ', text)
        text = re.sub(r'\s+', ' ', text).strip()

        if not text:
            return ''

        normalized_words = []
        tokens = text.split()
        idx = 0

        while idx < len(tokens):
            token = tokens[idx]

            if idx < len(had_hamza) and had_hamza[idx]:
                normalized_words.append(token)
                idx += 1
                continue

            expanded = self.expand_compact_muqattaat_token(token)
            if expanded:
                normalized_words.extend(expanded)
                idx += 1
                continue

            if len(token) == 1 and token in MUQATTAAT_LETTER_NAMES:
                run = []
                j = idx
                while j < len(tokens) and len(tokens[j]) == 1 and tokens[j] in MUQATTAAT_LETTER_NAMES and len(run) < 6:
                    run.append(tokens[j])
                    j += 1

                best_len = 0
                for candidate_len in range(len(run), 1, -1):
                    sequence = ''.join(run[:candidate_len])
                    if sequence in MUQATTAAT_SEQUENCES:
                        best_len = candidate_len
                        break

                if best_len > 0:
                    normalized_words.extend(MUQATTAAT_LETTER_NAMES[ch] for ch in run[:best_len])
                    idx += best_len
                    continue

            normalized_words.append(self.canonicalize_muqattaat_word(token))
            idx += 1

        normalized_text = ' '.join(normalized_words)
        # Only collapse compact sequences when no ordinary hamza-initial word is
        # present; otherwise أَلَمْ would be turned into "الف لام ميم" again.
        if not any(had_hamza):
            for pattern, replacement in MUQATTAAT_PHRASE_PATTERNS:
                normalized_text = re.sub(pattern, replacement, normalized_text)

        return re.sub(r'\s+', ' ', normalized_text).strip()

    def normalize_arabic_for_accuracy(self, text):
        """Normalize Arabic text for fair similarity scoring."""
        if not text:
            return ''

        text = html.unescape(str(text))
        text = re.sub(r'<\|[^|]+\|>', ' ', text)
        text = re.sub(r'<[^>]+>', ' ', text)
        text = text.replace('۝', ' ')

        # Quranic Uthmani letters whose rendered shape differs from the spoken/
        # ASR orthography. Convert these BEFORE removing diacritic marks.
        text = text.replace('ع\u064e\u0640\u0670', 'ع\u064eا')  # العَـٰلَم
        text = text.replace('\u0649\u0670', 'ا').replace('\u064a\u0670', 'ا')  # ىٰ / يٰ
        text = text.replace('\u0649\u0653', 'آ').replace('\u064a\u0653', 'آ')
        text = text.replace('\u0649\u0654', 'ا').replace('\u064a\u0654', 'ا')

        # Remove harakat and Quran annotation marks.
        text = re.sub(r'[\u064B-\u065F\u0670\u06D6-\u06ED]', '', text)
        text = text.replace('ـ', '')

        # Normalize common alif forms.
        text = text.replace('أ', 'ا').replace('إ', 'ا').replace('آ', 'ا').replace('ٱ', 'ا')
        text = text.replace('ى', 'ا').replace('ی', 'ي')
        text = text.replace('ة', 'ه')

        # Normalize small Quranic glyph forms.
        text = text.replace('\u06E5', 'و').replace('\u06E6', 'ي')

        # Keep Arabic letters, digits, and whitespace only.
        text = re.sub(r'[^\u0600-\u06FF0-9\s]', ' ', text)
        text = re.sub(r'\s+', ' ', text)

        if self.has_muqattaat:
            text = self.normalize_muqattaat_text(text)

        return text.strip()

    def calculate_word_accuracy(self, transcription, expected):
        """Precise, order-aware accuracy derived from the Whisper transcription.

        The expected and recognized texts are compared as word sequences and as
        character sequences. Missing words, extra words, repeats and wrong order
        all reduce the score. Returns (word_accuracy, pronunciation_accuracy):
          - word_accuracy: order-aware token similarity (0-100)
          - pronunciation_accuracy: blended token + character similarity (0-100)
        """
        norm_t = self.normalize_arabic_for_accuracy(transcription)
        norm_e = self.normalize_arabic_for_accuracy(expected)

        if not norm_e or not norm_t:
            return 0.0, 0.0

        t_words = norm_t.split()
        e_words = norm_e.split()
        if not t_words or not e_words:
            return 0.0, 0.0

        # Order-aware alignment that gives partial credit to near-miss words.
        # Whisper reliably confuses a few similar Arabic letters (DAL/JEEM,
        # DAL/KAF, seen/saad). Treating those as total misses makes a correct
        # recitation look wrong, so a close word earns most of a match while a
        # genuinely different word earns nothing.
        def word_credit(expected_word, heard_word):
            if expected_word == heard_word:
                return 1.0

            ratio = SequenceMatcher(None, expected_word, heard_word, autojunk=False).ratio()
            if ratio < 0.55:
                return 0.0
            if ratio >= 0.80:
                return 0.90
            return 0.55 + (ratio - 0.55) * 0.60

        n_words = len(e_words)
        m_words = len(t_words)
        dp = [[0.0] * (m_words + 1) for _ in range(n_words + 1)]

        for i in range(1, n_words + 1):
            expected_word = e_words[i - 1]
            for j in range(1, m_words + 1):
                credit = word_credit(expected_word, t_words[j - 1])
                best = max(dp[i - 1][j], dp[i][j - 1])
                if credit > 0:
                    best = max(best, dp[i - 1][j - 1] + credit)
                dp[i][j] = best

        aligned_credit = dp[n_words][m_words]

        heard_counts = {}
        for heard_word in t_words:
            heard_counts[heard_word] = heard_counts.get(heard_word, 0) + 1
        exact_words = 0
        for expected_word in e_words:
            if heard_counts.get(expected_word, 0) > 0:
                heard_counts[expected_word] -= 1
                exact_words += 1
        exact_recall = exact_words / n_words

        # F1-style normalization keeps extra/repeated words from inflating the
        # score while still rewarding correct words in the right order.
        word_ratio = (2.0 * aligned_credit) / (n_words + m_words)
        word_ratio = max(0.0, min(1.0, word_ratio))

        # Compact comparison tolerates Whisper splitting/merging a word while
        # still being order-aware, so it cannot inflate a wrong recitation.
        compact_e = norm_e.replace(' ', '')
        compact_t = norm_t.replace(' ', '')
        char_ratio = max(
            SequenceMatcher(None, norm_e, norm_t, autojunk=False).ratio(),
            SequenceMatcher(None, compact_e, compact_t, autojunk=False).ratio(),
        )

        word_accuracy = word_ratio * 100.0
        pronunciation_accuracy = (
            0.60 * word_ratio + 0.25 * char_ratio + 0.15 * exact_recall
        ) * 100.0
        return word_accuracy, pronunciation_accuracy
    
    def detect_madd_in_text(self):
        """Check if expected text contains Madd rules."""
        if not self.expected_text and not self.tajweed_html:
            return False
        # When QuranCDN provides Tajweed markup, it is authoritative: use the
        # explicit madda_* tags and do not guess from raw letters.
        if self.tajweed_html:
            return 'madda_' in self.tajweed_html
        # Fallback (no markup): a short vowel followed by a long-vowel letter,
        # or a dagger alif (ـٰ). Merely containing ا/و/ي is not a Madd; almost
        # every Arabic word contains one, which produced false positives.
        patterns = [
            r'[\u064E\u064F\u0650][اويآى](?![\u064B-\u065F])',
            r'[\u0640]?\u0670',
        ]
        return any(re.search(pattern, self.expected_text) for pattern in patterns)
    
    def detect_idgham_bila_in_text(self):
        """Check if text has Idgham Bila Ghunnah (Noon Sakin/Tanween followed by ر or ل)."""
        if not self.expected_text and not self.tajweed_html:
            return False
        # Trust QuranCDN's Tajweed markup when it is available.
        if self.tajweed_html:
            return 'idgham_wo_ghunnah' in self.tajweed_html or 'idgham_no_ghunnah' in self.tajweed_html
        # Fallback regex: allow intervening ا/ى after tanween (e.g. غَفُورًا رَّحِيمًا).
        patterns = [
            r'نْ\s*[رل]',
            r'نۢ\s*[رل]',
            r'ن(?:[\u064B-\u065F\u0670\u06D6-\u06ED]*)\s*[رل]',
            r'[\u064B\u064C\u064D](?:[\u064B-\u065F\u0670\u06D6-\u06ED\u0627\u0649\s]*)[رل]',
        ]
        return any(re.search(pattern, self.expected_text) for pattern in patterns)
    
    def detect_idgham_bi_in_text(self):
        """Check if text has Idgham Bi Ghunnah (Noon Sakin/Tanween followed by و م ن ي)."""
        if not self.expected_text and not self.tajweed_html:
            return False
        # Trust QuranCDN's Tajweed markup when it is available.
        if self.tajweed_html:
            return 'idgham_ghunnah' in self.tajweed_html or 'idgham_bi_ghunnah' in self.tajweed_html
        # Fallback regex: allow intervening ا/ى after tanween (e.g. هُدًى مِّن).
        patterns = [
            r'نْ\s*[ومني]',
            r'نۢ\s*[ومني]',
            r'ن(?:[\u064B-\u065F\u0670\u06D6-\u06ED]*)\s*[ومني]',
            r'[\u064B\u064C\u064D](?:[\u064B-\u065F\u0670\u06D6-\u06ED\u0627\u0649\s]*)[ومني]',
        ]
        return any(re.search(pattern, self.expected_text) for pattern in patterns)
    
    # ── Rule scoring helpers ──────────────────────────────────────────────────
    def _norm_token(self, s):
        """Light letter-only normalization for matching (diacritics stripped)."""
        s = (s or '')
        # العَـٰلَم: the superscript alif after عَ represents a long alif.
        s = s.replace('ع\u064e\u0640\u0670', 'ع\u064eا')
        s = re.sub(r'[\u064B-\u065F\u0670\u06D6-\u06ED]', '', s)
        s = s.replace('ـ', '')
        s = s.replace('أ', 'ا').replace('إ', 'ا').replace('آ', 'ا').replace('ٱ', 'ا')
        s = s.replace('ى', 'ي').replace('ة', 'ه')
        s = s.replace('\u06E5', 'و').replace('\u06E6', 'ي')
        s = re.sub(r'[^\u0600-\u06FF]', '', s)
        return s

    def _compact_norm(self, s):
        """Normalize and remove all spaces for substring matching."""
        return re.sub(r'\s+', '', self._norm_token(s))

    # Letters that can carry a madd (elongation) in the Uthmani script.
    _MADD_LETTERS = ('ا', 'و', 'ي', 'ى', 'آ', 'أ', 'إ')
    _SHORT_VOWELS = ('\u064E', '\u064F', '\u0650')  # fatha, damma, kasra

    def _timing_unit(self):
        """Estimate the reciter's short-vowel unit (seconds) from token gaps.

        This is the recitation's own "one harakah" length, used to convert a
        measured vowel/madd duration into approximate counts.
        """
        try:
            if self.recitation_unit is not None:
                return self.recitation_unit

            gaps = []
            for word in self._timing_words or []:
                tokens = word.get('tokens') or []
                for previous, current in zip(tokens, tokens[1:]):
                    gap = float(current.get('start', 0.0)) - float(previous.get('start', 0.0))
                    if 0.02 < gap <= 0.6:
                        gaps.append(gap)

            if len(gaps) < 4:
                return None

            gaps.sort()
            self.recitation_unit = gaps[len(gaps) // 2]
            return self.recitation_unit
        except Exception:
            return None

    def _madd_events_for_word(self, word):
        """Find vowel-elongation events inside a timed word.

        Each event is a madd letter whose onset is delayed relative to the short
        vowel that precedes it; the delay is the measured elongation duration.
        """
        events = []
        tokens = word.get('tokens') or []
        for index in range(1, len(tokens)):
            current = (tokens[index].get('text') or '').strip()
            previous = (tokens[index - 1].get('text') or '').strip()
            if not current or not previous:
                continue
            if current[0] not in self._MADD_LETTERS:
                continue
            # Only treat it as madd when it follows a short vowel (or a token
            # that carries one); word-initial alif/hamza is not a madd.
            if not any(v in previous for v in self._SHORT_VOWELS):
                continue
            duration = float(tokens[index].get('start', 0.0)) - float(tokens[index - 1].get('start', 0.0))
            if duration <= 0:
                continue
            events.append({
                'letter': current[0],
                'duration': round(duration, 3),
                'start': round(float(tokens[index - 1].get('start', 0.0)), 3),
                'end': round(float(tokens[index].get('start', 0.0)), 3),
            })
        return events

    def _match_heard_word(self, phrase, used=None):
        """Find the timed heard word that best matches an expected phrase."""
        target = self._compact_norm(phrase)
        if not target:
            return None

        import difflib

        best_word = None
        best_score = 0.0
        best_index = None
        for index, word in enumerate(self._timing_words or []):
            if used is not None and index in used:
                continue
            candidate = self._compact_norm(word.get('text') or '')
            if not candidate:
                continue
            if candidate == target:
                score = 1.0
            elif target in candidate or candidate in target:
                score = min(len(target), len(candidate)) / float(max(len(target), len(candidate)))
            else:
                score = difflib.SequenceMatcher(None, target, candidate).ratio()
            if score > best_score:
                best_score = score
                best_word = word
                best_index = index

        if best_word is not None and best_score >= 0.72:
            if used is not None and best_index is not None:
                used.add(best_index)
            return best_word
        return None

    def _detect_harakah_over_elongation(self):
        """Flag short vowels that were held far longer than the reciter's unit.

        This catches an intentionally over-long harakah even when it is not on a
        madd letter.
        """
        unit = self._timing_unit()
        if not unit:
            return []

        threshold = max(0.55, unit * 4.0)
        findings = []
        for word in self._timing_words or []:
            tokens = word.get('tokens') or []
            for index in range(1, len(tokens)):
                previous = (tokens[index - 1].get('text') or '').strip()
                current = (tokens[index].get('text') or '').strip()
                if not previous or not current:
                    continue
                # Madd letters are measured separately.
                if current[0] in self._MADD_LETTERS:
                    continue
                duration = float(tokens[index].get('start', 0.0)) - float(tokens[index - 1].get('start', 0.0))
                if duration > threshold:
                    findings.append({
                        'word': word.get('text', ''),
                        'between': previous + ' → ' + current,
                        'duration': round(duration, 3),
                        'counts': round(duration / unit, 1) if unit else None,
                    })
        return findings

    def _timing_madd_report(self, phrases):
        """Build an acoustic report of how long each expected madd was held."""
        unit = self._timing_unit()
        report = {
            'available': bool(self._timing_words) and unit is not None,
            'unit': round(unit, 3) if unit else None,
            'events': [],
            'over_elongations': [],
        }
        if not self._timing_words:
            return report

        used = set()
        for phrase in phrases:
            word = self._match_heard_word(phrase, used)
            if not word:
                continue
            events = self._madd_events_for_word(word)
            if not events:
                continue
            event = max(events, key=lambda item: item['duration'])
            counts = (event['duration'] / unit) if unit else None
            report['events'].append({
                'phrase': phrase,
                'word': word.get('text', ''),
                'letter': event['letter'],
                'duration': event['duration'],
                'counts': round(counts, 1) if counts is not None else None,
                'start': event['start'],
                'end': event['end'],
            })

        report['over_elongations'] = self._detect_harakah_over_elongation()
        return report

    def _occurrence_phrase(self, span_text):
        """Expand an occurrence span into its full expected word/phrase."""
        plain = self.expected_text or ''
        if not span_text:
            return ''
        idx = plain.find(span_text)
        if idx < 0:
            return span_text
        start = idx
        while start > 0 and '\u0600' <= plain[start - 1] <= '\u06FF':
            start -= 1
        end = idx + len(span_text)
        while end < len(plain) and '\u0600' <= plain[end] <= '\u06FF':
            end += 1
        return plain[start:end].strip()

    def _rule_occurrence_phrases(self, class_prefixes, fallback_regex):
        """Extract occurrence phrases for a rule from tajweed markup (regex fallback)."""
        spans = []
        if self.tajweed_html:
            for m in re.finditer(r'<tajweed class="?([a-zA-Z_]+)"?>(.*?)</tajweed>', self.tajweed_html, re.S):
                cls = m.group(1)
                if any(cls.startswith(p) for p in class_prefixes):
                    spans.append(m.group(2))
        if not spans and self.expected_text:
            matches = re.findall(fallback_regex, self.expected_text)
            spans = [m if isinstance(m, str) else m[0] for m in matches]
        phrases = []
        for s in spans:
            if not s:
                continue
            phrase = self._occurrence_phrase(s) or s
            phrases.append(phrase)
        seen = set()
        uniq = []
        for p in phrases:
            k = self._compact_norm(p)
            if k and k not in seen:
                seen.add(k)
                uniq.append(p)
        return uniq

    def _verify_occurrences(self, phrases):
        """Verify each expected phrase against the transcribed recitation."""
        trans_compact = self._compact_norm(self._last_transcription)
        total = len(phrases)
        correct = 0
        details = []
        issues = []
        for phrase in phrases:
            pc = self._compact_norm(phrase)
            if pc and pc in trans_compact:
                correct += 1
                details.append({'word': phrase, 'status': 'correct', 'note': 'Correctly produced'})
            else:
                issues.append({
                    'word': phrase,
                    'issue': 'Not clearly produced in the recitation',
                    'recommendation': 'Review this occurrence against the reference recitation and repeat it clearly.',
                })
        return total, correct, details, issues

    def _deterministic_rule_feedback(self, label, total, correct, percentage):
        """Minimal, percentage-consistent feedback used when OpenAI is unavailable."""
        pct = round(float(percentage or 0))
        if pct == 100:
            tone = 'Perfect - every occurrence was applied correctly.'
        elif pct >= 90:
            tone = 'Excellent - nearly all occurrences correct.'
        elif pct >= 80:
            tone = 'Very good - a few occurrences need attention.'
        elif pct >= 70:
            tone = 'Good - several occurrences need improvement.'
        elif pct >= 60:
            tone = 'Fair - more than a quarter of occurrences were missed.'
        elif pct >= 50:
            tone = 'Needs work - about half the occurrences were missed.'
        else:
            tone = 'Needs significant improvement - most occurrences were missed.'
        return f'{correct}/{total} occurrences correct ({pct}%). {tone}'

    def _generate_rule_feedbacks(self, stats):
        """Short per-rule feedback via OpenAI (filtered per rule), with deterministic fallback."""
        fallback = {}
        applicable = {}
        for key, st in stats.items():
            fallback[key] = self._deterministic_rule_feedback(
                st['label'], st['total'], st['correct'], st['percentage']
            )
            if st['total'] > 0:
                applicable[key] = st

        if not applicable or not self.use_openai:
            return fallback

        api_key = os.environ.get('OPENAI_API_KEY')
        if not api_key:
            return fallback

        try:
            from openai import OpenAI

            client = OpenAI(api_key=api_key, base_url=os.environ.get('OPENAI_BASE_URL') or None)
            lines = []
            for key, st in applicable.items():
                missed = '; '.join(i.get('word', '') for i in st['issues'][:5]) or 'none'
                lines.append(
                    f"- {st['label']}: {st['correct']}/{st['total']} correct ({st['percentage']}%). Missed: {missed}"
                )
            prompt = (
                'For EACH item below, write ONE short sentence of Tajweed feedback.\n'
                'Only talk about that specific rule. Keep each sentence under 20 words.\n'
                'Be specific and helpful.\n\n'
                + '\n'.join(lines) +
                '\n\nReturn ONLY a JSON object mapping the exact item label to its one-sentence feedback, '
                'e.g. {"Madd (Elongation)":"...","Idgham Bila Ghunnah":"...","Idgham Bi Ghunnah":"..."}'
            )
            resp = client.chat.completions.create(
                model=os.environ.get('OPENAI_MODEL', 'gpt-4o'),
                messages=[
                    {'role': 'system', 'content': 'You are an expert Quran Tajweed teacher. Reply with minimal, one-sentence feedback per rule only. Valid JSON only.'},
                    {'role': 'user', 'content': prompt},
                ],
                max_tokens=220,
                temperature=0.3,
            )
            text = (resp.choices[0].message.content or '').strip()
            if text.startswith('```'):
                text = text.split('```')[1]
                if text.startswith('json'):
                    text = text[4:]
            data = json.loads(text)
            for key, st in applicable.items():
                fb = data.get(st['label'])
                if isinstance(fb, str) and fb.strip():
                    fallback[key] = fb.strip()[:220]
        except Exception as e:
            print(json.dumps({'status': 'rule_feedback_failed', 'error': str(e)}), file=sys.stderr)

        return fallback

    def _greedy_match_end(self, tokens, exp_words, start):
        """Return the end only when every expected word in a verse was matched."""
        if not exp_words:
            return start
        idx = start
        last = start
        for w in exp_words:
            if not w:
                continue
            found = False
            for j in range(idx, min(len(tokens), idx + 10)):
                if tokens[j] == w:
                    idx = j + 1
                    last = idx
                    found = True
                    break
            if not found:
                return None
        return last if last > start else None

    def _align_ayah_boundaries(self, transcription):
        """Insert ۝ between ayahs by aligning the transcription to the expected text."""
        if not transcription or not self.expected_text or '۝' not in self.expected_text:
            return transcription
        t_tokens = transcription.split()
        if len(t_tokens) < 2:
            return transcription
        n_tokens = [self._norm_token(t) for t in t_tokens]
        ayahs = [p.strip() for p in self.expected_text.split('۝') if p.strip()]
        boundaries = []
        pos = 0
        for phrase in ayahs[:-1]:
            exp_words = [self._norm_token(w) for w in phrase.split()]
            end = self._greedy_match_end(n_tokens, exp_words, pos)
            if end is not None:
                pos = end
                boundaries.append(pos)
        if not boundaries:
            return transcription
        inserted = set(boundaries)
        rebuilt = []
        for i, tok in enumerate(t_tokens):
            rebuilt.append(tok)
            if (i + 1) in inserted:
                rebuilt.append('۝')
        return ' '.join(rebuilt)

    def analyze_madd(self):
        """Analyze Madd (Elongation) by counting expected occurrences and verifying them in the recitation."""
        results = {
            'total_elongations': 0,
            'correct_elongations': 0,
            'incorrect': 0,
            'not_verified': 0,
            'issues': [],
            'percentage': 0,
            'details': [],
            'rule_applicable': self.has_madd,
            'detector_status': 'not_verified',
            'evidence': 'Server Whisper/acoustic analysis is not the calibrated Quran Lab engine.'
        }

        if not self.has_madd:
            results['details'].append({'status': 'not_applicable', 'note': 'Madd is not present in this passage.'})
            return results
        results['details'].append({
            'status': 'not_verified',
            'note': 'Madd occurrences require a calibrated on-device Quran Lab engine check.'
        })
        results['not_verified'] = 1
        results['total_elongations'] = 1
        return results

    def analyze_idgham_bila_ghunnah(self):
        """
        Analyze Idgham Bila Ghunnah by counting expected occurrences
        (Noon Sakin/Tanween -> \u0631 \u0644) and verifying them in the recitation.
        """
        results = {
            'total_occurrences': 0,
            'correct_pronunciation': 0,
            'incorrect': 0,
            'not_verified': 0,
            'issues': [],
            'percentage': 0,
            'details': [],
            'rule_applicable': self.has_idgham_bila,
            'detector_status': 'not_verified',
            'evidence': 'Server Whisper/transcript matching is not the calibrated Quran Lab engine.'
        }

        if not self.has_idgham_bila:
            results['details'].append({'status': 'not_applicable', 'note': 'Idgham Bila Ghunnah is not present in this passage.'})
            return results
        results['total_occurrences'] = 1
        results['not_verified'] = 1
        results['details'].append({
            'status': 'not_verified',
            'note': 'Idgham Bila Ghunnah requires a calibrated on-device Quran Lab engine check.'
        })
        return results

    def analyze_idgham_bi_ghunnah(self):
        """
        Analyze Idgham Bi Ghunnah by counting expected occurrences
        (Noon Sakin/Tanween -> \u0648 \u0645 \u0646 \u064a) and verifying them in the recitation.
        """
        results = {
            'total_occurrences': 0,
            'correct_pronunciation': 0,
            'incorrect': 0,
            'not_verified': 0,
            'issues': [],
            'percentage': 0,
            'details': [],
            'rule_applicable': self.has_idgham_bi,
            'detector_status': 'not_verified',
            'evidence': 'Server Whisper/transcript matching is not the calibrated Quran Lab engine.'
        }

        if not self.has_idgham_bi:
            results['details'].append({'status': 'not_applicable', 'note': 'Idgham Bi Ghunnah is not present in this passage.'})
            return results
        results['total_occurrences'] = 1
        results['not_verified'] = 1
        results['details'].append({
            'status': 'not_verified',
            'note': 'Idgham Bi Ghunnah requires a calibrated on-device Quran Lab engine check.'
        })
        return results

    def get_rule_feedback_contexts(self, analysis_results):
        """Build normalized rule contexts for display and feedback filtering."""
        definitions = [
            ('madd_analysis', 'Madd (Elongation)', ['madd', 'elongation', 'مد']),
            ('idgham_bila_ghunnah_analysis', 'Idgham Bila Ghunnah', ['idgham bila', 'idgham billa', 'without nasalization', 'بلا']),
            ('idgham_bi_ghunnah_analysis', 'Idgham Bi Ghunnah', ['idgham bi', 'with nasalization', 'ghunnah', 'غنة']),
        ]

        contexts = []
        for key, label, keywords in definitions:
            rule = analysis_results.get(key, {}) or {}
            contexts.append({
                'key': key,
                'label': label,
                'applicable': bool(rule.get('rule_applicable', True)),
                'percentage': float(rule.get('percentage', 0) or 0),
                'issues_count': len(rule.get('issues', []) or []),
                'keywords': keywords,
            })

        return contexts

    def filter_feedback_by_reference_availability(self, feedback_obj):
        """Remove unsupported pitch/tempo/reference claims when no reference was measured."""
        if not isinstance(feedback_obj, dict):
            return feedback_obj

        reference_keywords = [
            'pitch', 'tempo', 'rhythm', 'rhythmic', 'pacing', 'melody', 'melodic',
            'reference audio', 'reference recitation', 'reference matching', 'reference similarity',
            'tone matching', 'musical tone', 'professional reciter', 'master reciter',
            'murattal', 'murottal', 'qari', 'qari recitation', 'sheikh alafasy',
        ]

        def mentions_unavailable_reference(text):
            lower = str(text or '').lower()
            return any(keyword in lower for keyword in reference_keywords)

        def clean_text(text):
            value = str(text or '').strip()
            if not value:
                return ''
            sentences = re.split(r'(?<=[.!?])\s+', value)
            return ' '.join(s for s in sentences if not mentions_unavailable_reference(s)).strip()

        summary = clean_text(feedback_obj.get('summary', ''))
        feedback_obj['summary'] = summary or 'Checked recitation accuracy and applicable Tajweed rules are shown; no reference recitation was provided.'

        strengths = feedback_obj.get('strengths', [])
        if isinstance(strengths, list):
            feedback_obj['strengths'] = [s for s in strengths if not mentions_unavailable_reference(s)]

        improvements = feedback_obj.get('improvements', [])
        if isinstance(improvements, list):
            filtered = []
            for item in improvements:
                if isinstance(item, dict):
                    issue = item.get('issue', '')
                    suggestion = item.get('suggestion', '')
                    if mentions_unavailable_reference(issue) or mentions_unavailable_reference(suggestion):
                        continue
                elif mentions_unavailable_reference(item):
                    continue
                filtered.append(item)
            feedback_obj['improvements'] = filtered

        next_steps = feedback_obj.get('next_steps', '')
        if isinstance(next_steps, str) and mentions_unavailable_reference(next_steps):
            feedback_obj['next_steps'] = 'Focus on pronunciation accuracy and checked Tajweed rules; practice the verse slowly and clearly.'

        return feedback_obj

    def filter_feedback_by_applicability(self, feedback_obj, rule_contexts):
        """Remove improvement/strength entries that refer to rules not present in the verse."""
        if not isinstance(feedback_obj, dict):
            return feedback_obj

        excluded_keywords = []
        for context in rule_contexts:
            if not context.get('applicable', True):
                excluded_keywords.extend(context.get('keywords', []))

        if not excluded_keywords:
            return feedback_obj

        def mentions_excluded(text):
            lower = str(text).lower()
            return any(keyword in lower for keyword in excluded_keywords)

        strengths = feedback_obj.get('strengths', [])
        if isinstance(strengths, list):
            feedback_obj['strengths'] = [s for s in strengths if not mentions_excluded(s)]

        improvements = feedback_obj.get('improvements', [])
        if isinstance(improvements, list):
            filtered = []
            for item in improvements:
                if isinstance(item, dict):
                    issue = item.get('issue', '')
                    suggestion = item.get('suggestion', '')
                    if mentions_excluded(issue) or mentions_excluded(suggestion):
                        continue
                else:
                    if mentions_excluded(item):
                        continue
                filtered.append(item)
            feedback_obj['improvements'] = filtered

        next_steps = feedback_obj.get('next_steps', '')
        if isinstance(next_steps, str) and mentions_excluded(next_steps):
            feedback_obj['next_steps'] = 'Keep practicing the rules that appear in this verse and compare with the reference recitation.'

        return feedback_obj
    
    def generate_openai_feedback(self, analysis_results):
        """Generate intelligent feedback using OpenAI GPT"""
        if not self.use_openai:
            return None
        
        try:
            from openai import OpenAI
            
            # Get API key from environment variable
            api_key = os.environ.get('OPENAI_API_KEY')
            if not api_key:
                print(json.dumps({
                    "status": "openai_skipped",
                    "reason": "OPENAI_API_KEY environment variable not set"
                }), file=sys.stderr)
                return None
            
            # Initialize OpenAI client with proper API key
            client = OpenAI(api_key=api_key, base_url=os.environ.get('OPENAI_BASE_URL') or None)
            
            # Get transcription accuracy
            transcription = analysis_results.get('whisper_transcription', '')
            expected = analysis_results.get('expected_text', '')

            rule_contexts = self.get_rule_feedback_contexts(analysis_results)
            applicable_rules = [rule for rule in rule_contexts if rule.get('applicable', True)]
            non_applicable_rules = [rule for rule in rule_contexts if not rule.get('applicable', True)]
            
            # Use the stored, lenient accuracy metrics so the AI feedback always
            # agrees with the numbers shown on the grade page.
            overall = analysis_results.get('overall_score', {}) or {}
            word_accuracy = overall.get('word_accuracy')
            pronunciation_accuracy = overall.get('pronunciation_accuracy')
            text_accuracy = pronunciation_accuracy if pronunciation_accuracy is not None \
                else (word_accuracy if word_accuracy is not None else 0.0)
            word_accuracy_display = word_accuracy if word_accuracy is not None else text_accuracy
            
            # Get reference comparison if available. Missing reference audio is
            # not the same as measured 0% similarity.
            ref_comparison = analysis_results.get('reference_comparison') or {}
            has_reference = bool(ref_comparison and ref_comparison.get('overall_similarity') is not None)
            ref_similarity = float(ref_comparison.get('overall_similarity', 0)) if has_reference else 0.0

            if has_reference:
                reference_summary = f"""Reference Audio Comparison:
- Overall Similarity: {ref_similarity:.1f}%
- Pitch Match: {float(ref_comparison.get('pitch_similarity', 0) or 0):.1f}%
- Tempo Match: {float(ref_comparison.get('tempo_similarity', 0) or 0):.1f}%"""
                reference_guidance = '- If reference similarity < 50%, mention pitch/rhythm issues'
            else:
                reference_summary = """Reference Audio Comparison:
- No reference recitation was provided; reference matching was not measured."""
                reference_guidance = '- No reference recitation was provided; DO NOT comment on pitch, tempo, rhythm, pacing, melody, reference matching, reference similarity, or reference audio.'

            tajweed_lines = []
            for rule in applicable_rules:
                tajweed_lines.append(
                    f"- {rule['label']}: {rule['percentage']}% correct ({rule['issues_count']} issues)"
                )

            if not tajweed_lines:
                tajweed_lines.append('- No target rules are present in this verse.')

            for rule in non_applicable_rules:
                tajweed_lines.append(f"- {rule['label']}: Not present in this verse")

            tajweed_summary = "\n".join(tajweed_lines)
            
            # Prepare analysis summary for GPT
            prompt = f"""You are an expert Quran Tajweed teacher. Analyze this student's recitation and provide constructive, accurate feedback.

CRITICAL: Base your feedback on ALL metrics below, especially pronunciation accuracy.

Expected Quranic Text: {expected}
Student's Transcription: {transcription}
Pronunciation Accuracy: {text_accuracy:.1f}%
Word Accuracy: {word_accuracy_display:.1f}%

{reference_summary}

Tajweed Rules Analysis:
{tajweed_summary}

Overall Score: {analysis_results['overall_score']['score']}%

IMPORTANT GUIDELINES:
- Judge ONLY the words present in the student's transcription. Never claim the student said something that is not in the transcription.
- Never claim the student added opening letters (Muqattaat such as Alif Lam Meem) unless those letters actually appear in the transcription and are absent from the expected text.
- أَلَمْ ("did we not") at the start of Ash-Sharh is an ordinary word, NOT the opening letters الٓمٓ of Al-Baqarah. Do not confuse them.
- If pronunciation/word accuracy < 50%, flag MAJOR pronunciation/articulation errors
- If pronunciation/word accuracy is 50-70%, note moderate pronunciation issues
- If pronunciation/word accuracy > 70%, acknowledge correct articulation as a strength
{reference_guidance}
- If Tajweed scores are low, explain WHICH rules need work and WHY
- Speech recognition is NOT perfect. A difference between the expected text and the transcription can be a recognition error, not a recitation error.
- When a transcribed word is close to the expected word (for example one similar letter differs, such as DAL heard as JEEM or KAF), say the recognizer may have misheard it; do NOT confidently claim the student mispronounced it.
- Only describe a clear pronunciation error when the transcription difference is not a plausible near-miss.
- If transcription doesn't match expected text, identify the words the recognizer heard and compare them with the expected words.
- Do NOT give improvement points for rules labeled "Not present in this verse"

Provide feedback in this EXACT JSON format:
{{
  "summary": "Brief 2-3 sentence overview highlighting main issues or strengths",
  "strengths": ["strength 1 (only if accuracy > 70%)", "strength 2"],
  "improvements": [
    {{"issue": "specific pronunciation/Tajweed problem", "suggestion": "how to fix it with practice tips"}},
    {{"issue": "specific problem", "suggestion": "how to fix it"}}
  ],
  "next_steps": "Specific practice recommendation focusing on weakest area"
}}

Be honest, specific, and constructive. Students need ACCURATE feedback to improve."""

            # Use GPT-4o for the best quality and cost-effectiveness
            response = client.chat.completions.create(
                model=os.environ.get('OPENAI_MODEL', 'gpt-4o'),
                messages=[
                    {"role": "system", "content": "You are an expert Quran Tajweed teacher. You MUST respond with valid JSON only, no other text. Base feedback strictly on the provided transcription and metrics; never assume words the student did not say. Speech recognition can mishear similar Arabic letters, so treat close word matches as possible recognition errors rather than definite pronunciation mistakes."},
                    {"role": "user", "content": prompt}
                ],
                max_tokens=500,
                temperature=0.7
            )
            
            feedback_text = response.choices[0].message.content.strip()
            
            # Remove markdown code blocks if present (```json ... ```)
            if feedback_text.startswith('```'):
                feedback_text = feedback_text.split('```')[1]
                if feedback_text.startswith('json'):
                    feedback_text = feedback_text[4:]
                feedback_text = feedback_text.strip()
            
            # Try to parse as JSON
            try:
                feedback_obj = json.loads(feedback_text)
                feedback_obj = self.filter_feedback_by_applicability(feedback_obj, rule_contexts)
                if not has_reference:
                    feedback_obj = self.filter_feedback_by_reference_availability(feedback_obj)
                print(json.dumps({
                    "status": "openai_success",
                    "model": response.model,
                    "tokens_used": response.usage.total_tokens if hasattr(response, 'usage') else 0
                }), file=sys.stderr)
                return feedback_obj
            except json.JSONDecodeError as je:
                print(json.dumps({
                    "status": "json_parse_failed",
                    "error": str(je),
                    "raw_response": feedback_text[:200]
                }), file=sys.stderr)
                # Fallback to simple format if JSON parsing fails
                fallback_feedback = {
                    "summary": feedback_text,
                    "strengths": [],
                    "improvements": [],
                    "next_steps": ""
                }
                fallback_feedback = self.filter_feedback_by_applicability(fallback_feedback, rule_contexts)
                if not has_reference:
                    fallback_feedback = self.filter_feedback_by_reference_availability(fallback_feedback)
                return fallback_feedback
            
        except Exception as e:
            error_str = str(e)
            error_type = type(e).__name__
            print(json.dumps({
                "status": "openai_error",
                "error_type": error_type,
                "error": error_str[:500]  # Limit error message length
            }), file=sys.stderr)
            
            # Generate intelligent fallback feedback based on analysis results
            return self.generate_fallback_feedback(analysis_results, error_str)
    
    def generate_fallback_feedback(self, analysis_results, error_reason=""):
        """Generate intelligent fallback feedback when OpenAI API is unavailable"""
        score = analysis_results['overall_score']['score']
        rule_contexts = self.get_rule_feedback_contexts(analysis_results)

        rule_definitions = {
            'madd_analysis': {
                'strength': 'Good application of Madd (elongation) rules',
                'issue_template': 'Madd (elongation) needs attention ({issues} issues detected)',
                'suggestion': 'Practice holding vowels for the correct duration (2-6 counts). Listen to reference audio carefully.',
                'next_step': "Focus on Madd rules. Listen to Sheikh Alafasy's reference audio multiple times before practicing."
            },
            'idgham_bila_ghunnah_analysis': {
                'strength': 'Strong understanding of Idgham Bila Ghunnah (merging without nasalization)',
                'issue_template': 'Idgham Bila Ghunnah requires work ({issues} issues found)',
                'suggestion': 'Focus on merging Noon Sakin with Raa (ر) and Lam (ل) without nasalization. Practice slowly.',
                'next_step': 'Work on Idgham Bila Ghunnah. Record yourself again and compare with the reference to hear the differences.'
            },
            'idgham_bi_ghunnah_analysis': {
                'strength': 'Excellent use of Idgham Bi Ghunnah (merging with nasalization)',
                'issue_template': 'Idgham Bi Ghunnah needs improvement ({issues} issues detected)',
                'suggestion': 'Practice nasalization (ghunnah) when merging with letters و م ن ي. Hold for 2 counts.',
                'next_step': "Practice Idgham Bi Ghunnah with nasalization. Listen to Sheikh Alafasy's reference audio multiple times before practicing."
            }
        }

        applicable_rules = [rule for rule in rule_contexts if rule.get('applicable', True)]
        
        # Determine strengths based on scores
        strengths = []
        for rule in applicable_rules:
            rule_key = rule.get('key')
            rule_info = rule_definitions.get(rule_key)
            if rule_info and rule.get('percentage', 0) >= 80:
                strengths.append(rule_info['strength'])

        if score >= 85:
            strengths.append("Overall strong Tajweed application")
        elif score >= 70:
            strengths.append("Solid foundation in Tajweed principles")
        else:
            strengths.append("Completed recitation with effort")

        if not applicable_rules:
            strengths.append('The selected verse has no target Madd/Idgham rule occurrences.')
        
        # Determine improvements needed
        improvements = []
        for rule in applicable_rules:
            rule_key = rule.get('key')
            rule_info = rule_definitions.get(rule_key)
            if not rule_info:
                continue

            issues_count = int(rule.get('issues_count', 0) or 0)
            if issues_count > 0:
                improvements.append({
                    "issue": rule_info['issue_template'].format(issues=issues_count),
                    "suggestion": rule_info['suggestion']
                })
        
        # Generate summary
        if score >= 90:
            summary = "Excellent recitation! Your Tajweed application is very strong. Continue practicing to maintain this level."
        elif score >= 80:
            summary = "Very good recitation! You demonstrate solid understanding of Tajweed rules with minor areas for improvement."
        elif score >= 70:
            summary = "Good effort! You show understanding of key Tajweed principles. Focus on the specific areas below to improve."
        elif score >= 60:
            summary = "Your recitation shows potential. Consistent practice on the identified areas will lead to significant improvement."
        else:
            summary = "Keep practicing! Tajweed mastery takes time. Focus on one rule at a time and listen carefully to reference audio."
        
        # Add API failure context if error occurred
        if 'insufficient_quota' in error_reason.lower() or '429' in error_reason:
            summary += " (Note: AI-enhanced feedback temporarily unavailable due to API quota. Analysis based on acoustic analysis.)"
        elif error_reason:
            summary += " (Note: Advanced AI feedback unavailable. Analysis based on acoustic analysis.)"
        
        # Generate next steps
        # Select most relevant next step based on weakest applicable rule
        if applicable_rules:
            weakest = min(applicable_rules, key=lambda rule: rule.get('percentage', 0))
            weakest_key = weakest.get('key')
            next_steps = rule_definitions.get(weakest_key, {}).get(
                'next_step',
                'Focus on one Tajweed rule at a time rather than trying to perfect everything at once.'
            )
        else:
            next_steps = 'Keep strengthening pronunciation accuracy and rhythm by repeating the verse with the reference recitation.'
        
        feedback_obj = {
            "summary": summary,
            "strengths": strengths if strengths else ["Submission completed"],
            "improvements": improvements,
            "next_steps": next_steps
        }
        return self.filter_feedback_by_applicability(feedback_obj, rule_contexts)
    
    def compare_with_reference(self):
        """
        Compare student audio with reference recitation
        Uses MFCC + DTW (Dynamic Time Warping) for similarity comparison
        Analyzes pitch, rhythm, and pronunciation differences
        """
        if self.y_ref is None:
            return None
        
        try:
            from scipy.spatial.distance import euclidean
            from fastdtw import fastdtw
            
            # Extract MFCC features from both audios
            mfcc_student = librosa.feature.mfcc(y=self.y, sr=self.sr, n_mfcc=13)
            mfcc_reference = librosa.feature.mfcc(y=self.y_ref, sr=self.sr_ref, n_mfcc=13)
            
            # Transpose for DTW (time steps x features)
            mfcc_student = mfcc_student.T
            mfcc_reference = mfcc_reference.T
            
            # Calculate DTW distance
            distance, path = fastdtw(mfcc_student, mfcc_reference, dist=euclidean)
            
            # Normalize distance by length
            normalized_distance = distance / max(len(mfcc_student), len(mfcc_reference))
            
            # Convert to similarity score (0-100)
            # Lower distance = higher similarity
            # Typical range: 20-100 for distance, we invert it
            similarity_score = max(0, 100 - (normalized_distance * 5))
            
            # Extract pitch contours
            pitch_student = librosa.yin(self.y, fmin=80, fmax=400, sr=self.sr)
            pitch_reference = librosa.yin(self.y_ref, fmin=80, fmax=400, sr=self.sr_ref)
            
            # Compare pitch stability (lower std = more stable)
            pitch_student_valid = pitch_student[~np.isnan(pitch_student)]
            pitch_reference_valid = pitch_reference[~np.isnan(pitch_reference)]
            
            if len(pitch_student_valid) > 0 and len(pitch_reference_valid) > 0:
                pitch_diff = abs(np.mean(pitch_student_valid) - np.mean(pitch_reference_valid))
                pitch_similarity = max(0, 100 - pitch_diff)
            else:
                pitch_similarity = 50
            
            # Analyze rhythm (tempo comparison)
            tempo_student, _ = librosa.beat.beat_track(y=self.y, sr=self.sr)
            tempo_reference, _ = librosa.beat.beat_track(y=self.y_ref, sr=self.sr_ref)
            tempo_diff = abs(tempo_student - tempo_reference)
            tempo_similarity = max(0, 100 - tempo_diff)
            
            # Overall comparison score
            overall_similarity = (similarity_score * 0.5 + pitch_similarity * 0.3 + tempo_similarity * 0.2)
            
            # Generate feedback based on similarity
            if overall_similarity >= 85:
                feedback = "Excellent! Your recitation closely matches the reference."
                grade = "Excellent"
            elif overall_similarity >= 70:
                feedback = "Very good recitation with minor differences from the reference."
                grade = "Very Good"
            elif overall_similarity >= 55:
                feedback = "Good attempt. Practice to match the reference more closely."
                grade = "Good"
            else:
                feedback = "Keep practicing. Listen carefully to the reference recitation."
                grade = "Needs Improvement"
            
            return {
                'has_reference': True,
                'reference_duration': round(float(self.duration_ref), 2),
                'student_duration': round(float(self.duration), 2),
                'overall_similarity': round(float(overall_similarity), 2),
                'pronunciation_similarity': round(float(similarity_score), 2),
                'pitch_similarity': round(float(pitch_similarity), 2),
                'tempo_similarity': round(float(tempo_similarity), 2),
                'grade': grade,
                'feedback': feedback,
                'details': {
                    'dtw_distance': round(float(normalized_distance), 2),
                    'student_avg_pitch': round(float(np.mean(pitch_student_valid)), 1) if len(pitch_student_valid) > 0 else 0,
                    'reference_avg_pitch': round(float(np.mean(pitch_reference_valid)), 1) if len(pitch_reference_valid) > 0 else 0,
                    'student_tempo': round(float(tempo_student), 1),
                    'reference_tempo': round(float(tempo_reference), 1)
                }
            }
            
        except ImportError:
            # fastdtw not installed, use simpler comparison
            return self.simple_audio_comparison()
        except Exception as e:
            print(json.dumps({
                "status": "comparison_error",
                "error": str(e)
            }), file=sys.stderr)
            return {
                'has_reference': True,
                'error': str(e),
                'feedback': 'Could not compare with reference due to technical error.'
            }
    
    def simple_audio_comparison(self):
        """Simple comparison without DTW library"""
        try:
            # Extract basic features
            mfcc_student = librosa.feature.mfcc(y=self.y, sr=self.sr, n_mfcc=13)
            mfcc_reference = librosa.feature.mfcc(y=self.y_ref, sr=self.sr_ref, n_mfcc=13)
            
            # Pad to same length
            max_len = max(mfcc_student.shape[1], mfcc_reference.shape[1])
            if mfcc_student.shape[1] < max_len:
                mfcc_student = np.pad(mfcc_student, ((0, 0), (0, max_len - mfcc_student.shape[1])))
            if mfcc_reference.shape[1] < max_len:
                mfcc_reference = np.pad(mfcc_reference, ((0, 0), (0, max_len - mfcc_reference.shape[1])))
            
            # Calculate cosine similarity
            from numpy.linalg import norm
            similarity = np.dot(mfcc_student.flatten(), mfcc_reference.flatten()) / (norm(mfcc_student.flatten()) * norm(mfcc_reference.flatten()))
            similarity_score = (similarity + 1) * 50  # Scale to 0-100
            
            if similarity_score >= 80:
                grade = "Excellent"
                feedback = "Very close to the reference recitation!"
            elif similarity_score >= 65:
                grade = "Good"
                feedback = "Good recitation. Minor improvements needed."
            else:
                grade = "Needs Improvement"
                feedback = "Keep practicing with the reference audio."
            
            return {
                'has_reference': True,
                'overall_similarity': round(float(similarity_score), 2),
                'grade': grade,
                'feedback': feedback,
                'note': 'Basic comparison (install fastdtw for detailed analysis)'
            }
        except Exception as e:
            return {
                'has_reference': True,
                'error': str(e)
            }
    
    def analyze(self):
        """Run complete Tajweed analysis"""
        # Short-circuit immediately if the audio is silent or empty
        if self.is_silent:
            return {
                'audio_file': self.audio_path,
                'duration': round(float(self.duration), 2),
                'error': 'No audio detected. Please record or upload a valid audio file.',
                'is_silent': True,
                'whisper_transcription': None,
                'expected_text': self.expected_text,
                'madd_analysis': {'percentage': 0, 'issues': [], 'details': [{'status': 'not_verified'}], 'rule_applicable': False, 'detector_status': 'not_verified'},
                'idgham_bila_ghunnah_analysis': {'percentage': 0, 'issues': [], 'details': [{'status': 'not_verified'}], 'rule_applicable': False, 'detector_status': 'not_verified'},
                'idgham_bi_ghunnah_analysis': {'percentage': 0, 'issues': [], 'details': [{'status': 'not_verified'}], 'rule_applicable': False, 'detector_status': 'not_verified'},
                'overall_score': {
                    'score': 0,
                    'weighted_score': 0,
                    'tajweed_rules_score': None,
                    'grade': 'No Submission',
                    'feedback': 'No audio was detected in the recording. Please try again with a working microphone.'
                },
                'ai_feedback': None
            }

        # Get Whisper transcription first so rule analyses can verify against it.
        whisper_transcription_raw = None
        whisper_transcription = None
        pause_segments = []
        if self.whisper_model:
            whisper_transcription_raw = self.transcribe_with_whisper()
            if whisper_transcription_raw:
                pause_segments = self.detect_pause_segments()
                # Prefer ayah-boundary separators when the alignment succeeds;
                # otherwise fall back to audio-pause markers.
                ayah_marked = self._align_ayah_boundaries(whisper_transcription_raw)
                expected_ayahs = self.expected_text.count('۝') if '۝' in self.expected_text else 0
                if expected_ayahs > 0 and ayah_marked.count('۝') >= expected_ayahs:
                    whisper_transcription = ayah_marked
                else:
                    whisper_transcription = self.add_pause_markers_to_transcription(
                        whisper_transcription_raw,
                        pause_segments
                    )
            else:
                whisper_transcription = whisper_transcription_raw

        self._last_transcription = whisper_transcription_raw or whisper_transcription or ''

        madd = self.analyze_madd()
        idgham_bila = self.analyze_idgham_bila_ghunnah()
        idgham_bi = self.analyze_idgham_bi_ghunnah()

        # Generate short, per-rule feedback (OpenAI with deterministic fallback).
        rule_feedbacks = self._generate_rule_feedbacks({
            'madd_analysis': {
                'label': 'Madd (Elongation)',
                'total': madd.get('total_elongations', 0),
                'correct': madd.get('correct_elongations', 0),
                'percentage': madd.get('percentage', 0),
                'issues': madd.get('issues', []),
            },
            'idgham_bila_ghunnah_analysis': {
                'label': 'Idgham Bila Ghunnah',
                'total': idgham_bila.get('total_occurrences', 0),
                'correct': idgham_bila.get('correct_pronunciation', 0),
                'percentage': idgham_bila.get('percentage', 0),
                'issues': idgham_bila.get('issues', []),
            },
            'idgham_bi_ghunnah_analysis': {
                'label': 'Idgham Bi Ghunnah',
                'total': idgham_bi.get('total_occurrences', 0),
                'correct': idgham_bi.get('correct_pronunciation', 0),
                'percentage': idgham_bi.get('percentage', 0),
                'issues': idgham_bi.get('issues', []),
            },
        })
        madd['rule_feedback'] = rule_feedbacks['madd_analysis']
        idgham_bila['rule_feedback'] = rule_feedbacks['idgham_bila_ghunnah_analysis']
        idgham_bi['rule_feedback'] = rule_feedbacks['idgham_bi_ghunnah_analysis']

        # Do not describe an absent rule as "100% perfect" in downstream views.
        if not madd.get('rule_applicable'):
            madd['rule_feedback'] = 'Madd is not present in this passage.'
        if not idgham_bila.get('rule_applicable'):
            idgham_bila['rule_feedback'] = 'Idgham Bila Ghunnah is not present in this passage.'
        if not idgham_bi.get('rule_applicable'):
            idgham_bi['rule_feedback'] = 'Idgham Bi Ghunnah is not present in this passage.'
        
        # Compare with reference audio if provided
        reference_comparison = None
        if self.y_ref is not None:
            reference_comparison = self.compare_with_reference()
        
        results = {
            'audio_file': self.audio_path,
            'duration': round(float(self.duration), 2),
            'whisper_transcription': whisper_transcription,
            'whisper_transcription_raw': whisper_transcription_raw,
            'expected_text': self.expected_text,
            'pause_markers': {
                'count': len(pause_segments),
                'segments': pause_segments,
            },
            'rules_detected': {
                'madd': self.has_madd,
                'idgham_bila_ghunnah': self.has_idgham_bila,
                'idgham_bi_ghunnah': self.has_idgham_bi,
                'muqattaat': self.has_muqattaat,
            },
            'madd_analysis': madd,
            'idgham_bila_ghunnah_analysis': idgham_bila,
            'idgham_bi_ghunnah_analysis': idgham_bi,
            'overall_score': self.calculate_overall_score(madd, idgham_bila, idgham_bi, whisper_transcription, reference_comparison),
            'reference_comparison': reference_comparison
        }
        
        # Generate OpenAI feedback if enabled
        if self.use_openai:
            ai_feedback = self.generate_openai_feedback(results)
            if ai_feedback:
                ai_feedback = self.filter_feedback_by_applicability(
                    ai_feedback,
                    self.get_rule_feedback_contexts(results)
                )
                results['ai_feedback'] = ai_feedback
        
        return results
    
    def calculate_overall_score(self, madd, idgham_bila, idgham_bi, transcription=None, ref_comparison=None):
        """Calculate a transcription/reference score without unverified Tajweed judgments."""

        # Speech recognition (Whisper) is the source of truth for the grade.
        # Missing, extra, repeated or out-of-order words all reduce this value.
        word_accuracy = 0.0
        pronunciation_accuracy = 0.0
        transcription_based = bool(transcription and self.expected_text)
        if transcription_based:
            word_accuracy, pronunciation_accuracy = self.calculate_word_accuracy(
                transcription, self.expected_text
            )
        recitation_accuracy = pronunciation_accuracy

        reference_similarity = None
        if ref_comparison and isinstance(ref_comparison, dict):
            reference_similarity = ref_comparison.get('overall_similarity')
        if reference_similarity is not None:
            try:
                reference_similarity = float(reference_similarity)
            except (TypeError, ValueError):
                reference_similarity = None

        components = [('recitation_accuracy', recitation_accuracy, 0.80)]
        if reference_similarity is not None:
            components.append(('reference_similarity', reference_similarity, 0.05))

        # Overall accuracy is pinpointed by speech recognition. Acoustic Tajweed
        # and reference-audio measurements remain visible separately instead of
        # silently dragging down a correctly recited verse.
        weight_total = sum(weight for _, _, weight in components)
        weighted_score = (
            sum(value * weight for _, value, weight in components) / weight_total
            if weight_total > 0 else recitation_accuracy
        )
        final_score = recitation_accuracy

        return {
            'score': round(final_score, 2),
            'weighted_score': round(weighted_score, 2),
            'tajweed_rules_score': None,
            'recitation_accuracy': round(recitation_accuracy, 2),
            'pronunciation_accuracy': round(recitation_accuracy, 2),
            'word_accuracy': round(word_accuracy, 2),
            'reference_similarity': round(reference_similarity, 2) if reference_similarity is not None else None,
            'tajweed_rules_score': round(tajweed_score, 2) if tajweed_score is not None else None,
            'transcription_based': transcription_based,
            'grade': self.get_grade(final_score),
            'feedback': self.get_feedback(final_score)
        }
    
    def get_grade(self, score):
        """Convert score to grade"""
        if score >= 90:
            return 'Excellent'
        elif score >= 80:
            return 'Very Good'
        elif score >= 70:
            return 'Good'
        elif score >= 60:
            return 'Satisfactory'
        else:
            return 'Needs Improvement'
    
    def get_feedback(self, score):
        """Generate feedback based on score"""
        if score >= 90:
            return 'Mashallah! Excellent application of Tajweed rules.'
        elif score >= 80:
            return 'Very good recitation with proper Tajweed.'
        elif score >= 70:
            return 'Good effort. Continue practicing these rules.'
        elif score >= 60:
            return 'Satisfactory. Focus on consistent application.'
        else:
            return 'Needs more practice. Review the rules with a teacher.'

def main():
    """Main function"""
    # Force UTF-8 encoding for output (critical for Arabic text)
    if sys.platform == 'win32':
        import io
        sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
        sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding='utf-8')
    
    if len(sys.argv) < 2:
        print(json.dumps({
            'error': 'Usage: python tajweed_analyzer.py <audio_file> [expected_text] [--reference=<path>] [--no-whisper] [--no-openai]'
        }))
        sys.exit(1)
    
    audio_path = sys.argv[1]
    expected_text = ""
    reference_audio = None
    tajweed_html = ""
    
    task = 'analyze'
    # Parse arguments
    for arg in sys.argv[2:]:
        if arg.startswith('--reference='):
            reference_audio = arg.split('=', 1)[1]
        elif arg.startswith('--tajweed='):
            tajweed_html = arg.split('=', 1)[1]
        elif arg.startswith('--task='):
            task = arg.split('=', 1)[1]
        elif not arg.startswith('--'):
            expected_text = arg

    # Check for flags
    use_whisper = '--no-whisper' not in sys.argv
    use_openai = '--no-openai' not in sys.argv

    # Transcription-only mode: fast path for live memorization recording
    if task == 'transcribe':
        try:
            analyzer = TajweedAnalyzer(audio_path, use_whisper=True, use_openai=False)
            if analyzer.is_silent:
                print(json.dumps({'transcription': '', 'warning': 'Silent or empty audio detected'}))
            else:
                transcription = analyzer.transcribe_with_whisper()
                print(json.dumps({'transcription': transcription or ''}))
        except Exception as e:
            import traceback
            print(json.dumps({'transcription': '', 'error': str(e)}))
        sys.exit(0)

    try:
        analyzer = TajweedAnalyzer(audio_path, expected_text, use_whisper, use_openai, reference_audio, tajweed_html)
        results = analyzer.analyze()
        print(json.dumps(results, ensure_ascii=False, indent=2))
    except FileNotFoundError:
        print(json.dumps({
            'error': f'Audio file not found: {audio_path}'
        }))
        sys.exit(1)
    except Exception as e:
        import traceback
        print(json.dumps({
            'error': str(e),
            'traceback': traceback.format_exc()
        }))
        sys.exit(1)

if __name__ == '__main__':
    main()
