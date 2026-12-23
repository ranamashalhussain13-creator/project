@once
<style>
    .ms-profile-intel{margin:24px 0 0;color:#f4eee5}
    .ms-intel-launch{width:100%;display:flex;align-items:center;justify-content:space-between;gap:18px;padding:20px 22px;border:1px solid rgba(198,158,103,.26);border-radius:18px;background:linear-gradient(110deg,rgba(49,37,25,.92),rgba(16,16,17,.98) 62%);color:#f5eadb;text-align:left;cursor:pointer;transition:border-color .2s,transform .2s}
    .ms-intel-launch:hover{border-color:rgba(222,181,125,.65);transform:translateY(-2px)}
    .ms-intel-kicker{display:block;color:#c69e67;font-size:9px;font-weight:850;letter-spacing:.2em;text-transform:uppercase}
    .ms-intel-title{display:block;margin-top:6px;font-size:clamp(18px,3vw,24px);font-weight:750;letter-spacing:-.04em}
    .ms-intel-copy{display:block;margin-top:5px;color:#a89c8d;font-size:11px;line-height:1.6}
    .ms-intel-arrow{flex:0 0 42px;width:42px;height:42px;display:grid;place-items:center;border:1px solid rgba(198,158,103,.3);border-radius:50%;color:#e0bb86;font-size:20px}
    .ms-intel-panel{display:none;margin-top:14px;padding:clamp(16px,3vw,28px);border:1px solid rgba(198,158,103,.18);border-radius:22px;background:radial-gradient(circle at 90% 0,rgba(145,103,54,.13),transparent 30%),linear-gradient(145deg,#171513,#0b0b0c 70%);box-shadow:0 24px 65px rgba(0,0,0,.24)}
    .ms-intel-panel.is-open{display:block;animation:msIntelIn .32s ease both}
    @keyframes msIntelIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
    .ms-intel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:22px}
    .ms-intel-eyebrow{color:#c69e67;font-size:9px;font-weight:850;letter-spacing:.19em;text-transform:uppercase}
    .ms-intel-heading{margin:7px 0 0;color:#f5eee4;font-size:clamp(22px,4vw,32px);font-weight:760;letter-spacing:-.055em}
    .ms-intel-sub{margin:7px 0 0;color:#9c9285;font-size:11px;line-height:1.6}
    .ms-intel-refresh{border:1px solid rgba(198,158,103,.26);border-radius:999px;padding:9px 13px;background:#211b15;color:#d9b786;font-size:10px;font-weight:800;cursor:pointer}
    .ms-intel-state{padding:24px 12px;color:#b9ab99;font-size:12px;text-align:center}
    .ms-intel-search{display:flex;gap:9px;margin:0 0 16px}.ms-intel-search input{flex:1;min-width:0;border:1px solid rgba(198,158,103,.28);border-radius:11px;background:#0b0b0c;color:#f5eee4;padding:12px 14px;font:inherit;font-size:12px;outline:none}.ms-intel-search button{border:1px solid rgba(198,158,103,.35);border-radius:11px;background:#c69e67;color:#17120c;padding:0 17px;font-size:11px;font-weight:850;cursor:pointer}
    .ms-intel-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
    .ms-intel-metric{min-width:0;padding:16px;border:1px solid rgba(255,255,255,.07);border-radius:15px;background:rgba(255,255,255,.025)}
    .ms-intel-metric label{display:block;color:#a99b88;font-size:9px;font-weight:850;letter-spacing:.14em;text-transform:uppercase}
    .ms-intel-metric strong{display:block;margin-top:11px;color:#f4e7d4;font-size:clamp(19px,3vw,29px);font-weight:760;letter-spacing:-.045em;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
    .ms-intel-section{margin-top:24px}
    .ms-intel-section-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;color:#f2e8da;font-size:14px;font-weight:750}
    .ms-intel-section-title small{color:#968978;font-size:10px;font-weight:600}
    .ms-intel-rates{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
    .ms-intel-rate{padding:14px;border-radius:13px;background:rgba(198,158,103,.075);border:1px solid rgba(198,158,103,.12)}
    .ms-intel-rate span{display:block;color:#b6a58f;font-size:9px;text-transform:uppercase;letter-spacing:.1em}
    .ms-intel-rate b{display:block;margin-top:8px;color:#e3bd89;font-size:20px;font-variant-numeric:tabular-nums}
    .ms-intel-tags{display:flex;flex-wrap:wrap;gap:8px}
    .ms-intel-tag{padding:8px 11px;border:1px solid rgba(198,158,103,.18);border-radius:999px;background:rgba(198,158,103,.06);color:#d8bc96;font-size:10px}
    .ms-intel-posts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
    .ms-intel-post{overflow:hidden;border:1px solid rgba(255,255,255,.075);border-radius:14px;background:#151311}
    .ms-intel-thumb{width:100%;aspect-ratio:9/11;display:block;object-fit:cover;background:#24201b}
    .ms-intel-postbody{padding:12px}
    .ms-intel-caption{min-height:34px;color:#e8dfd3;font-size:10px;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .ms-intel-poststats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;margin-top:11px}
    .ms-intel-poststats span{color:#a99c8b;font-size:9px}
    .ms-intel-poststats b{display:block;margin-top:3px;color:#f0dfc8;font-size:12px}
    .ms-intel-source{margin-top:18px;color:#82796e;font-size:9px;line-height:1.6}
    .ms-intel-identity{display:flex;align-items:center;gap:14px;margin:0 0 18px;padding:14px;border:1px solid rgba(198,158,103,.14);border-radius:15px;background:rgba(255,255,255,.025)}.ms-intel-avatar{width:58px;height:58px;border-radius:50%;object-fit:cover;background:#29231c}.ms-intel-identity strong{display:block;color:#f5eee4;font-size:16px}.ms-intel-identity small{display:block;margin-top:4px;color:#a99b88;font-size:10px}.ms-intel-identity p{margin:6px 0 0;color:#bdb1a2;font-size:10px;line-height:1.5}.ms-intel-estimate{padding:16px;border:1px solid rgba(198,158,103,.2);border-radius:14px;background:linear-gradient(120deg,rgba(198,158,103,.1),rgba(255,255,255,.02))}.ms-intel-estimate b{display:block;margin-top:8px;color:#e3bd89;font-size:23px}.ms-intel-estimate small{display:block;margin-top:7px;color:#9e9282;font-size:9px;line-height:1.6}.ms-intel-postrate{margin-top:8px;color:#e3bd89;font-size:10px;font-weight:750}
    @media(max-width:760px){.ms-intel-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ms-intel-rates{grid-template-columns:repeat(2,minmax(0,1fr))}.ms-intel-posts{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:420px){.ms-intel-posts{grid-template-columns:1fr 1fr}.ms-intel-metric{padding:13px}.ms-intel-postbody{padding:9px}.ms-intel-poststats{gap:5px}.ms-intel-search{flex-direction:column}.ms-intel-search button{min-height:42px}}
    @media(prefers-reduced-motion:reduce){.ms-intel-panel.is-open{animation:none}.ms-intel-launch{transition:none}}
</style>
@endonce

<section class="ms-profile-intel" id="ms-profile-intel" data-endpoint="{{ url('/api/tools/tiktok-follower-counter') }}" data-username="{{ $username }}">
    <button class="ms-intel-launch" id="ms-intel-launch" type="button" aria-expanded="false" aria-controls="ms-intel-panel">
        <span>
            <span class="ms-intel-kicker">Mashal Studio / Creator intelligence</span>
            <span class="ms-intel-title">Analyseer @{{ $username }}</span>
            <span class="ms-intel-copy">Bekijk engagement, gemiddelde prestaties, hashtags en recente video's.</span>
        </span>
        <span class="ms-intel-arrow" aria-hidden="true">↗</span>
    </button>
    <div class="ms-intel-panel" id="ms-intel-panel" aria-live="polite">
        <div class="ms-intel-head">
            <div>
                <div class="ms-intel-eyebrow">Public profile analysis</div>
                <h2 class="ms-intel-heading">Creator overview</h2>
                <p class="ms-intel-sub">Openbare profiel- en videostatistieken van @{{ $username }}.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button class="ms-intel-refresh" id="ms-intel-csv" type="button">↓ CSV downloaden</button>
                <button class="ms-intel-refresh" id="ms-intel-refresh" type="button">↻ Opnieuw laden</button>
            </div>
        </div>
        <form class="ms-intel-search" id="ms-intel-search"><input id="ms-intel-username" aria-label="TikTok gebruikersnaam" value="{{ $username }}" placeholder="@gebruikersnaam" maxlength="24" autocomplete="off"><button type="submit">Analyseer profiel ↗</button></form>
        <div class="ms-intel-state" id="ms-intel-state">Klik op Analyseer om openbare accountgegevens op te halen.</div>
        <div id="ms-intel-results" hidden></div>
    </div>
</section>

<script>
(function(){
    'use strict';
    var root=document.getElementById('ms-profile-intel');
    if(!root)return;
    var launch=document.getElementById('ms-intel-launch');
    var panel=document.getElementById('ms-intel-panel');
    var refresh=document.getElementById('ms-intel-refresh');
    var state=document.getElementById('ms-intel-state');
    var results=document.getElementById('ms-intel-results');
    var endpoint=root.getAttribute('data-endpoint');
    var loaded=false,busy=false;
    function number(value){return value===null||value===undefined?'—':Number(value).toLocaleString('nl-NL');}
    function pct(value){return value===null||value===undefined?'—':Number(value).toFixed(2).replace('.',',')+'%';}
    function node(tag,className,text){var el=document.createElement(tag);if(className)el.className=className;if(text!==undefined)el.textContent=text;return el;}
    function metric(label,value){var el=node('div','ms-intel-metric');el.appendChild(node('label','',label));el.appendChild(node('strong','',number(value)));return el;}
    function section(title,sub){var el=node('section','ms-intel-section');var head=node('div','ms-intel-section-title');head.appendChild(node('span','',title));if(sub)head.appendChild(node('small','',sub));el.appendChild(head);return el;}
    function render(data){
        results.innerHTML='';
        var identity=node('div','ms-intel-identity');
        if(data.avatar_url){var avatar=node('img','ms-intel-avatar');avatar.src=data.avatar_url;avatar.alt='';avatar.loading='lazy';identity.appendChild(avatar);}
        var identityText=node('div','');identityText.appendChild(node('strong','',(data.display_name||data.username||'TikTok creator')+(data.verified?' ✓':'')));identityText.appendChild(node('small','','@'+(data.username||'')));
        if(data.bio)identityText.appendChild(node('p','',data.bio));identity.appendChild(identityText);results.appendChild(identity);
        var grid=node('div','ms-intel-grid');
        var stats=data.profile||{};
        grid.appendChild(metric('Followers',stats.followers));
        grid.appendChild(metric('Totale likes',stats.likes));
        grid.appendChild(metric('Volgend',stats.following));
        grid.appendChild(metric('Video’s',stats.videos));
        results.appendChild(grid);
        var avg=data.averages||{};
        var averages=section('Gemiddelde videoprestaties','Op basis van '+(data.sample_size||0)+' gevonden openbare posts');
        var avgGrid=node('div','ms-intel-grid');
        avgGrid.appendChild(metric('Gem. views',avg.views));
        avgGrid.appendChild(metric('Gem. likes',avg.likes));
        avgGrid.appendChild(metric('Gem. comments',avg.comments));
        avgGrid.appendChild(metric('Gem. shares',avg.shares));
        averages.appendChild(avgGrid);results.appendChild(averages);
        var recentRate=section('Gemiddelde engagement · laatste 10 posts','Alleen posts met complete openbare cijfers tellen mee');
        var recentRateGrid=node('div','ms-intel-rates');
        var recentRateCard=node('div','ms-intel-rate');
        recentRateCard.appendChild(node('span','','Gemiddelde engagement'));
        recentRateCard.appendChild(node('b','',pct(data.average_engagement_last_10)));
        recentRateGrid.appendChild(recentRateCard);
        recentRate.appendChild(recentRateGrid);results.appendChild(recentRate);
        var rates=section('Engagement & interactie','Berekend uit beschikbare openbare postcijfers');
        var rateGrid=node('div','ms-intel-rates');
        [['Engagement',data.engagement_rate],['Like rate',(data.rates||{}).likes],['Comment rate',(data.rates||{}).comments],['Share rate',(data.rates||{}).shares]].forEach(function(item){var el=node('div','ms-intel-rate');el.appendChild(node('span','',item[0]));el.appendChild(node('b','',pct(item[1])));rateGrid.appendChild(el);});
        rates.appendChild(rateGrid);results.appendChild(rates);
        var estimate=section('Geschatte sponsored-post opbrengst','Indicatie, geen echte inkomsten of offerte');
        var estimateCard=node('div','ms-intel-estimate');var earning=data.estimated_sponsored_post_earnings;
        estimateCard.appendChild(node('span','','Per gesponsorde post'));
        estimateCard.appendChild(node('b','',earning?','In de gevonden recente posts');
        var tagWrap=node('div','ms-intel-tags');
        (data.hashtags||[]).forEach(function(item){tagWrap.appendChild(node('span','ms-intel-tag',item.tag+' · '+item.count));});
        if(!tagWrap.childNodes.length)tagWrap.appendChild(node('span','ms-intel-copy','Geen hashtags gevonden in de beschikbare posts.'));
        tags.appendChild(tagWrap);results.appendChild(tags);
        var mentions=section('Vermeldingen','Alleen @vermeldingen in gevonden openbare captions');
        var mentionWrap=node('div','ms-intel-tags');
        (data.mentions||[]).forEach(function(item){mentionWrap.appendChild(node('span','ms-intel-tag',item.username+' · '+item.count));});
        if(!mentionWrap.childNodes.length)mentionWrap.appendChild(node('span','ms-intel-copy','Geen vermeldingen gevonden in de beschikbare posts.'));
        mentions.appendChild(mentionWrap);results.appendChild(mentions);
        var posts=section('Recente video’s','Laatste '+(data.posts||[]).length+' gevonden openbare posts');
        var postGrid=node('div','ms-intel-posts');
        (data.posts||[]).slice(0,20).forEach(function(post){
            var card=node('article','ms-intel-post');
            if(post.thumbnail){var img=node('img','ms-intel-thumb');img.src=post.thumbnail;img.alt='TikTok video';img.loading='lazy';img.referrerPolicy='no-referrer';card.appendChild(img);}
            var body=node('div','ms-intel-postbody');body.appendChild(node('div','ms-intel-caption',post.caption||'TikTok video'));
            var values=node('div','ms-intel-poststats');
            [['Views',post.views],['Likes',post.likes],['Comments',post.comments],['Shares',post.shares]].forEach(function(pair){var cell=node('span','',pair[0]);cell.appendChild(node('b','',number(pair[1])));values.appendChild(cell);});
            body.appendChild(values);if(post.engagement_rate!==null&&post.engagement_rate!==undefined)body.appendChild(node('div','ms-intel-postrate','Engagement '+pct(post.engagement_rate)));if(post.published_at)body.appendChild(node('div','ms-intel-copy',new Date(Number(post.published_at)*1000).toLocaleDateString('nl-NL')));if(post.url){var link=node('a','ms-intel-copy','Bekijk video ↗');link.href=post.url;link.target='_blank';link.rel='noopener noreferrer';body.appendChild(link);}
            card.appendChild(body);postGrid.appendChild(card);
        });
        if(!postGrid.childNodes.length)postGrid.appendChild(node('div','ms-intel-copy','TikTok heeft momenteel geen openbare videostatistieken teruggegeven.'));
        posts.appendChild(postGrid);results.appendChild(posts);
        results.appendChild(node('div','ms-intel-source','Bron: '+(data.source||'openbare TikTok-data')+'. Analyse bevat alleen publiek beschikbare gegevens. Ontbrekende waarden worden niet geschat. Laatst bijgewerkt: '+new Date(data.updated_at||Date.now()).toLocaleString('nl-NL')+'.'));
        results.hidden=false;
    }
    var activeUsername=root.getAttribute('data-username')||'';
    function load(force){
        if(busy||(!force&&loaded))return;
        busy=true;state.hidden=false;state.textContent='Openbare TikTok-profielgegevens ophalen…';results.hidden=true;
        fetch(endpoint+'/'+encodeURIComponent(activeUsername)+'/analysis?_='+Date.now(),{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'})
        .then(function(response){return response.json().then(function(data){if(!response.ok||!data.success)throw new Error(data.message||'De profielanalyse kon niet worden geladen.');return data.analysis;});})
        .then(function(data){render(data);state.hidden=true;loaded=true;})
        .catch(function(error){state.textContent=error.message||'Analyse tijdelijk niet beschikbaar. Probeer opnieuw.';})
        .finally(function(){busy=false;});
    }
    var lastAnalysis=null;
    var originalRender=render;
    render=function(data){lastAnalysis=data;originalRender(data);};
    document.getElementById('ms-intel-csv').addEventListener('click',function(){
        if(!lastAnalysis)return;
        var rows=[['section','metric','value'],['profile','username',lastAnalysis.username||''],['profile','followers',lastAnalysis.profile?.followers??''],['profile','total_likes',lastAnalysis.profile?.likes??''],['profile','following',lastAnalysis.profile?.following??''],['profile','videos',lastAnalysis.profile?.videos??''],['averages','views',lastAnalysis.averages?.views??''],['averages','likes',lastAnalysis.averages?.likes??''],['averages','comments',lastAnalysis.averages?.comments??''],['averages','shares',lastAnalysis.averages?.shares??''],['engagement','overall',lastAnalysis.engagement_rate??''],['engagement','last_10_average',lastAnalysis.average_engagement_last_10??''],['earnings','estimated_min_usd',lastAnalysis.estimated_sponsored_post_earnings?.minimum??''],['earnings','estimated_max_usd',lastAnalysis.estimated_sponsored_post_earnings?.maximum??''],['hashtags','tag','count']];
        (lastAnalysis.hashtags||[]).forEach(function(h){rows.push(['hashtag',h.tag,h.count]);});(lastAnalysis.mentions||[]).forEach(function(m){rows.push(['mention',m.username,m.count]);});
        rows.push(['posts','url','published_at','views','likes','comments','shares','engagement_rate','caption']);
        (lastAnalysis.posts||[]).forEach(function(p){rows.push(['post',p.url||'',p.published_at||'',p.views??'',p.likes??'',p.comments??'',p.shares??'',p.engagement_rate??'',p.caption||'']);});
        var csv=rows.map(function(row){return row.map(function(value){return '"'+String(value).replace(/"/g,'""')+'"';}).join(',');}).join('\\r\\n');
        var blob=new Blob(['\\ufeff'+csv],{type:'text/csv;charset=utf-8;'});
        var url=URL.createObjectURL(blob),link=document.createElement('a');
        link.href=url;link.download='mashal-studio-'+(lastAnalysis.username||'creator')+'-analytics.csv';
        document.body.appendChild(link);link.click();link.remove();URL.revokeObjectURL(url);
    });
    document.getElementById('ms-intel-search').addEventListener('submit',function(event){event.preventDefault();var input=document.getElementById('ms-intel-username');var value=(input.value||'').trim().replace(/^@/,'');if(!/^[A-Za-z0-9._]{1,24}$/.test(value)){state.hidden=false;state.textContent='Vul een geldige openbare TikTok-gebruikersnaam in.';return;}activeUsername=value;loaded=false;lastAnalysis=null;load(true);});
    launch.addEventListener('click',function(){var open=!panel.classList.contains('is-open');panel.classList.toggle('is-open',open);launch.setAttribute('aria-expanded',open?'true':'false');if(open)load(false);});
    refresh.addEventListener('click',function(){load(true);});
}());
</script>
+Number(earning.minimum).toLocaleString('en-US',{maximumFractionDigits:0})+' – ,'In de gevonden recente posts');
        var tagWrap=node('div','ms-intel-tags');
        (data.hashtags||[]).forEach(function(item){tagWrap.appendChild(node('span','ms-intel-tag',item.tag+' · '+item.count));});
        if(!tagWrap.childNodes.length)tagWrap.appendChild(node('span','ms-intel-copy','Geen hashtags gevonden in de beschikbare posts.'));
        tags.appendChild(tagWrap);results.appendChild(tags);
        var mentions=section('Vermeldingen','Alleen @vermeldingen in gevonden openbare captions');
        var mentionWrap=node('div','ms-intel-tags');
        (data.mentions||[]).forEach(function(item){mentionWrap.appendChild(node('span','ms-intel-tag',item.username+' · '+item.count));});
        if(!mentionWrap.childNodes.length)mentionWrap.appendChild(node('span','ms-intel-copy','Geen vermeldingen gevonden in de beschikbare posts.'));
        mentions.appendChild(mentionWrap);results.appendChild(mentions);
        var posts=section('Recente video’s','Laatste '+(data.posts||[]).length+' gevonden openbare posts');
        var postGrid=node('div','ms-intel-posts');
        (data.posts||[]).slice(0,12).forEach(function(post){
            var card=node('article','ms-intel-post');
            if(post.thumbnail){var img=node('img','ms-intel-thumb');img.src=post.thumbnail;img.alt='TikTok video';img.loading='lazy';img.referrerPolicy='no-referrer';card.appendChild(img);}
            var body=node('div','ms-intel-postbody');body.appendChild(node('div','ms-intel-caption',post.caption||'TikTok video'));
            var values=node('div','ms-intel-poststats');
            [['Views',post.views],['Likes',post.likes],['Comments',post.comments],['Shares',post.shares]].forEach(function(pair){var cell=node('span','',pair[0]);cell.appendChild(node('b','',number(pair[1])));values.appendChild(cell);});
            body.appendChild(values);if(post.url){var link=node('a','ms-intel-copy','Bekijk video ↗');link.href=post.url;link.target='_blank';link.rel='noopener noreferrer';body.appendChild(link);}
            card.appendChild(body);postGrid.appendChild(card);
        });
        if(!postGrid.childNodes.length)postGrid.appendChild(node('div','ms-intel-copy','TikTok heeft momenteel geen openbare videostatistieken teruggegeven.'));
        posts.appendChild(postGrid);results.appendChild(posts);
        results.appendChild(node('div','ms-intel-source','Bron: '+(data.source||'openbare TikTok-data')+'. Analyse bevat alleen publiek beschikbare gegevens. Ontbrekende waarden worden niet geschat. Laatst bijgewerkt: '+new Date(data.updated_at||Date.now()).toLocaleString('nl-NL')+'.'));
        results.hidden=false;
    }
    function load(force){
        if(busy||(!force&&loaded))return;
        busy=true;state.hidden=false;state.textContent='Openbare TikTok-profielgegevens ophalen…';results.hidden=true;
        fetch(endpoint+(endpoint.indexOf('?')<0?'?':'&')+'_='+Date.now(),{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'})
        .then(function(response){return response.json().then(function(data){if(!response.ok||!data.success)throw new Error(data.message||'De profielanalyse kon niet worden geladen.');return data.analysis;});})
        .then(function(data){render(data);state.hidden=true;loaded=true;})
        .catch(function(error){state.textContent=error.message||'Analyse tijdelijk niet beschikbaar. Probeer opnieuw.';})
        .finally(function(){busy=false;});
    }
    var lastAnalysis=null;
    var originalRender=render;
    render=function(data){lastAnalysis=data;originalRender(data);};
    document.getElementById('ms-intel-csv').addEventListener('click',function(){
        if(!lastAnalysis)return;
        var rows=[['username','video_url','published_at','views','likes','comments','shares','engagement_rate','caption']];
        (lastAnalysis.posts||[]).forEach(function(p){rows.push([lastAnalysis.username,p.url||'',p.published_at||'',p.views??'',p.likes??'',p.comments??'',p.shares??'',p.engagement_rate??'',p.caption||'']);});
        var csv=rows.map(function(row){return row.map(function(value){return '"'+String(value).replace(/"/g,'""')+'"';}).join(',');}).join('\\r\\n');
        var blob=new Blob(['\\ufeff'+csv],{type:'text/csv;charset=utf-8;'});
        var url=URL.createObjectURL(blob),link=document.createElement('a');
        link.href=url;link.download='mashal-studio-'+(lastAnalysis.username||'creator')+'-analytics.csv';
        document.body.appendChild(link);link.click();link.remove();URL.revokeObjectURL(url);
    });
    launch.addEventListener('click',function(){var open=!panel.classList.contains('is-open');panel.classList.toggle('is-open',open);launch.setAttribute('aria-expanded',open?'true':'false');if(open)load(false);});
    refresh.addEventListener('click',function(){load(true);});
}());
</script>
+Number(earning.maximum).toLocaleString('en-US',{maximumFractionDigits:0})+' USD':'Niet beschikbaar'));
        estimateCard.appendChild(node('small','',earning?earning.basis:'Er zijn onvoldoende openbare gemiddelde weergaven om een indicatie te berekenen.'));estimate.appendChild(estimateCard);results.appendChild(estimate);
        var tags=section('Meest gebruikte hashtags','In de gevonden recente posts');
        var tagWrap=node('div','ms-intel-tags');
        (data.hashtags||[]).forEach(function(item){tagWrap.appendChild(node('span','ms-intel-tag',item.tag+' · '+item.count));});
        if(!tagWrap.childNodes.length)tagWrap.appendChild(node('span','ms-intel-copy','Geen hashtags gevonden in de beschikbare posts.'));
        tags.appendChild(tagWrap);results.appendChild(tags);
        var mentions=section('Vermeldingen','Alleen @vermeldingen in gevonden openbare captions');
        var mentionWrap=node('div','ms-intel-tags');
        (data.mentions||[]).forEach(function(item){mentionWrap.appendChild(node('span','ms-intel-tag',item.username+' · '+item.count));});
        if(!mentionWrap.childNodes.length)mentionWrap.appendChild(node('span','ms-intel-copy','Geen vermeldingen gevonden in de beschikbare posts.'));
        mentions.appendChild(mentionWrap);results.appendChild(mentions);
        var posts=section('Recente video’s','Laatste '+(data.posts||[]).length+' gevonden openbare posts');
        var postGrid=node('div','ms-intel-posts');
        (data.posts||[]).slice(0,12).forEach(function(post){
            var card=node('article','ms-intel-post');
            if(post.thumbnail){var img=node('img','ms-intel-thumb');img.src=post.thumbnail;img.alt='TikTok video';img.loading='lazy';img.referrerPolicy='no-referrer';card.appendChild(img);}
            var body=node('div','ms-intel-postbody');body.appendChild(node('div','ms-intel-caption',post.caption||'TikTok video'));
            var values=node('div','ms-intel-poststats');
            [['Views',post.views],['Likes',post.likes],['Comments',post.comments],['Shares',post.shares]].forEach(function(pair){var cell=node('span','',pair[0]);cell.appendChild(node('b','',number(pair[1])));values.appendChild(cell);});
            body.appendChild(values);if(post.url){var link=node('a','ms-intel-copy','Bekijk video ↗');link.href=post.url;link.target='_blank';link.rel='noopener noreferrer';body.appendChild(link);}
            card.appendChild(body);postGrid.appendChild(card);
        });
        if(!postGrid.childNodes.length)postGrid.appendChild(node('div','ms-intel-copy','TikTok heeft momenteel geen openbare videostatistieken teruggegeven.'));
        posts.appendChild(postGrid);results.appendChild(posts);
        results.appendChild(node('div','ms-intel-source','Bron: '+(data.source||'openbare TikTok-data')+'. Analyse bevat alleen publiek beschikbare gegevens. Ontbrekende waarden worden niet geschat. Laatst bijgewerkt: '+new Date(data.updated_at||Date.now()).toLocaleString('nl-NL')+'.'));
        results.hidden=false;
    }
    function load(force){
        if(busy||(!force&&loaded))return;
        busy=true;state.hidden=false;state.textContent='Openbare TikTok-profielgegevens ophalen…';results.hidden=true;
        fetch(endpoint+(endpoint.indexOf('?')<0?'?':'&')+'_='+Date.now(),{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'})
        .then(function(response){return response.json().then(function(data){if(!response.ok||!data.success)throw new Error(data.message||'De profielanalyse kon niet worden geladen.');return data.analysis;});})
        .then(function(data){render(data);state.hidden=true;loaded=true;})
        .catch(function(error){state.textContent=error.message||'Analyse tijdelijk niet beschikbaar. Probeer opnieuw.';})
        .finally(function(){busy=false;});
    }
    var lastAnalysis=null;
    var originalRender=render;
    render=function(data){lastAnalysis=data;originalRender(data);};
    document.getElementById('ms-intel-csv').addEventListener('click',function(){
        if(!lastAnalysis)return;
        var rows=[['username','video_url','published_at','views','likes','comments','shares','engagement_rate','caption']];
        (lastAnalysis.posts||[]).forEach(function(p){rows.push([lastAnalysis.username,p.url||'',p.published_at||'',p.views??'',p.likes??'',p.comments??'',p.shares??'',p.engagement_rate??'',p.caption||'']);});
        var csv=rows.map(function(row){return row.map(function(value){return '"'+String(value).replace(/"/g,'""')+'"';}).join(',');}).join('\\r\\n');
        var blob=new Blob(['\\ufeff'+csv],{type:'text/csv;charset=utf-8;'});
        var url=URL.createObjectURL(blob),link=document.createElement('a');
        link.href=url;link.download='mashal-studio-'+(lastAnalysis.username||'creator')+'-analytics.csv';
        document.body.appendChild(link);link.click();link.remove();URL.revokeObjectURL(url);
    });
    launch.addEventListener('click',function(){var open=!panel.classList.contains('is-open');panel.classList.toggle('is-open',open);launch.setAttribute('aria-expanded',open?'true':'false');if(open)load(false);});
    refresh.addEventListener('click',function(){load(true);});
}());
</script>
