@verbatim
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نظامي — كل طلباتك في مكان واحد</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
/*
VOICE: واثق ودافي، بيكلّم صاحبة بيزنس أونلاين بلغتها
IDEA: رحلة الطلب — من رسالة واتساب لحد الفلوس ما توصل
PICTURE: لوحة نظامي نفسها متحركة جوا شاشة، وحواليها كروت طلبات طايرة
COLOUR and TYPE: موف غامق + كورال + كريمي، خط Cairo
LAYOUT: هيرو غامق بعرض الشاشة، بعده أقسام فاتحة ومسار طلب متحرك
*/
:root{
  --ink:#21182E;--ink2:#5E5470;--muted:#9A8FA8;--plum:#3B1F5C;--plum2:#6B2C6F;--coral:#FF6B4A;--coral2:#FFB36B;
  --cream:#F7F1EA;--soft:#F1E8DE;--line:#EADFD3;--violet:#8B5CF6;--mint:#1FAA7C;--sky:#3D7BF5;--sun:#E0900C;--red:#E5484D;
  --shadow:0 1px 2px rgba(33,24,46,.05),0 18px 40px -20px rgba(33,24,46,.28);
}
*{box-sizing:border-box;min-width:0}
html{scroll-behavior:smooth;scroll-padding-top:80px}
body{margin:0;font-family:"Cairo","Segoe UI",Tahoma,sans-serif;background:var(--cream);color:var(--ink);font-size:16px;line-height:1.7;overflow-x:clip;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
.wrap{max-width:1200px;margin:0 auto;padding:0 max(4vw,16px)}
.ic{width:20px;height:20px;flex-shrink:0;display:inline-block}
.btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:16px;padding:14px 24px;font:inherit;font-weight:700;font-size:16px;cursor:pointer;transition:transform .2s,box-shadow .2s;white-space:nowrap}
.btn:hover{transform:translateY(-2px)}
.btn.coral{background:var(--coral);color:#fff;box-shadow:0 16px 30px -14px var(--coral)}
.btn.glass{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.22)}
.btn.dark{background:var(--ink);color:#fff}
.btn .ic{width:18px;height:18px}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:14px;color:var(--coral);background:#FFE7E0;border-radius:99px;padding:6px 14px}
.eyebrow i{width:8px;height:8px;border-radius:50%;background:currentColor}
h2.title{font-size:clamp(30px,4vw,46px);line-height:1.2;margin:16px 0 12px;font-weight:900;text-wrap:balance}
.lead{font-size:18px;color:var(--ink2);max-width:620px;margin:0}
section{padding:clamp(64px,9vw,120px) 0}
.center{text-align:center}.center .lead{margin:0 auto}

/* ---------- الهيدر ---------- */
.nav{position:fixed;top:0;inset-inline:0;z-index:50;transition:.3s}
.nav .wrap{display:flex;align-items:center;gap:28px;height:76px}
.nav.solid{background:rgba(33,24,46,.86);backdrop-filter:blur(14px);box-shadow:0 10px 30px -20px rgba(0,0,0,.6)}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:22px;color:#fff}
.logo b{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,var(--coral),var(--coral2));display:grid;place-items:center;transform:rotate(-8deg);box-shadow:0 8px 20px -8px var(--coral);font-size:18px}
.nav ul{display:flex;gap:6px;list-style:none;margin:0;padding:0}
.nav ul a{color:#D9D0E4;font-weight:600;font-size:15px;padding:8px 12px;border-radius:10px;transition:.2s}
.nav ul a:hover{color:#fff;background:rgba(255,255,255,.08)}
.nav .btn{margin-inline-start:auto;padding:10px 18px;font-size:15px}
.burger{display:none;margin-inline-start:auto;background:rgba(255,255,255,.1);border:0;color:#fff;width:44px;height:44px;border-radius:12px;cursor:pointer}

/* ---------- الهيرو ---------- */
.hero{position:relative;overflow:hidden;color:#fff;padding:150px 0 110px;background:
  radial-gradient(700px 500px at 85% 10%,rgba(255,107,74,.35),transparent 60%),
  radial-gradient(600px 500px at 5% 90%,rgba(139,92,246,.35),transparent 60%),
  linear-gradient(160deg,#1C1428 0%,var(--plum) 55%,#4A1F55 100%)}
.hero::before{content:"";position:absolute;inset:0;background:radial-gradient(rgba(255,255,255,.12) 1px,transparent 1.4px) 0 0/26px 26px;mask:radial-gradient(ellipse at 30% 40%,#000 20%,transparent 70%)}
.hero .wrap{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:48px;align-items:center}
.hero h1{font-size:clamp(34px,4.4vw,54px);line-height:1.15;margin:20px 0 18px;font-weight:900;text-wrap:balance}
.hero p.sub{font-size:19px;color:#E2DAEC;max-width:520px;margin:0 0 30px}
.hero .chip{display:inline-flex;align-items:center;gap:10px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:99px;padding:6px 16px 6px 8px;font-size:14px;color:#EDE6F5}
.hero .chip span{background:var(--coral);color:#fff;border-radius:99px;padding:2px 10px;font-weight:700;font-size:12px}
.ctas{display:flex;gap:12px;flex-wrap:wrap}
.trust{display:flex;gap:22px;margin-top:34px;flex-wrap:wrap;color:#CFC5DB;font-size:14px}
.trust div{display:flex;align-items:center;gap:8px}
.trust .ic{color:var(--mint);width:18px;height:18px}

/* شاشة الداشبورد */
.stage{position:relative;perspective:1600px}
.screen{background:#F7F1EA;border-radius:22px;box-shadow:0 50px 90px -30px rgba(0,0,0,.7),0 0 0 1px rgba(255,255,255,.12);overflow:hidden;transform:rotateY(-10deg) rotateX(4deg);transform-origin:left center;transition:transform .8s;display:grid;grid-template-columns:minmax(0,1fr) 92px;height:440px}
.stage:hover .screen{transform:rotateY(-4deg) rotateX(2deg)}
.scr-side{background:var(--ink);padding:16px 10px;display:flex;flex-direction:column;gap:8px;align-items:center}
.scr-side .lg{width:30px;height:30px;border-radius:10px;background:linear-gradient(135deg,var(--coral),var(--coral2));margin-bottom:10px}
.scr-side i{display:block;width:62px;height:24px;border-radius:8px;background:rgba(255,255,255,.08)}
.scr-side i.on{background:var(--coral)}
.scr-main{padding:16px;display:flex;flex-direction:column;gap:12px;overflow:hidden;color:var(--ink)}
.scr-hero{border-radius:16px;padding:14px 16px;color:#fff;background:linear-gradient(118deg,var(--plum),var(--plum2) 60%,var(--coral) 130%)}
.scr-hero b{font-size:16px}.scr-hero small{display:block;opacity:.7;font-size:11px}
.scr-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.scr-kpi{background:#fff;border-radius:12px;padding:10px;box-shadow:var(--shadow);display:flex;gap:8px;align-items:center}
.scr-kpi u{width:28px;height:28px;border-radius:9px;flex-shrink:0}
.scr-kpi small{display:block;font-size:10px;color:var(--muted);line-height:1.3}
.scr-kpi b{font-size:15px;line-height:1.3;white-space:nowrap}
.scr-pipe{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}
.scr-pipe div{background:#fff;border-radius:10px;padding:8px;border-top:3px solid var(--c);box-shadow:var(--shadow)}
.scr-pipe b{display:block;color:var(--c);font-size:17px;line-height:1.2}
.scr-pipe small{font-size:10px;color:var(--ink2)}
.scr-table{background:#fff;border-radius:12px;box-shadow:var(--shadow);overflow:hidden}
.scr-row{display:grid;grid-template-columns:44px minmax(0,1fr) 70px 64px;gap:8px;align-items:center;padding:8px 12px;border-bottom:1px solid #F3ECE4;font-size:11px}
.scr-row:last-child{border:0}
.scr-row .av{width:22px;height:22px;border-radius:7px;display:inline-grid;place-items:center;color:#fff;font-weight:700;font-size:10px;margin-inline-end:6px;vertical-align:middle}
.bd{display:inline-block;padding:1px 8px;border-radius:99px;font-size:10px;font-weight:700}
.float{position:absolute;background:#fff;color:var(--ink);border-radius:18px;padding:12px 14px;box-shadow:0 26px 50px -18px rgba(0,0,0,.55);display:flex;align-items:center;gap:10px;font-size:13px;animation:bob 6s ease-in-out infinite;z-index:2}
.float .dot{width:36px;height:36px;border-radius:12px;display:grid;place-items:center;flex-shrink:0;color:#fff}
.float .dot .ic{width:18px;height:18px}
.float b{display:block;font-size:14px}
.float small{color:var(--muted)}
.f1{top:-34px;left:6%}
.f2{bottom:40px;left:-34px;animation-delay:-2s}
.f3{bottom:-26px;right:24%;animation-delay:-4s}
.pulse{position:absolute;top:-4px;left:-4px;width:12px;height:12px;border-radius:50%;background:var(--coral)}
.pulse::after{content:"";position:absolute;inset:0;border-radius:50%;background:var(--coral);animation:ping 1.8s infinite}
@keyframes bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
@keyframes ping{0%{transform:scale(1);opacity:.7}100%{transform:scale(3);opacity:0}}

/* شريط القنوات */
.channels{background:var(--ink);color:#BFB4CC;padding:22px 0;overflow:hidden;border-top:1px solid rgba(255,255,255,.06)}
.marquee{display:flex;gap:44px;width:max-content;animation:slide 30s linear infinite}
.marquee span{display:flex;align-items:center;gap:10px;font-weight:700;font-size:17px;white-space:nowrap}
.marquee span i{width:8px;height:8px;border-radius:50%;background:var(--coral)}
@keyframes slide{to{transform:translateX(50%)}}

/* المشكلة */
.pain{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:46px}
.pain div{background:#fff;border-radius:24px;padding:26px;box-shadow:var(--shadow);position:relative}
.pain s{display:block;text-decoration:none;font-size:15px;color:var(--red);font-weight:700;margin-bottom:6px}
.pain p{margin:0;color:var(--ink2)}
.pain div::after{content:"";position:absolute;top:22px;left:22px;width:34px;height:34px;border-radius:50%;background:#FDE4E4 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E5484D' stroke-width='2.4' stroke-linecap='round'%3E%3Cpath d='M7 7l10 10M17 7 7 17'/%3E%3C/svg%3E") center/16px no-repeat}

/* رحلة الطلب */
.journey{background:#fff;border-radius:36px;padding:clamp(28px,4vw,56px);box-shadow:var(--shadow);margin-top:46px;position:relative;overflow:hidden}
.journey::before{content:"";position:absolute;width:420px;height:420px;border-radius:50%;background:radial-gradient(var(--coral-soft,#FFE7E0),transparent 70%);top:-200px;left:-120px}
.track{position:relative;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));margin-top:20px}
.track::before{content:"";position:absolute;top:31px;right:10%;left:10%;height:4px;background:var(--soft);border-radius:99px}
.track .fill{position:absolute;top:31px;right:10%;height:4px;border-radius:99px;background:linear-gradient(270deg,var(--coral),var(--violet));transition:width .8s cubic-bezier(.6,0,.2,1);width:0}
.node{position:relative;text-align:center;z-index:1}
.node .n{width:66px;height:66px;border-radius:22px;margin:0 auto 12px;display:grid;place-items:center;background:#fff;border:2px solid var(--soft);color:var(--muted);transition:.5s}
.node .n .ic{width:26px;height:26px}
.node.done .n{background:var(--c);border-color:var(--c);color:#fff;box-shadow:0 14px 26px -12px var(--c)}
.node.now .n{transform:scale(1.12)}
.node b{display:block;font-size:16px}
.node small{color:var(--muted);font-size:13px;display:block;line-height:1.5;padding:0 6px}
.jcard{display:flex;align-items:center;gap:16px;background:var(--cream);border-radius:20px;padding:16px 20px;margin:34px auto 0;max-width:520px;position:relative;z-index:1}
.jcard .av{width:48px;height:48px;border-radius:15px;background:var(--violet);color:#fff;display:grid;place-items:center;font-weight:800;font-size:20px;flex-shrink:0}
.jcard .who b{display:block}
.jcard .who small{color:var(--muted)}
.jcard .st{margin-inline-start:auto;text-align:left}
.jcard .st .bd{font-size:13px;padding:4px 12px;transition:.4s}
.jcard .st div{font-weight:800;margin-top:4px}

/* المميزات */
.bento{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:18px;margin-top:46px}
.tile{background:#fff;border-radius:28px;padding:28px;box-shadow:var(--shadow);position:relative;overflow:hidden;transition:transform .3s}
.tile:hover{transform:translateY(-4px)}
.tile h3{font-size:21px;margin:14px 0 6px;font-weight:800}
.tile p{margin:0;color:var(--ink2)}
.tile .bub{width:52px;height:52px;border-radius:17px;display:grid;place-items:center}
.tile .bub .ic{width:24px;height:24px}
.t-a{grid-column:span 4;background:linear-gradient(140deg,var(--ink),var(--plum));color:#fff}
.t-a p{color:#D3CADF}
.t-b{grid-column:span 2}.t-c{grid-column:span 2}.t-d{grid-column:span 2}.t-e{grid-column:span 2}
.t-f{grid-column:span 3}.t-g{grid-column:span 3}
.mini-board{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:22px}
.mini-board .col{background:rgba(255,255,255,.07);border-radius:14px;padding:8px}
.mini-board .col>b{display:flex;align-items:center;gap:6px;font-size:12px;margin-bottom:8px;color:#E9E2F2}
.mini-board .col>b i{width:7px;height:7px;border-radius:50%}
.mini-board .oc{background:#fff;color:var(--ink);border-radius:10px;padding:7px 9px;font-size:11px;margin-bottom:6px;border-inline-start:3px solid var(--c)}
.mini-board .oc b{display:block;font-size:12px}
.ring{width:110px;height:110px;border-radius:50%;display:grid;place-items:center;margin:18px auto 0;background:conic-gradient(var(--mint) 0 306deg,var(--soft) 0)}
.ring span{width:84px;height:84px;border-radius:50%;background:#fff;display:grid;place-items:center;font-weight:900;font-size:22px}
.bars{margin-top:18px;display:flex;flex-direction:column;gap:10px}
.bars div{display:grid;grid-template-columns:90px 1fr;gap:10px;align-items:center;font-size:13px}
.bars u{display:block;height:9px;border-radius:99px;background:linear-gradient(270deg,var(--coral),var(--coral2))}
.money{font-size:34px;font-weight:900;margin-top:16px;color:var(--coral)}
.phone{width:150px;height:250px;border-radius:30px;background:var(--ink);padding:9px;margin:18px auto 0;box-shadow:0 30px 50px -24px rgba(33,24,46,.6)}
.phone div{height:100%;border-radius:22px;background:var(--cream);padding:10px;display:flex;flex-direction:column;gap:7px}
.phone i{display:block;border-radius:9px;background:#fff;height:34px;box-shadow:var(--shadow)}
.phone i:first-child{height:54px;background:linear-gradient(118deg,var(--plum),var(--coral))}
.badges{display:flex;gap:10px;margin-top:18px;flex-wrap:wrap}
.badges span{width:46px;height:46px;border-radius:15px;display:grid;place-items:center;color:#fff}
.badges span .ic{width:20px;height:20px}
.locks{display:flex;gap:10px;margin-top:18px;flex-wrap:wrap}
.locks span{background:var(--cream);border-radius:12px;padding:8px 12px;font-size:13px;font-weight:600;display:flex;gap:6px;align-items:center}
.locks .ic{width:16px;height:16px;color:var(--mint)}

/* الشاشات */
.showcase{background:linear-gradient(160deg,#1C1428,var(--plum));color:#fff;border-radius:44px;margin:0 max(2vw,10px)}
.showcase .lead{color:#D3CADF}
.showcase .eyebrow{background:rgba(255,107,74,.16)}
.tabs{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;margin:36px auto 28px;background:rgba(255,255,255,.07);padding:6px;border-radius:18px;width:fit-content;max-width:100%}
.tabs button{border:0;background:none;color:#D3CADF;font:inherit;font-weight:700;padding:10px 18px;border-radius:13px;cursor:pointer;transition:.2s;min-height:44px}
.tabs button.on{background:#fff;color:var(--ink)}
.panel{display:none;animation:fade .5s ease}
.panel.on{display:block}
@keyframes fade{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.window{background:var(--cream);border-radius:24px;overflow:hidden;box-shadow:0 40px 80px -30px rgba(0,0,0,.7);color:var(--ink);max-width:1000px;margin:0 auto}
.window .bar{background:#fff;padding:12px 18px;display:flex;gap:8px;align-items:center;border-bottom:1px solid var(--line)}
.window .bar i{width:11px;height:11px;border-radius:50%;background:#E6DCD1}
.window .bar span{margin-inline-start:auto;font-size:13px;color:var(--muted);background:var(--cream);border-radius:8px;padding:3px 14px}
.window .body{padding:22px;min-height:360px}
.w-board{display:grid;grid-template-columns:repeat(5,minmax(150px,1fr));gap:12px;overflow-x:auto}
.w-board .col{background:#EFE6DC;border-radius:18px;padding:10px}
.w-board .col>b{display:flex;align-items:center;gap:6px;font-size:14px;margin:2px 4px 10px}
.w-board .col>b i{width:9px;height:9px;border-radius:50%}
.w-board .col>b em{margin-inline-start:auto;font-style:normal;background:#fff;border-radius:99px;padding:0 9px;font-size:12px}
.w-card{background:#fff;border-radius:14px;padding:11px;margin-bottom:9px;box-shadow:var(--shadow);border-inline-start:4px solid var(--c);font-size:13px}
.w-card .t{display:flex;justify-content:space-between;color:var(--muted);font-size:11px}
.w-card b{display:block;margin-top:4px}
.w-card strong{display:block;margin-top:6px}
.w-prod{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.w-prod div{background:#fff;border-radius:20px;padding:12px;box-shadow:var(--shadow)}
.w-prod .th{height:90px;border-radius:14px;display:grid;place-items:center;color:#fff;font-size:34px;font-weight:900;margin-bottom:10px}
.w-prod b{display:block}
.w-prod strong{display:block;font-size:19px;margin-top:4px}
.w-prod u{display:block;height:6px;border-radius:99px;background:var(--soft);margin-top:8px;overflow:hidden;text-decoration:none}
.w-prod u span{display:block;height:100%;background:linear-gradient(270deg,var(--mint),#7BDDB8)}
.w-prof{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);gap:16px}
.w-cover{grid-column:1/-1;height:110px;border-radius:20px;background:linear-gradient(118deg,var(--plum),var(--plum2) 55%,var(--coral) 125%);position:relative}
.w-cover u{position:absolute;bottom:-40px;right:24px;width:86px;height:86px;border-radius:26px;background:var(--violet);border:5px solid var(--cream);display:grid;place-items:center;color:#fff;font-weight:900;font-size:34px;text-decoration:none}
.w-prof .who{padding:44px 6px 0}
.w-prof .who b{font-size:22px;display:block}
.w-prof .box{background:#fff;border-radius:18px;padding:16px;box-shadow:var(--shadow)}
.w-prof .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:10px}
.w-prof .grid span{border-radius:14px;padding:10px 4px;text-align:center;background:var(--cream);font-size:11px;font-weight:700}
.w-prof .grid span u{width:34px;height:34px;border-radius:11px;margin:0 auto 6px;display:block}
.w-login{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;align-items:stretch}
.w-login .f{background:#fff;border-radius:20px;padding:22px;box-shadow:var(--shadow)}
.w-login .f b{font-size:22px;display:block;margin-bottom:12px}
.w-login .f i{display:block;height:42px;border-radius:12px;background:#FAF6F1;margin-bottom:10px}
.w-login .f i.c{background:var(--coral)}
.w-login .art{border-radius:20px;background:linear-gradient(150deg,var(--plum),var(--plum2) 55%,var(--coral) 135%);color:#fff;padding:22px;font-weight:800;font-size:22px;line-height:1.5}

/* الأرقام */
.nums{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px;margin-top:46px}
.num{background:#fff;border-radius:24px;padding:26px;box-shadow:var(--shadow);text-align:center}
.num b{display:block;font-size:clamp(38px,4vw,52px);font-weight:900;line-height:1.1;background:linear-gradient(120deg,var(--plum),var(--coral));-webkit-background-clip:text;background-clip:text;color:transparent}
.num span{color:var(--ink2)}

/* الأسئلة */
.faq{max-width:800px;margin:40px auto 0;display:flex;flex-direction:column;gap:12px}
.faq details{background:#fff;border-radius:20px;box-shadow:var(--shadow);padding:6px 22px}
.faq summary{list-style:none;cursor:pointer;font-weight:700;font-size:17px;padding:14px 0;display:flex;align-items:center;gap:12px}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";margin-inline-start:auto;width:32px;height:32px;border-radius:10px;background:var(--cream);display:grid;place-items:center;font-size:20px;transition:.3s;flex-shrink:0}
.faq details[open] summary::after{transform:rotate(45deg);background:var(--coral);color:#fff}
.faq p{margin:0 0 16px;color:var(--ink2)}

/* CTA */
.cta{position:relative;overflow:hidden;border-radius:40px;padding:clamp(40px,6vw,80px);text-align:center;color:#fff;background:linear-gradient(118deg,var(--plum),var(--plum2) 55%,var(--coral) 130%)}
.cta::before,.cta::after{content:"";position:absolute;border-radius:50%}
.cta::before{width:380px;height:380px;right:-120px;top:-180px;background:rgba(255,255,255,.08)}
.cta::after{width:240px;height:240px;left:-60px;bottom:-130px;background:rgba(255,179,107,.3)}
.cta>*{position:relative;z-index:1}
.cta h2{font-size:clamp(30px,4.4vw,50px);margin:0 0 12px;font-weight:900;line-height:1.2;text-wrap:balance}
.cta p{color:#EDE5F5;font-size:18px;margin:0 auto 28px;max-width:560px}
.cta .btn.coral{background:#fff;color:var(--plum);box-shadow:0 20px 34px -16px rgba(0,0,0,.5)}
footer{padding:40px 0;color:var(--muted);font-size:14px}
footer .wrap{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
footer .logo{color:var(--ink);font-size:19px}
footer .logo b{width:32px;height:32px}
footer nav{display:flex;gap:18px;margin-inline-start:auto;flex-wrap:wrap}
footer nav a:hover{color:var(--coral)}

.reveal{opacity:0;transform:translateY(26px);transition:opacity .8s,transform .8s}
.reveal.in{opacity:1;transform:none}

@media(max-width:980px){
  .hero .wrap{grid-template-columns:minmax(0,1fr)}
  .hero{padding-top:120px}
  .stage{margin-top:20px}
  .screen{transform:none}
  .bento{grid-template-columns:repeat(2,minmax(0,1fr))}
  .t-a,.t-f,.t-g{grid-column:span 2}.t-b,.t-c,.t-d,.t-e{grid-column:span 1}
  .nums{grid-template-columns:repeat(2,minmax(0,1fr))}
  .w-prod{grid-template-columns:repeat(2,minmax(0,1fr))}
  .nav ul{display:none}.nav .btn{display:none}.burger{display:grid;place-items:center}
  .nav.open{background:rgba(33,24,46,.97)}
  .nav.open ul{display:flex;flex-direction:column;position:absolute;top:76px;inset-inline:0;background:rgba(33,24,46,.97);padding:10px 16px 20px}
  .nav.open ul a{display:block;padding:12px}
}
@media(max-width:640px){
  .screen{grid-template-columns:minmax(0,1fr);height:auto}
  .scr-side{display:none}
  .scr-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
  .scr-row{grid-template-columns:40px minmax(0,1fr) 60px}
  .scr-row>:nth-child(4){display:none}
  .f2{left:-6px;bottom:-30px}.f1{left:4px;top:-40px}.f3{display:none}
  .pain{grid-template-columns:minmax(0,1fr)}
  .track{grid-template-columns:minmax(0,1fr);gap:16px}
  .track::before,.track .fill{display:none}
  .node{display:grid;grid-template-columns:56px minmax(0,1fr);text-align:start;gap:12px;align-items:center}
  .node .n{width:56px;height:56px;margin:0;border-radius:18px}
  .node small{padding:0}
  .bento{grid-template-columns:minmax(0,1fr)}
  .t-a,.t-b,.t-c,.t-d,.t-e,.t-f,.t-g{grid-column:auto}
  .mini-board{grid-template-columns:repeat(2,minmax(0,1fr))}
  .w-prof,.w-login{grid-template-columns:minmax(0,1fr)}
  .w-login .art{display:none}
  .showcase{border-radius:28px}
  .window .body{padding:14px}
  .jcard{flex-wrap:wrap}
}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.reveal{opacity:1;transform:none}}
</style>
</head>
<body>

<header class="nav" id="nav">
  <div class="wrap">
    <a class="logo" href="#top"><b>✦</b>نظامي</a>
    <ul id="menu">
      <li><a href="#journey">رحلة الطلب</a></li>
      <li><a href="#features">المميزات</a></li>
      <li><a href="#screens">الشاشات</a></li>
      <li><a href="#faq">أسئلة</a></li>
      <li><a href="/login">دخول</a></li>
    </ul>
    <a class="btn coral" href="/register">ابدئي ببلاش</a>
    <button class="burger" id="burger" aria-label="القائمة"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  </div>
</header>

<section class="hero" id="top">
  <div class="wrap">
    <div>
      <div class="chip"><span>جديد</span>صفحة البروفايل والإنجازات</div>
      <h1>كل طلباتك في مكان واحد. من رسالة الواتساب لحد ما الفلوس توصل.</h1>
      <p class="sub">نظامي بيرتّب شغل البيزنس الأونلاين: الطلبات والعملاء والمنتجات وشركات الشحن، وبيقولك مكسبك الحقيقي من غير ولا جدول إكسل.</p>
      <div class="ctas">
        <a class="btn coral" href="/register">ابدئي دلوقتي ببلاش <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg></a>
        <a class="btn glass" href="#screens">شوفي الشاشات</a>
      </div>
      <div class="trust">
        <div><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>بالعربي من اليمين للشمال</div>
        <div><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>شغال على الموبايل</div>
        <div><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>27 محافظة جاهزين</div>
      </div>
    </div>

    <div class="stage" aria-label="شاشة لوحة التحكم في نظامي">
      <div class="float f1"><div class="pulse"></div><div class="dot" style="background:var(--sky)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5"/></svg></div><div><b>طلب جديد #1025</b><small>من إنستجرام · 2 قطعة</small></div></div>
      <div class="screen">
        <div class="scr-main">
          <div class="scr-hero"><b>مساء الخير، منى</b><small>الخميس، 3 ديسمبر</small></div>
          <div class="scr-kpis">
            <div class="scr-kpi"><u style="background:#FFE7E0"></u><div><small>طلبات النهارده</small><b data-count="18">0</b></div></div>
            <div class="scr-kpi"><u style="background:#F0EAFF"></u><div><small>مبيعات اتسلّمت</small><b data-count="12480" data-suffix=" ج.م">0</b></div></div>
            <div class="scr-kpi"><u style="background:#DDF5EC"></u><div><small>ربح تقريبي</small><b data-count="5320" data-suffix=" ج.م">0</b></div></div>
          </div>
          <div class="scr-pipe">
            <div style="--c:var(--sky)"><b>6</b><small>جديد</small></div>
            <div style="--c:var(--violet)"><b>4</b><small>اتأكد</small></div>
            <div style="--c:var(--sun)"><b>3</b><small>اتجهز</small></div>
            <div style="--c:var(--coral)"><b>9</b><small>مع الشحن</small></div>
            <div style="--c:var(--mint)"><b>27</b><small>اتسلّم</small></div>
          </div>
          <div class="scr-table">
            <div class="scr-row"><b style="color:var(--plum)">#1025</b><span><span class="av" style="background:#8B5CF6">م</span>منى أحمد</span><b>570 ج.م</b><span class="bd" style="background:#E6EEFF;color:#3D7BF5">جديد</span></div>
            <div class="scr-row"><b style="color:var(--plum)">#1024</b><span><span class="av" style="background:#1FAA7C">س</span>سارة محمود</span><b>400 ج.م</b><span class="bd" style="background:#FFE7E0;color:#FF6B4A">مع الشحن</span></div>
            <div class="scr-row"><b style="color:var(--plum)">#1023</b><span><span class="av" style="background:#FF6B4A">ن</span>نورهان علي</span><b>930 ج.م</b><span class="bd" style="background:#DDF5EC;color:#1FAA7C">اتسلّم</span></div>
            <div class="scr-row"><b style="color:var(--plum)">#1022</b><span><span class="av" style="background:#3D7BF5">ه</span>هبة سعيد</span><b>350 ج.م</b><span class="bd" style="background:#F0EAFF;color:#8B5CF6">اتأكد</span></div>
          </div>
        </div>
        <div class="scr-side"><div class="lg"></div><i class="on"></i><i></i><i></i><i></i><i></i></div>
      </div>
      <div class="float f2"><div class="dot" style="background:var(--mint)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg></div><div><b>اتسلّم · 930 ج.م</b><small>نورهان · الإسكندرية</small></div></div>
      <div class="float f3"><div class="dot" style="background:var(--coral)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/></svg></div><div><b>3,090 ج.م</b><small>لسه مع شركات الشحن</small></div></div>
    </div>
  </div>
</section>

<div class="channels" aria-hidden="true"><div class="marquee" id="marquee"></div></div>

<section>
  <div class="wrap center reveal">
    <span class="eyebrow"><i></i>الوجع اللي نعرفه كويس</span>
    <h2 class="title">الطلبات متوزعة على ١٠ أماكن؟</h2>
    <p class="lead">الشات فيه طلبات، والكشكول فيه أرقام، وشركة الشحن ليها فلوس مش عارفة قد إيه.</p>
  </div>
  <div class="wrap">
    <div class="pain reveal">
      <div><s>طلبات بتضيع</s><p>رسالة على الواتساب اتنست، وعميلة مستنية ومحدش رد عليها.</p></div>
      <div><s>فلوس مش متابعة</s><p>مش عارفة كام جنيه لسه مع بوسطة وكام مع مايلرز، ولا إمتى هيتحوّلوا.</p></div>
      <div><s>مكسب مش واضح</s><p>بتبيعي كتير، بس بعد الشحن والمرتجعات والإعلانات الربح فين؟</p></div>
    </div>
  </div>
</section>

<section id="journey" style="padding-top:0">
  <div class="wrap">
    <div class="center reveal">
      <span class="eyebrow"><i></i>رحلة الطلب</span>
      <h2 class="title">كل طلب ليه طريق واضح. وإنتي شايفاه.</h2>
      <p class="lead">خمس مراحل، وزرار واحد ينقلك للي بعدها. وكل خطوة بتتسجّل بتاريخها.</p>
    </div>
    <div class="journey reveal">
      <div class="track" id="track">
        <div class="fill" id="fill"></div>
      </div>
      <div class="jcard">
        <div class="av">م</div>
        <div class="who"><b>منى أحمد · #1025</b><small>فستان صيفي كتان × 1 · القاهرة</small></div>
        <div class="st"><span class="bd" id="jBadge">جديد</span><div>570 ج.م</div></div>
      </div>
    </div>
  </div>
</section>

<section id="features" style="padding-top:0">
  <div class="wrap">
    <div class="center reveal">
      <span class="eyebrow"><i></i>المميزات</span>
      <h2 class="title">كل اللي محتاجاه، ولا حاجة زيادة</h2>
      <p class="lead">معمول مخصوص للبيع أونلاين في مصر: كاش عند الاستلام، شركات شحن، ومرتجعات.</p>
    </div>
    <div class="bento">
      <div class="tile t-a reveal">
        <div class="bub" style="background:rgba(255,107,74,.18);color:var(--coral)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="5" height="16" rx="1.5"/><rect x="10" y="4" width="5" height="11" rx="1.5"/><rect x="17" y="4" width="4" height="7" rx="1.5"/></svg></div>
        <h3>لوحة الطلبات</h3>
        <p>كل مرحلة عمود، وكل طلب كارت. تشوفي يومك كله في نظرة واحدة.</p>
        <div class="mini-board">
          <div class="col"><b><i style="background:var(--sky)"></i>جديد</b><div class="oc" style="--c:var(--sky)"><b>#1025</b>منى · 570</div><div class="oc" style="--c:var(--sky)"><b>#1026</b>ياسمين · 610</div></div>
          <div class="col"><b><i style="background:var(--violet)"></i>اتأكد</b><div class="oc" style="--c:var(--violet)"><b>#1022</b>هبة · 350</div></div>
          <div class="col"><b><i style="background:var(--coral)"></i>مع الشحن</b><div class="oc" style="--c:var(--coral)"><b>#1024</b>سارة · 400</div><div class="oc" style="--c:var(--coral)"><b>#1020</b>دينا · 300</div></div>
          <div class="col"><b><i style="background:var(--mint)"></i>اتسلّم</b><div class="oc" style="--c:var(--mint)"><b>#1023</b>نورهان · 930</div></div>
        </div>
      </div>
      <div class="tile t-b reveal">
        <div class="bub" style="background:#FFE7E0;color:var(--coral)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/></svg></div>
        <h3>فلوسك مع الشحن</h3>
        <p>قد إيه لسه مع كل شركة شحن، من طلبات الكاش عند الاستلام.</p>
        <div class="money" data-count="3090" data-suffix=" ج.م">0</div>
      </div>
      <div class="tile t-c reveal">
        <div class="bub" style="background:#DDF5EC;color:var(--mint)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v4h4"/></svg></div>
        <h3>نسبة المرتجعات</h3>
        <p>بتتلوّن لوحدها: أخضر لو كويسة، وأحمر لو محتاجة انتباه.</p>
        <div class="ring"><span>15%</span></div>
      </div>
      <div class="tile t-d reveal">
        <div class="bub" style="background:#F0EAFF;color:var(--violet)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5"/><path d="M4 19h16"/><path d="m8 14 3-3 3 2 5-6"/></svg></div>
        <h3>مكسبك الحقيقي</h3>
        <p>تكلفة كل منتج وسعره، والربح بعد الخصومات، والأكتر مبيعاً.</p>
        <div class="bars"><div>فستان كتان<u style="width:92%"></u></div><div>إيشارب<u style="width:70%"></u></div><div>شنطة كروس<u style="width:46%"></u></div></div>
      </div>
      <div class="tile t-e reveal">
        <div class="bub" style="background:#E6EEFF;color:var(--sky)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18h2"/></svg></div>
        <h3>من موبايلك</h3>
        <p>سجّلي الطلب وإنتي بتردي على الشات، من غير لابتوب.</p>
        <div class="phone"><div><i></i><i></i><i></i><i></i></div></div>
      </div>
      <div class="tile t-f reveal">
        <div class="bub" style="background:#FFF1D6;color:var(--sun)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8-4.3-4.1 5.9-.9L12 3.5Z"/></svg></div>
        <h3>بروفايل وإنجازات</h3>
        <p>صفحة للبراند بتاعك، وميداليات بتكسبيها مع كل خطوة: أول طلب، أول 1000 جنيه، عميلة رجعت تاني.</p>
        <div class="badges">
          <span style="background:var(--sky)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/></svg></span>
          <span style="background:var(--violet)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/></svg></span>
          <span style="background:var(--sun)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v10"/></svg></span>
          <span style="background:#D6457A"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg></span>
          <span style="background:var(--mint)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6v6c0 4.5 3.2 8 7.5 9 4.3-1 7.5-4.5 7.5-9V6L12 3Z"/></svg></span>
        </div>
      </div>
      <div class="tile t-g reveal">
        <div class="bub" style="background:#DDF5EC;color:var(--mint)"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/></svg></div>
        <h3>بياناتك ليكي</h3>
        <p>كل حساب ليه بياناته لوحده بكلمة سر، وتقدري تنزّلي نسخة احتياطية وقت ما تحبي.</p>
        <div class="locks">
          <span><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>حساب لكل براند</span>
          <span><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>نسخة احتياطية</span>
          <span><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>استرجاع بضغطة</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="showcase" id="screens">
  <div class="wrap">
    <div class="center reveal">
      <span class="eyebrow"><i></i>جوا النظام</span>
      <h2 class="title">شوفي الشاشات بنفسك</h2>
      <p class="lead">نفس الشكل اللي هتشتغلي عليه كل يوم.</p>
    </div>
    <div class="tabs" role="tablist" id="tabs">
      <button class="on" data-p="p-board">لوحة الطلبات</button>
      <button data-p="p-prod">المنتجات</button>
      <button data-p="p-prof">البروفايل</button>
      <button data-p="p-login">تسجيل الدخول</button>
    </div>
    <div class="window reveal">
      <div class="bar"><i></i><i></i><i></i><span id="wUrl">نظامي / الطلبات</span></div>
      <div class="body">
        <div class="panel on" id="p-board"><div class="w-board" id="wBoard"></div></div>
        <div class="panel" id="p-prod"><div class="w-prod" id="wProd"></div></div>
        <div class="panel" id="p-prof">
          <div class="w-prof">
            <div class="w-cover"><u>ك</u></div>
            <div class="who"><b>كريمة دياب</b><span style="color:var(--muted)">Karima Store · الجيزة</span><p style="color:var(--ink2);margin:8px 0 0">فساتين صيفي قطن بتصميمات خاصة، وشحن لكل المحافظات.</p></div>
            <div class="box" style="margin-top:44px"><b>إنجازاتك</b><div class="grid">
              <span><u style="background:var(--sky)"></u>أول طلب</span><span><u style="background:var(--violet)"></u>10 طلبات</span><span><u style="background:var(--sun)"></u>أول 1000</span>
              <span><u style="background:#D6457A"></u>عميلة وفية</span><span><u style="background:var(--mint)"></u>صفر مرتجعات</span><span style="opacity:.5"><u style="background:#D9D0C6"></u>50 طلب</span>
            </div></div>
          </div>
        </div>
        <div class="panel" id="p-login">
          <div class="w-login">
            <div class="f"><b>نورتي تاني ✨</b><i></i><i></i><i class="c"></i></div>
            <div class="art">كل طلباتك في مكان واحد، من غير لخبطة</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section>
  <div class="wrap center reveal">
    <span class="eyebrow"><i></i>بالأرقام</span>
    <h2 class="title">جاهز من أول يوم</h2>
  </div>
  <div class="wrap">
    <div class="nums reveal">
      <div class="num"><b data-count="7">0</b><span>حالات للطلب من "جديد" لحد "اتسلّم"</span></div>
      <div class="num"><b data-count="27">0</b><span>محافظة جاهزة في العناوين</span></div>
      <div class="num"><b data-count="6">0</b><span>قنوات بيع: فيسبوك، إنستجرام، واتساب وغيرهم</span></div>
      <div class="num"><b data-count="1">0</b><span>دقيقة وحسابك جاهز</span></div>
    </div>
  </div>
</section>

<section id="faq" style="padding-top:0">
  <div class="wrap center reveal">
    <span class="eyebrow"><i></i>أسئلة</span>
    <h2 class="title">عندك سؤال؟</h2>
  </div>
  <div class="wrap">
    <div class="faq reveal">
      <details open><summary>محتاجة أفهم في البرمجة علشان أستخدمه؟</summary><p>لأ خالص. بتعملي حساب في دقيقة، وتضيفي منتجاتك، وتبدئي تسجّلي الطلبات على طول.</p></details>
      <details><summary>بيشتغل مع الكاش عند الاستلام؟</summary><p>أيوه. كل طلب بتختاري طريقة دفعه (كاش عند الاستلام، فودافون كاش، إنستاباي، تحويل بنكي)، والنظام بيحسبلك الفلوس اللي لسه مع شركات الشحن.</p></details>
      <details><summary>ينفع أكتر من حد يستخدمه؟</summary><p>كل حساب ليه بياناته لوحده. لو عندك أكتر من براند، اعملي لكل براند حساب.</p></details>
      <details><summary>بياناتي بتتحفظ فين؟</summary><p>في النسخة الحالية بتتحفظ على جهازك، وتقدري تنزّلي نسخة احتياطية وترجّعيها في أي وقت.</p></details>
    </div>
  </div>
</section>

<section style="padding-top:0">
  <div class="wrap reveal">
    <div class="cta">
      <h2>جاهزة ترتّبي شغلك؟</h2>
      <p>اعملي حسابك دلوقتي، وجرّبي البيانات التجريبية علشان تشوفي كل حاجة شغالة.</p>
      <a class="btn coral" href="/register">ابدئي ببلاش <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg></a>
    </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <a class="logo" href="#top"><b style="color:#fff">✦</b>نظامي</a>
    <span>إدارة شغلك أونلاين</span>
    <nav><a href="#journey">رحلة الطلب</a><a href="#features">المميزات</a><a href="#screens">الشاشات</a><a href="/login">دخول</a></nav>
  </div>
</footer>

<script>
{
  const STEPS=[
    {k:'new',l:'جديد',d:'الطلب وصل من الشات',c:'#3D7BF5',bg:'#E6EEFF',ic:'<path d="M4 6h16v10H8l-4 4z"/>'},
    {k:'confirmed',l:'اتأكد',d:'كلّمتي العميلة وأكدت',c:'#8B5CF6',bg:'#F0EAFF',ic:'<path d="m5 12 5 5 9-10"/>'},
    {k:'prepared',l:'اتجهز',d:'اتغلّف وجاهز',c:'#E0900C',bg:'#FFF1D6',ic:'<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5"/>'},
    {k:'shipping',l:'مع الشحن',d:'رقم البوليصة متسجّل',c:'#FF6B4A',bg:'#FFE7E0',ic:'<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>'},
    {k:'delivered',l:'اتسلّم',d:'والفلوس في الطريق ليكي',c:'#1FAA7C',bg:'#DDF5EC',ic:'<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12 2.5 2.5 4.5-5"/>'}
  ];
  const svg=p=>`<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">${p}</svg>`;

  /* رحلة الطلب */
  const track=document.getElementById('track'),fill=document.getElementById('fill'),badge=document.getElementById('jBadge');
  track.insertAdjacentHTML('beforeend',STEPS.map(s=>`<div class="node" style="--c:${s.c}"><div class="n">${svg(s.ic)}</div><div><b>${s.l}</b><small>${s.d}</small></div></div>`).join(''));
  const nodes=[...track.querySelectorAll('.node')];
  let step=0;
  function show(i){
    nodes.forEach((n,k)=>{n.classList.toggle('done',k<=i);n.classList.toggle('now',k===i)});
    fill.style.width=(i/(STEPS.length-1)*80)+'%';
    badge.textContent=STEPS[i].l;badge.style.background=STEPS[i].bg;badge.style.color=STEPS[i].c;
  }
  show(0);
  const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
  let jTimer=null;
  const runJourney=()=>{if(jTimer||reduce)return;jTimer=setInterval(()=>{step=(step+1)%STEPS.length;show(step)},1700)};
  if(reduce)show(STEPS.length-1);

  /* شريط القنوات */
  const ch=['فيسبوك','إنستجرام','واتساب','تيك توك','الموقع','بوسطة','مايلرز','أرامكس','J&T','كاش عند الاستلام','فودافون كاش','إنستاباي'];
  const mq=document.getElementById('marquee');
  mq.innerHTML=[...ch,...ch].map(t=>`<span><i></i>${t}</span>`).join('');

  /* لوحة الطلبات في الشاشات */
  const board=[
    ['جديد','#3D7BF5',[['1025','منى أحمد','القاهرة',570],['1026','ياسمين خالد','الشرقية',610]]],
    ['اتأكد','#8B5CF6',[['1022','هبة سعيد','الدقهلية',350]]],
    ['اتجهز','#E0900C',[['1021','نورهان علي','الإسكندرية',520]]],
    ['مع الشحن','#FF6B4A',[['1024','سارة محمود','الجيزة',400],['1020','دينا مصطفى','القاهرة',300]]],
    ['اتسلّم','#1FAA7C',[['1023','منى أحمد','القاهرة',930],['1019','ياسمين خالد','الشرقية',450]]]
  ];
  document.getElementById('wBoard').innerHTML=board.map(([t,c,cards])=>`<div class="col"><b><i style="background:${c}"></i>${t}<em>${cards.length}</em></b>${cards.map(([n,name,g,v])=>`<div class="w-card" style="--c:${c}"><div class="t"><span style="color:#3B1F5C;font-weight:800">#${n}</span><span>النهارده</span></div><b>${name}</b><span style="color:#9A8FA8;font-size:12px">${g}</span><strong>${v.toLocaleString('en-US')} ج.م</strong></div>`).join('')}</div>`).join('');
  const prods=[['فستان صيفي كتان','ف',450,250,['#1FAA7C','#7BDDB8']],['طقم بيجامة قطن','ط',350,180,['#D6457A','#FF9EC0']],['شنطة كروس جلد','ش',300,140,['#8B5CF6','#C4A8FF']],['إيشارب شيفون','إ',120,50,['#FF6B4A','#FFB36B']]];
  document.getElementById('wProd').innerHTML=prods.map(([n,l,p,c,g])=>{const m=Math.round((p-c)/p*100);return `<div><div class="th" style="background:linear-gradient(135deg,${g[0]},${g[1]})">${l}</div><b>${n}</b><strong>${p} ج.م</strong><span style="font-size:12px;color:#1FAA7C;font-weight:700">مكسب ${p-c} ج.م · ${m}%</span><u><span style="width:${m}%"></span></u></div>`}).join('');

  /* التابات */
  const urls={'p-board':'نظامي / الطلبات','p-prod':'نظامي / المنتجات','p-prof':'نظامي / البروفايل','p-login':'نظامي / تسجيل الدخول'};
  document.getElementById('tabs').addEventListener('click',e=>{
    const b=e.target.closest('button');if(!b)return;
    document.querySelectorAll('#tabs button').forEach(x=>x.classList.toggle('on',x===b));
    document.querySelectorAll('.panel').forEach(p=>p.classList.toggle('on',p.id===b.dataset.p));
    document.getElementById('wUrl').textContent=urls[b.dataset.p];
  });

  /* عدّادات */
  function countUp(el){
    if(el.dataset.done)return;el.dataset.done=1;
    const to=+el.dataset.count,suf=el.dataset.suffix||'';
    if(reduce){el.textContent=to.toLocaleString('en-US')+suf;return}
    const t0=performance.now(),dur=1400;
    const tick=t=>{const p=Math.min(1,(t-t0)/dur),v=Math.round(to*(1-Math.pow(1-p,3)));el.textContent=v.toLocaleString('en-US')+suf;if(p<1)requestAnimationFrame(tick)};
    requestAnimationFrame(tick);
  }
  document.querySelectorAll('.stage [data-count]').forEach(countUp);

  /* الظهور مع السكرول */
  const io=new IntersectionObserver(es=>es.forEach(e=>{
    if(!e.isIntersecting)return;
    e.target.classList.add('in');
    e.target.querySelectorAll('[data-count]').forEach(countUp);
    if(e.target.classList.contains('journey'))runJourney();
    io.unobserve(e.target);
  }),{threshold:.15});
  document.querySelectorAll('.reveal').forEach(el=>io.observe(el));

  /* الهيدر */
  const nav=document.getElementById('nav');
  const onScroll=()=>nav.classList.toggle('solid',scrollY>30);
  addEventListener('scroll',onScroll,{passive:true});onScroll();
  document.getElementById('burger').addEventListener('click',()=>nav.classList.toggle('open'));
  document.getElementById('menu').addEventListener('click',e=>{if(e.target.closest('a'))nav.classList.remove('open')});
}
</script>
</body>
</html>

@endverbatim
