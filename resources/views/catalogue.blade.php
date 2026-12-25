<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GENZPC — Custom PC &amp; Gaming Hardware</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="stylesheet" href="/home/fonts.css">
  <link rel="stylesheet" href="/home/home.css">
  <link rel="stylesheet" href="/shop.css">
<link rel="stylesheet" href="/home/build.css">
</head>
<body>
  <div class="site-frame">
    <!-- TOP NAVIGATION BAR -->
    <header class="top-nav">
      <button class="nav-cell nav-logo" data-route="home" aria-label="GENZPC Home">GENZPC.</button>
      <div class="nav-cell nav-tagline">CUSTOM PC &amp;<br>GAMING<br>HARDWARE</div>
      <button class="nav-cell nav-link" data-route="builds">BUILDS</button>
      <button class="nav-cell nav-link" data-route="about">ABOUT</button>
      <button class="nav-cell nav-link" data-route="catalog">CATALOG</button>
      <button class="nav-cell nav-link" data-route="guides">GUIDES</button>
      <button class="nav-cell nav-link" data-route="contact">CONTACT</button>
      <button class="nav-cell nav-link nav-util" data-do="cart">CART (0)</button>
      <button class="nav-cell nav-link nav-util" data-do="wish" aria-label="Wishlist">♡ 0</button>
      <button class="nav-cell nav-link nav-util" data-do="saved">SAVED</button>
      <button class="nav-cell nav-link nav-util" data-do="account">SIGN IN</button>
      <button class="nav-cell nav-cta" data-route="builder">
        <span>BUILD<br>YOUR PC</span>
        <span>&#8599;</span>
      </button>
      <button class="mobile-menu-btn" id="mobileMenuBtn" aria-expanded="false">MENU &#9776;</button>
    </header>

    <nav class="mobile-drawer" id="mobileDrawer" aria-label="Mobile navigation">
      <button data-route="home">HOME <span>&#8599;</span></button>
      <button data-route="builds">BUILDS <span>&#8599;</span></button>
      <button data-route="about">ABOUT <span>&#8599;</span></button>
      <button data-route="catalog">CATALOG <span>&#8599;</span></button>
      <button data-route="guides">GUIDES <span>&#8599;</span></button>
      <button data-route="contact">CONTACT <span>&#8599;</span></button>
      <button data-do="cart">CART (0) <span>&#8599;</span></button>
      <button data-do="wish">WISHLIST · 0 <span>&#8599;</span></button>
      <button data-do="saved">SAVED BUILDS <span>&#8599;</span></button>
      <button data-do="account">SIGN IN <span>&#8599;</span></button>
      <button class="mobile-cta" data-route="builder">BUILD YOUR PC <span>&#8599;</span></button>
    </nav>

    <main>
