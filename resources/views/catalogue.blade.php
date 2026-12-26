<!DOCTYPE html>
<html lang="en" data-theme="dark">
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
  <div class="ambient-drift" aria-hidden="true"></div>

  <aside class="scroll-ruler" aria-hidden="true">
    <div class="ruler-ticks">
      <div class="ruler-tick major"><span>0</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>10</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>20</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>30</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>40</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>50</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>60</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>70</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>80</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>90</span></div>
      <div class="ruler-tick"></div>
      <div class="ruler-tick major"><span>100</span></div>
      <div class="ruler-marker" id="scrollRulerMarker">0%</div>
    </div>
  </aside>

  <div class="site-frame">
    <!-- GLOBAL TOP NAVIGATION BAR -->
    <header class="top-nav">
      <button class="nav-cell nav-logo" data-route="home" aria-label="GENZPC Home">
        <span class="sr-only-brand">GENZPC.</span>
        <svg class="brand-emblem" viewBox="0 0 380 86" fill="none" aria-hidden="true">
          <path class="emblem-frame" d="M8 29L25 12H372V57L355 74H8V29Z" fill="none" stroke-width="2.5"/>
          <rect class="emblem-gold" x="304" y="8" width="68" height="6"/>
          <rect class="emblem-gold" x="8" y="72" width="68" height="6"/>
          <text class="emblem-white" x="132" y="45" text-anchor="middle" font-family="'Space Grotesk', Arial, sans-serif" font-weight="700" font-size="29" letter-spacing="10" stroke="none">GEN</text>
          <text class="emblem-gold emblem-gold-text" x="262" y="45" text-anchor="middle" font-family="'Space Grotesk', Arial, sans-serif" font-weight="700" font-size="29" letter-spacing="10" stroke="none">Z PC</text>
          <text class="emblem-sub" x="190" y="64" text-anchor="middle" font-family="'Space Grotesk', Arial, sans-serif" font-weight="600" font-size="9.5" letter-spacing="4" stroke="none">THE NEXT GEN STANDARD</text>
        </svg>
      </button>
      <div class="nav-cell nav-tagline">CUSTOM PC &amp;<br>GAMING HARDWARE</div>
      <div class="nav-links-group">
        <button class="nav-cell nav-link" data-route="builds">BUILDS</button>
        <button class="nav-cell nav-link" data-route="about">ABOUT</button>
        <button class="nav-cell nav-link" data-route="catalog">CATALOG</button>
        <button class="nav-cell nav-link" data-route="guides">GUIDES</button>
        <button class="nav-cell nav-link" data-route="contact">CONTACT</button>
      </div>
      <div class="nav-actions-group">
        <button class="nav-cell theme-toggle" type="button" data-theme-toggle aria-label="Toggle Dark and Light mode">&#9728; LIGHT</button>
        <button class="nav-cell nav-link nav-util" data-do="cart">CART (0)</button>
        <button class="nav-cell nav-link nav-util" data-do="wish" aria-label="Wishlist">♡ 0</button>
        <button class="nav-cell nav-link nav-util" data-do="saved">SAVED</button>
        <button class="nav-cell nav-link nav-util" data-do="account">SIGN IN</button>
        <button class="nav-cell nav-cta glow-target" data-route="builder">
          <span>BUILD YOUR PC</span>
          <span>&#8594;</span>
        </button>
      </div>
      <button class="mobile-menu-btn" id="mobileMenuBtn" aria-expanded="false">MENU &#9776;</button>
    </header>

    <nav class="mobile-drawer" id="mobileDrawer" aria-label="Mobile navigation">
      <button data-route="home">HOME <span>&#8599;</span></button>
      <button data-route="builds">BUILDS <span>&#8599;</span></button>
      <button data-route="about">ABOUT <span>&#8599;</span></button>
      <button data-route="catalog">CATALOG <span>&#8599;</span></button>
      <button data-route="guides">GUIDES <span>&#8599;</span></button>
      <button data-route="contact">CONTACT <span>&#8599;</span></button>
      <button data-route="faqs">FAQS <span>&#8599;</span></button>
      <button data-do="cart">CART (0) <span>&#8599;</span></button>
      <button data-do="wish">WISHLIST · 0 <span>&#8599;</span></button>
      <button data-do="saved">SAVED BUILDS <span>&#8599;</span></button>
      <button data-do="account">SIGN IN <span>&#8599;</span></button>
      <button type="button" data-theme-toggle>&#9728; LIGHT</button>
      <button class="mobile-cta" data-route="builder">BUILD YOUR PC <span>&gt;</span></button>
    </nav>

    <main>
      <!-- PC BUILDER -->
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
        </div>
      </section>

      <!-- BAG (CART / WISHLIST / SAVED) -->
      <section id="view-bag" class="view-section">
        <div class="bag">
          <div class="shopNav"></div>
          <div id="bagContents"></div>
        </div>
      </section>

      <!-- 1. HOME PAGE -->
      <section id="view-home" class="view-section active">
        <div class="hero-grid">
          <div class="hero-left">
            <div>
              <div class="hero-eyebrow"><span class="yellow-bullet"></span> THE NEXT GEN STANDARD / 2026</div>
              <h1 class="hero-headline">
                BUILT FOR<br>
                GAMERS.<br>
                MADE FOR<br>
                CREATORS.
              </h1>
            </div>
            <div style="display:flex; flex-direction:column; gap:18px;">
              <div class="hero-micro-row">
                <span class="yellow-bullet"></span>
                <span>CUSTOM RIGS, COMPONENTS, PERIPHERALS.</span>
              </div>
              <div class="hero-cta-row">
                <button class="btn-brutal yellow glow-target" data-route="builds">
                  <span>EXPLORE BUILDS</span>
                  <span>&#8594;</span>
                </button>
                <button class="btn-brutal glow-target" data-route="contact">
                  <span>CUSTOM SPEC</span>
                  <span>&#8594;</span>
                </button>
              </div>
            </div>
          </div>

          <div class="hero-right">
            <div class="hero-right-top">
              <p class="hero-subtext">
                YOUR COMPLETE PC &amp; GAMING TECHNOLOGY DESTINATION. PLAY WITHOUT LIMITS.
              </p>
              <div class="hero-telemetry">
                <div class="telemetry-card glow-target">
                  <span class="telemetry-value">4–6 HR DELHI/NCR DELIVERY</span>
                  <span class="telemetry-label">EXPRESS DISPATCH</span>
                </div>
                <div class="telemetry-card glow-target">
                  <span class="telemetry-value">100% SEALED GENUINE PARTS</span>
                  <span class="telemetry-label">AUTHENTICITY</span>
                </div>
              </div>
              <div class="hero-icon-strip">
                <button class="icon-plus-btn glow-target" id="brandSystemBtn" title="View Brand &amp; Visual Consistency System">+</button>
              </div>
            </div>
            <div class="hero-media-frame">
              <img fetchpriority="high" src="/home/tower.png" alt="GENZPC Custom Matte Black Gaming Tower" />
            </div>
          </div>
        </div>

        <!-- 1.2 TICKER / STATUS BANNER STRIP -->
        <div class="ticker-strip">
          <div class="ticker-year"><span>[ NOW ] / (2026)</span></div>
          <div class="ticker-statement">
            <p>YOUR PASSION. YOUR PERFORMANCE.<br>YOUR TECHNOLOGY.</p>
            <span class="ticker-arrow">&#8594;</span>
          </div>
          <button class="ticker-status glow-target" data-route="contact">
            <span>CUSTOM BUILDS<br>OPEN</span>
            <div class="status-dot-row"><span class="status-dot"></span></div>
          </button>
        </div>

        <!-- 1.3 KEY STATS BENTO STRIP -->
        <div class="bento-strip">
          <div class="bento-cell glow-target">
            <span class="bento-kicker">01 / PRICING</span>
            <div class="bento-title">BEST VALUE</div>
            <p class="bento-desc">Better Pricing Than Competitors</p>
          </div>
          <div class="bento-cell glow-target">
            <span class="bento-kicker">02 / DELIVERY</span>
            <div class="bento-title">4–6 HRS</div>
            <p class="bento-desc">Delhi/NCR Express Delivery (+ Pan-India Shipping)</p>
          </div>
          <div class="bento-cell glow-target">
            <span class="bento-kicker">03 / VALIDATION</span>
            <div class="bento-title">QC TESTED</div>
            <p class="bento-desc">Thermal &amp; Stability Stress-Test on Every PC</p>
          </div>
          <div class="bento-cell glow-target">
            <span class="bento-kicker">04 / WARRANTY</span>
            <div class="bento-title">100% GENUINE</div>
            <p class="bento-desc">Sealed Hardware (GST Invoice &amp; Brand Warranty)</p>
          </div>
        </div>

        <!-- 1.4 FEATURED BUILDS SECTION -->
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
            <div class="build-row glow-target" data-build-id="01">
              <div class="build-num">01</div>
              <div class="build-meta">
                <div class="build-row-title">APEX GAMING<br>RIGS</div>
                <div class="build-row-cat">HIGH-FPS / IMMERSIVE PLAY</div>
                <p class="build-row-summary">Esports &amp; 1080p/1440p/4K builds starting from ₹50,000+.</p>
              </div>
              <div class="build-thumb">
                <img src="/home/apex.png" alt="Apex Gaming Rig" />
              </div>
            </div>

            <div class="build-row glow-target" data-build-id="02">
              <div class="build-num">02</div>
              <div class="build-meta">
                <div class="build-row-title">CREATOR<br>WORKSTATIONS</div>
                <div class="build-row-cat">RENDER / EDIT / STREAM</div>
                <p class="build-row-summary">Multi-core editing, 3D &amp; streaming workstations starting from ₹90,000+.</p>
              </div>
              <div class="build-thumb">
                <img src="/home/creator.png" alt="Creator Workstation Setup" />
              </div>
            </div>

            <div class="build-row glow-target" data-build-id="03">
              <div class="build-num">03</div>
              <div class="build-meta">
                <div class="build-row-title">BESPOKE<br>CUSTOM BUILDS</div>
                <div class="build-row-cat">TAILORED TO YOUR BUDGET</div>
                <p class="build-row-summary">Hand-picked around target budget, desk footprint, and aesthetic direction.</p>
              </div>
              <div class="build-thumb">
                <img src="/home/bespoke.png" alt="Bespoke Custom PC Hardware" />
              </div>
            </div>

            <div class="build-row glow-target" data-build-id="04">
              <div class="build-num">04</div>
              <div class="build-meta">
                <div class="build-row-title">AI, THREADRIPPER &amp; XEON WORKSTATIONS</div>
                <div class="build-row-cat">ENTERPRISE / 3D / LOCAL AI</div>
                <p class="build-row-summary">Multi-GPU &amp; ECC memory ready for LLM training, rendering, CAD &amp; 24/7 studio workloads.</p>
              </div>
              <div class="build-thumb">
                <img src="/home/tower.png" alt="AI and Threadripper Workstation" />
              </div>
            </div>
          </div>
        </div>

        <!-- 1.5 BUILD ARCHITECTURE (3-COLUMN HAIRLINE CARDS) -->
        <section class="arch-section" aria-label="Build architecture">
          <div class="arch-header">
            <span class="yellow-bullet"></span>
            <span>02 / BUILD ARCHITECTURE — FROM SPEC TO PLAY.</span>
          </div>
          <div class="arch-grid">
            <div class="arch-card glow-target">
              <div class="arch-step">01</div>
              <div class="arch-title">SPEC &amp; ADVISE</div>
              <p class="arch-desc">Tell us your games, creative software, or budget. We balance CPU, GPU, memory, and airflow with zero bottlenecking or upselling.</p>
            </div>
            <div class="arch-card is-featured glow-target">
              <div class="arch-step">02</div>
              <div class="arch-title">BUILD &amp; TUNE</div>
              <p class="arch-desc">Precision assembly using factory-sealed components, clean cable routing, XMP/EXPO profiling, BIOS tuning, and thermal/stability stress tests.</p>
            </div>
            <div class="arch-card glow-target">
              <div class="arch-step">03</div>
              <div class="arch-title">PLAY &amp; CREATE</div>
              <p class="arch-desc">Hand-delivered in 4–6 hours across Delhi/NCR or double-boxed Pan-India insured shipping with GST invoice and recorded serial sheet.</p>
            </div>
          </div>
        </section>

        <!-- 1.6 BRAND PHILOSOPHY & OFFERINGS SPLIT SECTION -->
        <div class="split-section">
          <div class="asterisk-cell">
            <div class="asterisk-box" aria-hidden="true">
              <svg width="92" height="92" viewBox="0 0 100 100" fill="currentColor">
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
              WE DELIVER TRANSPARENT PRICING, QUALITY HARDWARE, HONEST HARDWARE PAIRING, AND 4–6 HR DELHI/NCR EXPRESS DELIVERY. FROM YOUR FIRST SETUP TO YOUR ULTIMATE BATTLESTATION, WE ENGINEER SYSTEMS THAT DELIVER REAL VALUE.
            </p>
            <button class="sidebar-link" data-route="about" style="max-width: 220px;">
              <span>OUR COMMITMENT &gt;</span>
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

        <div class="section-bar">WHY CHOOSE GENZPC — 4 PILLARS</div>

        <div class="grid-4">
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">01</div>
            <div class="grid-4-title">HONEST GUIDANCE</div>
            <p class="grid-4-desc">Straightforward advice to help you choose the exact hardware you need—no unnecessary upselling.</p>
          </div>
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">02</div>
            <div class="grid-4-title">CURATED HARDWARE</div>
            <p class="grid-4-desc">Every processor, graphics card, and component is carefully selected for proven reliability.</p>
          </div>
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">03</div>
            <div class="grid-4-title">VALUE ENGINEERED</div>
            <p class="grid-4-desc">Performance and value-focused configurations built to maximize output within your budget.</p>
          </div>
          <div class="grid-4-cell glow-target">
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

        <div class="catalog-grid-view">
          <button type="button" class="catalog-card glow-target" data-catalog-cat="builds">
            <div class="catalog-card-num">01</div>
            <div>
              <h2 class="catalog-card-title">GAMING PCS</h2>
              <p class="catalog-card-desc">Competitive esports and 1440p/4K rigs engineered for sustained frame rates and low thermals.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="builder">
            <div class="catalog-card-num">02</div>
            <div>
              <h2 class="catalog-card-title">CUSTOM PC BUILDS</h2>
              <p class="catalog-card-desc">100% custom-configured builds with live compatibility checks and 3D inspection.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="builds">
            <div class="catalog-card-num">03</div>
            <div>
              <h2 class="catalog-card-title">CREATOR &amp; WORKSTATION PCS</h2>
              <p class="catalog-card-desc">Threadripper, Xeon, and multi-GPU workstations built for 4K editing, 3D rendering, CAD, and local AI.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="shop">
            <div class="catalog-card-num">04</div>
            <div>
              <h2 class="catalog-card-title">PC COMPONENTS</h2>
              <p class="catalog-card-desc">Factory-sealed processors, GPUs, motherboards, DDR5 memory, NVMe SSDs, PSUs, and cooling.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="shop">
            <div class="catalog-card-num">05</div>
            <div>
              <h2 class="catalog-card-title">GAMING PERIPHERALS</h2>
              <p class="catalog-card-desc">Mechanical keyboards, precision gaming mice, studio headsets, and high-refresh monitors.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="shop">
            <div class="catalog-card-num">06</div>
            <div>
              <h2 class="catalog-card-title">PC ACCESSORIES</h2>
              <p class="catalog-card-desc">Sleeved cables, vertical GPU mounts, thermal pastes, fan controllers, and desk essentials.</p>
            </div>
          </button>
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

      <!-- 4. BUILDS SHOWCASE PAGE -->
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
          <div class="build-row glow-target" data-build-id="01">
            <div class="build-num">01</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 01 · APEX GAMING RIGS</div>
              <div class="build-row-cat">STARTING FROM ₹50,000+ (ESPORTS &amp; 1080P/1440P/4K)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="GAMING"><span>SPEC THIS TIER</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img src="/home/apex.png" alt="Apex Gaming Rig" />
            </div>
          </div>

          <div class="build-row is-highlight glow-target" data-build-id="02">
            <div class="build-num">02</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 02 · CREATOR WORKSTATIONS</div>
              <div class="build-row-cat">STARTING FROM ₹90,000+ (EDITING, 3D &amp; STREAMING)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="WORKSTATION"><span>SPEC THIS TIER</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img src="/home/creator.png" alt="Creator Workstation" />
            </div>
          </div>

          <div class="build-row glow-target" data-build-id="03">
            <div class="build-num">03</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 03 · BESPOKE CUSTOM BUILDS</div>
              <div class="build-row-cat">CUSTOM FROM ₹45,000+ (OR QUOTE ON REQUEST)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="CONTENT CREATION"><span>SPEC THIS TIER</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img src="/home/bespoke.png" alt="Bespoke Custom Build" />
            </div>
          </div>

          <div class="build-row is-highlight glow-target" data-build-id="04">
            <div class="build-num">04</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 04 · AI, THREADRIPPER &amp; XEON WORKSTATIONS</div>
              <div class="build-row-cat">QUOTE ON REQUEST (ENTERPRISE &amp; GST INVOICING AVAILABLE)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="WORKSTATION"><span>REQUEST ENTERPRISE QUOTE</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img src="/home/tower.png" alt="AI Threadripper Xeon Workstation" />
            </div>
          </div>
        </div>
      </section>

      <!-- 5. GUIDES & BRAND CONSISTENCY PAGE -->
      <section id="view-guides" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 05 / BRAND &amp; BUYER GUIDES</div>
            <h1 class="page-h1">PLAY WITHOUT<br>LIMITS.</h1>
          </div>
          <p class="page-intro">
            OFFICIAL GENZPC LOGO, DARK/LIGHT EDITORIAL TOKENS, AND HAIRLINE BENTO RULES FOR CLIENT REVIEW.
          </p>
        </div>

        <div class="grid-2">
          <div class="grid-cell">
            <span class="cell-tag yellow">BRAND TAGLINES</span>
            <div style="display:flex; flex-direction:column; gap:14px; margin-top:8px;">
              <div style="border:var(--border); padding:16px; background:var(--surface); font-weight:700; text-transform:uppercase;">
                01 / GENZPC – BUILT FOR GAMERS. MADE FOR CREATORS.
              </div>
              <div style="border:var(--border); padding:16px; background:var(--surface); font-weight:700; text-transform:uppercase;">
                02 / YOUR PASSION. YOUR PERFORMANCE. YOUR TECHNOLOGY.
              </div>
              <div style="border:var(--border); padding:16px; background:var(--yellow); color:#080808; font-weight:700; text-transform:uppercase;">
                03 / PLAY WITHOUT LIMITS.
              </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:20px;">
              <button type="button" class="btn-brutal" data-route="faqs"><span>READ FAQS</span><span>&#8599;</span></button>
              <button type="button" class="btn-brutal" data-route="warranty"><span>WARRANTY POLICY</span><span>&#8599;</span></button>
              <button type="button" class="btn-brutal" data-route="shipping"><span>SHIPPING &amp; RETURNS</span><span>&#8599;</span></button>
            </div>
          </div>
          <div class="grid-cell">
            <span class="cell-tag">OFFICIAL BRAND TOKENS</span>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:8px;">
              <div style="border:var(--border); padding:14px; background:#080808; color:#FFFFFF;">
                <div style="font-size:11px; font-weight:700;">PITCH BLACK</div>
                <div style="font-family:var(--font-display); font-size:24px;">#080808</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#141414; color:#FFFFFF;">
                <div style="font-size:11px; font-weight:700;">CHARCOAL SURFACE</div>
                <div style="font-family:var(--font-display); font-size:24px;">#141414</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#FFD400; color:#080808;">
                <div style="font-size:11px; font-weight:700;">BRAND YELLOW-GOLD</div>
                <div style="font-family:var(--font-display); font-size:24px;">#FFD400</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#FFFFFF; color:#080808;">
                <div style="font-size:11px; font-weight:700;">CRISP WHITE</div>
                <div style="font-family:var(--font-display); font-size:24px;">#FFFFFF</div>
              </div>
            </div>
            <p style="font-size:12px; font-weight:600; text-transform:uppercase; margin:16px 0 0; color:var(--muted);">
              EDITORIAL HAIRLINE GRID (DARK &amp; LIGHT) · GEOMETRIC SANS-SERIF (SPACE GROTESK) + ANTON DISPLAY · 0PX RADIUS
            </p>
          </div>
        </div>
      </section>

      <!-- 6. BUILD YOUR PC / CONTACT PAGE -->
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
                <input class="form-input" id="fieldContact" type="text" placeholder="genzpc26@gmail.com OR +91 98736 55611" required />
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
                <label class="form-label" for="fieldBudget">04 / TARGET BUDGET (INR)</label>
                <input class="form-input" id="fieldBudget" type="text" placeholder="E.G. ₹50,000 – ₹3,00,000+" required />
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldNotes">05 / SPECIFIC PARTS OR REQUIREMENTS</label>
                <textarea class="form-textarea" id="fieldNotes" rows="4" placeholder="MENTION GAMES, SOFTWARE (BLENDER, PREMIERE), CASE SIZE, OR PREFERRED GPU/CPU"></textarea>
              </div>

              <button type="submit" class="btn-brutal yellow glow-target">
                <span>GET MY CUSTOM SPEC</span>
                <span>&#8594;</span>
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
              <div style="margin-top:20px; padding-top:18px; border-top:var(--border); font-size:13px; line-height:1.65;">
                <div><strong>EMAIL:</strong> genzpc26@gmail.com</div>
                <div><strong>WHATSAPP / PHONE:</strong> +91 98736 55611</div>
                <div><strong>STORE:</strong> 307, 3rd Floor, 93 Ashok Bhawan, Nehru Place, New Delhi - 110019</div>
              </div>
            </div>
            <div style="border-top:var(--border); padding-top:18px; font-size:12px; font-weight:700; text-transform:uppercase; color:var(--yellow);">
              STATUS: CUSTOM BUILDS OPEN &#9679; 4–6 HR DELHI/NCR DELIVERY
            </div>
          </aside>
        </div>
      </section>

      <!-- EXTRA PAGE 1: FAQS -->
      <section id="view-faqs" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> EXTRA / FAQS</div>
            <h1 class="page-h1">FREQUENTLY<br>ASKED QUESTIONS.</h1>
          </div>
          <p class="page-intro">
            PRE-SALE TRUST, TESTING STANDARDS, DELIVERY WINDOWS, AND PAYMENT CLARITY.
          </p>
        </div>

        <div class="policy-grid">
          <article class="policy-cell">
            <h2>Q1 / QUOTE &amp; PRICING</h2>
            <p>Use the Interactive PC Builder for live pricing or message us on WhatsApp (+91 98736 55611) for a transparent line-by-line GST quote.</p>
          </article>
          <article class="policy-cell">
            <h2>Q2 / CUSTOM PARTS</h2>
            <p>100% custom-configured builds with zero forced bundles. Every component is chosen for your exact workload and budget.</p>
          </article>
          <article class="policy-cell">
            <h2>Q3 / GENUINE PARTS</h2>
            <p>Every component is brand-new, factory-sealed, and delivered with an official GST invoice and manufacturer warranty.</p>
          </article>
          <article class="policy-cell">
            <h2>Q4 / TESTING &amp; TUNING</h2>
            <p>Clean cable management, XMP/EXPO memory profiling, and multi-hour thermal &amp; stability stress testing before dispatch.</p>
          </article>
          <article class="policy-cell">
            <h2>Q5 / DELIVERY COVERAGE</h2>
            <p>4–6 hour express delivery across Delhi/NCR post-QC, plus multi-layer double-boxed insured Pan-India shipping.</p>
          </article>
          <article class="policy-cell">
            <h2>Q6 / PAYMENTS</h2>
            <p>UPI, Net Banking, Cards, and GST bank transfers supported.</p>
          </article>
        </div>
      </section>

      <!-- EXTRA PAGE 2: WARRANTY & SUPPORT POLICY -->
      <section id="view-warranty" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> EXTRA / WARRANTY &amp; SUPPORT</div>
            <h1 class="page-h1">WARRANTY &amp;<br>SUPPORT POLICY.</h1>
          </div>
          <p class="page-intro">
            OFFICIAL BRAND WARRANTY COVERAGE, SERIAL TRACKING, AND POST-BUILD TECHNICAL ASSISTANCE.
          </p>
        </div>

        <div class="policy-grid">
          <article class="policy-cell">
            <h2>COMPONENT WARRANTY</h2>
            <p>All parts carry official brand/manufacturer warranty (typically 1–5 years depending on the component).</p>
          </article>
          <article class="policy-cell">
            <h2>SERIAL &amp; WARRANTY SHEET</h2>
            <p>Every custom build is handed over with a recorded serial-number list alongside your official GST invoice for seamless claims.</p>
          </article>
          <article class="policy-cell">
            <h2>POST-BUILD SUPPORT</h2>
            <p>Free remote and WhatsApp troubleshooting (+91 98736 55611 / genzpc26@gmail.com) for setup, drivers, and diagnostics.</p>
          </article>
          <article class="policy-cell">
            <h2>CARRY-IN / PICKUP SUPPORT</h2>
            <p>Delhi/NCR RMA coordination and bench diagnostics at 307, 3rd Floor, 93 Ashok Bhawan, Nehru Place, New Delhi - 110019. Physical/liquid damage or unauthorized overclocking voids warranty.</p>
          </article>
        </div>
      </section>

      <!-- EXTRA PAGE 3: SHIPPING, RETURNS & CANCELLATION -->
      <section id="view-shipping" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> EXTRA / SHIPPING &amp; RETURNS</div>
            <h1 class="page-h1">SHIPPING, RETURNS<br>&amp; CANCELLATION.</h1>
          </div>
          <p class="page-intro">
            EXPRESS DELHI/NCR HANDOVER, PAN-INDIA INSURED TRANSIT, AND DOA PROTECTION TERMS.
          </p>
        </div>

        <div class="policy-grid">
          <article class="policy-cell">
            <h2>LOCAL DELIVERY (DELHI/NCR)</h2>
            <p>4–6 hour express delivery window post-QC completion, or scheduled store pickup at Nehru Place, New Delhi.</p>
          </article>
          <article class="policy-cell">
            <h2>PAN-INDIA INSURED SHIPPING</h2>
            <p>Multi-layer foam protection inside double-boxed packaging with full transit insurance and live tracking ID.</p>
          </article>
          <article class="policy-cell">
            <h2>UNBOXING VIDEO MANDATE</h2>
            <p>A continuous, uncut unboxing video from sealed outer packaging is required for any transit damage or missing-item claims.</p>
          </article>
          <article class="policy-cell">
            <h2>RETURNS &amp; CANCELLATION</h2>
            <p><strong>Returns:</strong> Custom builds are non-returnable once dispatched, except DOA parts verified within 48 hours. <strong>Cancellation:</strong> Allowed before assembly begins; a restocking fee may apply after component unboxing.</p>
          </article>
        </div>
      </section>
    </main>

    <!-- PERSISTENT GLOBAL FOOTER -->
    <footer class="site-footer">
      <button class="footer-cta glow-target" data-route="contact">
        <span>LET'S BUILD<br>SOMETHING<br>POWERFUL.</span>
        <span class="footer-cta-arrow">&#8594;</span>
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
          <a class="social-btn" href="https://www.instagram.com/genzpc26/" target="_blank" rel="noopener noreferrer">IG.</a>
          <a class="social-btn" href="https://www.youtube.com/@GenzPC-O4U" target="_blank" rel="noopener noreferrer">YT.</a>
          <button type="button" class="social-btn" data-social="Discord">DC.</button>
          <a class="social-btn" href="https://x.com/GenzPC26" target="_blank" rel="noopener noreferrer">X.</a>
        </div>
      </div>
    </footer>

    <div class="footer-legal-bar">
      <div>307, 3RD FLOOR, 93 ASHOK BHAWAN, NEHRU PLACE, NEW DELHI - 110019 · GENZPC26@GMAIL.COM · +91 98736 55611</div>
      <div class="footer-policy-links">
        <button type="button" data-route="faqs">FAQS</button>
        <button type="button" data-route="warranty">WARRANTY &amp; SUPPORT</button>
        <button type="button" data-route="shipping">SHIPPING, RETURNS &amp; CANCELLATION</button>
      </div>
    </div>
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
