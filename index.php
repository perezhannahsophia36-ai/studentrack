<?php
$students = [
	['name' => 'Olivia Rhye', 'grade' => 'Grade 10 · A', 'time' => '7:54 AM', 'status' => 'Present', 'initials' => 'OR'],
	['name' => 'Phoenix Baker', 'grade' => 'Grade 9 · B', 'time' => '7:58 AM', 'status' => 'Present', 'initials' => 'PB'],
	['name' => 'Lana Steiner', 'grade' => 'Grade 11 · A', 'time' => '8:17 AM', 'status' => 'Late', 'initials' => 'LS'],
	['name' => 'Demi Wilkinson', 'grade' => 'Grade 10 · C', 'time' => '—', 'status' => 'Absent', 'initials' => 'DW'],
];
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f6f7fb">
	<title>Studentrack | School dashboard</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
	<style>
		/* ============ DASHBOARD STYLES (unchanged) ============ */
		:root{--ink:#23243a;--muted:#898da1;--purple:#6857e8;--line:#eceef4;--bg:#f6f7fb;--green:#298c6b}
		*{box-sizing:border-box}
		body{margin:0;background:var(--bg);color:var(--ink);font:14px 'DM Sans',sans-serif}
		a{color:inherit;text-decoration:none}
		button,input{font:inherit}
		.layout{min-height:100vh;display:flex}
		.sidebar{width:238px;flex:none;background:#fff;border-right:1px solid var(--line);padding:25px 16px;display:flex;flex-direction:column}
		.brand{display:flex;align-items:center;gap:10px;padding:0 10px 34px;font:800 20px Manrope,sans-serif;letter-spacing:-.7px}
		.brand-icon{width:34px;height:34px;border-radius:11px;background:var(--purple);color:#fff;display:grid;place-items:center}
		.brand-icon svg{width:20px}
		.label{margin:7px 12px 10px;color:#a0a4b4;font-size:10px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase}
		.nav{display:grid;gap:5px}
		.nav a{height:42px;padding:0 12px;display:flex;align-items:center;gap:12px;border-radius:9px;color:#777d91;font-weight:500}
		.nav a:hover,.nav a.active{background:#f0efff;color:var(--purple)}
		.nav svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8}
		.nav .count{margin-left:auto;background:#fff0eb;color:#d77d65;border-radius:20px;font-size:10px;padding:3px 7px}
		.side-bottom{margin-top:auto}
		.help{margin:22px 4px 16px;padding:15px;background:#f7f6ff;border-radius:12px}
		.help b{font-size:12px}
		.help p{font-size:11px;line-height:1.55;color:var(--muted);margin:7px 0 10px}
		.help a{font-size:11px;color:var(--purple);font-weight:700}
		.user{border-top:1px solid var(--line);padding:14px 8px 0;display:flex;align-items:center;gap:10px}
		.user-avatar{width:34px;height:34px;border-radius:50%;background:#ffe5d9;color:#a76048;display:grid;place-items:center;font-size:11px;font-weight:700}
		.user b{font-size:12px;display:block}
		.user small{color:var(--muted);font-size:10px}
		.main{width:min(1480px,100%);margin:0 auto;padding:26px 36px 30px}
		.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px}
		.crumb{font-size:12px;color:var(--muted)}
		.crumb b{color:var(--ink)}
		.actions{display:flex;gap:10px;align-items:center}
		.search{height:39px;width:220px;border:1px solid #e8eaf1;border-radius:9px;background:#fff;display:flex;align-items:center;padding:0 11px;gap:8px;color:#a0a4b4}
		.search svg,.bell svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8}
		.search input{width:100%;border:0;outline:0;font-size:12px}
		.bell{width:39px;height:39px;border:1px solid #e8eaf1;border-radius:9px;background:white;color:#7e8497;display:grid;place-items:center;position:relative}
		.bell:after{content:'';position:absolute;right:9px;top:8px;width:6px;height:6px;border:2px solid white;border-radius:50%;background:#ed7d6a}
		.welcome{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:23px}
		.date{font-size:12px;color:var(--muted);margin:0 0 8px}
		.welcome h1{font:800 27px Manrope,sans-serif;letter-spacing:-1px;margin:0}
		.welcome p:last-child{font-size:12px;color:var(--muted);margin:8px 0 0}
		.primary{border:0;border-radius:9px;background:var(--purple);color:#fff;font-size:12px;font-weight:700;padding:11px 15px;display:flex;gap:8px;align-items:center;cursor:pointer;box-shadow:0 5px 12px #6857e82c}
		.primary:hover{background:#5746d4}
		.primary svg{height:15px;width:15px;fill:none;stroke:currentColor;stroke-width:2}
		.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:18px}
		.card{background:white;border:1px solid #eef0f5;border-radius:13px;box-shadow:0 2px 8px #25305405}
		.stat{padding:16px 18px}
		.stat-top{display:flex;align-items:center;justify-content:space-between;color:var(--muted);font-size:11px}
		.stat-icon{width:32px;height:32px;border-radius:9px;display:grid;place-items:center}
		.stat-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.8}
		.violet{background:#f0efff;color:#6857e8}
		.mint{background:#e8f7f1;color:#3baf85}
		.rose{background:#fff0eb;color:#eb846a}
		.gold{background:#fff7e4;color:#dfa739}
		.value{font:800 25px Manrope,sans-serif;letter-spacing:-.7px;margin:12px 0 4px}
		.foot{font-size:10px;color:var(--muted)}
		.up{color:var(--green);font-weight:700}
		.down{color:#df7967;font-weight:700}
		.grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(270px,1fr);gap:16px;margin-bottom:16px}
		.panel{padding:19px}
		.panel-head{display:flex;justify-content:space-between;align-items:flex-start}
		.panel h2{font:700 14px Manrope,sans-serif;margin:0}
		.sub{color:var(--muted);font-size:10px;margin:6px 0 0}
		.select{border:1px solid var(--line);border-radius:7px;background:white;padding:7px 9px;color:#72788c;font-size:10px}
		.chart{height:185px;position:relative;margin:24px 0 0 33px}
		.chart-lines{position:absolute;inset:0 0 20px;display:flex;flex-direction:column;justify-content:space-between}
		.chart-lines i{border-top:1px dashed #e9ebf2;position:relative}
		.chart-lines i:before{content:attr(data-value);position:absolute;right:calc(100% + 10px);top:-7px;color:#a1a5b4;font-size:9px;font-style:normal}
		.plot{position:absolute;inset:0 0 20px;width:100%;height:calc(100% - 20px);overflow:visible}
		.days{position:absolute;left:0;right:0;bottom:0;display:flex;justify-content:space-between;color:#a1a5b4;font-size:9px}
		.attendance{display:flex;align-items:center;gap:18px;margin-top:24px}
		.donut{width:138px;height:138px;border-radius:50%;background:conic-gradient(#6857e8 0 71%,#ffb18e 71% 88%,#f2c95c 88% 96%,#e9ebf2 96%);position:relative;display:grid;place-items:center;flex:none}
		.donut:before{content:'';position:absolute;inset:14px;background:white;border-radius:50%}
		.donut-text{position:relative;text-align:center}
		.donut-text strong{display:block;font:800 23px Manrope,sans-serif}
		.donut-text span{font-size:9px;color:var(--muted)}
		.legend{display:grid;gap:14px;flex:1}
		.legend div{display:flex;align-items:center;gap:8px;color:#72788c;font-size:10px}
		.legend i{width:8px;height:8px;border-radius:50%;background:#6857e8}
		.legend div:nth-child(2) i{background:#ffb18e}
		.legend div:nth-child(3) i{background:#f2c95c}
		.legend div:nth-child(4) i{background:#e9ebf2}
		.legend b{margin-left:auto;color:var(--ink);font-size:11px}
		.table-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
		.link{font-size:10px;font-weight:700;color:var(--purple)}
		table{width:100%;border-collapse:collapse;text-align:left}
		th{font-size:9px;color:#a0a4b4;text-transform:uppercase;letter-spacing:.6px;padding:0 8px 10px}
		td{border-top:1px solid #f0f1f5;padding:10px 8px;font-size:10px;color:#62687c}
		.student{display:flex;align-items:center;gap:9px;color:var(--ink);font-weight:600}
		.initial{width:29px;height:29px;border-radius:9px;display:grid;place-items:center;background:#efeaff;color:#755fe0;font-size:9px}
		.student-row:nth-child(2) .initial{background:#fff0e8;color:#cf815d}
		.student-row:nth-child(3) .initial{background:#e5f7f1;color:#3a9b79}
		.student-row:nth-child(4) .initial{background:#e7f2ff;color:#548bd0}
		.status{display:inline-flex;align-items:center;gap:5px;padding:5px 8px;border-radius:20px;background:#eaf7f1;color:#339573;font-size:9px;font-weight:600}
		.status:before{content:'';width:5px;height:5px;background:currentColor;border-radius:50%}
		.status.late{background:#fff7e5;color:#c49432}
		.status.absent{background:#fff0ed;color:#df7867}
		.events{display:grid;gap:15px;margin-top:19px}
		.event{display:flex;align-items:flex-start;gap:10px}
		.event-date{width:38px;height:42px;border-radius:9px;background:#f2f0ff;color:var(--purple);display:grid;align-content:center;text-align:center;flex:none}
		.event-date b{font:800 14px Manrope,sans-serif;line-height:1}
		.event-date span{font-size:8px;font-weight:700;text-transform:uppercase;margin-top:3px}
		.event:nth-child(2) .event-date{background:#fff1e9;color:#db8464}
		.event:nth-child(3) .event-date{background:#eaf7f1;color:#399778}
		.event-info{padding-top:2px}
		.event-info b{font-size:10px;display:block;margin-bottom:5px}
		.event-info span,.event-time{font-size:9px;color:var(--muted)}
		.event-time{margin:4px 0 0 auto;white-space:nowrap}
		.footer{text-align:center;color:#a6a9b6;font-size:9px;padding-top:18px}
		@media(max-width:1050px){.main{padding:24px}.sidebar{width:210px}.stats{grid-template-columns:repeat(2,1fr)}}
		@media(max-width:760px){.sidebar{width:66px;padding:22px 9px}.brand{padding:0 6px 30px}.brand-name,.label,.nav a span,.nav .count,.help,.user-copy{display:none}.nav a{justify-content:center;padding:0}.user{justify-content:center;padding:14px 0 0}.grid{grid-template-columns:1fr}.main{padding:20px 16px}.topbar{margin-bottom:24px}.search{width:170px}}
		@media(max-width:500px){.main{padding:16px 12px}.topbar{align-items:flex-start}.crumb{padding-top:12px}.search{width:39px;padding:0;justify-content:center}.search input{display:none}.actions{gap:7px}.welcome{align-items:flex-start;flex-direction:column;gap:13px}.welcome h1{font-size:23px}.stats{gap:9px}.stat{padding:12px}.stat-top{font-size:10px}.value{font-size:22px}.panel{padding:14px}.attendance{gap:12px}.donut{width:120px;height:120px}.donut:before{inset:12px}.chart{height:165px}th:nth-child(2),td:nth-child(2){display:none}.student{gap:6px}}

		/* ============ PUBLIC LANDING PAGE (elegant redesign) ============ */
		body{background:#fff}
		body>.layout{display:none}

		.landing{
			--navy:#0f1a2e;
			--blue:#4f63e8;
			--blue-2:#7b6cf6;
			--soft:#f5f7fd;
			--ink:#1a2437;
			--muted:#6b7590;
			color:var(--ink);
			font-family:'DM Sans',sans-serif;
			overflow:hidden;
		}
		.landing *{box-sizing:border-box}
		.landing a{text-decoration:none;color:inherit}

		/* Header */
		.landing-header{
			position:sticky;top:0;z-index:50;
			height:78px;
			backdrop-filter:blur(14px);
			-webkit-backdrop-filter:blur(14px);
			background:rgba(255,255,255,.82);
			border-bottom:1px solid rgba(20,30,60,.06);
		}
		.landing-header-inner{
			max-width:1180px;margin:auto;height:100%;
			padding:0 28px;display:flex;align-items:center;justify-content:space-between;
		}
		.landing-brand{
			display:flex;align-items:center;gap:11px;
			font:800 21px Manrope,sans-serif;letter-spacing:-.7px;color:var(--navy);
		}
		.landing-brand-mark{
			width:38px;height:38px;border-radius:12px;
			background:linear-gradient(135deg,#4f63e8,#8b6cf6);
			color:#fff;display:grid;place-items:center;
			font:800 19px Manrope,sans-serif;
			box-shadow:0 8px 18px rgba(79,99,232,.35);
		}
		.landing-nav{display:flex;align-items:center;gap:34px;color:#5b6580;font-size:13px;font-weight:600}
		.landing-nav a{transition:color .2s ease}
		.landing-nav a:hover{color:var(--blue)}
		.login-link{
			border:1px solid #dfe4f0;border-radius:10px;
			padding:10px 20px;color:#1a2437;
			transition:all .2s ease;
		}
		.login-link:hover{
			border-color:var(--blue);color:var(--blue)!important;
			background:rgba(79,99,232,.06);transform:translateY(-1px);
		}

		/* Hero */
		.landing-hero{
			position:relative;
			min-height:calc(100vh - 78px);
			display:flex;flex-direction:column;align-items:center;justify-content:center;
			text-align:center;
			padding:80px max(24px, calc((100% - 1180px)/2 + 24px)) 100px;
			overflow:hidden;
			background:
				radial-gradient(1200px 600px at 20% -10%, rgba(123,108,246,.14), transparent 60%),
				radial-gradient(900px 500px at 90% 10%, rgba(79,99,232,.12), transparent 60%),
				radial-gradient(800px 500px at 50% 110%, rgba(64,196,160,.10), transparent 60%),
				linear-gradient(180deg,#ffffff 0%, #f7f9ff 100%);
		}
		.landing-hero::before{
			content:'';position:absolute;inset:0;
			background-image:
				linear-gradient(rgba(20,30,60,.035) 1px, transparent 1px),
				linear-gradient(90deg, rgba(20,30,60,.035) 1px, transparent 1px);
			background-size:56px 56px;
			mask-image:radial-gradient(ellipse 80% 60% at 50% 40%, #000 40%, transparent 80%);
			-webkit-mask-image:radial-gradient(ellipse 80% 60% at 50% 40%, #000 40%, transparent 80%);
			pointer-events:none;
		}
		.landing-hero::after{
			content:'';position:absolute;
			width:640px;height:640px;border-radius:50%;
			top:-220px;right:-160px;
			background:radial-gradient(circle, rgba(123,108,246,.18), transparent 70%);
			filter:blur(20px);pointer-events:none;
		}

		.hero-copy{position:relative;z-index:2;max-width:760px;display:flex;flex-direction:column;align-items:center}

		.hero-eyebrow{
			display:inline-flex;align-items:center;gap:8px;
			padding:7px 14px;border-radius:999px;
			background:rgba(255,255,255,.9);
			border:1px solid rgba(79,99,232,.2);
			color:var(--blue);font-size:11px;font-weight:700;
			letter-spacing:.4px;text-transform:uppercase;
			box-shadow:0 6px 18px rgba(79,99,232,.1);
		}
		.hero-eyebrow .dot{
			width:6px;height:6px;border-radius:50%;
			background:#36c98a;box-shadow:0 0 0 4px rgba(54,201,138,.18);
		}

		.hero-copy h1{
			font:800 clamp(42px,6vw,72px)/1.04 Manrope,sans-serif;
			letter-spacing:-2.6px;
			color:var(--navy);
			margin:22px 0 20px;
		}
		.hero-copy h1 .accent{
			background:linear-gradient(120deg,#4f63e8 0%, #8b6cf6 50%, #40c4a0 100%);
			-webkit-background-clip:text;background-clip:text;
			color:transparent;
		}

		.hero-copy>p{
			font-size:16px;line-height:1.75;color:var(--muted);
			max-width:520px;margin:0;
		}

		.hero-actions{display:flex;align-items:center;justify-content:center;gap:14px;margin-top:34px;flex-wrap:wrap}
		.hero-button{
			display:inline-flex;align-items:center;justify-content:center;gap:10px;
			background:linear-gradient(135deg,#4f63e8 0%, #7b6cf6 100%);
			color:#fff;padding:15px 26px;border-radius:12px;
			font-size:14px;font-weight:700;
			box-shadow:0 12px 28px rgba(79,99,232,.32), inset 0 1px 0 rgba(255,255,255,.25);
			transition:transform .2s ease, box-shadow .2s ease;
		}
		.hero-button:hover{transform:translateY(-2px);box-shadow:0 18px 36px rgba(79,99,232,.4)}
		.hero-button svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2}

		.hero-secondary{
			display:inline-flex;align-items:center;gap:8px;
			color:var(--navy);font-size:13px;font-weight:700;
			padding:14px 22px;border-radius:12px;
			border:1px solid #e2e6f2;background:#fff;
			transition:all .2s ease;
		}
		.hero-secondary:hover{border-color:var(--blue);color:var(--blue);transform:translateY(-2px)}

		/* Trust strip */
		.hero-trust{
			display:flex;align-items:center;justify-content:center;gap:32px;
			margin-top:56px;flex-wrap:wrap;position:relative;z-index:2;
		}
		.hero-trust .t-item{
			display:flex;align-items:center;gap:10px;
			font-size:12px;color:var(--muted);
		}
		.hero-trust .t-item b{
			font:800 20px Manrope,sans-serif;color:var(--navy);letter-spacing:-.5px;
		}
		.hero-trust .t-divider{width:1px;height:26px;background:rgba(20,30,60,.1)}

		/* Floating preview cards */
		.hero-visual{
			position:relative;z-index:2;
			margin-top:64px;
			width:100%;max-width:980px;
			display:grid;grid-template-columns:1.2fr .8fr;gap:18px;
		}
		.glass{
			background:rgba(255,255,255,.75);
			backdrop-filter:blur(18px);
			-webkit-backdrop-filter:blur(18px);
			border:1px solid rgba(255,255,255,.9);
			border-radius:18px;
			box-shadow:0 24px 60px rgba(20,30,60,.1), 0 2px 6px rgba(20,30,60,.04);
			padding:20px;
			text-align:left;
			transition:transform .35s ease;
		}
		.glass:hover{transform:translateY(-4px)}
		.glass-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
		.glass-head b{font:700 13px Manrope,sans-serif;color:var(--navy)}
		.glass-head span{font-size:10px;color:var(--muted)}

		.mini-row{
			display:flex;align-items:center;gap:11px;
			padding:10px 0;border-top:1px solid rgba(20,30,60,.06);
		}
		.mini-row:first-of-type{border-top:0}
		.mini-avatar{
			width:32px;height:32px;border-radius:10px;
			display:grid;place-items:center;
			font-size:10px;font-weight:700;flex:none;
		}
		.mini-avatar.a{background:#efeaff;color:#755fe0}
		.mini-avatar.b{background:#fff0e8;color:#cf815d}
		.mini-avatar.c{background:#e5f7f1;color:#3a9b79}
		.mini-avatar.d{background:#fff0ed;color:#df7867}
		.mini-info{flex:1;min-width:0}
		.mini-info b{display:block;font-size:12px;color:var(--navy)}
		.mini-info span{font-size:10px;color:var(--muted)}
		.mini-badge{
			font-size:9px;font-weight:700;padding:5px 9px;border-radius:999px;
			background:#eaf7f1;color:#339573;
		}
		.mini-badge.late{background:#fff7e5;color:#c49432}
		.mini-badge.absent{background:#fff0ed;color:#df7867}

		/* Donut preview */
		.donut-preview{display:flex;align-items:center;gap:18px}
		.mini-donut{
			width:104px;height:104px;border-radius:50%;flex:none;
			background:conic-gradient(#4f63e8 0 72%, #8b6cf6 72% 86%, #f2c95c 86% 94%, #e9ebf2 94%);
			position:relative;display:grid;place-items:center;
		}
		.mini-donut:before{content:'';position:absolute;inset:13px;background:#fff;border-radius:50%}
		.mini-donut-text{position:relative;text-align:center}
		.mini-donut-text strong{display:block;font:800 18px Manrope,sans-serif;color:var(--navy)}
		.mini-donut-text span{font-size:8px;color:var(--muted)}
		.mini-legend{display:grid;gap:9px;flex:1}
		.mini-legend div{display:flex;align-items:center;gap:8px;font-size:10px;color:var(--muted)}
		.mini-legend i{width:7px;height:7px;border-radius:50%;background:#4f63e8}
		.mini-legend div:nth-child(2) i{background:#8b6cf6}
		.mini-legend div:nth-child(3) i{background:#f2c95c}
		.mini-legend div:nth-child(4) i{background:#e9ebf2}
		.mini-legend b{margin-left:auto;color:var(--navy);font-size:11px}

		/* Footer */
		.landing-footer{
			position:relative;
			background:linear-gradient(180deg,#0f1a2e 0%, #0b1424 100%);
			color:#aab3c6;
			padding:60px max(24px, calc((100% - 1180px)/2 + 24px)) 40px;
			overflow:hidden;
		}
		.landing-footer::before{
			content:'';position:absolute;inset:0;
			background:radial-gradient(600px 300px at 50% -10%, rgba(79,99,232,.22), transparent 70%);
			pointer-events:none;
		}
		.footer-inner{position:relative;z-index:1;max-width:1180px;margin:auto;text-align:center}
		.footer-brand{
			display:inline-flex;align-items:center;gap:10px;
			font:800 20px Manrope,sans-serif;color:#fff;margin-bottom:14px;
		}
		.footer-brand-mark{
			width:34px;height:34px;border-radius:10px;
			background:linear-gradient(135deg,#4f63e8,#8b6cf6);
			display:grid;place-items:center;font:800 16px Manrope,sans-serif;color:#fff;
		}
		.footer-inner p{font-size:12px;color:#7d879b;margin:0 0 22px}
		.footer-links{display:flex;justify-content:center;gap:26px;flex-wrap:wrap;margin-bottom:26px}
		.footer-links a{font-size:12px;color:#aab3c6;font-weight:600;transition:color .2s}
		.footer-links a:hover{color:#fff}
		.footer-copy{font-size:11px;color:#5f6b80;border-top:1px solid rgba(255,255,255,.07);padding-top:22px}

		/* Landing responsive */
		@media(max-width:900px){
			.hero-visual{grid-template-columns:1fr;max-width:520px}
			.hero-trust{gap:20px}
		}
		@media(max-width:650px){
			.landing-header-inner{height:70px;padding:0 18px}
			.landing-nav>a:not(.login-link){display:none}
			.landing-nav{gap:0}
			.landing-hero{padding:56px 20px 70px;min-height:auto}
			.hero-copy h1{font-size:40px;letter-spacing:-1.8px}
			.hero-copy>p{font-size:14px}
			.hero-actions{flex-direction:column;width:100%}
			.hero-button,.hero-secondary{width:100%;justify-content:center}
			.hero-trust{gap:14px;margin-top:40px}
			.hero-trust .t-divider{display:none}
			.hero-visual{margin-top:44px}
			.landing-footer{padding:44px 20px 32px}
		}
	</style>
</head>
<body>

<!-- ===================== LANDING PAGE ===================== -->
<div class="landing">
	<header class="landing-header">
		<div class="landing-header-inner">
			<a href="#" class="landing-brand">
				<span class="landing-brand-mark">S</span>
				studentrack
			</a>
			<nav class="landing-nav">
				<a href="#features">Features</a>
				<a href="#about">About</a>
				<a href="#contact">Contact</a>
				<a class="login-link" href="loginpage/login.php">Sign in</a>
			</nav>
		</div>
	</header>

	<main id="home">
		<section class="landing-hero" id="about">
			<div class="hero-copy">
				<span class="hero-eyebrow"><span class="dot"></span> Capstone Project · 2025</span>
				<h1>Every student.<br>Every detail.<br><span class="accent">One place.</span></h1>
				<p>A modern school management platform for tracking attendance, classes, and student performance — built for administrators who care about the details.</p>
				<div class="hero-actions">
					<a class="hero-button" href="loginpage/login.php">
						Enter to Sign in
						<svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
					</a>
					<a class="hero-secondary" href="#features">Explore the platform</a>
				</div>
			</div>

			<div class="hero-trust">
				<div class="t-item"><b>1,284</b> students tracked</div>
				<span class="t-divider"></span>
				<div class="t-item"><b>91.6%</b> attendance rate</div>
				<span class="t-divider"></span>
				<div class="t-item"><b>24/7</b> real-time access</div>
			</div>

			<div class="hero-visual" id="features">
				<div class="glass">
					<div class="glass-head"><b>Today's attendance</b><span>Live</span></div>
					<div class="mini-row">
						<span class="mini-avatar a">OR</span>
						<div class="mini-info"><b>Olivia Rhye</b><span>Grade 10 · A · 7:54 AM</span></div>
						<span class="mini-badge">Present</span>
					</div>
					<div class="mini-row">
						<span class="mini-avatar b">PB</span>
						<div class="mini-info"><b>Phoenix Baker</b><span>Grade 9 · B · 7:58 AM</span></div>
						<span class="mini-badge">Present</span>
					</div>
					<div class="mini-row">
						<span class="mini-avatar c">LS</span>
						<div class="mini-info"><b>Lana Steiner</b><span>Grade 11 · A · 8:17 AM</span></div>
						<span class="mini-badge late">Late</span>
					</div>
					<div class="mini-row">
						<span class="mini-avatar d">DW</span>
						<div class="mini-info"><b>Demi Wilkinson</b><span>Grade 10 · C · —</span></div>
						<span class="mini-badge absent">Absent</span>
					</div>
				</div>

				<div class="glass">
					<div class="glass-head"><b>Attendance overview</b><span>Today</span></div>
					<div class="donut-preview">
						<div class="mini-donut">
							<div class="mini-donut-text"><strong>91.6%</strong><span>Present</span></div>
						</div>
						<div class="mini-legend">
							<div><i></i>Present<b>1,176</b></div>
							<div><i></i>Late<b>66</b></div>
							<div><i></i>Absent<b>42</b></div>
							<div><i></i>Excused<b>14</b></div>
						</div>
					</div>
				</div>
			</div>
		</section>
	</main>

	<footer class="landing-footer" id="contact">
		<div class="footer-inner">
			<div class="footer-brand"><span class="footer-brand-mark">S</span> studentrack</div>
			<p>Every student. Every detail. One place.</p>
			<div class="footer-links">
				<a href="#features">Features</a>
				<a href="#about">About</a>
				<a href="#contact">Contact</a>
				<a href="loginpage/login.php">Sign in</a>
			</div>
			<div class="footer-copy">© 2025 Studentrack · Capstone Project. All rights reserved.</div>
		</div>
	</footer>
</div>

<!-- ===================== DASHBOARD (hidden on landing) ===================== -->
<div class="layout">
	<aside class="sidebar">
		<a class="brand" href="#overview"><span class="brand-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M9 7h7M9 11h7"/></svg></span><span class="brand-name">studentrack</span></a>
		<div class="label">Workspace</div>
		<nav class="nav">
			<a class="active" href="#overview"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span>Overview</span></a>
			<a href="#students"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg><span>Students</span></a>
			<a href="#attendance"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 15l2 2 5-5"/></svg><span>Attendance</span></a>
			<a href="#classes"><svg viewBox="0 0 24 24"><path d="M2 10 12 4l10 6-10 6-10-6Z"/><path d="M6 12v5c3.5 3 8.5 3 12 0v-5M22 10v6"/></svg><span>Classes</span></a>
			<a href="#reports"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h17M7 15l4-4 3 2 6-7"/></svg><span>Reports</span></a>
		</nav>
		<div class="label" style="margin-top:27px">Manage</div>
		<nav class="nav">
			<a href="#calendar"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><span>Calendar</span><span class="count">3</span></a>
			<a href="#settings"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.6 2.7-.2-.1a1.7 1.7 0 0 0-1.9.2 1.7 1.7 0 0 0-.8 1.6v.2h-3.1v-.2a1.7 1.7 0 0 0-1.1-1.6 1.7 1.7 0 0 0-1.8.2l-.2.1-1.6-2.7.2-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H6v-3.1h.2a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.2-.1 1.6-2.7.2.1a1.7 1.7 0 0 0 1.8.2 1.7 1.7 0 0 0 1.1-1.6V5h3.1v.2a1.7 1.7 0 0 0 .8 1.6 1.7 1.7 0 0 0 1.9.2l.2-.1 1.6 2.7-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.5 1h.2v3.1h-.2a1.7 1.7 0 0 0-1.5 1Z"/></svg><span>Settings</span></a>
		</nav>
		<div class="side-bottom"><div class="help"><b>Need a hand?</b><p>Visit our help center for tips on getting the most out of Studentrack.</p><a href="#help">Visit help center →</a></div><div class="user"><span class="user-avatar">JD</span><div class="user-copy"><b>Jordan Davis</b><small>School administrator</small></div></div></div>
	</aside>
	<main class="main" id="overview">
		<header class="topbar"><div class="crumb">Pages <span style="padding:0 7px;color:#c1c4cf">/</span> <b>Overview</b></div><div class="actions"><label class="search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input type="search" placeholder="Search anything..." aria-label="Search"></label><button class="bell" aria-label="Notifications"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></button></div></header>
		<section class="welcome"><div><p class="date"><?= htmlspecialchars(date('l, F j, Y'), ENT_QUOTES, 'UTF-8') ?></p><h1>Good morning, Jordan <span aria-hidden="true">☀️</span></h1><p>Here’s what’s happening at your school today.</p></div><a class="primary" href="#students"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Add new student</a></section>
		<section class="stats" aria-label="School statistics">
			<article class="card stat"><div class="stat-top">Total students <span class="stat-icon violet"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span></div><div class="value">1,284</div><div class="foot"><span class="up">↗ 8.2%</span> vs. last month</div></article>
			<article class="card stat"><div class="stat-top">Present today <span class="stat-icon mint"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg></span></div><div class="value">1,176</div><div class="foot"><span class="up">91.6%</span> attendance rate</div></article>
			<article class="card stat"><div class="stat-top">Absent today <span class="stat-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6m0-6 6 6"/></svg></span></div><div class="value">42</div><div class="foot"><span class="down">↓ 3.1%</span> vs. last week</div></article>
			<article class="card stat"><div class="stat-top">Classes today <span class="stat-icon gold"><svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></span></div><div class="value">36</div><div class="foot">Across 8 grade levels</div></article>
		</section>
		<section class="grid">
			<article class="card panel"><div class="panel-head"><div><h2>Attendance overview</h2><p class="sub">Daily attendance trends throughout the week</p></div><select class="select" aria-label="Chart timeframe"><option>This week</option><option>This month</option></select></div><div class="chart"><div class="chart-lines"><i data-value="100%"></i><i data-value="75%"></i><i data-value="50%"></i><i data-value="25%"></i></div><svg class="plot" viewBox="0 0 600 180" preserveAspectRatio="none" role="img" aria-label="Attendance rises across the week"><defs><linearGradient id="fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#6857e8" stop-opacity=".19"/><stop offset="1" stop-color="#6857e8" stop-opacity="0"/></linearGradient></defs><path d="M0 115 C40 102 57 112 100 89 S165 100 200 76 S264 86 300 58 S365 74 400 48 S465 64 500 36 S560 47 600 23 L600 180 L0 180Z" fill="url(#fill)"/><path d="M0 115 C40 102 57 112 100 89 S165 100 200 76 S264 86 300 58 S365 74 400 48 S465 64 500 36 S560 47 600 23" fill="none" stroke="#6857e8" stroke-width="3" vector-effect="non-scaling-stroke" stroke-linecap="round"/></svg><div class="days"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div></div></article>
			<article class="card panel" id="attendance"><div class="panel-head"><div><h2>Today’s attendance</h2><p class="sub">Student status breakdown</p></div><a class="link" href="#attendance">View report</a></div><div class="attendance"><div class="donut"><div class="donut-text"><strong>91.6%</strong><span>Present</span></div></div><div class="legend"><div><i></i>Present<b>1,176</b></div><div><i></i>Late<b>66</b></div><div><i></i>Absent<b>42</b></div><div><i></i>Excused<b>14</b></div></div></div></article>
		</section>
		<section class="grid">
			<article class="card panel" id="students"><div class="table-head"><div><h2>Recent student activity</h2><p class="sub">Latest check-ins from your students</p></div><a class="link" href="#students">View all →</a></div>
				<table>
					<thead><tr><th>Student</th><th>Grade</th><th>Check-in</th><th>Status</th></tr></thead>
					<tbody>
						<?php foreach ($students as $s): ?>
						<tr class="student-row">
							<td><div class="student"><span class="initial"><?= htmlspecialchars($s['initials'], ENT_QUOTES, 'UTF-8') ?></span><?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?></div></td>
							<td><?= htmlspecialchars($s['grade'], ENT_QUOTES, 'UTF-8') ?></td>
							<td><?= htmlspecialchars($s['time'], ENT_QUOTES, 'UTF-8') ?></td>
							<td><span class="status <?= strtolower($s['status']) === 'late' ? 'late' : (strtolower($s['status']) === 'absent' ? 'absent' : '') ?>"><?= htmlspecialchars($s['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</article>
			<article class="card panel" id="calendar"><div class="panel-head"><div><h2>Upcoming events</h2><p class="sub">Mark your calendar</p></div><a class="link" href="#calendar">View all →</a></div>
				<div class="events">
					<div class="event"><div class="event-date"><b>12</b><span>Jun</span></div><div class="event-info"><b>Parent-teacher conference</b><span>Main hall · Grade 9–10</span></div><span class="event-time">9:00 AM</span></div>
					<div class="event"><div class="event-date"><b>15</b><span>Jun</span></div><div class="event-info"><b>Science fair setup</b><span>Auditorium · All grades</span></div><span class="event-time">1:30 PM</span></div>
					<div class="event"><div class="event-date"><b>18</b><span>Jun</span></div><div class="event-info"><b>Sports day</b><span>Outdoor field · Whole school</span></div><span class="event-time">8:00 AM</span></div>
				</div>
			</article>
		</section>
		<div class="footer">© 2025 Studentrack · Capstone Project</div>
	</main>
</div>

</body>
</html>