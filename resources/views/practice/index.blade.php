@extends('layouts.student')

@section('title', 'Quran Practice')
@section('user-role', 'Student • Practice Mode')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('page-styles')
<style>
    :root {
        --practice-arabic-size: 3.2rem;
    }

    .practice-container {
        max-width: 1920px;
        margin: 0 auto;
        padding: 14px 12px;
    }

    .practice-header {
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        border-radius: 25px;
        padding: 40px;
        margin-bottom: 30px;
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(10, 92, 54, 0.25);
        border: 3px solid #2a2a2a;
        text-align: center;
    }
    
    .practice-header:before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
        opacity: 0.4;
    }

    .practice-header h1 {
        font-size: 2.5rem;
        color: #ffffff;
        margin-bottom: 10px;
        font-weight: 700;
        position: relative;
        z-index: 2;
        text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
    }

    .practice-header p {
        font-size: 1.25rem;
        color: #ffffff;
        opacity: 0.95;
        line-height: 1.6;
        position: relative;
        z-index: 2;
    }

    .practice-grid {
        display: grid;
        grid-template-columns: 0.9fr 1fr 1fr 1fr;
        gap: 18px;
        margin-bottom: 26px;
        align-items: stretch;
    }

    @media (max-width: 1500px) {
        .practice-grid { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 992px) {
        .practice-grid { grid-template-columns: 1fr; }
    }

    .card {
        background: white;
        border-radius: 20px;
        padding: 22px;
        box-shadow: 0 10px 30px rgba(10, 92, 54, 0.1);
        border: 2px solid rgba(10, 92, 54, 0.1);
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    /* Reference column (leftmost, always visible) */
    .reference-card .tajweed-colors {
        grid-template-columns: 1fr;
        gap: 10px;
        margin-top: 16px;
    }
    .reference-card .tajweed-color-item {
        font-size: 1.05rem;
        gap: 10px;
    }
    .reference-card .color-box {
        width: 24px;
        height: 24px;
        border-radius: 6px;
    }
    .reference-card .audio-player {
        margin: 10px 0 0;
    }

    .card h3 {
        color: var(--primary-green);
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1.5rem;
        font-weight: 700;
    }

    .verse-arabic {
        font-family: 'Amiri', serif;
        font-size: var(--practice-arabic-size);
        text-align: center;
        direction: rtl;
        line-height: 2.2;
        color: #000000;
        margin: 30px 0;
        padding: 25px;
        background: rgba(10, 92, 54, 0.05);
        border-radius: 15px;
        min-height: 120px;
    }

    .arabic-size-control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin: 8px 0 16px;
        padding: 10px 14px;
        border-radius: 12px;
        border: 2px solid rgba(10, 92, 54, 0.15);
        background: rgba(10, 92, 54, 0.04);
    }

    .arabic-size-control label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0a5c36;
        white-space: nowrap;
    }

    .arabic-size-control input[type="range"] {
        flex: 1;
        accent-color: #0a5c36;
    }

    .arabic-size-value {
        min-width: 52px;
        text-align: right;
        font-weight: 800;
        color: #0a5c36;
        font-size: 0.95rem;
    }

    /* Tajweed colour key (requested scheme) */
    .verse-arabic tajweed,
    .verse-arabic [class] {
        /* default: inherit (unstyled rules remain readable) */
    }

    /* Grey: silent letters */
    .verse-arabic tajweed.ham_wasl,
    .verse-arabic tajweed.laam_shamsiyah,
    .verse-arabic tajweed.lam_shamsiyah,
    .verse-arabic tajweed.silent,
    .verse-arabic tajweed.slnt { color: #9e9e9e; }

    /* Olive / yellow-green: normal madd (2) */
    .verse-arabic tajweed.madda_normal { color: #9cad32; }

    /* Orange: separated madd (2/4/6) */
    .verse-arabic tajweed.madda_permissible { color: #f39c12; }

    /* Red: connected madd (4/5) */
    .verse-arabic tajweed.madda_obligatory,
    .verse-arabic tajweed.madda_prolonged { color: #e53935; }

    /* Dark red / maroon: necessary madd (6) */
    .verse-arabic tajweed.madda_necessary { color: #7b1f1f; }

    /* Green: ghunnah / ikhfa' */
    .verse-arabic tajweed.ghunnah,
    .verse-arabic tajweed.ghn,
    .verse-arabic tajweed.idgham_ghunnah,
    .verse-arabic tajweed.idgham_bi_ghunnah,
    .verse-arabic tajweed.ikhfa,
    .verse-arabic tajweed.ikhfa_shafawi,
    .verse-arabic tajweed.iqlab { color: #1f8f45; }

    /* Light blue: qalqalah (echo) */
    .verse-arabic tajweed.qalaqah,
    .verse-arabic tajweed.qalqalah { color: #5bc0eb; }

    /* Dark blue: tafkhim (heavy letters) */
    .verse-arabic tajweed.tafkheem,
    .verse-arabic tajweed.tafkhim,
    .verse-arabic tajweed.heavy,
    .verse-arabic tajweed.mufakham,
    .verse-arabic tajweed.full_mouth,
    .verse-arabic tajweed.isti_la { color: #0f3d91; }

    /* Additional non-ghunnah idgham variant */
    .verse-arabic tajweed.idgham_no_ghunnah,
    .verse-arabic tajweed.idgham_shafawi { color: #8b6b00; }

    .verse-arabic span.end { display: none; }

    .verse-info {
        display: flex;
        justify-content: center;
        gap: 30px;
        margin: 20px 0;
    }

    .verse-info-item {
        text-align: center;
    }

    .verse-info-label {
        font-size: 1rem;
        color: #666;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .verse-info-value {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--primary-green);
    }

    .btn {
        padding: 15px 30px;
        border-radius: 25px;
        border: none;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-green), var(--light-green));
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(10, 92, 54, 0.3);
    }

    .btn-secondary {
        background: var(--gold);
        color: var(--primary-green);
    }

    .btn-secondary:hover {
        background: #c19b2e;
    }

    .btn-record {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        font-size: 3rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 30px auto;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 5px solid white;
        box-shadow: 0 10px 30px rgba(231, 76, 60, 0.3);
    }

    .btn-record:hover {
        transform: scale(1.05);
    }

    .btn-record.recording {
        background: linear-gradient(135deg, #27ae60, #229954);
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }

    .recording-status {
        text-align: center;
        margin: 20px 0;
        font-size: 1.3rem;
        color: #666;
        font-weight: 500;
    }

    .recording-status.active {
        color: #e74c3c;
        font-weight: 700;
    }

    .recording-timer {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-green);
        text-align: center;
        margin: 15px 0;
    }

    .audio-player {
        width: 100%;
        margin: 20px 0;
    }

    .reference-section {
        display: none;
        margin-top: 20px;
        padding: 20px;
        background: rgba(26, 188, 156, 0.05);
        border-radius: 15px;
        border: 2px solid rgba(26, 188, 156, 0.2);
    }

    .reference-section.show {
        display: block;
    }

    .tajweed-colors {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin-top: 15px;
    }

    .tajweed-color-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
    }

    .color-box {
        width: 20px;
        height: 20px;
        border-radius: 4px;
    }

    .loading {
        text-align: center;
        color: #999;
        font-style: italic;
    }

    .error {
        background: rgba(231, 76, 60, 0.1);
        border: 2px solid #e74c3c;
        border-radius: 10px;
        padding: 15px;
        color: #c0392b;
        margin: 20px 0;
    }

    .analyzing-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.8);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .analyzing-overlay.show {
        display: flex;
    }

    .analyzing-content {
        background: white;
        padding: 40px;
        border-radius: 20px;
        text-align: center;
    }

    .analyzing-spinner {
        width: 60px;
        height: 60px;
        border: 5px solid #f3f3f3;
        border-top: 5px solid var(--primary-green);
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin: 0 auto 20px;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .control-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin: 20px 0;
    }

    .quranlab-qalqalah-signals {
        list-style: none;
        margin: 12px 0 0;
        padding: 0;
    }

    .quranlab-qalqalah-signal {
        background: #fff1f0;
        border-left: 4px solid #b42318;
        border-radius: 8px;
        color: #842029;
        margin-top: 8px;
        padding: 12px 16px;
    }

    /* --------------------------------------------------------------
       Practice workspace — dark navy + warm gold (portal aligned).
       Kept page-specific here; everything below overrides the older
       green/white rules above so the page stays consistent with the
       student portal theme.
       -------------------------------------------------------------- */
    .practice-container { max-width: 1580px; padding: 4px 0 0; }

    .practice-grid { grid-template-columns: minmax(0, 1fr); gap: 16px; margin-bottom: 0; }
    .practice-verse-card, .practice-verse-wide, .practice-recitation-card, .reference-card { grid-column: 1 / -1; }

    .practice-grid .card {
        background: linear-gradient(150deg, rgba(17, 24, 42, .96), rgba(9, 13, 24, .96));
        border: 1px solid var(--sp-line);
        border-radius: 20px;
        box-shadow: 0 24px 70px rgba(0, 0, 0, .32);
        padding: clamp(18px, 2vw, 26px);
    }
    .practice-grid .card h3 {
        color: var(--sp-paper);
        font-size: 1.08rem;
        font-weight: 700;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .practice-grid .card h3 i { color: var(--sp-gold); }

    .arabic-size-control {
        background: rgba(255, 255, 255, .03);
        border: 1px solid var(--sp-line);
        border-radius: 12px;
        padding: 9px 14px;
        margin: 0 0 12px;
    }
    .arabic-size-control label { color: var(--sp-muted); font-size: .85rem; }
    .arabic-size-control input[type="range"] { accent-color: var(--sp-gold); }
    .arabic-size-value { color: var(--sp-gold); }

    .verse-arabic {
        color: var(--sp-paper);
        background: rgba(255, 255, 255, .035);
        border: 1px solid var(--sp-line);
        border-radius: 16px;
        padding: 22px 20px;
        margin: 0 0 14px;
        line-height: 1.95;
        min-height: 110px;
    }
    .verse-arabic .loading { color: var(--sp-muted); font-size: .9rem; }

    .verse-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 0 0 4px; }
    .verse-info-item {
        background: rgba(255, 255, 255, .04);
        border: 1px solid var(--sp-line);
        border-radius: 12px;
        padding: 10px 14px;
        text-align: left;
    }
    .verse-info-label { color: var(--sp-muted); font-size: .7rem; }
    .verse-info-value { color: var(--sp-paper); font-size: 1rem; }

    .btn {
        padding: 11px 18px;
        border-radius: 11px;
        border: 1px solid transparent;
        font-size: .85rem;
        font-weight: 700;
        gap: 8px;
    }
    .btn-primary {
        background: linear-gradient(135deg, var(--sp-gold), #f4cf95);
        color: var(--sp-ink);
        border-color: transparent;
    }
    .btn-primary:hover { box-shadow: 0 10px 26px rgba(233, 185, 110, .2); transform: translateY(-1px); }
    .btn-secondary {
        background: rgba(233, 185, 110, .08);
        color: var(--sp-gold);
        border: 1px solid rgba(233, 185, 110, .28);
    }
    .btn-secondary:hover { background: rgba(233, 185, 110, .16); }
    .btn:disabled { opacity: .5; cursor: not-allowed; transform: none; box-shadow: none; }

    .control-buttons { gap: 10px; margin: 12px 0 0; }

    /* Surah/ayah picker beside New Verse */
    .verse-picker-row { align-items: flex-end; flex-wrap: wrap; }
    .verse-picker-field { display: flex; flex-direction: column; gap: 5px; text-align: left; }
    .verse-picker-field label { color: var(--sp-muted); font-size: .7rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .verse-picker-field select {
        background: rgba(255, 255, 255, .04);
        border: 1px solid var(--sp-line);
        border-radius: 11px;
        color: var(--sp-paper);
        color-scheme: dark;
        font-size: .9rem;
        font-weight: 600;
        padding: 10px 12px;
        min-height: 42px;
    }
    .verse-picker-field select option {
        background-color: #0d1326;
        color: var(--sp-paper);
    }
    .verse-picker-field select:focus { outline: 2px solid rgba(233, 185, 110, .55); outline-offset: 1px; }
    .verse-picker-field select:disabled { opacity: .45; }
    #practiceSurahSelect { min-width: min(280px, 78vw); }
    #practiceAyahSelect { min-width: 130px; }

    /* Recording cluster — balanced and understated */
    .record-cluster {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        padding: 6px 0 2px;
    }
    .recording-status {
        width: 100%;
        max-width: 520px;
        background: rgba(255, 255, 255, .04);
        border: 1px solid var(--sp-line);
        border-radius: 10px;
        color: var(--sp-muted);
        font-size: .85rem;
        font-weight: 500;
        padding: 10px 14px;
        margin: 0;
    }
    .recording-status.active {
        color: var(--sp-danger);
        border-color: rgba(255, 139, 128, .35);
        background: rgba(255, 139, 128, .08);
    }
    .recording-timer { color: var(--sp-paper); font: 800 1.7rem 'Space Grotesk', sans-serif; margin: 0; }
    .mic-level { width: min(280px, 80%); height: 8px; border-radius: 999px; background: rgba(255,255,255,.08); border: 1px solid var(--sp-line); overflow: hidden; }
    .mic-level span { display: block; height: 100%; width: 0%; border-radius: inherit; background: linear-gradient(90deg, #58e3b0, #e9b96e 70%, #ff8b80); transition: width .08s linear; }
    .mic-level-label { color: var(--sp-muted); font-size: .72rem; margin: 0; text-align: center; }
    .mic-level-wrap { display: flex; flex-direction: column; align-items: center; gap: 6px; width: 100%; }
    .mic-level-wrap .mic-level { width: min(280px, 80%); }
    /* While recording, float the meter at the bottom so level drops stay
       visible while scrolling a long verse (mobile and desktop). */
    body.is-recording-mic .mic-level-wrap {
        position: fixed;
        left: 50%;
        transform: translateX(-50%);
        bottom: calc(10px + env(safe-area-inset-bottom, 0px));
        z-index: 90;
        width: min(360px, 88vw);
        padding: 10px 14px;
        border-radius: 14px;
        border: 1px solid var(--sp-line);
        background: rgba(9, 13, 24, .92);
        box-shadow: 0 18px 50px rgba(0, 0, 0, .45);
        backdrop-filter: blur(10px);
    }
    body.is-recording-mic .mic-level-wrap .mic-level { width: 100%; }
    .btn-record {
        width: 74px;
        height: 74px;
        border-radius: 50%;
        background: rgba(233, 185, 110, .1);
        border: 1px solid rgba(233, 185, 110, .45);
        color: var(--sp-gold);
        font-size: 1.45rem;
        margin: 0;
        display: grid;
        place-items: center;
        box-shadow: 0 12px 30px rgba(233, 185, 110, .08);
    }
    .btn-record:hover { background: rgba(233, 185, 110, .18); transform: translateY(-2px); }
    .btn-record.recording {
        background: rgba(255, 139, 128, .16);
        color: var(--sp-danger);
        border-color: rgba(255, 139, 128, .55);
        animation: pulse 1.5s infinite;
    }
    .record-helper {
        color: var(--sp-muted);
        font-size: .8rem;
        line-height: 1.7;
        text-align: center;
        max-width: 540px;
        margin: 0 auto;
    }
    .record-helper strong { color: var(--sp-gold); }
    .practice-save-notice {
        max-width: 540px;
        margin: 10px auto 0;
        padding: 10px 14px;
        border-radius: 10px;
        border: 1px solid rgba(255, 139, 128, .32);
        background: rgba(255, 139, 128, .08);
        color: var(--sp-paper);
        font-size: .8rem;
        line-height: 1.6;
    }
    .practice-save-notice[hidden] { display: none; }

    .recitation-playback { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--sp-line); }
    .playback-heading {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--sp-paper);
        font-size: 1rem;
        font-weight: 700;
        margin: 0 0 12px;
    }
    .playback-heading i { color: var(--sp-mint); }
    .audio-player { width: 100%; margin: 0; }

    .check-result-row { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--sp-line); }
    .check-result-btn { width: 100%; }

    /* Qalqalah feedback — sits at the bottom of the practice workspace */
    .qalqalah-feedback { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--sp-line); }
    .qalqalah-feedback [hidden] { display: none !important; }
    .qalqalah-feedback__top { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .practice-grid .card h3.qalqalah-feedback__title {
        color: var(--sp-paper);
        font-size: 1.05rem;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 9px;
    }
    .qalqalah-feedback__title i { color: var(--sp-gold); }
    .quranlab-recitation__badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 11px;
        border-radius: 999px;
        background: rgba(233, 185, 110, .12);
        border: 1px solid rgba(233, 185, 110, .28);
        color: var(--sp-gold);
        font-size: .64rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .qalqalah-feedback__row {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        margin: 12px 0;
        padding: 14px 16px;
        border-radius: 14px;
        background: rgba(255, 255, 255, .035);
        border: 1px solid var(--sp-line);
        justify-content: flex-start;
    }
    .qalqalah-feedback__row > * { min-width: 0; }
    .qalqalah-feedback__arabic {
        font-family: 'Amiri', serif;
        font-size: clamp(2.1rem, 3.2vw, 2.8rem);
        line-height: 1.4;
        color: var(--sp-gold-soft);
    }
    .qalqalah-feedback__letters {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        min-width: 0;
        font-family: 'Amiri', serif;
        font-size: 1.6rem;
        line-height: 1.3;
        color: var(--sp-paper);
    }
    .qalqalah-feedback__letters span {
        display: grid;
        place-items: center;
        min-width: 42px;
        height: 42px;
        padding: 0 8px;
        border-radius: 10px;
        background: rgba(233, 185, 110, .1);
        border: 1px solid rgba(233, 185, 110, .22);
    }
    .qalqalah-feedback__status { color: var(--sp-muted); font-size: .85rem; margin: 0 0 8px; }
    .quranlab-recitation__heard {
        display: flex;
        flex-wrap: wrap;
        align-content: flex-start;
        justify-content: center;
        gap: 8px 10px;
        font-family: 'Amiri', serif;
        font-size: 1.2rem;
        color: var(--sp-paper);
        padding: 8px 4px 10px;
        min-height: 2.2em;
        line-height: 1.7;
        text-align: center;
        overflow-wrap: normal;
        word-break: normal;
    }
    .quranlab-heard-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        max-width: 100%;
        padding: 4px 9px;
        border: 1px solid var(--sp-line);
        border-radius: 9px;
        background: rgba(255, 255, 255, .035);
        font-size: clamp(1rem, 1.4vw, 1.3rem);
        line-height: 1.7;
        white-space: nowrap;
    }
    .quranlab-recitation__result strong { color: var(--sp-gold); }
    .quranlab-recitation__result p { color: var(--sp-muted); margin: 6px 0 0; }
    .qalqalah-feedback__note { color: var(--sp-muted); font-size: .8rem; line-height: 1.75; margin-top: 10px; }
    .quranlab-qalqalah-signals { list-style: none; margin: 12px 0 0; padding: 0; }
    .quranlab-qalqalah-signal {
        background: rgba(255, 139, 128, .08);
        border-left: 3px solid var(--sp-danger);
        border-radius: 10px;
        color: var(--sp-paper);
        margin-top: 8px;
        padding: 11px 14px;
        font-size: .85rem;
    }

    .reference-card h4 { color: var(--sp-paper); font-size: .95rem; margin: 0 0 8px; }
    .reference-card .tajweed-colors { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }

    .analyzing-content {
        background: linear-gradient(150deg, rgba(17, 24, 42, .99), rgba(9, 13, 24, .99));
        border: 1px solid rgba(233, 185, 110, .28);
        border-radius: 20px;
        padding: 32px 38px;
        color: var(--sp-paper);
    }
    .analyzing-content h3 { color: var(--sp-paper) !important; font-size: 1.15rem; }
    .analyzing-content p { color: var(--sp-muted); font-size: .85rem; margin-top: 8px; }
    .analyzing-spinner { border-color: rgba(255, 255, 255, .1); border-top-color: var(--sp-gold); }

    @media (max-width: 640px) {
        .verse-info { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .qalqalah-feedback__letters span { min-width: 36px; height: 36px; font-size: 1.3rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .btn-record.recording { animation: none; }
        .btn-primary:hover, .btn-record:hover { transform: none; }
    }
</style>
@endsection

@section('content')
<div class="practice-container">
    <!-- The page title already lives in the portal topbar; the workspace starts
         with the verse so recitation and Qalqalah feedback sit higher. -->
    <!-- Practice Grid -->
    <div class="practice-grid">
        <!-- Practice Verse Card (full row) -->
        <div class="card practice-verse-card practice-verse-wide">
            <h3><i class="fas fa-book-quran"></i> Practice Verse</h3>

            <div class="arabic-size-control">
                <label for="practiceArabicSize">Arabic Text Size</label>
                <input type="range" id="practiceArabicSize" min="2.2" max="4.6" step="0.1" value="3.2" aria-label="Adjust Arabic text size">
                <span class="arabic-size-value" id="practiceArabicSizeValue">3.2rem</span>
            </div>
            
            <div class="verse-arabic" id="ayahArabic">
                <div class="loading">Loading verse...</div>
            </div>

            <div class="verse-info">
                <div class="verse-info-item">
                    <div class="verse-info-label">Surah</div>
                    <div class="verse-info-value" id="surahInfo">---</div>
                </div>
                <div class="verse-info-item">
                    <div class="verse-info-label">Ayah</div>
                    <div class="verse-info-value" id="ayahInfo">---</div>
                </div>
            </div>

            @php
                $practiceSurahs = [
                    1 => 'Al-Fatiha', 2 => 'Al-Baqarah', 3 => "Ali 'Imran", 4 => 'An-Nisa', 5 => "Al-Ma'idah",
                    6 => "Al-An'am", 7 => "Al-A'raf", 8 => 'Al-Anfal', 9 => 'At-Tawbah', 10 => 'Yunus',
                    11 => 'Hud', 12 => 'Yusuf', 13 => "Ar-Ra'd", 14 => 'Ibrahim', 15 => 'Al-Hijr',
                    16 => 'An-Nahl', 17 => 'Al-Isra', 18 => 'Al-Kahf', 19 => 'Maryam', 20 => 'Ta-Ha',
                    21 => 'Al-Anbiya', 22 => 'Al-Hajj', 23 => "Al-Mu'minun", 24 => 'An-Nur', 25 => 'Al-Furqan',
                    26 => "Ash-Shu'ara", 27 => 'An-Naml', 28 => 'Al-Qasas', 29 => "Al-'Ankabut", 30 => 'Ar-Rum',
                    31 => 'Luqman', 32 => 'As-Sajdah', 33 => 'Al-Ahzab', 34 => 'Saba', 35 => 'Fatir',
                    36 => 'Ya-Sin', 37 => 'As-Saffat', 38 => 'Sad', 39 => 'Az-Zumar', 40 => 'Ghafir',
                    41 => 'Fussilat', 42 => 'Ash-Shura', 43 => 'Az-Zukhruf', 44 => 'Ad-Dukhan', 45 => 'Al-Jathiyah',
                    46 => 'Al-Ahqaf', 47 => 'Muhammad', 48 => 'Al-Fath', 49 => 'Al-Hujurat', 50 => 'Qaf',
                    51 => 'Adh-Dhariyat', 52 => 'At-Tur', 53 => 'An-Najm', 54 => 'Al-Qamar', 55 => 'Ar-Rahman',
                    56 => "Al-Waqi'ah", 57 => 'Al-Hadid', 58 => 'Al-Mujadila', 59 => 'Al-Hashr', 60 => 'Al-Mumtahanah',
                    61 => 'As-Saf', 62 => "Al-Jumu'ah", 63 => 'Al-Munafiqun', 64 => 'At-Taghabun', 65 => 'At-Talaq',
                    66 => 'At-Tahrim', 67 => 'Al-Mulk', 68 => 'Al-Qalam', 69 => 'Al-Haqqah', 70 => "Al-Ma'arij",
                    71 => 'Nuh', 72 => 'Al-Jinn', 73 => 'Al-Muzzammil', 74 => 'Al-Muddaththir', 75 => 'Al-Qiyamah',
                    76 => 'Al-Insan', 77 => 'Al-Mursalat', 78 => 'An-Naba', 79 => "An-Nazi'at", 80 => "'Abasa",
                    81 => 'At-Takwir', 82 => 'Al-Infitar', 83 => 'Al-Mutaffifin', 84 => 'Al-Inshiqaq', 85 => 'Al-Buruj',
                    86 => 'At-Tariq', 87 => "Al-A'la", 88 => 'Al-Ghashiyah', 89 => 'Al-Fajr', 90 => 'Al-Balad',
                    91 => 'Ash-Shams', 92 => 'Al-Layl', 93 => 'Ad-Duha', 94 => 'Ash-Sharh', 95 => 'At-Tin',
                    96 => "Al-'Alaq", 97 => 'Al-Qadr', 98 => 'Al-Bayyinah', 99 => 'Az-Zalzalah', 100 => "Al-'Adiyat",
                    101 => "Al-Qari'ah", 102 => 'At-Takathur', 103 => "Al-'Asr", 104 => 'Al-Humazah', 105 => 'Al-Fil',
                    106 => 'Quraysh', 107 => "Al-Ma'un", 108 => 'Al-Kawthar', 109 => 'Al-Kafirun', 110 => 'An-Nasr',
                    111 => 'Al-Masad', 112 => 'Al-Ikhlas', 113 => 'Al-Falaq', 114 => 'An-Nas',
                ];
            @endphp
            <div class="control-buttons verse-picker-row">
                <div class="verse-picker-field">
                    <label for="practiceSurahSelect">Surah</label>
                    <select id="practiceSurahSelect" aria-label="Choose surah">
                        <option value="">Choose surah…</option>
                        @foreach ($practiceSurahs as $practiceSurahNumber => $practiceSurahName)
                            <option value="{{ $practiceSurahNumber }}">{{ $practiceSurahNumber }} · {{ $practiceSurahName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="verse-picker-field">
                    <label for="practiceAyahSelect">Ayah</label>
                    <select id="practiceAyahSelect" disabled aria-label="Choose ayah">
                        <option value="">Choose surah first</option>
                    </select>
                </div>
                <button type="button" class="btn btn-secondary" onclick="loadSelectedVerse()">
                    <i class="fas fa-book-open"></i> Load Verse
                </button>
                <button class="btn btn-primary" onclick="loadNewVerse()">
                    <i class="fas fa-sync-alt"></i> New Verse
                </button>
            </div>
        </div>

        <!-- Combined recitation + Qalqalah practice card -->
        <div class="card practice-recitation-card">
            <div class="recitation-card__header">
                <div>
                    <span class="student-page-eyebrow">RECITATION</span>
                    <h3><i class="fas fa-microphone"></i> Record Your Recitation</h3>
                    <p class="recitation-card__intro">Read the verse aloud, press stop when you finish, then listen back before moving on.</p>
                </div>
            </div>

            <div class="record-cluster">
                <div class="recording-status" id="recordingStatus">Ready to record</div>
                <div class="recording-timer" id="recordingTimer">00:00</div>
                <div class="mic-level-wrap">
                    <div class="mic-level" aria-hidden="true"><span id="micLevelBar"></span></div>
                    <p class="mic-level-label">Mic level — keep it steady in the green/yellow; if it drops, move closer to the mic</p>
                </div>

                <button class="btn-record" id="recordBtn" onclick="toggleRecording()" aria-label="Start a new recording">
                    <i class="fas fa-microphone" id="recordIcon"></i>
                </button>

                <p class="record-helper">
                    Press the microphone to <strong>start a new recording</strong>. A new take replaces the one below &mdash; use
                    <strong>Discard take</strong> first if you want to redo it.
                </p>
            </div>

            <p id="practiceSaveNotice" class="practice-save-notice" role="alert" hidden></p>

            <div class="recitation-playback" id="audioPlayback" style="display: none;">
                <h4 class="playback-heading"><i class="fas fa-check-circle"></i> Your Recording</h4>
                <audio id="audioPlayer" controls class="audio-player"></audio>
                <div class="control-buttons">
                    <button type="button" class="btn btn-secondary" id="replaceRecordingBtn" onclick="deleteRecording()">
                        <i class="fas fa-trash"></i> Discard take
                    </button>
                    <button type="button" class="btn btn-primary" id="retryPracticeSaveBtn" onclick="savePracticeRecording()" hidden>
                        <i class="fas fa-upload"></i> Retry saving
                    </button>
                </div>
            </div>

            <div class="check-result-row" id="checkResultRow" hidden>
                <button type="button" id="checkResultBtn" class="btn btn-secondary check-result-btn" onclick="viewPracticeResult()">
                    <i class="fas fa-chart-column"></i> View result
                </button>
            </div>

            <!-- Qalqalah practice feedback — directly below the verse workspace -->
            <div class="qalqalah-feedback" id="quranLabRecitation" aria-labelledby="quranLabHeading">
                <div class="qalqalah-feedback__top">
                    <h3 class="qalqalah-feedback__title" id="quranLabHeading">
                        <i class="fas fa-wave-square"></i> Qalqalah practice
                    </h3>
                    <span class="quranlab-recitation__badge">For practice</span>
                </div>

                <div class="qalqalah-feedback__row">
                    <span class="qalqalah-feedback__arabic" dir="rtl" lang="ar">القلقلة</span>
                    <span class="qalqalah-feedback__letters" dir="rtl" lang="ar" aria-label="Qalqalah letters">
                        <span>ق</span><span>ط</span><span>ب</span><span>ج</span><span>د</span>
                    </span>
                </div>

                <p class="qalqalah-feedback__status" id="quranLabStatus" role="status" aria-live="polite">Getting your recitation feedback ready…</p>
                <button type="button" class="btn btn-secondary" id="quranLabRetry" hidden disabled>Try loading feedback again</button>
                <p class="qalqalah-feedback__note" id="quranLabRetryHint" hidden>If it keeps failing, check your internet connection and try again in a minute.</p>
                <div class="quranlab-recitation__heard" id="quranLabHeard" dir="rtl" lang="ar" aria-live="polite"></div>
                <div class="quranlab-recitation__result" id="quranLabResult" aria-live="polite"></div>
                <p class="qalqalah-feedback__note">
                    Qalqalah (القلقلة) is the light bounce on ق، ط، ب، ج، د when they have sukun or when you stop on them. Madd (المد) is also checked by how long each vowel is held. These automatic checks are still being evaluated and may miss issues; no warning does not prove the sound was correct. Ask your teacher if unsure.
                </p>
                <div class="quranlab-recitation__debug" id="quranLabDebug" hidden>
                    <button type="button" class="btn btn-secondary" id="quranLabSample" hidden>Play SDK sample clip</button>
                    <pre id="quranLabDiagnosis" hidden></pre>
                </div>
            </div>
        </div>

        <!-- Reference -->
        <div class="card reference-card">
            <h3><i class="fas fa-headphones"></i> Reference</h3>

            <h4 style="margin-bottom: 10px;">
                <i class="fas fa-volume-up"></i> Reference Audio
            </h4>
            <p style="color: var(--sp-muted); margin-bottom: 10px; font-size: .85rem;">Sheikh Mishary Alafasy</p>
            <audio id="referenceAudio" controls class="audio-player"></audio>

            <h4 style="margin: 20px 0 10px;">
                <i class="fas fa-palette"></i> Tajweed Colors
            </h4>
            <div class="tajweed-colors">
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #9e9e9e;"></div>
                    <span>Silent Letter</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #9cad32;"></div>
                    <span>Normal Madd (2)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #f39c12;"></div>
                    <span>Separated Madd (2/4/6)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #e53935;"></div>
                    <span>Connected Madd (4/5)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #7b1f1f;"></div>
                    <span>Necessary Madd (6)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #1f8f45;"></div>
                    <span>Ghunnah / Ikhfa'</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #5bc0eb;"></div>
                    <span>Qalqalah (Echo)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #0f3d91;"></div>
                    <span>Tafkhim (Heavy)</span>
                </div>
            </div>
        </div>
    </div>

<div class="analysis-modal" id="analysisModal" hidden>
    <div class="analysis-modal-panel" role="dialog" aria-modal="true" aria-labelledby="analysisModalTitle">
        <div class="analysis-modal-header">
            <div>
                <span class="student-page-eyebrow">QALQALAH · القلقلة</span>
                <h2 id="analysisModalTitle">Your Qalqalah feedback</h2>
                <p>Listen again to the marked words and practise a clear, light bounce.</p>
            </div>
            <button type="button" class="analysis-modal-close" onclick="closeAnalysisModal()" aria-label="Close results">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="analysis-modal-body">
            <div id="detailedBreakdown" class="analysis-breakdown"></div>
            <div id="analysisResults" class="analysis-results"></div>
        </div>
        <div class="analysis-modal-footer">
            <button type="button" class="btn btn-primary" onclick="closeAnalysisModal()">Close results</button>
        </div>
    </div>
</div>

<!-- Analyzing Overlay -->
<div class="analyzing-overlay" id="analyzingOverlay">
    <div class="analyzing-content">
        <div class="analyzing-spinner"></div>
        <h3 style="color: var(--sp-paper);">Saving your recitation</h3>
        <p style="color: var(--sp-muted);">Saving your recording and preparing your Qalqalah feedback…</p>
    </div>
</div>
@endsection

@section('extra-scripts')
@vite('resources/js/quranlab-recitation.js')
<script>
(function() {
    'use strict';
    
    console.log('=== Practice Page Initializing ===');

    // Global variables
    var currentSurah = null;
    var currentAyah = null;
    var currentAudioUrl = null;
    var mediaRecorder = null;
    var audioChunks = [];
    var recordingTimer = null;
    var recordingSeconds = 0;
    var recordedBlob = null;
    var currentExpectedText = null;
    var currentTajweedText = null;
    var currentQuranLabReport = null;
    var savedPracticeSessionId = null;
    var savedPracticeReport = null;
    var practiceSavePromise = null;
    var micLevelRaf = null;
    var micLevelCtx = null;
    var micLevelAnalyser = null;

    function startMicLevel(stream) {
        try {
            stopMicLevel();
            document.body.classList.add('is-recording-mic');
            var AudioContextClass = window.AudioContext || window.webkitAudioContext;
            micLevelCtx = new AudioContextClass();
            var source = micLevelCtx.createMediaStreamSource(stream);
            micLevelAnalyser = micLevelCtx.createAnalyser();
            micLevelAnalyser.fftSize = 512;
            source.connect(micLevelAnalyser);
            var data = new Uint8Array(micLevelAnalyser.fftSize);
            var bar = document.getElementById('micLevelBar');
            var tick = function() {
                if (!micLevelAnalyser) return;
                micLevelAnalyser.getByteTimeDomainData(data);
                var sum = 0;
                for (var i = 0; i < data.length; i++) {
                    var v = (data[i] - 128) / 128;
                    sum += v * v;
                }
                var rms = Math.sqrt(sum / data.length);
                if (bar) bar.style.width = Math.min(100, Math.round(rms * 220)) + '%';
                micLevelRaf = requestAnimationFrame(tick);
            };
            tick();
        } catch (e) {
            console.warn('Mic level meter unavailable:', e);
        }
    }

    function stopMicLevel() {
        document.body.classList.remove('is-recording-mic');
        if (micLevelRaf) cancelAnimationFrame(micLevelRaf);
        micLevelRaf = null;
        if (micLevelAnalyser) {
            try { micLevelAnalyser.disconnect(); } catch (e) {}
            micLevelAnalyser = null;
        }
        if (micLevelCtx) {
            micLevelCtx.close().catch(function() {});
            micLevelCtx = null;
        }
        var bar = document.getElementById('micLevelBar');
        if (bar) bar.style.width = '0%';
    }

    function renderPracticeQalqalahResult(report, target) {
        if (!target) return;
        target.replaceChildren();

        if (!report || report.status !== 'judged' || !report.result) {
            var unavailable = document.createElement('p');
            unavailable.textContent = report && report.status === 'heard-only'
                ? 'Record one verse at a time to receive Qalqalah feedback.'
                : 'We could not check Qalqalah in this recording' + (report.reason ? ' (' + report.reason + ')' : '') + '. You can still keep your recording.';
            target.appendChild(unavailable);
            return;
        }

        function wordLocation(index) {
            var wordIndex = Number.isInteger(index)
                && Array.isArray(report.result.path_word)
                ? report.result.path_word[index]
                : null;
            return Number.isInteger(wordIndex) && wordIndex >= 0
                ? 'word ' + (wordIndex + 1)
                : 'this part';
        }

        function maddRequiredMinS(item) {
            var acoustic = item.acoustic || {};
            if (Number.isFinite(acoustic.required_min_s)) return acoustic.required_min_s;
            if (Number.isFinite(acoustic.required_counts) && acoustic.required_counts >= 6) return 1.8;
            if (Number.isFinite(acoustic.required_counts) && acoustic.required_counts >= 4) return 1.0;
            return 0.45;
        }

        function maddRequiredMaxS(item) {
            var acoustic = item.acoustic || {};
            if (Number.isFinite(acoustic.required_max_s)) return acoustic.required_max_s;
            if (Number.isFinite(acoustic.required_counts) && acoustic.required_counts >= 4) return 2.5;
            return 1.25;
        }

        function maddHoldText(item) {
            var acoustic = item.acoustic || {};
            var heldS = acoustic.available === false ? 0 : acoustic.held_s;
            if (!Number.isFinite(heldS)) return '';
            if (item.verdict_reason === 'too_long') {
                return ' (held ' + heldS.toFixed(2) + 's, max '
                    + maddRequiredMaxS(item).toFixed(2) + 's)';
            }
            return ' (held ' + heldS.toFixed(2) + 's, needs at least '
                + maddRequiredMinS(item).toFixed(2) + 's)';
        }

        function maddIssueLabel(item) {
            if (item.verdict_reason === 'missed') return 'missed';
            if (item.verdict_reason === 'too_long') return 'too long';
            return 'too short';
        }

        function arabicWordAt(index) {
            var wordIndex = Number.isInteger(index)
                && Array.isArray(report.result.path_word)
                ? report.result.path_word[index]
                : null;
            var plain = (currentExpectedText || currentTajweedText || '')
                .replace(/<[^>]*>/g, ' ')
                .replace(/[﴿﴾۝]/g, ' ');
            var words = plain.split(/\s+/).filter(function(word) {
                return word.length > 0 && !/^[\u0660-\u0669\d]+$/.test(word);
            });
            return Number.isInteger(wordIndex) && words[wordIndex]
                ? words[wordIndex]
                : wordLocation(index);
        }

        function addSection(title, summary, entries) {
            var section = document.createElement('section');
            var heading = document.createElement('h3');
            var message = document.createElement('p');
            heading.textContent = title;
            message.textContent = summary;
            section.append(heading, message);

            if (entries.length) {
                var list = document.createElement('ul');
                list.className = 'quranlab-qalqalah-signals';
                entries.forEach(function(text) {
                    var entry = document.createElement('li');
                    entry.className = 'quranlab-qalqalah-signal';
                    entry.textContent = text;
                    list.appendChild(entry);
                });
                section.appendChild(list);
            }

            target.appendChild(section);
        }

        var qalqalah = Array.isArray(report.result.qalqalah) ? report.result.qalqalah : [];
        var qalqalahLocations = qalqalah.filter(function(item) {
            return item && Number.isInteger(item.i);
        });
        var qalqalahPassed = qalqalahLocations.filter(function(item) {
            return item.verdict === 'pass';
        });
        var qalqalahFindings = qalqalahLocations.filter(function(item) {
            return item.verdict === 'weak' || (item.flagged && item.flagged.strict === true);
        });
        var qalqalahChecked = qalqalahLocations.filter(function(item) {
            return item.verdict === 'pass' || item.verdict === 'weak' || Number.isFinite(item.p_burst);
        });
        var qalqalahUnchecked = qalqalahLocations.length - qalqalahPassed.length - qalqalahFindings.length;
        var qalqalahSummary = report.check_status?.qalqalah === 'off'
            ? 'Qalqalah feedback is not available for this recitation.'
            : !qalqalahLocations.length
                ? 'No Qalqalah places were available to check in this verse.'
                : !qalqalahChecked.length
                    ? 'We could not check the Qalqalah sound in this take. Try recording again.'
                    : qalqalahFindings.length
                        ? 'Weak or missing Qalqalah bounce detected in ' + qalqalahFindings.length + ' place(s).'
                        : qalqalahPassed.length === qalqalahLocations.length
                            ? 'We checked ' + qalqalahPassed.length + ' Qalqalah place(s) and detected the release bounce.'
                            : qalqalahPassed.length
                                ? 'We detected the Qalqalah bounce in ' + qalqalahPassed.length + ' place(s).'
                                : 'We checked ' + qalqalahChecked.length + ' Qalqalah place(s), but did not flag one. This does not confirm every bounce was correct.';
        if (qalqalahUnchecked > 0 && qalqalahLocations.length > qalqalahChecked.length) {
            qalqalahSummary += ' Some other places could not be checked.';
        } else if (qalqalahUnchecked > 0 && !qalqalahFindings.length && !qalqalahPassed.length) {
            qalqalahSummary += ' Some places could not be acoustically checked.';
        }
        var qalqalahEntries = qalqalahFindings.map(function(item) {
            return 'Weak or missing Qalqalah bounce detected near ' + arabicWordAt(item.i) + '. Listen again for a clear, light bounce (قلقلة) before the next sound.';
        });
        addSection('Qalqalah', qalqalahSummary, qalqalahEntries);

        var maddItems = (report.result.madd && Array.isArray(report.result.madd.items))
            ? report.result.madd.items.filter(function(item) { return item && Number.isInteger(item.i); })
            : [];
        var ghunnahItems = Array.isArray(report.result.ghunnah)
            ? report.result.ghunnah.filter(function(item) { return item && Number.isInteger(item.i); })
            : [];
        if (maddItems.length || ghunnahItems.length) {
            var maddPassed = maddItems.filter(function(item) { return item.verdict === 'pass'; });
            var maddFindings = maddItems.filter(function(item) {
                return item.verdict === 'weak' || (item.flagged && item.flagged.strict === true);
            });
            var ghunnahPassed = ghunnahItems.filter(function(item) { return item.verdict === 'pass'; });
            var ghunnahFindings = ghunnahItems.filter(function(item) {
                return item.verdict === 'weak' || (item.flagged && item.flagged.strict === true);
            });
            var maddChecked = maddItems.filter(function(item) {
                return item.verdict === 'pass' || item.verdict === 'weak' || Number.isFinite(item.ratio);
            });
            var maddTotal = maddItems.filter(function(item) { return item.verdict_reason !== 'lazim_disabled'; }).length
                + ghunnahItems.length;
            var maddBadWords = maddFindings
                .map(function(item) { return arabicWordAt(item.i) + ' (Madd - ' + maddIssueLabel(item) + ')'; })
                .concat(ghunnahFindings.map(function(item) {
                    return arabicWordAt(item.i) + ' (' + (item.rule || 'Ghunnah') + ' - ' + maddIssueLabel(item) + ')';
                }))
                .filter(function(text, index, arr) { return arr.indexOf(text) === index; });
            var detectedHolds = maddPassed.concat(ghunnahPassed)
                .filter(function(item) { return item.acoustic && Number.isFinite(item.acoustic.held_s); })
                .map(function(item) { return arabicWordAt(item.i) + ' ' + item.acoustic.held_s.toFixed(2) + 's'; });
            var maddSummary = report.check_status?.madd === 'off'
                ? 'Madd feedback is not available for this recitation.'
                : !maddChecked.length && !ghunnahItems.length
                    ? 'We could not measure the Madd length in this take. Try recording again.'
                    : 'Accurate: ' + (maddPassed.length + ghunnahPassed.length) + '/' + maddTotal
                        + '. Issues: '
                        + (maddBadWords.length ? maddBadWords.join(', ') : 'none')
                        + '. Detected holds: ' + (detectedHolds.length ? detectedHolds.join(', ') : 'none') + '.';
            var maddEntries = maddFindings.map(function(item) {
                if (item.verdict_reason === 'missed') {
                    var heldPart = item.acoustic && Number.isFinite(item.acoustic.held_s) && item.acoustic.available !== false
                        ? ' (held ' + item.acoustic.held_s.toFixed(2) + 's, needs at least ' + maddRequiredMinS(item).toFixed(2) + 's)'
                        : ' (needs at least ' + maddRequiredMinS(item).toFixed(2) + 's)';
                    return 'Missed Madd near ' + arabicWordAt(item.i) + heldPart + ' — hold the vowel for its full count.';
                }
                return item.verdict_reason === 'too_long'
                    ? 'Madd held too long near ' + arabicWordAt(item.i) + maddHoldText(item) + ' — shorten it to the required count.'
                    : 'Madd too short near ' + arabicWordAt(item.i) + maddHoldText(item) + ' — hold the vowel slightly longer.';
            }).concat(ghunnahFindings.map(function(item) {
                var rule = item.rule || 'Ghunnah';
                if (item.verdict_reason === 'missed') {
                    var ghHeldPart = item.acoustic && Number.isFinite(item.acoustic.held_s) && item.acoustic.available !== false
                        ? ' (held ' + item.acoustic.held_s.toFixed(2) + 's, needs at least 0.45s)'
                        : ' (needs at least 0.45s)';
                    return 'Missed ' + rule + ' near ' + arabicWordAt(item.i) + ghHeldPart + ' — hold the nasal sound for 2 harakah.';
                }
                var held = item.acoustic && Number.isFinite(item.acoustic.held_s)
                    ? item.acoustic.held_s.toFixed(2) : '?';
                return item.verdict_reason === 'too_long'
                    ? rule + ' held too long near ' + arabicWordAt(item.i) + ' (held ' + held + 's, max ' + ((item.acoustic && Number.isFinite(item.acoustic.required_max_s)) ? item.acoustic.required_max_s.toFixed(2) : '1.35') + 's) — shorten the nasal hold.'
                    : rule + ' too short near ' + arabicWordAt(item.i) + ' (held ' + held + 's, needs at least 0.45s) — hold the nasal sound for 2 harakah.';
            })).filter(function(text, index, arr) { return arr.indexOf(text) === index; });
            addSection('Madd & Ghunnah', maddSummary, maddEntries);
        }

    }

    function openAnalysisModal() {
        var modal = document.getElementById('analysisModal');
        if (!modal) return;
        modal.hidden = false;
        document.body.classList.add('analysis-modal-open');
    }

    function closeAnalysisModal() {
        var modal = document.getElementById('analysisModal');
        if (!modal) return;
        modal.hidden = true;
        document.body.classList.remove('analysis-modal-open');
    }

    window.openAnalysisModal = openAnalysisModal;
    window.closeAnalysisModal = closeAnalysisModal;

    var quranLabAnalysisPromise = null;
    var practiceDeleteUrlTemplate = @json(route('student.practice.destroy', ['practiceSession' => '__PRACTICE_SESSION_ID__']));

    // Load random verse on page load
    document.addEventListener('DOMContentLoaded', function() {
        initArabicSizeControl();
        initVersePicker();
        console.log('DOM Content Loaded');
        console.log('Starting to load verse...');
        loadNewVerse();
    });

    function initArabicSizeControl() {
        var slider = document.getElementById('practiceArabicSize');
        var valueEl = document.getElementById('practiceArabicSizeValue');
        if (!slider || !valueEl) return;

        var savedSize = localStorage.getItem('practiceArabicSizeRem');
        var initial = savedSize ? parseFloat(savedSize) : parseFloat(slider.value);
        if (!isNaN(initial)) {
            slider.value = initial.toFixed(1);
            document.documentElement.style.setProperty('--practice-arabic-size', initial.toFixed(1) + 'rem');
            valueEl.textContent = initial.toFixed(1) + 'rem';
        }

        slider.addEventListener('input', function() {
            var size = parseFloat(this.value);
            if (isNaN(size)) return;
            document.documentElement.style.setProperty('--practice-arabic-size', size.toFixed(1) + 'rem');
            valueEl.textContent = size.toFixed(1) + 'rem';
            localStorage.setItem('practiceArabicSizeRem', size.toFixed(1));
        });
    }

    // Ayah counts per surah (standard Madani mushaf; sum 6236).
    var PRACTICE_SURAH_AYAH_COUNTS = [7,286,200,176,120,165,206,75,129,109,123,111,43,52,99,128,111,110,98,135,112,78,118,64,77,227,93,88,69,60,34,30,73,54,45,83,182,88,75,85,54,53,89,59,37,35,38,29,18,45,60,49,62,55,78,96,29,22,24,13,14,11,11,18,12,12,30,52,52,44,28,28,20,56,40,31,50,40,46,42,29,19,36,25,22,17,19,26,30,20,15,21,11,8,8,19,5,8,8,11,11,8,3,9,5,4,7,3,6,3,5,4,5,6];

    function populateAyahOptions(surahNumber, selectedAyah) {
        var ayahSelect = document.getElementById('practiceAyahSelect');
        if (!ayahSelect) return;
        var count = surahNumber ? (PRACTICE_SURAH_AYAH_COUNTS[Number(surahNumber) - 1] || 0) : 0;
        ayahSelect.innerHTML = '';
        if (!count) {
            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Choose surah first';
            ayahSelect.appendChild(placeholder);
            ayahSelect.disabled = true;
            return;
        }
        for (var i = 1; i <= count; i++) {
            var option = document.createElement('option');
            option.value = String(i);
            option.textContent = 'Ayah ' + i;
            ayahSelect.appendChild(option);
        }
        ayahSelect.disabled = false;
        if (selectedAyah) ayahSelect.value = String(selectedAyah);
    }

    function syncVersePicker(surahNumber, ayahNumber) {
        var surahSelect = document.getElementById('practiceSurahSelect');
        if (surahSelect && surahNumber) surahSelect.value = String(surahNumber);
        populateAyahOptions(surahNumber, ayahNumber);
    }

    function initVersePicker() {
        var surahSelect = document.getElementById('practiceSurahSelect');
        if (!surahSelect) return;
        surahSelect.addEventListener('change', function() {
            populateAyahOptions(this.value || null, null);
        });
    }

    function loadSelectedVerse() {
        var surahSelect = document.getElementById('practiceSurahSelect');
        var ayahSelect = document.getElementById('practiceAyahSelect');
        if (!surahSelect || !surahSelect.value) {
            alert('Choose a surah first.');
            return;
        }
        loadVerse(surahSelect.value, ayahSelect && ayahSelect.value ? ayahSelect.value : null);
    }

    function loadNewVerse() {
        loadVerse(null, null);
    }

    function loadVerse(surahNumber, ayahNumber) {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            alert('Stop your recording before loading another verse.');
            return;
        }
        console.log('=== loadVerse() called ===', surahNumber, ayahNumber);

        console.log('Step 1: Show loading state');
        document.getElementById('ayahArabic').innerHTML = '<div class="loading">Loading verse...</div>';
        document.getElementById('surahInfo').textContent = '---';
        document.getElementById('ayahInfo').textContent = '---';

        var verseUrl = '{{ route("student.practice.verse") }}';
        var verseParams = [];
        if (surahNumber) verseParams.push('surah_number=' + encodeURIComponent(surahNumber));
        if (ayahNumber) verseParams.push('ayah_number=' + encodeURIComponent(ayahNumber));
        if (verseParams.length) verseUrl += '?' + verseParams.join('&');

        console.log('Step 2: Fetch verse from backend QDC endpoint');
        fetch(verseUrl, {
            headers: {
                'Accept': 'application/json'
            }
        })
                .then(function(response) {
                    console.log('Step 3: Verse response received, status:', response.status);
                    if (!response.ok) {
                        throw new Error('Practice verse API failed: ' + response.status);
                    }
                    return response.json();
                })
                .then(function(payload) {
                    console.log('Step 4: Verse payload parsed:', payload);

                    if (!payload.success || !payload.verse) {
                        throw new Error(payload.message || 'Practice verse API returned invalid payload');
                    }

                    var verse = payload.verse;
                    currentSurah = verse.surahNumber;
                    currentAyah = verse.ayahNumber;
                    currentAudioUrl = verse.audio || null;
                    currentExpectedText = (verse.textPlain || '').trim();
                    currentTajweedText = (verse.textTajweed || '').trim();

                    document.getElementById('ayahArabic').innerHTML = verse.textTajweed || verse.textPlain || '';
                    document.getElementById('surahInfo').textContent = verse.surahNameEnglish + (verse.surahNameArabic ? ' (' + verse.surahNameArabic + ')' : '');
                    document.getElementById('ayahInfo').textContent = 'Ayah ' + verse.ayahNumber;
                    syncVersePicker(verse.surahNumber, verse.ayahNumber);

                    if (!currentExpectedText) {
                        currentExpectedText = (document.getElementById('ayahArabic').textContent || '').trim();
                    }

                    if (currentAudioUrl) {
                        document.getElementById('referenceAudio').src = currentAudioUrl;
                        console.log('Step 5: Audio URL set:', currentAudioUrl);
                    } else {
                        document.getElementById('referenceAudio').removeAttribute('src');
                        console.warn('No audio available for this ayah');
                    }

                    console.log('=== Verse loaded successfully! ===');
                })
                .catch(function(error) {
                    console.error('ERROR in loadNewVerse:', error);
                    console.error('Error message:', error.message);
                    console.error('Error stack:', error.stack);
                    
                    var errorDiv = document.createElement('div');
                    errorDiv.className = 'error';
                    errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Failed to load verse. Please try again.<br><small>' + error.message + '</small>';
                    
                    document.getElementById('ayahArabic').innerHTML = '';
                    document.getElementById('ayahArabic').appendChild(errorDiv);
                });
    }

    window.loadNewVerse = loadNewVerse;
    window.loadSelectedVerse = loadSelectedVerse;

    function toggleRecording() {
        console.log('toggleRecording() called');
        if (savedPracticeSessionId) {
            alert('Delete the saved take before recording another one.');
            return;
        }
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            stopRecording();
        } else {
            navigator.mediaDevices.getUserMedia({
            audio: {
                // Keep echo cancellation (loudspeaker echo), but disable
                // noise suppression + AGC: they pump the gain down after a
                // loud start and swallow quiet vowel tails, which corrupts
                // duration measurement.
                echoCancellation: true,
                noiseSuppression: false,
                autoGainControl: false,
                sampleRate: 44100
            }
        })
        .then(async function(stream) {
            console.log('Microphone access granted');
            startMicLevel(stream);

            recordedBlob = null;
            currentQuranLabReport = null;
            if (window.QuranLabRecitation) {
                window.QuranLabRecitation.clear();
                quranLabAnalysisPromise = window.QuranLabRecitation.start(stream, {
                    surah: Number(currentSurah),
                    ayahFrom: Number(currentAyah),
                    ayahTo: Number(currentAyah),
                    expectedText: currentExpectedText || '',
                    tajweedText: currentTajweedText || ''
                }).then(function(report) {
                    if (report) currentQuranLabReport = report;
                });
            }
            
            var mimeType = 'audio/webm;codecs=opus';
            if (!MediaRecorder.isTypeSupported(mimeType)) {
                mimeType = 'audio/webm';
                console.log('Using fallback MIME type:', mimeType);
            }
            
            mediaRecorder = new MediaRecorder(stream, { mimeType: mimeType });
            audioChunks = [];
            recordingSeconds = 0;
            
            mediaRecorder.ondataavailable = function(event) {
                if (event.data.size > 0) {
                    audioChunks.push(event.data);
                }
            };
            
            mediaRecorder.onstop = function() {
                console.log('Recording stopped');
                var audioBlob = new Blob(audioChunks, { type: mimeType });
                recordedBlob = audioBlob;
                
                var audioUrl = URL.createObjectURL(audioBlob);
                var audioPlayer = document.getElementById('audioPlayer');
                audioPlayer.src = audioUrl;
                
                document.getElementById('audioPlayback').style.display = 'block';
                var replaceRecordingBtn = document.getElementById('replaceRecordingBtn');
                if (replaceRecordingBtn) replaceRecordingBtn.disabled = true;
                var recordButton = document.getElementById('recordBtn');
                if (recordButton) recordButton.disabled = true;
                
                stream.getTracks().forEach(function(track) {
                    track.stop();
                });
                savePracticeRecording();
            };
            
            mediaRecorder.start(1000);
            
            document.getElementById('recordBtn').classList.add('recording');
            document.getElementById('recordIcon').className = 'fas fa-stop';
            document.getElementById('recordingStatus').textContent = 'Recording in progress...';
            document.getElementById('recordingStatus').classList.add('active');
            
            recordingTimer = setInterval(function() {
                recordingSeconds++;
                var minutes = Math.floor(recordingSeconds / 60).toString();
                var seconds = (recordingSeconds % 60).toString();
                if (minutes.length < 2) minutes = '0' + minutes;
                if (seconds.length < 2) seconds = '0' + seconds;
                document.getElementById('recordingTimer').textContent = minutes + ':' + seconds;
            }, 1000);
            
            console.log('Recording started');
        })
        .catch(function(error) {
            console.error('Error starting recording:', error);
            alert('Allow microphone access in your browser to record your recitation.');
        });
        }
    }

    window.toggleRecording = toggleRecording;

    function stopRecording() {
        console.log('stopRecording() called');
        stopMicLevel();
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
            if (window.QuranLabRecitation) {
                quranLabAnalysisPromise = window.QuranLabRecitation.stop().then(function(report) {
                    currentQuranLabReport = report;
                    renderPracticeQalqalahResult(
                        report,
                        document.getElementById('quranLabResult')
                    );
                    return report;
                }).catch(function(error) {
                    console.error('Quran Lab check failed:', error);
                    return null;
                });
            }
            clearInterval(recordingTimer);
            
            document.getElementById('recordBtn').classList.remove('recording');
            document.getElementById('recordIcon').className = 'fas fa-microphone';
            document.getElementById('recordingStatus').textContent = 'Saving your recording…';
            document.getElementById('recordingStatus').classList.remove('active');
            document.getElementById('recordBtn').disabled = true;
        }
    }

    window.stopRecording = stopRecording;

    async function deleteRecording() {
        if (practiceSavePromise) return;
        var savedSessionId = savedPracticeSessionId;
        if (savedSessionId && !window.confirm('Delete this saved recording and its feedback? This cannot be undone.')) {
            return;
        }

        var replaceButton = document.getElementById('replaceRecordingBtn');
        if (replaceButton) replaceButton.disabled = true;
        try {
            if (savedSessionId) {
                var deleteUrl = practiceDeleteUrlTemplate.replace(
                    '__PRACTICE_SESSION_ID__',
                    encodeURIComponent(savedSessionId)
                );
                var deleteResponse = await fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                var deletePayload = await deleteResponse.json();
                if (!deleteResponse.ok || !deletePayload.success) {
                    throw new Error(deletePayload.message || 'We could not delete this saved take.');
                }
            }

            var audioPlayback = document.getElementById('audioPlayback');
            if (audioPlayback) audioPlayback.style.display = 'none';
            var audioPlayer = document.getElementById('audioPlayer');
            if (audioPlayer && audioPlayer.src) {
                if (audioPlayer.src.indexOf('blob:') === 0) URL.revokeObjectURL(audioPlayer.src);
                audioPlayer.removeAttribute('src');
                audioPlayer.load();
            }

            closeAnalysisModal();
            document.getElementById('checkResultRow').hidden = true;
            document.getElementById('practiceSaveNotice').hidden = true;
            document.getElementById('retryPracticeSaveBtn').hidden = true;
            document.getElementById('analysisResults').replaceChildren();
            document.getElementById('quranLabResult').replaceChildren();
            document.getElementById('recordingTimer').textContent = '00:00';
            document.getElementById('recordingStatus').textContent = savedSessionId
                ? 'Saved take deleted. Press the microphone to record again.'
                : 'Take discarded. Press the microphone to record again.';
            document.getElementById('recordBtn').disabled = false;
            recordedBlob = null;
            audioChunks = [];
            currentQuranLabReport = null;
            savedPracticeSessionId = null;
            savedPracticeReport = null;
            quranLabAnalysisPromise = null;
            if (window.QuranLabRecitation) window.QuranLabRecitation.clear();
        } catch (error) {
            console.error('Practice recording deletion failed:', error);
            if (replaceButton) replaceButton.disabled = false;
            alert('We could not delete this saved take. It has not been cleared from this page.');
        }
    }

    window.deleteRecording = deleteRecording;

    function showAnalysisError() {
        var status = document.getElementById('recordingStatus');
        status.textContent = 'Could not save this take. Your recording is still here.';
        status.classList.remove('active');

        var saveNotice = document.getElementById('practiceSaveNotice');
        saveNotice.textContent = 'Your recording could not be saved. It is still on this page. Choose “Retry saving” or discard it.';
        saveNotice.hidden = false;

        var replaceButton = document.getElementById('replaceRecordingBtn');
        if (replaceButton) {
            replaceButton.textContent = 'Discard this take';
            replaceButton.disabled = false;
        }

        var retryButton = document.getElementById('retryPracticeSaveBtn');
        if (retryButton) {
            retryButton.hidden = false;
            retryButton.disabled = false;
        }

        document.getElementById('recordBtn').disabled = true;
        // The result button is only for saved takes — showing it after a failed
        // save contradicts the status and the retry notice.
        var checkResultRow = document.getElementById('checkResultRow');
        if (checkResultRow) checkResultRow.hidden = true;

        var inlineResult = document.getElementById('quranLabResult');
        if (inlineResult) {
            renderPracticeQalqalahResult(currentQuranLabReport || {
                status: 'unavailable',
                reason: null
            }, inlineResult);
        }
    }

    function savePracticeRecording() {
        if (practiceSavePromise) return practiceSavePromise;
        if (savedPracticeSessionId) {
            viewPracticeResult();
            return Promise.resolve();
        }
        if (!recordedBlob) {
            showAnalysisError();
            return Promise.resolve();
        }

        practiceSavePromise = saveCurrentPracticeAttempt().finally(function() {
            practiceSavePromise = null;
        });
        return practiceSavePromise;
    }

    async function saveCurrentPracticeAttempt() {
        var overlay = document.getElementById('analyzingOverlay');
        var replaceButton = document.getElementById('replaceRecordingBtn');
        var retryButton = document.getElementById('retryPracticeSaveBtn');
        var saveNotice = document.getElementById('practiceSaveNotice');
        overlay.classList.add('show');
        document.getElementById('recordingStatus').textContent = 'Saving your recording…';
        document.getElementById('recordingStatus').classList.remove('active');
        if (saveNotice) saveNotice.hidden = true;
        if (replaceButton) replaceButton.disabled = true;
        if (retryButton) {
            retryButton.hidden = true;
            retryButton.disabled = true;
        }

        try {
            if (quranLabAnalysisPromise) await quranLabAnalysisPromise;
            if (!currentQuranLabReport && window.QuranLabRecitation) {
                currentQuranLabReport = window.QuranLabRecitation.getReport();
            }

            var formData = new FormData();
            formData.append('audio_file', recordedBlob, 'recording.webm');
            formData.append('surah_number', currentSurah);
            formData.append('ayah_number', currentAyah);
            formData.append('transcription', currentQuranLabReport && currentQuranLabReport.heard_text || '');
            formData.append('quranlab_analysis', currentQuranLabReport ? JSON.stringify(currentQuranLabReport) : '');

            var response = await fetch('{{ route("student.practice.submit") }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: formData
            });
            var payload = await response.json();
            if (!response.ok || !payload.success || !payload.practice_session_id) {
                throw new Error(payload.message || 'The practice recording could not be saved.');
            }

            savedPracticeSessionId = payload.practice_session_id;
            savedPracticeReport = payload.analysis || currentQuranLabReport || {
                status: 'unavailable',
                reason: null
            };
            if (saveNotice) saveNotice.hidden = true;
            if (retryButton) retryButton.hidden = true;
            if (replaceButton) {
                replaceButton.textContent = 'Delete saved take';
                replaceButton.disabled = false;
            }
            document.getElementById('recordBtn').disabled = true;
            document.getElementById('recordingStatus').textContent = 'Saved. Review your recording and feedback below.';
            displayAnalysisResults(savedPracticeReport);
        } catch (error) {
            console.error('Practice save failed:', error);
            showAnalysisError();
        } finally {
            overlay.classList.remove('show');
            if (retryButton) retryButton.disabled = false;
        }
    }

    window.savePracticeRecording = savePracticeRecording;

    function displayAnalysisResults(report) {
        var results = document.getElementById('analysisResults');
        if (!results) return;
        results.replaceChildren();
        renderPracticeQalqalahResult(report || {
            status: 'unavailable',
            reason: null
        }, results);
        var checkResultRow = document.getElementById('checkResultRow');
        if (checkResultRow) checkResultRow.hidden = false;
        openAnalysisModal();
    }

    window.displayAnalysisResults = displayAnalysisResults;
    window.viewPracticeResult = function() {
        displayAnalysisResults(savedPracticeReport || currentQuranLabReport || {
            status: 'unavailable',
            reason: null
        });
    };

    console.log('=== Practice page initialization complete ===');
    console.log('Available functions:', Object.keys(window).filter(function(key) {
        return typeof window[key] === 'function' && (
            key === 'loadNewVerse' || 
            key === 'toggleRecording' ||
            key === 'deleteRecording' ||
            key === 'savePracticeRecording' ||
            key === 'viewPracticeResult'
        );
    }));

})();
</script>
@endsection