<section id="view-builder" class="view-section">
<div class="bench">
<div class="studio">
<div class="studioTop"><span>GENZPC / ASSEMBLY</span><span id="installed"></span></div>
<div id="machine" aria-label="Drag to rotate your PC"></div>
</div>
<div class="picker">
<div class="buildTitle"><h1>BUILD YOUR PC.</h1><strong id="total"></strong></div>
<div id="slots"></div>
<div id="choices"></div>
<div id="checks" role="status"></div>
<div id="buildActions"></div>
</div>
</div></section>
<section id="view-bag" class="view-section"><div class="bag"><div class="shopNav"></div><div id="bagContents"></div></div></section>
      <!-- 1. HOME PAGE -->
      <section id="view-home" class="view-section active">
        <div class="hero-grid">
          <div class="hero-left">
            <h1 class="hero-headline">
              BUILT FOR<br>
              GAMERS.<br>
              MADE FOR<br>
              CREATORS.
            </h1>
            <div style="display:flex; flex-direction:column; gap:18px;">
              <div class="hero-micro-row">
                <span class="yellow-bullet"></span>
                <span>CUSTOM RIGS. COMPONENTS. PERIPHERALS.</span>
              </div>
              <button class="btn-brutal" data-route="builds">
                <span>EXPLORE BUILDS</span>
                <span>&#8599;</span>
              </button>
            </div>
          </div>

          <div class="hero-right">
            <div class="hero-right-top">
              <p class="hero-subtext">
                YOUR COMPLETE PC &amp; GAMING TECHNOLOGY DESTINATION. PLAY WITHOUT LIMITS.
              </p>
              <div class="hero-icon-strip">
                <button class="icon-plus-btn" id="brandSystemBtn" title="View Brand & Visual Consistency System">+</button>
                <div class="red-globe-box" aria-hidden="true">
                  <svg width="64" height="64" viewBox="0 0 64 64" fill="none" stroke="#0B0B0B" stroke-width="1.8">
                    <circle cx="32" cy="32" r="24" />
                    <ellipse cx="32" cy="32" rx="11" ry="24" />
                    <line x1="8" y1="32" x2="56" y2="32" />
                    <path d="M12 20 C22 23, 42 23, 52 20" />
                    <path d="M12 44 C22 41, 42 41, 52 44" />
                  </svg>
                </div>
              </div>
            </div>
            <div class="hero-media-frame">
              <img fetchpriority="high" src="/home/tower.png" alt="GENZPC Custom Matte Black Gaming Tower" />
            </div>
          </div>
        </div>

        <!-- TICKER / BANNER STRIP -->
        <div class="ticker-strip">
          <div class="ticker-year"><span>(2026)</span></div>
          <div class="ticker-statement">
            <p>YOUR PASSION. YOUR PERFORMANCE.<br>YOUR TECHNOLOGY.</p>
            <span class="ticker-arrow">&#8594;</span>
          </div>
          <button class="ticker-status" data-route="contact">
            <span>CUSTOM BUILDS<br>OPEN</span>
            <div class="status-dot-row"><span class="status-dot"></span></div>
          </button>
        </div>

        <!-- FEATURED BUILDS SECTION -->
        <div class="featured-grid">
          <div class="featured-sidebar">
            <div>
              <h2 class="featured-title">FEATURED<br>RIGS</h2>
              <span class="featured-arrow-down">&#8595;</span>
            </div>
            <button class="sidebar-link" data-route="builds">
              <span>SEE ALL BUILDS</span>
              <span>&#8599;</span>
            </button>
          </div>

          <div class="featured-rows">
            <div class="build-row" data-build-id="01">
              <div class="build-num">01</div>
              <div class="build-meta">
                <div class="build-row-title">APEX GAMING<br>RIGS</div>
                <div class="build-row-cat">HIGH-FPS /<br>IMMERSIVE PLAY</div>
              </div>
              <div class="build-thumb">
                <img src="/home/apex.png" alt="Apex Gaming Rig" />
              </div>
            </div>

            <div class="build-row is-red" data-build-id="02">
              <div class="build-num">02</div>
              <div class="build-meta">
                <div class="build-row-title">CREATOR<br>WORKSTATIONS</div>
                <div class="build-row-cat">RENDER / EDIT /<br>STREAM</div>
              </div>
              <div class="build-thumb">
                <img src="/home/creator.png" alt="Creator Workstation Setup" />
              </div>
            </div>

            <div class="build-row" data-build-id="03">
              <div class="build-num">03</div>
              <div class="build-meta">
                <div class="build-row-title">BESPOKE<br>CUSTOM BUILDS</div>
                <div class="build-row-cat">TAILORED TO<br>YOUR BUDGET</div>
              </div>
              <div class="build-thumb">
                <img src="/home/bespoke.png" alt="Bespoke Custom PC Hardware" />
              </div>
            </div>
          </div>
        </div>

        <!-- BRAND PHILOSOPHY & OFFERINGS SPLIT SECTION -->
        <div class="split-section">
          <div class="asterisk-cell">
            <div class="asterisk-box" aria-hidden="true">
              <svg width="92" height="92" viewBox="0 0 100 100" fill="#0B0B0B">
                <rect x="42" y="5" width="16" height="90" />
                <rect x="5" y="42" width="90" height="16" />
                <rect x="42" y="5" width="16" height="90" transform="rotate(45 50 50)" />
                <rect x="42" y="5" width="16" height="90" transform="rotate(-45 50 50)" />
              </svg>
            </div>
          </div>

          <div class="philosophy-cell">
            <h2 class="philosophy-headline">BUILT TO<br>PERFORM.</h2>
            <p class="philosophy-copy">
              WE DELIVER TRANSPARENCY, QUALITY HARDWARE, AND HONEST GUIDANCE. FROM YOUR FIRST SETUP TO YOUR ULTIMATE BATTLESTATION, WE ENGINEER SYSTEMS THAT DELIVER REAL VALUE.
            </p>
            <button class="sidebar-link" data-route="about" style="max-width: 210px;">
              <span>OUR COMMITMENT</span>
              <span>&#8599;</span>
            </button>
          </div>

          <div class="vertical-label-cell">
            <span class="vertical-label-text">WHAT WE OFFER</span>
            <span style="font-size:20px;">&#8594;</span>
          </div>

          <div class="accordion-cell" id="homeAccordion">
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">01</span>
                <span>CUSTOM PC BUILDS</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                100% tailored configurations engineered around your specific workload, aesthetic, and budget—stress-tested before delivery.
              </div>
            </div>
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">02</span>
                <span>GAMING &amp; CREATOR PCS</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                High-FPS competitive gaming rigs and heavy-duty creator workstations built for 4K editing, 3D rendering, and streaming.
              </div>
            </div>
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">03</span>
                <span>PC COMPONENTS</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                Latest-generation processors, graphics cards, motherboards, high-speed DDR5 RAM, NVMe SSDs, and precision cooling.
              </div>
            </div>
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">04</span>
                <span>PERIPHERALS &amp; GEAR</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                Responsive mechanical keyboards, ultra-light gaming mice, studio-grade headsets, and complete desk accessories.
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 2. ABOUT PAGE -->
      <section id="view-about" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 02 / ABOUT GENZPC</div>
            <h1 class="page-h1">TECHNOLOGY<br>WITHOUT LIMITS.</h1>
          </div>
          <p class="page-intro">
            AT GENZPC, WE DON'T JUST SELL HARDWARE—WE HELP YOU BUILD EXPERIENCES, ACHIEVE GOALS, AND UNLOCK NEW POSSIBILITIES.
          </p>
        </div>

        <div class="grid-2">
          <div class="grid-cell">
            <span class="cell-tag">01 / OUR MISSION</span>
            <p class="cell-big-text">
              TO MAKE QUALITY TECHNOLOGY ACCESSIBLE TO EVERYONE BY UNITING RELIABLE HARDWARE, PERFORMANCE-DRIVEN SYSTEMS, AND COMPETITIVE VALUE.
            </p>
          </div>
          <div class="grid-cell">
            <span class="cell-tag yellow">02 / OUR VISION</span>
            <p class="cell-big-text">
              TO BE THE MOST TRUSTED DESTINATION FOR GAMERS, CREATORS, AND TECH ENTHUSIASTS THROUGH UNMATCHED QUALITY AND SERVICE.
            </p>
          </div>
        </div>

        <div class="commitment-banner">
          <div class="commitment-label">OUR<br>COMMITMENT</div>
          <p class="commitment-statement">
            WE BELIEVE TRUST IS BUILT THROUGH TRANSPARENCY, QUALITY, AND A CUSTOMER-FIRST APPROACH. YOUR REQUIREMENTS MATTER TO US—WHETHER YOU ARE BUILDING YOUR FIRST PC OR UPGRADING YOUR ULTIMATE BATTLESTATION.
          </p>
        </div>

        <div style="padding: 22px 32px; border-bottom: var(--border); background: #EFEFEB; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;">
          WHY CHOOSE GENZPC — 4 PILLARS
        </div>

        <div class="grid-4">
          <div class="grid-4-cell">
            <div class="grid-4-num">01</div>
            <div class="grid-4-title">HONEST GUIDANCE</div>
            <p class="grid-4-desc">Straightforward advice to help you choose the exact hardware you need—no unnecessary upselling.</p>
          </div>
          <div class="grid-4-cell">
            <div class="grid-4-num">02</div>
            <div class="grid-4-title">CURATED HARDWARE</div>
            <p class="grid-4-desc">Every processor, graphics card, and component is carefully selected for proven reliability.</p>
          </div>
          <div class="grid-4-cell">
            <div class="grid-4-num">03</div>
            <div class="grid-4-title">VALUE ENGINEERED</div>
            <p class="grid-4-desc">Performance and value-focused configurations built to maximize output within your budget.</p>
          </div>
          <div class="grid-4-cell">
            <div class="grid-4-num">04</div>
            <div class="grid-4-title">CUSTOMER FIRST</div>
            <p class="grid-4-desc">Dedicated support and transparency from initial consultation to post-build setup.</p>
          </div>
        </div>
      </section>

      <!-- 3. CATALOG / WHAT WE OFFER PAGE -->
      <section id="view-catalog" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 03 / WHAT WE OFFER</div>
            <h1 class="page-h1">EVERYTHING<br>UNDER ONE ROOF.</h1>
          </div>
          <p class="page-intro">
            FROM HIGH-PERFORMANCE RIGS TO ESSENTIAL ACCESSORIES, EXPLORE OUR COMPLETE HARDWARE LINEUP.
          </p>
        </div>

        <section id="shop" aria-label="Shop components">
          <div class="bar">
            <label class="query"><svg><use href="#search"/></svg><input type="search" id="query" aria-label="Search components" placeholder="Search components, brands or specs"></label>
            <div class="tools">
            <button id="compareBtn"><svg><use href="#compare"/></svg>Compare <b id="count">0</b></button>
            <button id="filter" aria-label="Filters"><svg><use href="#filters"/></svg>Filters<span id="applied"></span></button><select aria-label="Sort products" id="sort"><option value="featured">Featured</option><option value="low">Price: low to high</option><option value="high">Price: high to low</option><option value="rating">Top rated</option><option value="az">Name: A–Z</option></select>
            <a href="/account" aria-label="Account"><svg><use href="#account"/></svg></a>
            </div>
          </div>
          <div class="chips" id="categories"></div>
          <div class="results" aria-live="polite" id="summary" hidden></div>
          <div id="cards"></div>
        </section>
      </section>

      <!-- BUILDS SHOWCASE PAGE -->
      <section id="view-builds" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 01B / SIGNATURE LINEUP</div>
            <h1 class="page-h1">FEATURED<br>RIGS &amp; TIERS.</h1>
          </div>
          <p class="page-intro">
            SELECT A BASE ARCHITECTURE OR START FROM SCRATCH WITH OUR BUILD SPECIALISTS.
          </p>
        </div>

        <div class="featured-rows" style="border-bottom: var(--border);">
          <div class="build-row" data-build-id="01">
            <div class="build-num">01</div>
            <div class="build-meta">
              <div class="build-row-title">APEX GAMING RIGS</div>
              <div class="build-row-cat">HIGH-FPS / IMMERSIVE PLAY — ESPORTS &amp; 4K AAA READY</div>
              <button class="btn-brutal yellow" type="button" data-prefill="GAMING" style="margin-top:8px;">
                <span>SPEC THIS TIER</span>
                <span>&#8599;</span>
              </button>
            </div>
            <div class="build-thumb">
              <img src="/home/apex.png" alt="Apex Gaming Rig" />
            </div>
          </div>

          <div class="build-row is-red" data-build-id="02">
            <div class="build-num">02</div>
            <div class="build-meta">
              <div class="build-row-title">CREATOR WORKSTATIONS</div>
              <div class="build-row-cat">RENDER / EDIT / STREAM — WHISPER-QUIET THERMALS</div>
              <button class="btn-brutal" type="button" data-prefill="WORKSTATION" style="margin-top:8px;">
                <span>SPEC THIS TIER</span>
                <span>&#8599;</span>
              </button>
            </div>
            <div class="build-thumb">
              <img src="/home/creator.png" alt="Creator Workstation" />
            </div>
          </div>

          <div class="build-row" data-build-id="03">
            <div class="build-num">03</div>
            <div class="build-meta">
              <div class="build-row-title">BESPOKE CUSTOM BUILDS</div>
              <div class="build-row-cat">TAILORED TO YOUR BUDGET — ZERO BLOAT, FULL TRANSPARENCY</div>
              <button class="btn-brutal yellow" type="button" data-prefill="CONTENT CREATION" style="margin-top:8px;">
                <span>SPEC THIS TIER</span>
                <span>&#8599;</span>
              </button>
            </div>
            <div class="build-thumb">
              <img src="/home/bespoke.png" alt="Bespoke Custom Build" />
            </div>
          </div>
        </div>
      </section>

      <!-- GUIDES & BRAND CONSISTENCY PAGE -->
      <section id="view-guides" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 05 / BRAND &amp; BUYER GUIDES</div>
            <h1 class="page-h1">PLAY WITHOUT<br>LIMITS.</h1>
          </div>
          <p class="page-intro">
            OFFICIAL GENZPC TAGLINES, VISUAL CONSISTENCY TOKENS, AND HARDWARE SELECTION PRINCIPLES FOR CLIENT REVIEW.
          </p>
        </div>

        <div class="grid-2">
          <div class="grid-cell">
            <span class="cell-tag yellow">BRAND TAGLINES (STICKERS &amp; BANNERS)</span>
            <div style="display:flex; flex-direction:column; gap:14px; margin-top:8px;">
              <div style="border:var(--border); padding:16px; background:var(--white); font-weight:700; text-transform:uppercase;">
                01 / GENZPC – BUILT FOR GAMERS. MADE FOR CREATORS.
              </div>
              <div style="border:var(--border); padding:16px; background:var(--white); font-weight:700; text-transform:uppercase;">
                02 / YOUR PASSION. YOUR PERFORMANCE. YOUR TECHNOLOGY.
              </div>
              <div style="border:var(--border); padding:16px; background:var(--red); font-weight:700; text-transform:uppercase;">
                03 / PLAY WITHOUT LIMITS.
              </div>
            </div>
          </div>
          <div class="grid-cell">
            <span class="cell-tag">VISUAL CONSISTENCY TOKENS</span>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:8px;">
              <div style="border:var(--border); padding:14px; background:#F8F8F6;">
                <div style="font-size:11px; font-weight:700;">PAPER / BG</div>
                <div style="font-family:var(--font-display); font-size:24px;">#F8F8F6</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#0B0B0B; color:#F8F8F6;">
                <div style="font-size:11px; font-weight:700;">INK / GRID</div>
                <div style="font-family:var(--font-display); font-size:24px;">#0B0B0B</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#FFE500;">
                <div style="font-size:11px; font-weight:700;">CTA YELLOW</div>
                <div style="font-family:var(--font-display); font-size:24px;">#FFE500</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#FF3B1D;">
                <div style="font-size:11px; font-weight:700;">ACCENT RED</div>
                <div style="font-family:var(--font-display); font-size:24px;">#FF3B1D</div>
              </div>
            </div>
            <p style="font-size:12px; font-weight:600; text-transform:uppercase; margin:16px 0 0;">
              TYPOGRAPHY: ANTON (DISPLAY ALL CAPS) + SPACE GROTESK (UI &amp; GRID COPY) • 1.5PX SOLID BORDERS • 0PX RADIUS
            </p>
          </div>
        </div>
      </section>

      <!-- 4. BUILD YOUR PC / CONTACT PAGE -->
      <section id="view-contact" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 04 / BUILD YOUR PC</div>
            <h1 class="page-h1">START YOUR<br>BUILD.</h1>
          </div>
          <p class="page-intro">
            TELL US YOUR BUDGET, YOUR GAMES, OR YOUR WORKLOAD. OUR SPECIALISTS WILL SPEC OUT YOUR IDEAL RIG.
          </p>
        </div>

        <div class="contact-layout">
          <div class="form-panel">
            <form id="buildInquiryForm" novalidate>
              <div class="form-field">
                <label class="form-label" for="fieldName">01 / YOUR NAME</label>
                <input class="form-input" id="fieldName" type="text" placeholder="ENTER YOUR FULL NAME" required />
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldContact">02 / EMAIL / PHONE</label>
                <input class="form-input" id="fieldContact" type="text" placeholder="YOU@DOMAIN.COM OR +91 98XXX XXXXX" required />
              </div>

              <div class="form-field">
                <span class="form-label">03 / PRIMARY USE</span>
                <div class="tag-group" id="primaryUseTags">
                  <button type="button" class="use-tag selected" data-use="GAMING">GAMING</button>
                  <button type="button" class="use-tag" data-use="CONTENT CREATION">CONTENT CREATION</button>
                  <button type="button" class="use-tag" data-use="WORKSTATION">WORKSTATION</button>
                  <button type="button" class="use-tag" data-use="UPGRADE">UPGRADE</button>
                </div>
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldBudget">04 / TARGET BUDGET</label>
                <input class="form-input" id="fieldBudget" type="text" placeholder="E.G. ₹1,20,000 / $1,500" required />
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldNotes">05 / SPECIFIC PARTS OR REQUIREMENTS</label>
                <textarea class="form-textarea" id="fieldNotes" rows="4" placeholder="MENTION GAMES, SOFTWARE (BLENDER, PREMIERE), CASE SIZE, OR PREFERRED GPU/CPU"></textarea>
              </div>

              <button type="submit" class="btn-brutal yellow">
                <span>GET MY CUSTOM SPEC</span>
                <span>&#8599;</span>
              </button>
            </form>

            <div class="spec-receipt" id="specReceipt" role="status"></div>
          </div>

          <aside class="contact-sidebar">
            <div>
              <span class="cell-tag">HOW IT WORKS</span>
              <h3 style="font-family:var(--font-display); font-size:34px; line-height:0.95; margin:8px 0 16px; text-transform:uppercase;">
                ZERO UPSELLING.<br>PURE PERFORMANCE.
              </h3>
              <p style="font-size:13px; line-height:1.5; font-weight:600; text-transform:uppercase;">
                EVERY CONSULTATION INCLUDES A LINE-BY-LINE PART BREAKDOWN, THERMAL &amp; BOTTLENECK CHECK, AND TRANSPARENT PRICING.
              </p>
            </div>
            <div style="border-top:var(--border); padding-top:18px; font-size:12px; font-weight:700; text-transform:uppercase;">
              STATUS: CUSTOM BUILDS OPEN &#9679;
            </div>
          </aside>
        </div>
      </section>
    </main>

    <!-- PERSISTENT FOOTER -->
    <footer class="site-footer">
      <button class="footer-cta" data-route="contact">
        <span>LET'S BUILD<br>SOMETHING<br>POWERFUL.</span>
        <span class="footer-cta-arrow">&#8599;</span>
      </button>

      <div class="footer-newsletter">
        <div class="footer-label">SUBSCRIBE FOR DROPS &amp; DEALS</div>
        <form class="newsletter-form" id="newsletterForm">
          <input type="email" id="newsletterEmail" placeholder="ENTER YOUR EMAIL" required />
          <button type="submit">SUBSCRIBE</button>
        </form>
      </div>

      <div class="footer-socials">
        <div class="footer-label">FOLLOW US</div>
        <div class="social-links">
          <button type="button" class="social-btn" data-social="Instagram">IG.</button>
          <button type="button" class="social-btn" data-social="YouTube">YT.</button>
          <button type="button" class="social-btn" data-social="Discord">DC.</button>
          <button type="button" class="social-btn" data-social="X">X.</button>
        </div>
      </div>
    </footer>
  </div>

  <!-- MODAL FOR RIG DETAILS & BRAND SYSTEM -->
  <div class="modal-backdrop" id="infoModal" role="dialog" aria-modal="true">
    <div class="modal-box">
      <div class="modal-header">
        <span id="modalTitle">SPEC PREVIEW</span>
        <button class="modal-close" id="modalCloseBtn" type="button" aria-label="Close modal">&#10005;</button>
      </div>
      <div class="modal-body" id="modalBody"></div>
    </div>
  </div>

  <div class="toast-bar" id="toastBar" role="status"></div>
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
<symbol id="search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/></symbol>
<symbol id="compare" viewBox="0 0 24 24"><path d="M12 2v20M8 5H4q-2 0-2 2v10q0 2 2 2h4M16 5h4q2 0 2 2v10q0 2-2 2h-4"/></symbol>
<symbol id="account" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-1q0-6 8-6t8 6v1"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></symbol>
<symbol id="next" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></symbol>
<symbol id="filters" viewBox="0 0 24 24"><path d="M3 7h4m4 0h10M3 17h11m4 0h3"/><circle cx="9" cy="7" r="2"/><circle cx="16" cy="17" r="2"/></symbol>
<symbol id="grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
<symbol id="gpu" viewBox="0 0 24 24"><path d="M1 3h2v18M3 5h17q2 0 2 2v9H3m3 0v3h9v-3"/><circle cx="8" cy="10.5" r="3"/><circle cx="17" cy="10.5" r="3"/></symbol>
<symbol id="cpu" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h8v8H8zM8 1v3m4-3v3m4-3v3M8 20v3m4-3v3m4-3v3M1 8h3m-3 4h3m-3 4h3m16-8h3m-3 4h3m-3 4h3"/></symbol>
<symbol id="board" viewBox="0 0 24 24"><rect x="3" y="2" width="18" height="20" rx="2"/><path d="M6 6h7v7H6zM17 6v7M6 17h8m3 0h1"/></symbol>
<symbol id="ram" viewBox="0 0 24 24"><path d="M2 6h20v11H2zM5 10v3m5-3v3m4-3v3m5-3v3M5 17v2m4-2v2m6-2v2m4-2v2"/></symbol>
<symbol id="drive" viewBox="0 0 24 24"><path d="M2 14 5 5h14l3 9M2 14h20v6H2zM6 17h.1m4 0h.1"/></symbol>
<symbol id="fan" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="2"/><path d="M12 10Q8 2 16 6Q19 9 14 12Q22 9 18 16Q15 19 12 14Q15 22 8 18Q5 15 10 12Q2 15 6 8Q9 5 12 10"/></symbol>
<symbol id="close" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
<symbol id="check" viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></symbol>
</svg>
<dialog id="modal"><button class="close" aria-label="Close"><svg><use href="#close"/></svg></button><div id="content"></div></dialog>
<div id="toast" role="status" hidden></div>
<script>
const items={{ Illuminate\Support\Js::from($items) }}, groups={{ Illuminate\Support\Js::from($categories) }}, initial={{ Illuminate\Support\Js::from($selected) }};
</script>
<script src="/home/home.js"></script>
<script src="/shop.js"></script>
<script src="/home/assembly.js"></script>
<script src="/home/build.js"></script>
</body></html>
