(function () {
      const buildSpecs = {
        '01': {
          title: '01 / APEX GAMING RIGS',
          cat: 'STARTING FROM ₹50,000+ · ESPORTS & 1080P/1440P/4K',
          summary: 'Built for competitive esports titles and ultra-settings 1440p/4K AAA gaming with tuned airflow and multi-hour thermal burn-in.',
          use: 'GAMING'
        },
        '02': {
          title: '02 / CREATOR WORKSTATIONS',
          cat: 'STARTING FROM ₹90,000+ · EDITING, 3D & STREAMING',
          summary: 'Multi-core CPU and high-VRAM GPU configurations engineered for Premiere Pro, DaVinci Resolve, Blender, and live streaming.',
          use: 'WORKSTATION'
        },
        '03': {
          title: '03 / BESPOKE CUSTOM BUILDS',
          cat: 'CUSTOM FROM ₹45,000+ · QUOTE ON REQUEST',
          summary: 'Hand-picked around your exact target budget, desk footprint, and aesthetic direction with zero forced bundles.',
          use: 'CONTENT CREATION'
        },
        '04': {
          title: '04 / AI, THREADRIPPER & XEON WORKSTATIONS',
          cat: 'QUOTE ON REQUEST · ENTERPRISE & GST INVOICING AVAILABLE',
          summary: 'Multi-GPU & ECC memory ready workstations for LLM training, rendering, CAD, and 24/7 studio workloads.',
          use: 'WORKSTATION'
        }
      };

      // THEME TOGGLE (DEFAULT DARK MODE)
      const root = document.documentElement;
      const themeBtns = document.querySelectorAll('[data-theme-toggle]');
      function applyTheme(mode) {
        const next = mode === 'light' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        try { localStorage.setItem('genzpc-theme', next); } catch {}
        themeBtns.forEach(function (btn) {
          btn.setAttribute('aria-pressed', String(next === 'light'));
          btn.innerHTML = next === 'light' ? '&#9790; DARK' : '&#9728; LIGHT';
        });
      }
      let savedTheme = 'dark';
      try { savedTheme = localStorage.getItem('genzpc-theme') || 'dark'; } catch {}
      applyTheme(savedTheme);
      themeBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          applyTheme(root.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
        });
      });

      // CURSOR-FOLLOW YELLOW-GOLD GLOW
      const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!reducedMotion) {
        document.addEventListener('pointermove', function (e) {
          const el = e.target.closest('.glow-target, .btn-brutal, .build-row, .arch-card, .bento-cell, .grid-4-cell, .catalog-card, #cards .card');
          if (!el) return;
          const r = el.getBoundingClientRect();
          el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
          el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
      }

      // GLOBAL SCROLL PROGRESS RULER (0% - 100%)
      const rulerMarker = document.getElementById('scrollRulerMarker');
      function updateScrollRuler() {
        if (!rulerMarker) return;
        const max = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const pct = max > 0 ? Math.min(100, Math.max(0, Math.round((window.scrollY / max) * 100))) : 0;
        rulerMarker.style.top = pct + '%';
        rulerMarker.textContent = pct + '%';
      }
      window.addEventListener('scroll', updateScrollRuler, { passive: true });
      window.addEventListener('resize', updateScrollRuler, { passive: true });

      const toastBar = document.getElementById('toastBar');
      let toastTimer = null;
      function showToast(msg) {
        toastBar.textContent = msg;
        toastBar.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
          toastBar.classList.remove('show');
        }, 3000);
      }

      // ROUTING
      const views = document.querySelectorAll('.view-section');
      const navLinks = document.querySelectorAll('.nav-link');
      const mobileDrawer = document.getElementById('mobileDrawer');
      const mobileMenuBtn = document.getElementById('mobileMenuBtn');

      function navigateTo(route, push = true) {
        const targetId = 'view-' + route;
        const targetEl = document.getElementById(targetId);
        if (!targetEl || !targetEl.classList.contains('view-section')) return;
        if (push && (location.pathname.startsWith('/products/') || route !== (location.hash.slice(1) || 'home'))) {
          history.pushState(null, '', (location.protocol === 'file:' ? '' : '/') + '#' + route);
        }

        views.forEach(function (v) { v.classList.remove('active'); });
        targetEl.classList.add('active');
        document.dispatchEvent(new CustomEvent('page-change', { detail: route }));

        navLinks.forEach(function (btn) {
          btn.classList.toggle('active', btn.getAttribute('data-route') === route);
        });

        mobileDrawer.querySelectorAll('button').forEach(function (btn) {
          if (!btn.classList.contains('mobile-cta') && btn.hasAttribute('data-route')) {
            btn.classList.toggle('active', btn.getAttribute('data-route') === route);
          }
        });

        mobileDrawer.classList.remove('open');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
        window.scrollTo({ top: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
        requestAnimationFrame(updateScrollRuler);
      }

      document.querySelectorAll('[data-route]').forEach(function (el) {
        el.addEventListener('click', function () {
          navigateTo(el.getAttribute('data-route'));
        });
      });

      mobileMenuBtn.addEventListener('click', function () {
        const isOpen = mobileDrawer.classList.toggle('open');
        mobileMenuBtn.setAttribute('aria-expanded', String(isOpen));
      });

      // CATALOG OVERVIEW CARD FILTER SHORTCUT
      document.querySelectorAll('[data-catalog-cat]').forEach(function (card) {
        card.addEventListener('click', function () {
          const mode = card.getAttribute('data-catalog-cat');
          if (mode === 'builder') {
            navigateTo('builder');
            return;
          }
          if (mode === 'builds') {
            navigateTo('builds');
            return;
          }
          const shopEl = document.getElementById('shop');
          shopEl?.scrollIntoView({ behavior: reducedMotion ? 'instant' : 'smooth' });
        });
      });

      // HOME ACCORDION
      document.querySelectorAll('#homeAccordion .acc-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const item = btn.parentElement;
          const isOpen = item.classList.contains('open');
          document.querySelectorAll('#homeAccordion .acc-item').forEach(function (el) {
            el.classList.remove('open');
            el.querySelector('.acc-icon').textContent = '+';
          });
          if (!isOpen) {
            item.classList.add('open');
            btn.querySelector('.acc-icon').textContent = '−';
          }
        });
      });

      // MODAL CONTROLS
      const infoModal = document.getElementById('infoModal');
      const modalTitle = document.getElementById('modalTitle');
      const modalBody = document.getElementById('modalBody');
      const modalCloseBtn = document.getElementById('modalCloseBtn');

      function openModal(title, htmlContent) {
        modalTitle.textContent = title;
        modalBody.innerHTML = htmlContent;
        infoModal.classList.add('open');
      }

      function closeModal() {
        infoModal.classList.remove('open');
      }

      modalCloseBtn.addEventListener('click', closeModal);
      infoModal.addEventListener('click', function (e) {
        if (e.target === infoModal) closeModal();
      });

      function prefillAndGoToContact(useType, notesPrefix) {
        navigateTo('contact');
        document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (tag) {
          tag.classList.toggle('selected', tag.getAttribute('data-use') === useType);
        });
        if (notesPrefix) {
          document.getElementById('fieldNotes').value = 'INTERESTED IN: ' + notesPrefix + ' — ';
        }
      }

      document.querySelectorAll('[data-prefill]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          const use = btn.getAttribute('data-prefill');
          prefillAndGoToContact(use, use + ' TIER');
        });
      });

      document.querySelectorAll('.build-row[data-build-id]').forEach(function (row) {
        row.addEventListener('click', function (e) {
          if (e.target.closest('button')) return;
          const id = row.getAttribute('data-build-id');
          const spec = buildSpecs[id];
          if (!spec) return;
          openModal(
            spec.title,
            '<p style="font-size:12px;font-weight:700;text-transform:uppercase;margin:0 0 12px;color:var(--yellow);">' + spec.cat + '</p>' +
            '<p style="font-size:14px;line-height:1.5;margin:0 0 20px;">' + spec.summary + '</p>' +
            '<div style="display:flex;flex-wrap:wrap;gap:10px;">' +
              '<button type="button" class="btn-brutal yellow" id="modalSpecBtn"><span>START THIS BUILD</span><span>&#8599;</span></button>' +
              '<button type="button" class="btn-brutal" id="modalBuilderBtn"><span>OPEN 3D BUILDER</span><span>&#8599;</span></button>' +
            '</div>'
          );
          document.getElementById('modalSpecBtn').addEventListener('click', function () {
            closeModal();
            prefillAndGoToContact(spec.use, spec.title);
          });
          document.getElementById('modalBuilderBtn').addEventListener('click', function () {
            closeModal();
            navigateTo('builder');
          });
        });
      });

      document.getElementById('brandSystemBtn')?.addEventListener('click', function () {
        openModal(
          'GENZPC / VISUAL CONSISTENCY SYSTEM',
          '<p style="font-size:13px;font-weight:700;text-transform:uppercase;margin:0 0 14px;">EDITORIAL HAIRLINE GRID (DARK &amp; LIGHT)</p>' +
          '<ul style="padding-left:18px;font-size:13px;line-height:1.6;margin:0 0 18px;">' +
            '<li><strong>Colors:</strong> #080808 Pitch Black, #141414 Charcoal Surface, #FFD400 Brand Yellow-Gold, #FFFFFF Crisp White.</li>' +
            '<li><strong>Typography:</strong> Space Grotesk (Geometric UI &amp; Grid Copy) + Anton (Condensed Display All Caps).</li>' +
            '<li><strong>Grid Rules:</strong> 1px solid hairline borders, 0px border-radius, Dark &amp; Light mode toggle.</li>' +
          '</ul>' +
          '<button type="button" class="btn-brutal yellow" id="goToGuidesBtn"><span>OPEN BRAND GUIDES PAGE</span><span>&#8599;</span></button>'
        );
        document.getElementById('goToGuidesBtn').addEventListener('click', function () {
          closeModal();
          navigateTo('guides');
        });
      });

      document.addEventListener('shop-route', function (e) { navigateTo(e.detail); });
      function restoreRoute() {
        closeModal();
        document.querySelector('dialog[open]')?.close();
        const product = location.pathname.match(/^\/products\/(\d+)$/);
        navigateTo(product ? 'catalog' : (location.hash.slice(1) || 'home'), false);
        if (product) document.dispatchEvent(new CustomEvent('product', { detail: Number(product[1]) }));
      }
      window.addEventListener('popstate', restoreRoute);
      if (location.hash || location.pathname.startsWith('/products/')) restoreRoute();
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
      });
      document.querySelectorAll('.build-row[data-build-id]').forEach(function (row) {
        if (row.querySelector('button')) return;
        row.tabIndex = 0;
        row.setAttribute('role', 'button');
        row.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); row.click(); }
        });
      });

      async function submitForm(form, url, data) {
        if (location.protocol === 'file:') {
          showToast('OFFLINE PREVIEW. DETAILS WERE NOT SUBMITTED.');
          return false;
        }
        const button = form.querySelector('button[type=submit]');
        button.disabled = true;
        try {
          const response = await fetch(url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
            },
            body: JSON.stringify(data)
          });
          if (response.ok) return true;
          showToast(response.status === 429 ? 'PLEASE WAIT BEFORE TRYING AGAIN.' : 'CHECK YOUR DETAILS AND TRY AGAIN.');
        } catch {
          showToast('CONNECTION UNAVAILABLE. PLEASE TRY AGAIN.');
        } finally {
          button.disabled = false;
        }
        return false;
      }

      // CONTACT FORM INTERACTION
      document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (tag) {
        tag.addEventListener('click', function () {
          document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (t) {
            t.classList.remove('selected');
          });
          tag.classList.add('selected');
        });
      });

      document.getElementById('buildInquiryForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const receipt = document.getElementById('specReceipt');
        receipt.classList.remove('visible');
        const name = document.getElementById('fieldName').value.trim();
        const contact = document.getElementById('fieldContact').value.trim();
        const budget = document.getElementById('fieldBudget').value.trim();
        const notes = document.getElementById('fieldNotes').value.trim();
        const selectedTag = document.querySelector('#primaryUseTags .use-tag.selected');
        const primaryUse = selectedTag ? selectedTag.getAttribute('data-use') : 'GAMING';

        if (!name || !contact || !budget) {
          showToast('PLEASE FILL IN NAME, CONTACT & TARGET BUDGET.');
          return;
        }

        if (!await submitForm(e.target, '/build-inquiries', { name, contact, budget, notes, use: primaryUse })) return;
        e.target.reset();
        receipt.innerHTML =
          '<div style="font-size:12px;font-weight:700;text-transform:uppercase;margin-bottom:8px;">CUSTOM SPEC REQUEST LOGGED &#10003;</div>' +
          '<div style="font-size:13px;line-height:1.5;">' +
            '<strong>CLIENT:</strong> ' + escapeHtml(name) + '<br>' +
            '<strong>CONTACT:</strong> ' + escapeHtml(contact) + '<br>' +
            '<strong>PRIMARY USE:</strong> ' + escapeHtml(primaryUse) + '<br>' +
            '<strong>TARGET BUDGET:</strong> ' + escapeHtml(budget) +
            (notes ? '<br><strong>REQUIREMENTS:</strong> ' + escapeHtml(notes) : '') +
          '</div>';
        receipt.classList.add('visible');
        showToast('CUSTOM SPEC REQUEST RECEIVED!');
      });

      // NEWSLETTER & SOCIALS
      document.getElementById('newsletterForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const emailInput = document.getElementById('newsletterEmail');
        if (!emailInput.value.trim()) return;
        if (!await submitForm(e.target, '/newsletter', { email: emailInput.value.trim() })) return;
        showToast('SUBSCRIPTION SAVED.');
        emailInput.value = '';
      });

      document.querySelectorAll('.social-btn[data-social]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          showToast(btn.getAttribute('data-social').toUpperCase() + ' LINK COMING SOON.');
        });
      });

      function escapeHtml(str) {
        return str.replace(/[&<>"']/g, function (m) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
      }

      updateScrollRuler();
    })();
