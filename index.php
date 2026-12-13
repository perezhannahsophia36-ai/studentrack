<?php
// index.php — minimal landing page
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f6f7fb">
	<title>Studentrack | Welcome</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
	<style>
		*{box-sizing:border-box}
		html,body{height:100%}
		body{margin:0;font-family:'DM Sans',sans-serif}

		.landing-hero{
			position:relative;
			min-height:100vh;
			display:flex;flex-direction:column;align-items:center;justify-content:center;
			text-align:center;
			padding:40px 24px;
			overflow:hidden;
			background-image:url('image/Screenshot 2026-12-09 002315.png');
			background-size:cover;
			background-position:center;
			background-repeat:no-repeat;
			background-attachment:fixed;
		}

		.landing-hero::before{
			content:'';position:absolute;inset:0;
			background:linear-gradient(180deg,
				rgba(255,255,255,.86) 0%,
				rgba(255,255,255,.72) 45%,
				rgba(255,255,255,.55) 100%);
			pointer-events:none;
		}

		.landing-hero::after{
			content:'';position:absolute;inset:0;
			background-image:
				linear-gradient(rgba(20,30,60,.04) 1px, transparent 1px),
				linear-gradient(90deg, rgba(20,30,60,.04) 1px, transparent 1px);
			background-size:56px 56px;
			mask-image:radial-gradient(ellipse 80% 60% at 50% 40%, #000 40%, transparent 80%);
			-webkit-mask-image:radial-gradient(ellipse 80% 60% at 50% 40%, #000 40%, transparent 80%);
			pointer-events:none;
		}

		.hero-copy{
			position:relative;z-index:2;
			max-width:760px;
			display:flex;flex-direction:column;align-items:center;
		}

		.hero-copy h1{
			font:800 clamp(42px,6vw,72px)/1.04 Manrope,sans-serif;
			letter-spacing:-2.6px;
			color:#0f1a2e;
			margin:0 0 40px;
			text-shadow:0 2px 20px rgba(255,255,255,.6);
		}
		.hero-copy h1 .accent{
			background:linear-gradient(120deg,#4f63e8 0%, #8b6cf6 50%, #40c4a0 100%);
			-webkit-background-clip:text;background-clip:text;
			color:transparent;
		}

		.hero-button{
			display:inline-flex;align-items:center;justify-content:center;gap:10px;
			background:linear-gradient(135deg,#4f63e8 0%, #7b6cf6 100%);
			color:#fff;padding:16px 34px;border-radius:12px;
			font-size:15px;font-weight:700;
			text-decoration:none;
			box-shadow:0 12px 28px rgba(79,99,232,.32), inset 0 1px 0 rgba(255,255,255,.25);
			transition:transform .2s ease, box-shadow .2s ease;
		}
		.hero-button:hover{transform:translateY(-2px);box-shadow:0 18px 36px rgba(79,99,232,.4)}
		.hero-button svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2}

		@media(max-width:650px){
			.landing-hero{background-attachment:scroll;background-position:center}
			.hero-copy h1{font-size:40px;letter-spacing:-1.8px;margin-bottom:32px}
			.hero-button{width:100%;max-width:320px}
		}
	</style>
</head>
<body>

<section class="landing-hero">
	<div class="hero-copy">
		<h1>Every student.<br>Every detail.<br><span class="accent">One place.</span></h1>
		<a class="hero-button" href="loginpage/login.php">
			Enter to Sign in
			<svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
		</a>
	</div>
</section>

</body>
</html>