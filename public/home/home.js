(function () {
      const buildSpecs = {
        '01': {
          title: '01 / APEX GAMING RIGS',
          cat: 'HIGH-FPS / IMMERSIVE PLAY',
          summary: 'Built for competitive esports titles and ultra-settings 1440p/4K AAA gaming with tuned airflow and zero thermal throttling.',
          use: 'GAMING'
        },
        '02': {
          title: '02 / CREATOR WORKSTATIONS',
          cat: 'RENDER / EDIT / STREAM',
          summary: 'Multi-core CPU and high-VRAM GPU configurations engineered for Premiere Pro, DaVinci Resolve, Blender, and live streaming.',
          use: 'WORKSTATION'
        },
        '03': {
          title: '03 / BESPOKE CUSTOM BUILDS',
          cat: 'TAILORED TO YOUR BUDGET',
          summary: 'Every component hand-picked around your exact target budget, desk footprint, and aesthetic direction.',
          use: 'CONTENT CREATION'
        }
      };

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
        document.dispatchEvent(new CustomEvent('page-change',{detail:route}));

        navLinks.forEach(function (btn) {
          btn.classList.toggle('active', btn.getAttribute('data-route') === route);
        });

        mobileDrawer.querySelectorAll('button').forEach(function (btn) {
          if (!btn.classList.contains('mobile-cta')) {
            btn.classList.toggle('active', btn.getAttribute('data-route') === route);
          }
        });

        mobileDrawer.classList.remove('open');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
        window.scrollTo({ top: 0, behavior: 'smooth' });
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

      // HOME ACCORDION
      document.querySelectorAll('#homeAccordion .acc-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const item = btn.closest('.acc-item');
          const wasOpen = item.classList.contains('open');
          document.querySelectorAll('#homeAccordion .acc-item').forEach(function (i) {
            i.classList.remove('open');
            i.querySelector('.acc-icon').textContent = '+';
          });
          if (!wasOpen) {
            item.classList.add('open');
            btn.querySelector('.acc-icon').textContent = '−';
          }
        });
      });

      function prefillAndGoToContact(useTag, partNote) {
        document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (t) {
          t.classList.toggle('selected', t.getAttribute('data-use') === useTag);
        });
        if (partNote) {
          document.getElementById('fieldNotes').value = 'INTERESTED IN: ' + partNote;
        }
        navigateTo('contact');
      }

      // PREFILL BUTTONS ON BUILDS PAGE
      document.querySelectorAll('[data-prefill]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          prefillAndGoToContact(btn.getAttribute('data-prefill'), btn.closest('.build-row').querySelector('.build-row-title').textContent.trim());
        });
      });

      // MODAL FOR FEATURED RIGS & BRAND SYSTEM
      const modal = document.getElementById('infoModal');
      const modalTitle = document.getElementById('modalTitle');
      const modalBody = document.getElementById('modalBody');
      const modalCloseBtn = document.getElementById('modalCloseBtn');

      function openModal(title, html) {
        modalTitle.textContent = title;
        modalBody.innerHTML = html;
        modal.classList.add('open');
      }

      function closeModal() {
        modal.classList.remove('open');
      }

      modalCloseBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
      });

      document.querySelectorAll('.build-row[data-build-id]').forEach(function (row) {
        row.addEventListener('click', function () {
          const id = row.getAttribute('data-build-id');
          const spec = buildSpecs[id];
          if (!spec) return;
          openModal(
            spec.title,
            '<p style="font-size:12px;font-weight:700;text-transform:uppercase;margin:0 0 12px;">' + spec.cat + '</p>' +
            '<p style="font-size:14px;line-height:1.5;margin:0 0 20px;">' + spec.summary + '</p>' +
            '<button type="button" class="btn-brutal yellow" id="modalSpecBtn"><span>START THIS BUILD</span><span>&#8599;</span></button>'
          );
          document.getElementById('modalSpecBtn').addEventListener('click', function () {
            closeModal();
            prefillAndGoToContact(spec.use, spec.title);
          });
        });
      });

      document.getElementById('brandSystemBtn').addEventListener('click', function () {
        openModal(
          'GENZPC / VISUAL CONSISTENCY SYSTEM',
          '<p style="font-size:13px;font-weight:700;text-transform:uppercase;margin:0 0 14px;">NEO-BRUTALIST ARCHITECTURAL GRID</p>' +
          '<ul style="padding-left:18px;font-size:13px;line-height:1.6;margin:0 0 18px;">' +
            '<li><strong>Colors:</strong> #F8F8F6 Paper, #0B0B0B Ink/Grid, #FFE500 Primary CTA Yellow, #FF3B1D Highlight Red.</li>' +
            '<li><strong>Typography:</strong> Anton (Condensed Display All Caps) + Space Grotesk (Geometric UI Copy).</li>' +
            '<li><strong>Grid Rules:</strong> 1.5px solid #0B0B0B structural dividers, 0px border-radius across all components.</li>' +
          '</ul>' +
          '<button type="button" class="btn-brutal" id="goToGuidesBtn"><span>OPEN BRAND GUIDES PAGE</span><span>&#8599;</span></button>'
        );
        document.getElementById('goToGuidesBtn').addEventListener('click', function () {
          closeModal();
          navigateTo('guides');
        });
      });

      document.addEventListener('shop-route', e=>navigateTo(e.detail));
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
      document.querySelectorAll('.build-row[data-build-id]').forEach(row => {
        if (row.querySelector('button')) return;
        row.tabIndex = 0;
        row.setAttribute('role', 'button');
        row.addEventListener('keydown', e => {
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

      document.getElementById('buildInquiryForm').addEventListener('submit', async function (e) {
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
      document.getElementById('newsletterForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const emailInput = document.getElementById('newsletterEmail');
        if (!emailInput.value.trim()) return;
        if (!await submitForm(e.target, '/newsletter', { email: emailInput.value.trim() })) return;
        showToast('SUBSCRIPTION SAVED.');
        emailInput.value = '';
      });

      document.querySelectorAll('.social-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          showToast(btn.getAttribute('data-social').toUpperCase() + ' LINK COMING SOON.');
        });
      });

      function escapeHtml(str) {
        return str.replace(/[&<>"']/g, function (m) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
      }
    })();
