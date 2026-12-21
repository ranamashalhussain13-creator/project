@extends('layouts.site-layout')

@section('title', 'YouTube Downloader | Mashal Studio')
@section('meta_description', 'Analyseer openbare YouTube-video’s en download beschikbare MP4-resoluties of MP3-audio.')

@push('styles')
<style>
/* Mashal Studio — clean responsive downloader system */
.ytd-page{--gold:#d5ad82;--gold-hi:#f2d8b8;--text:#f7f2ec;--muted:#a99b8c;--line:rgba(222,190,157,.16);position:relative;isolation:isolate;min-height:calc(100vh - 78px);padding:clamp(34px,5vw,76px) 22px 84px;overflow:hidden;color:var(--text);background:radial-gradient(ellipse at 50% -18%,rgba(170,119,76,.22),transparent 42rem),radial-gradient(ellipse at 4% 42%,rgba(111,79,56,.12),transparent 32rem),linear-gradient(180deg,#0b0b0d 0%,#11100f 54%,#0b0b0d 100%)}
.ytd-page:before{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;opacity:.14;background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:64px 64px;mask-image:linear-gradient(#000,transparent 75%)}
.ytd-wrap{width:min(100%,1080px);margin:0 auto}
.ytd-platformbar{display:flex;align-items:center;justify-content:center;gap:18px;width:max-content;max-width:100%;margin:0 auto 34px;padding:12px 18px;border:1px solid var(--line);border-radius:16px;background:rgba(28,24,21,.78);box-shadow:0 16px 42px #0005;backdrop-filter:blur(16px)}
.ytd-platformbar svg{display:block;width:112px;height:28px}.ytd-brand-tags{display:flex;gap:7px}.ytd-brand-tags span{padding:6px 9px;border:1px solid var(--line);border-radius:7px;color:#e5c7a8;background:#ffffff08;font-size:9px;font-weight:850;letter-spacing:.1em}
.ytd-hero{max-width:820px;margin:0 auto 34px;text-align:center}
.ytd-pill{display:inline-flex;align-items:center;gap:9px;padding:8px 13px;border:1px solid rgba(213,173,130,.26);border-radius:99px;background:rgba(213,173,130,.08);color:#e6c6a4;font-size:9px;font-weight:850;letter-spacing:.19em}
.ytd-pill:before{content:"";width:6px;height:6px;border-radius:50%;background:var(--gold);box-shadow:0 0 12px #d5ad82aa}
.ytd-title{margin:22px 0 15px;color:#faf6f0!important;font-family:Georgia,'Times New Roman',serif;font-size:clamp(48px,7.5vw,82px);font-weight:500;letter-spacing:-.065em;line-height:.98}
.ytd-title span{color:var(--gold-hi);background:linear-gradient(110deg,#f6dfc4,#c28d61 75%);background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent;font-style:italic}
.ytd-sub{max-width:650px;margin:0 auto;color:#b5a99c;font-size:14px;line-height:1.85}
.ytd-panel,.ytd-page .yd-howto{position:relative;max-width:980px;margin:0 auto;padding:clamp(22px,3.8vw,38px);border:1px solid var(--line)!important;border-radius:24px!important;background:linear-gradient(145deg,rgba(34,29,25,.97),rgba(19,17,15,.98))!important;box-shadow:0 26px 80px #0006,inset 0 1px #fff1!important;color:var(--text)}
.ytd-panel:before{content:"";position:absolute;top:0;left:16%;right:16%;height:1px;background:linear-gradient(90deg,transparent,#e9c49c,transparent)}
.ytd-panel h2,.ytd-panel h3,.ytd-video-meta h3,.yd-title,.yd-howto h2{color:#f5eadd!important;font-family:Georgia,'Times New Roman',serif!important;font-weight:500!important;letter-spacing:-.03em}
.ytd-panel h2{font-size:clamp(25px,3vw,34px)!important}
.ytd-inputrow{display:flex;gap:9px;align-items:stretch}
.ytd-input{box-sizing:border-box;min-width:0;flex:1;height:60px;padding:0 17px;border:1px solid rgba(222,190,157,.2)!important;border-radius:13px!important;background:#100e0d!important;color:#fff8f0!important;font-size:14px;box-shadow:inset 0 1px 5px #0005;transition:border-color .2s,box-shadow .2s}
.ytd-input::placeholder{color:#887b6f}.ytd-input:focus{border-color:var(--gold)!important;box-shadow:0 0 0 4px #d5ad8220!important;outline:none}
.ytd-utility,.ytd-btn{display:inline-flex;align-items:center;justify-content:center;min-height:60px;padding:0 19px;border-radius:13px;font-size:12px;font-weight:850;white-space:nowrap;cursor:pointer;transition:transform .2s,filter .2s,border-color .2s}
.ytd-utility{border:1px solid var(--line);background:linear-gradient(145deg,#30261f,#211a16);color:#e6d4c2}.ytd-utility:hover{border-color:#d5ad82;color:#fff}
.ytd-btn{border:1px solid #f0d2b077;background:linear-gradient(125deg,#f0d0aa,#c18a5a 60%,#96613d);color:#1b120c;box-shadow:0 9px 26px #8d5b3438}.ytd-btn:hover,.yd-download:hover{filter:brightness(1.08);transform:translateY(-2px)}.ytd-btn:disabled,.yd-download:disabled{opacity:.55;cursor:wait;transform:none}
.ytd-hint{margin:12px 2px 0;color:#a39281;font-size:11px;line-height:1.75}.ytd-error{display:none;margin-top:15px;padding:14px 16px;border:1px solid #dc77704d;border-radius:13px;background:#9b393322;color:#ffc0b7;font-size:12px;line-height:1.6}.ytd-error.show{display:block}
.ytd-info{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px;margin:18px auto 24px}.ytd-info article{position:relative;overflow:hidden;min-height:105px;padding:19px;border:1px solid var(--line);border-radius:17px;background:linear-gradient(145deg,#241d18,#171310);box-shadow:0 12px 30px #0002}.ytd-info article:after{content:"";position:absolute;right:-28px;bottom:-38px;width:100px;height:100px;border:1px solid #d5ad8222;border-radius:50%}.ytd-info strong{display:flex;align-items:center;gap:9px;margin-bottom:8px;color:#f0dfcc;font-size:13px}.ytd-info strong:before{content:"";width:7px;height:7px;border-radius:50%;background:var(--gold);box-shadow:0 0 12px #d5ad8277}.ytd-info span,.ytd-faq p{color:#ad9c8b;font-size:11px;line-height:1.75}
.ytd-result{display:none;margin-top:25px;padding-top:24px;border-top:1px solid var(--line)}.ytd-result.show{display:block}.yd-card{display:grid;grid-template-columns:minmax(0,1.08fr) minmax(300px,.92fr);gap:14px 24px;align-items:start}.yd-video-image{position:relative;grid-column:1;grid-row:1 / span 4;overflow:hidden;aspect-ratio:16/9;border:1px solid var(--line);border-radius:17px;background:#171310;box-shadow:0 16px 42px #0005}.yd-video-image img{width:100%;height:100%;object-fit:cover}.yd-play{position:absolute;top:50%;left:50%;display:grid;width:58px;height:58px;place-items:center;transform:translate(-50%,-50%);border:1px solid #fff6;border-radius:50%;background:#130f0bcc;color:#fff;font-size:20px;backdrop-filter:blur(8px)}
.yd-title{grid-column:2;grid-row:1;margin:0;font-size:clamp(21px,2.4vw,29px);line-height:1.25}.yd-stats{grid-column:2;grid-row:2;display:flex;flex-wrap:wrap;gap:7px}.yd-stat{padding:7px 10px;border:1px solid var(--line);border-radius:99px;background:#ffffff08;color:#dfc7ad;font-size:11px}
.yd-select-wrap{position:relative;grid-column:2;grid-row:3;display:block}.yd-select-wrap select{appearance:none;width:100%;height:58px;padding:0 45px 0 16px;border:1px solid var(--line);border-radius:13px;background:#100e0d;color:#f4e7d8;font-size:15px;font-weight:750}.yd-chevron{position:absolute;top:50%;right:17px;transform:translateY(-50%);color:var(--gold-hi);pointer-events:none}
.yd-download-card{grid-column:2;grid-row:4;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px;border:1px solid var(--line);border-radius:14px;background:linear-gradient(120deg,#2b2119,#1c1511)}.yd-download-info{display:flex;flex-direction:column;gap:7px;color:#e4d1bd;font-size:13px}.yd-process{align-self:flex-start;padding:5px 9px;border-radius:99px;background:#d5ad8222;color:#e7bf96;font-size:10px;font-weight:850}.yd-download{min-height:47px;padding:0 20px;border:1px solid #f0d2b077;border-radius:11px;background:linear-gradient(125deg,#f0d0aa,#c18a5a 60%,#96613d);color:#1b120c;font-size:12px;font-weight:900;white-space:nowrap;cursor:pointer;transition:.2s}
.ytd-status{grid-column:1/-1;display:flex;align-items:center;gap:9px;min-height:22px;margin:4px 2px 0;color:#d4b895;font-size:11px}.ytd-status:empty{display:none}.ytd-status:not(:empty):before{content:"";width:7px;height:7px;flex:0 0 7px;border-radius:50%;background:var(--gold);box-shadow:0 0 11px #d5ad82aa;animation:ytdPulse 1.3s infinite}.yd-another{grid-column:1/-1;width:100%;min-height:48px;margin-top:3px;border:1px solid var(--line);border-radius:13px;background:#ffffff08;color:#f0dfcd;font-size:13px;font-weight:750;cursor:pointer}.yd-another:hover{border-color:var(--gold)}
.ytd-faq{display:grid;gap:9px}.ytd-faq details{padding:15px 16px;border:1px solid var(--line);border-radius:13px;background:#0e0c0b80}.ytd-faq summary{color:#f0dfcd;font-size:13px;font-weight:750;cursor:pointer}.ytd-faq p{margin:10px 0 0}.ytd-note{max-width:850px;margin:18px auto 0;color:#8f7e6d;font-size:10px;line-height:1.8;text-align:center}
.yd-howto{margin:22px auto 0}.yd-howto h2{margin:0 0 15px;font-size:24px}.yd-howto p{color:#b9aa9b;font-size:13px;line-height:1.8}
#ytd-file{padding:10px 12px}#ytd-file::file-selector-button{margin-right:12px;padding:9px 12px;border:0;border-radius:9px;background:#3a2a1e;color:#f3dfc9;font-weight:700}#ytd-file-format,#ytd-file-quality{border:1px solid var(--line)!important;border-radius:13px!important;background:#100e0d!important;color:#f2e7d8!important}#ytd-file-result{border-color:var(--line)!important}
@keyframes ytdPulse{50%{opacity:.35;transform:scale(.8)}}
@media(min-width:1200px){.ytd-page{padding-top:76px}.ytd-panel{padding:40px}.ytd-info article{padding:22px}}
@media(max-width:760px){.ytd-page{padding:30px 15px 58px}.ytd-wrap{width:min(100%,620px)}.ytd-hero{margin-bottom:25px}.ytd-title{font-size:clamp(43px,10vw,62px)}.ytd-panel,.ytd-page .yd-howto{padding:21px 17px;border-radius:19px!important}.yd-card{grid-template-columns:1fr;gap:13px}.yd-video-image,.yd-title,.yd-stats,.yd-select-wrap,.yd-download-card{grid-column:1;grid-row:auto}.yd-video-image{width:100%;max-width:none}.yd-title{margin-top:3px}.ytd-info{gap:9px}.ytd-info article{min-height:0;padding:15px}}
@media(max-width:540px){.ytd-page{padding:24px 12px 48px}.ytd-platformbar{gap:10px;margin-bottom:24px;padding:9px 11px}.ytd-platformbar svg{width:90px}.ytd-brand-tags{gap:4px}.ytd-brand-tags span{padding:5px 6px;font-size:8px}.ytd-title{font-size:clamp(39px,11.8vw,54px);line-height:1.02}.ytd-sub{font-size:13px;line-height:1.7}.ytd-panel,.ytd-page .yd-howto{padding:19px 14px;border-radius:17px!important}.ytd-inputrow{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.ytd-inputrow>.ytd-input{grid-column:1/-1;width:100%;min-height:56px}.ytd-inputrow>.ytd-btn{grid-column:1/-1;width:100%}.ytd-inputrow>.ytd-utility{min-height:48px}.ytd-btn{min-height:54px}.ytd-info{grid-template-columns:1fr}.ytd-info article{padding:15px}.yd-download-card{align-items:center}.yd-download{min-height:46px;padding:0 15px}.ytd-result{padding-top:19px}.yd-video-image{border-radius:13px}.yd-title{font-size:23px}.ytd-panel h2{font-size:26px!important}}
@media(max-width:370px){.ytd-platformbar .ytd-brand-tags span:last-child{display:none}.ytd-inputrow>.ytd-utility{padding:0 10px;font-size:11px}.yd-download-card{align-items:stretch;flex-direction:column}.yd-download{width:100%}}
@media(prefers-reduced-motion:reduce){.ytd-status:not(:empty):before{animation:none}.ytd-btn,.yd-download{transition:none}}
</style>

/* Mashal Studio — bespoke editorial interface, no stock framework components */
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;1,500;1,600&display=swap');
.ytd-page{--gold:#c89a6b;--gold-hi:#f0d2ae;--ink:#090909;--panel:#151311;--line:rgba(222,190,157,.15);font-family:'DM Sans',sans-serif;background:radial-gradient(ellipse at 50% 0%,#3a281c 0,transparent 36rem),linear-gradient(180deg,#0b0a09,#11100e 52%,#090909);padding-top:clamp(28px,4vw,58px)}
.ytd-wrap{max-width:1160px}
.ytd-platformbar{width:100%;justify-content:space-between;margin-bottom:clamp(34px,5vw,68px);padding:15px 20px;border-radius:4px;background:rgba(18,16,14,.76);border:1px solid rgba(220,183,145,.2);box-shadow:none}
.ytd-platformbar:before{content:'M';display:grid;place-items:center;width:34px;height:34px;border:1px solid #bd9168;color:#e8c39e;font-family:'Playfair Display',serif;font-size:21px}
.ytd-platformbar .ytd-platform{margin-right:auto}
.ytd-platformbar svg{width:104px}
.ytd-brand-tags span{border-radius:3px;letter-spacing:.14em}
.ytd-hero{text-align:left;max-width:900px;margin:0 auto 36px}
.ytd-pill{border-radius:3px;letter-spacing:.22em}
.ytd-title{font-family:'Playfair Display',Georgia,serif;font-size:clamp(54px,8.5vw,104px);font-weight:500;letter-spacing:-.065em;line-height:.91;margin:24px 0 20px}
.ytd-title span{font-style:italic}
.ytd-sub{margin:0;max-width:590px;font-size:14px;line-height:1.9;color:#b9aa9b}
.ytd-panel,.ytd-page .yd-howto{border-radius:5px!important;border:1px solid rgba(221,185,148,.18)!important;background:linear-gradient(135deg,rgba(29,25,21,.98),rgba(15,14,13,.99))!important;box-shadow:0 30px 90px #0008,inset 0 1px #ffffff08!important}
.ytd-panel:before{left:0;right:auto;width:110px;height:2px;background:#c89a6b}
.ytd-panel h2,.yd-howto h2,.ytd-panel h3{font-family:'Playfair Display',Georgia,serif!important}
.ytd-input{height:64px;border-radius:4px!important;border-color:#514033!important;background:#0d0c0b!important;font-family:'DM Sans',sans-serif}
.ytd-utility,.ytd-btn,.yd-download{border-radius:4px;font-family:'DM Sans',sans-serif;letter-spacing:.025em}
.ytd-utility{background:#211b16;border-color:#514033}
.ytd-btn,.yd-download{background:linear-gradient(115deg,#e7c39e,#b9875a);box-shadow:0 9px 24px #0005}
.ytd-info{gap:0;border:1px solid var(--line);background:#100e0c}
.ytd-info article{border:0;border-right:1px solid var(--line);border-radius:0;background:transparent;box-shadow:none;padding:23px}
.ytd-info article:last-child{border-right:0}
.ytd-info article:after{display:none}
.ytd-info strong{font-size:14px}
.ytd-info strong:before{width:5px;height:5px}
.ytd-result{border-top-color:var(--line)}
.yd-card{gap:16px 28px}
.yd-video-image{border-radius:4px;border-color:#574332}
.yd-title{font-family:'Playfair Display',Georgia,serif!important;font-size:clamp(23px,3vw,34px)!important}
.yd-stat{border-radius:3px;background:#211a14}
.yd-select-wrap select{border-radius:4px;background:#0d0c0b}
.yd-download-card{border-radius:4px;background:#211a14}
.yd-process{border-radius:3px}
.yd-another{border-radius:4px}
.ytd-faq details{border-radius:3px;background:#100e0c}
.ytd-faq summary{font-weight:600}
.ytd-note{letter-spacing:.015em}
.yd-howto{padding:25px 28px!important;border-radius:4px!important}
.yd-howto p{margin:9px 0}
#ytd-file::file-selector-button{border-radius:3px}
#ytd-file-format,#ytd-file-quality{border-radius:4px!important}
@media(min-width:900px){.ytd-hero{padding-left:3.5%}.ytd-panel{padding:42px}.ytd-info{margin-top:22px}.ytd-info article{min-height:130px}}
@media(max-width:760px){.ytd-platformbar{margin-bottom:38px}.ytd-hero{text-align:left}.ytd-info{grid-template-columns:1fr}.ytd-info article{border-right:0;border-bottom:1px solid var(--line);padding:17px 19px}.ytd-info article:last-child{border-bottom:0}.ytd-panel,.ytd-page .yd-howto{border-radius:4px!important}.yd-card{gap:13px}}
@media(max-width:540px){.ytd-page{padding:22px 12px 42px}.ytd-platformbar{padding:10px 12px;gap:8px}.ytd-platformbar:before{width:29px;height:29px;font-size:18px}.ytd-platformbar svg{width:84px}.ytd-title{font-size:clamp(48px,13vw,66px);margin:19px 0 16px}.ytd-sub{font-size:13px}.ytd-panel,.ytd-page .yd-howto{padding:19px 15px}.ytd-input{height:56px}.ytd-info{margin:14px auto 20px}.yd-download-card{padding:12px}.yd-download{min-height:50px}}

@endpush

@section('content')

<main class="ytd-page"><div class="ytd-wrap">
<div class="ytd-platformbar" aria-label="YouTube downloader">
 <div class="ytd-platform"><svg viewBox="0 0 120 28" role="img" aria-label="YouTube" xmlns="http://www.w3.org/2000/svg"><path fill="#ff0033" d="M29.5 5.2c-.4-1.6-1.7-2.8-3.3-3.2C23.3 1.2 14 1.2 14 1.2s-9.3 0-12.2.8C.2 2.4-1.1 3.6-1.5 5.2-2.3 8.1-2.3 14-2.3 14s0 5.9.8 8.8c.4 1.6 1.7 2.8 3.3 3.2 2.9.8 12.2.8 12.2.8s9.3 0 12.2-.8c1.6-.4 2.9-1.6 3.3-3.2.8-2.9.8-8.8.8-8.8s0-5.9-.8-8.8" transform="translate(4 0) scale(.92)"/><path fill="#fff" d="M13 8.2v11.6L22.5 14z"/><text x="34" y="20" fill="#ffffff" font-family="Arial,sans-serif" font-size="17" font-weight="700">YouTube</text></svg></div>
 <div class="ytd-brand-tags"><span>MP4</span><span>MP3</span><span>HD · 4K*</span></div>
</div>
<header class="ytd-hero"><div class="ytd-pill">MASHAL STUDIO · CREATIVE TOOLS</div><h1 class="ytd-title">Your video.<br><span>Your quality.</span></h1><p class="ytd-sub">Een rustige, premium plek om openbare videolinks te analyseren en beschikbare video- of audioformaten te kiezen.</p></header>
<section class="ytd-panel" aria-label="YouTube downloader"><h2 style="margin:0 0 16px;color:#f5f6fa;font-size:clamp(25px,3.5vw,34px)">Start met een videolink</h2>
<form id="ytd-form">@csrf<div class="ytd-inputrow"><label for="ytd-url" style="display:block;position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">YouTube link</label><input class="ytd-input" id="ytd-url" type="url" placeholder="https://www.youtube.com/watch?v=..." autocomplete="url" required><button class="ytd-utility" id="ytd-paste" type="button">Plakken</button><button class="ytd-utility" id="ytd-clear" type="button">Wissen</button><button class="ytd-btn" id="ytd-submit" type="submit">Analyseer link&nbsp; →</button></div><p class="ytd-hint">YouTube-video’s en Shorts-links worden ondersteund. Plak de link en analyseer de beschikbare formaten.</p></form>
<p class="ytd-error" id="ytd-error" role="alert"></p>
<div id="ytd-entry-stage"></div>
<div class="ytd-result" id="ytd-result">
 <div class="yd-card">
  
  <div class="yd-video-image"><img id="ytd-preview-image" alt="Videominiatuur" loading="lazy"><span class="yd-play">▶</span></div>
  <h2 class="yd-title" id="ytd-video-title"></h2>
  <div class="yd-stats" id="ytd-stats"></div>
  <label class="yd-select-wrap"><span class="yd-sr">Kies videokwaliteit</span><select id="ytd-quality-select" aria-label="Videokwaliteit"></select><span class="yd-chevron">⌄</span></label>
  <div class="yd-download-card"><div class="yd-download-info"><span class="yd-process" id="ytd-process">Needs processing</span><span id="ytd-format-description">MP4 · HD</span></div><button class="yd-download" id="ytd-card-download" type="button">↓ Download</button></div>
  <p class="ytd-status" id="ytd-status" aria-live="polite"></p>
  <button type="button" class="yd-another" id="ytd-another">↗　Download another video</button>
 </div>
</div>
</section>
<section class="ytd-info"><article><strong>1. Link plakken</strong><span>Gebruik een YouTube- of Shorts-link.</span></article><article><strong>2. Kwaliteit ophalen</strong><span>De backend leest de beschikbare streamformaten uit.</span></article><article><strong>3. Downloaden</strong><span>Kies een echte beschikbare resolutie of MP3-audio.</span></article></section>

<section class="ytd-panel" style="margin:22px auto 0" aria-label="Eigen videobestand converteren">
 <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px"><span class="ytd-pill">MASHAL STUDIO · LOCAL FILE</span></div>
 <h2 style="margin:12px 0 8px;color:#f5f6fa;font-size:clamp(21px,4vw,29px);letter-spacing:-.035em">Download je eigen videobestand</h2>
 <p class="ytd-sub" style="text-align:left;margin:0 0 18px">Upload een video die van jou is of waarvoor je toestemming hebt. De bronresolutie wordt automatisch gelezen; de hoogste passende MP4-kwaliteit wordt voorgeselecteerd.</p>
 <div class="ytd-inputrow" style="align-items:center"><input class="ytd-input" id="ytd-file" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-matroska,video/x-msvideo,audio/*"><button class="ytd-btn" id="ytd-file-analyze" type="button">Bestand analyseren →</button></div>
 <p class="ytd-hint">Maximaal 500 MB. De browser uploadt het bestand veilig naar je SmartDesk-server voor verwerking.</p>
 <div class="ytd-error" id="ytd-file-error" role="alert"></div>
 <div id="ytd-file-result" style="display:none;margin-top:18px;padding-top:18px;border-top:1px solid rgba(255,255,255,.08)">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px"><div><strong id="ytd-file-name" style="display:block;color:#f5f6fa;font-size:14px;overflow-wrap:anywhere"></strong><span id="ytd-file-meta" class="ytd-hint"></span></div><span id="ytd-file-source" class="ytd-pill"></span></div>
  <div class="ytd-inputrow"><select id="ytd-file-format" class="ytd-input" aria-label="Bestandsformaat"><option value="mp4">MP4-video</option><option value="mp3">MP3-audio</option></select><select id="ytd-file-quality" class="ytd-input" aria-label="MP4-resolutie"></select><button class="ytd-btn" id="ytd-file-download" type="button">MP4 downloaden ↓</button></div>
  <p class="ytd-status" id="ytd-file-status" aria-live="polite"></p>
 </div>
</section>
<section class="ytd-panel" style="margin:22px auto 0" aria-label="Downloader informatie">
 <div class="ytd-pill">DESIGNED BY MASHAL STUDIO</div>
 <h2 style="margin:13px 0 9px;color:#f5f6fa;font-size:clamp(21px,4vw,29px)">Best YouTube Downloader</h2>
 <p class="ytd-sub" style="text-align:left;margin:0">Mashal Studio biedt een eenvoudige downloader-interface voor video’s en audio. Plak een link, controleer de beschikbare formaten en kies zelf de kwaliteit. De werkelijke opties zijn afhankelijk van de bron en de technische beschikbaarheid.</p>
 <div class="ytd-info" style="margin-top:18px">
  <article><strong>Fast and simple</strong><span>Geen account of aparte software nodig om de link te analyseren.</span></article>
  <article><strong>Android and iOS</strong><span>De pagina past zich aan mobiele telefoons, tablets en desktop aan.</span></article>
  <article><strong>HD video options</strong><span>Beschikbare resoluties worden uit de broninformatie gelezen; niet iedere video biedt dezelfde kwaliteit.</span></article>
 </div>
 <h3 style="margin:25px 0 12px;color:#f5f6fa;font-size:18px">Frequently Asked Questions</h3>
 <div class="ytd-faq">
  <details><summary>Where are downloads saved?</summary><p>Downloads worden doorgaans opgeslagen in de standaard Downloads-map van je browser of apparaat. Op iPhone kun je ze terugvinden in Bestanden, afhankelijk van je browserinstellingen.</p></details>
  <details><summary>How do I download audio?</summary><p>Plak de link, druk op Download en kies daarna Audio (MP3), als de bron een geschikte audiostream aanbiedt.</p></details>
  <details><summary>How long does processing take?</summary><p>Dat hangt af van de lengte, kwaliteit, bestandsgrootte en de bereikbaarheid van de bron. De voortgang verschijnt tijdens de verwerking.</p></details>
  <details><summary>Why is a video or quality unavailable?</summary><p>Niet elke video biedt dezelfde formaten. Leeftijdsbeperkingen, privacy-instellingen, regiobeperkingen, auteursrechtelijke beperkingen of weigering door de bron kunnen downloads verhinderen.</p></details>
  <details><summary>Can I use this on iPhone or Android?</summary><p>Ja, de interface is responsive. De browser bepaalt hoe het bestand na een succesvolle download wordt opgeslagen.</p></details>
 </div>
 <h3 style="margin:25px 0 10px;color:#f5f6fa;font-size:18px">Notices</h3>
 <p class="ytd-hint" style="margin:0">Mashal Studio is geen onderdeel van YouTube en wordt niet door YouTube onderschreven. Download alleen materiaal dat van jou is of waarvoor je toestemming hebt. Auteursrechtelijk beschermde content waarvoor je geen toestemming hebt, is niet bedoeld om via deze tool te downloaden. De gebruiker is verantwoordelijk voor naleving van toepasselijke wetgeving en platformvoorwaarden.</p>
</section>
<section class="yd-howto"><h2>Zo werkt het</h2><p><strong>01 — Plak je link.</strong> Gebruik een openbare YouTube-video of Shorts-link.</p><p><strong>02 — Bekijk de opties.</strong> SmartDesk toont de formaten die de bron daadwerkelijk aanbiedt.</p><p><strong>03 — Kies en download.</strong> Selecteer de gewenste resolutie of audio wanneer die beschikbaar is.</p></section>
<p class="ytd-note">Gebruik downloads alleen voor content die van jou is of waarvoor je toestemming hebt. Privévideo’s, DRM en accountbeperkingen worden niet omzeild. Beschikbaarheid kan veranderen door YouTube.</p>
</div></main>
@endsection


@push('scripts')
<script>
(() => {
 const form=document.getElementById('ytd-form'), input=document.getElementById('ytd-url'), submit=document.getElementById('ytd-submit');
 const error=document.getElementById('ytd-error'), result=document.getElementById('ytd-result'), entryStage=document.getElementById('ytd-entry-stage'), rows=document.getElementById('ytd-rows'), empty=document.getElementById('ytd-empty'), status=document.getElementById('ytd-status');
 const csrf=form.querySelector('input[name="_token"]').value;
 const pasteButton=document.getElementById('ytd-paste'),clearButton=document.getElementById('ytd-clear'),anotherButton=document.getElementById('ytd-another');
 pasteButton.addEventListener('click',async()=>{try{const value=await navigator.clipboard.readText();if(value){input.value=value;input.focus();}}catch(_){showError('Plakken is niet beschikbaar. Houd het invoerveld ingedrukt en kies Plak.');}});
 clearButton.addEventListener('click',()=>{input.value='';input.focus();error.classList.remove('show');result.classList.remove('show');entryStage.style.display='block';status.textContent='';});
 anotherButton.addEventListener('click',()=>{input.value='';token=null;qualities=[];result.classList.remove('show');entryStage.style.display='block';form.style.display='block';document.querySelector('.ytd-hint').style.display='block';error.classList.remove('show');status.textContent='';submit.disabled=false;submit.textContent='Analyseer link →';input.focus();window.scrollTo({top:0,behavior:'smooth'});});
 const bestWrap=document.getElementById('ytd-best-wrap'), bestButton=document.getElementById('ytd-best-button'), bestLabel=document.getElementById('ytd-best-label');

 const fileInput=document.getElementById('ytd-file'), fileAnalyze=document.getElementById('ytd-file-analyze');
 const fileError=document.getElementById('ytd-file-error'), fileResult=document.getElementById('ytd-file-result');
 const fileQuality=document.getElementById('ytd-file-quality'), fileFormat=document.getElementById('ytd-file-format'), fileDownload=document.getElementById('ytd-file-download');
 const fileStatus=document.getElementById('ytd-file-status');
 const syncFileFormat=()=>{const mp4=fileFormat.value==='mp4';fileQuality.style.display=mp4?'':'none';fileDownload.textContent=mp4?'MP4 downloaden ↓':'MP3 downloaden ↓';};
 fileFormat.addEventListener('change',syncFileFormat);
 let uploadToken=null, uploadBusy=false;
 const fileFail=(message)=>{fileError.textContent=message;fileError.classList.add('show');};
 fileAnalyze.addEventListener('click',async()=>{
  fileError.classList.remove('show');fileResult.style.display='none';
  const file=fileInput.files&&fileInput.files[0];
  if(!file){fileFail('Kies eerst een video- of audiobestand.');return;}
  if(file.size>500*1024*1024){fileFail('Dit bestand is groter dan 500 MB.');return;}
  fileAnalyze.disabled=true;fileAnalyze.textContent='Analyseren…';
  try{
   const body=new FormData();body.append('_token',csrf);body.append('media',file);
   const response=await fetch(@json(route('youtube-downloader.upload')),{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf},body});
   const data=await response.json();if(!response.ok)throw new Error(data.message||'Bestand kon niet worden geanalyseerd.');
   uploadToken=data.token;
   document.getElementById('ytd-file-name').textContent=data.name||file.name;
   document.getElementById('ytd-file-meta').textContent=data.width&&data.height?data.width+' × '+data.height+' px':'Audiobestand';
   document.getElementById('ytd-file-source').textContent=data.width&&data.height?'BRON '+Math.min(data.width,data.height)+'p':'AUDIO';
   fileQuality.innerHTML='';fileFormat.innerHTML='';
   const qualities=(data.qualities||[]).slice().sort((a,b)=>b-a), hasVideo=Boolean(data.has_video&&qualities.length), hasAudio=Boolean(data.has_audio);
   if(!hasVideo&&!hasAudio)throw new Error('Dit bestand bevat geen ondersteunde video- of audiostream.');
   if(hasVideo){const mp4=document.createElement('option');mp4.value='mp4';mp4.textContent='MP4-video';fileFormat.appendChild(mp4);}
   if(hasAudio){const mp3=document.createElement('option');mp3.value='mp3';mp3.textContent='MP3-audio';fileFormat.appendChild(mp3);}
   qualities.forEach((q,index)=>{
    const option=document.createElement('option');option.value=String(q);option.textContent=q+'p MP4'+(index===0?' · hoogste bronkwaliteit':'');fileQuality.appendChild(option);
   });
   fileFormat.value=hasVideo?'mp4':'mp3';
   if(qualities.length)fileQuality.value=String(Math.max(...qualities));
   syncFileFormat();
   fileResult.style.display='block';fileStatus.textContent=hasVideo?'Bron gecontroleerd. Kies MP4 of MP3 en selecteer de gewenste resolutie.':'Audiobestand herkend. MP3-conversie is beschikbaar.';
  }catch(e){fileFail(e.message||'Analyseren mislukt.');}
  finally{fileAnalyze.disabled=false;fileAnalyze.textContent='Bestand analyseren →';}
 });
 fileDownload.addEventListener('click',async()=>{
  if(!uploadToken||uploadBusy)return;uploadBusy=true;fileDownload.disabled=true;fileDownload.textContent='Converteren…';fileError.classList.remove('show');
  try{
   const format=fileFormat.value||'mp4';
   const body=new FormData();body.append('_token',csrf);body.append('token',uploadToken);body.append('format',format);if(format==='mp4')body.append('quality',fileQuality.value);
   fileStatus.textContent=(format==='mp4'?'MP4':'MP3')+' wordt opgebouwd en gecontroleerd…';
   const response=await fetch(@json(route('youtube-downloader.convert')),{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf},body});
   if(!response.ok){let data={};try{data=await response.json();}catch(_){}throw new Error(data.message||'Conversie mislukt.');}
   const blob=await response.blob();if(!blob.size)throw new Error('De server heeft een leeg bestand teruggegeven.');
   const disposition=response.headers.get('Content-Disposition')||'';const match=disposition.match(/filename="?([^";]+)"?/i);
   const name=match?match[1]:(format==='mp3'?'mashal-studio-audio.mp3':'mashal-studio-'+fileQuality.value+'p.mp4');
   const objectUrl=URL.createObjectURL(blob),link=document.createElement('a');link.href=objectUrl;link.download=name;document.body.appendChild(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(objectUrl),60000);
   fileStatus.textContent='Klaar. '+format.toUpperCase()+'-bestand is gegenereerd en de download is gestart.';
  }catch(e){fileFail(e.message||'Download mislukt.');fileStatus.textContent='';}
  finally{uploadBusy=false;fileDownload.disabled=false;syncFileFormat();}
 });

 let token=null, qualities=[], hasAudio=false, mode='video', busy=false, currentDuration=0, currentViews=null, currentLikes=null, currentComments=null, currentSizes={};
 const showError=(message)=>{error.textContent=message;error.classList.add('show');};
 const duration=(s)=>{s=Number(s||0);if(!s)return '';const h=Math.floor(s/3600),m=Math.floor((s%3600)/60),sec=s%60;return [h,m,sec].map((n,i)=>i===0&&h===0?null:String(n).padStart(2,'0')).filter(Boolean).join(':');};
 const themeButton=document.getElementById('yd-theme'); if(themeButton) themeButton.addEventListener('click',()=>document.querySelector('.ytd-page').classList.toggle('yd-dark'));
 const menuButton=document.getElementById('yd-menu'); if(menuButton) menuButton.addEventListener('click',()=>document.querySelector('.yd-howto')?.scrollIntoView({behavior:'smooth'}));
 const qualitySelect=document.getElementById('ytd-quality-select'), cardDownload=document.getElementById('ytd-card-download'), formatDescription=document.getElementById('ytd-format-description');
 const render=()=>{
  qualitySelect.innerHTML='';
  qualities.slice().sort((a,b)=>b-a).forEach(q=>{const option=document.createElement('option');option.value=String(q);const size=currentSizes[q];option.textContent=q+'p · MP4'+(q>=2160?' · 4K':q>=1440?' · 2K':q>=1080?' · FHD':q>=720?' · HD':'')+(size&&size.bytes?' · '+(size.approx?'~':'')+(Number(size.bytes)/1000000).toFixed(2)+' MB':'');qualitySelect.appendChild(option);});
  if(hasAudio){const audio=document.createElement('option');audio.value='audio';audio.textContent='Audio · MP3';qualitySelect.appendChild(audio);}
  updateSelected();
  const stats=document.getElementById('ytd-stats');stats.innerHTML='';
  [[ '◷',duration(currentDuration) ],[ '◉',formatCount(currentViews) ],[ '♡',formatCount(currentLikes) ],[ '◯',formatCount(currentComments) ]].forEach(([icon,value])=>{if(!value)return;const item=document.createElement('span');item.className='yd-stat';item.textContent=icon+' '+value;stats.appendChild(item);});
 };
 function formatCount(value){const n=Number(value||0);if(!n)return '';if(n>=1000000)return (n/1000000).toFixed(1).replace('.0','')+'M';if(n>=1000)return (n/1000).toFixed(1).replace('.0','')+'K';return String(n);}
 function updateSelected(){
  const value=qualitySelect.value;
  if(value==='audio'){formatDescription.textContent='MP3 · Audio';cardDownload.onclick=()=>startDownload({label:'Audio',format:'mp3',quality:null},cardDownload);return;}
  const q=Number(value||qualities[0]||0),label=q>=2160?'4K':q>=1440?'2K':q>=1080?'FHD':q>=720?'HD':q+'p';
  const size=currentSizes[q];formatDescription.textContent='MP4 · '+label+(size&&size.bytes?' · '+(size.approx?'~':'')+(Number(size.bytes)/1000000).toFixed(2)+' MB':'');
  cardDownload.onclick=()=>startDownload({label:q+'p',format:'mp4',quality:q},cardDownload);
 }
 qualitySelect.addEventListener('change',updateSelected);

 document.querySelectorAll('.ytd-tab').forEach(t=>t.addEventListener('click',()=>{mode=t.dataset.mode;render();}));
 async function startDownload(item,button){
  if(busy||!token)return;busy=true;cardDownload.disabled=true;button.textContent='Starten…';status.textContent='Download wordt voorbereid…';document.getElementById('ytd-process').textContent='Needs processing';
  try{
   const body=new FormData();body.append('_token',csrf);body.append('token',token);body.append('format',item.format);if(item.quality)body.append('quality',String(item.quality));
   const response=await fetch(@json(route('youtube-downloader.prepare')),{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf},body});
   const data=await response.json();if(!response.ok)throw new Error(data.message||'Download kon niet starten.');
   status.textContent='Video wordt verwerkt. Dit kan even duren…';document.getElementById('ytd-process').textContent='Processing…';
   let finished=false;
   for(let i=0;i<180;i++){
    await new Promise(resolve=>setTimeout(resolve,2000));
    const poll=await fetch(data.status_url,{headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store'});
    let state={};try{state=await poll.json();}catch(_){throw new Error('De server gaf geen geldige downloadstatus terug (HTTP '+poll.status+').');}
    if(!poll.ok)throw new Error(state.message||'Downloadstatus kon niet worden opgehaald (HTTP '+poll.status+').');
    if(state.status==='failed')throw new Error(state.message||'Download mislukt.');
    if(state.status==='queued'||state.status==='processing'){
     status.textContent=state.status==='queued'?'Download staat in de wachtrij…':'Video wordt verwerkt…';
     document.getElementById('ytd-process').textContent=state.status==='queued'?'Queued…':'Processing…';
    }
    if(state.status==='ready'&&state.download_url){window.location.assign(state.download_url);status.textContent='Bestand klaar — de download wordt geopend.';document.getElementById('ytd-process').textContent='Ready';finished=true;break;}
   }
   if(!finished)throw new Error('De download duurt te lang. Probeer het opnieuw.');
  }catch(e){
   const message=e&&e.message?e.message:'Download mislukt.';
   status.textContent=message;
   document.getElementById('ytd-process').textContent='Download mislukt';
   showError(message);
   error.scrollIntoView({behavior:'smooth',block:'center'});
  }
  finally{busy=false;cardDownload.disabled=false;button.textContent='↓ Opnieuw proberen';}
 }
 form.addEventListener('submit',async e=>{
  e.preventDefault();error.classList.remove('show');result.classList.remove('show');status.textContent='YouTube-formaten ophalen…';submit.disabled=true;submit.textContent='Analyseren…';token=null;
  try{
   const response=await fetch(@json(route('youtube-downloader.analyze')),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({url:input.value.trim()})});
   const data=await response.json();if(!response.ok)throw new Error(data.message||'De YouTube-link kon niet worden geanalyseerd.');
   token=data.token;qualities=data.qualities||[];hasAudio=!!data.has_audio;currentDuration=Number(data.duration||0);currentViews=data.view_count;currentLikes=data.like_count;currentComments=data.comment_count;currentSizes=data.quality_sizes||{};
   document.getElementById('ytd-preview-image').src=data.thumbnail||'';document.getElementById('ytd-video-title').textContent=data.title||'YouTube-video';
   mode='video';render();entryStage.style.display='none';form.style.display='none';document.querySelector('.ytd-hint').style.display='none';result.classList.add('show');status.textContent=qualities.length+' beschikbare videokwaliteiten gevonden'+(hasAudio?' · audio beschikbaar':'');result.scrollIntoView({behavior:'smooth',block:'start'});
  }catch(e){
   status.textContent='';
   const message=e&&e.message?e.message:'Er ging iets mis.';
   const blocked=/sign in to confirm|not a bot|aanmelding|automatische toegang|http 403|weigert toegang/i.test(message);
   if(blocked){
    showError('YouTube blokkeert automatische toegang vanaf deze server. Gebruik hieronder “Download je eigen videobestand”: upload je eigen video uit YouTube Studio of Google Takeout. SmartDesk kan die daarna naar MP4 of MP3 converteren.');
    const localImport=document.querySelector('[aria-label="Eigen videobestand converteren"]');
    if(localImport){localImport.scrollIntoView({behavior:'smooth',block:'center'});fileInput.focus({preventScroll:true});}
   }else{showError(message);}
  }
  finally{submit.disabled=false;submit.textContent='Download';}
 });
})();
</script>
@endpush
