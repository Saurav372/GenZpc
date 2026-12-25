# GenZPC — 3D PC builder upgrade plan

**26 December 2026 · C3 review · [feature/pc-builder-3d-studio](https://github.com/Saurav372/GenZpc/tree/feature/pc-builder-3d-studio)**

The modular viewer is integrated on the feature branch. The latest implementation reviewed is [34ba12c](https://github.com/Saurav372/GenZpc/commit/34ba12ca53261524b0b701dc39cfb00708ba0354). Main and production are unchanged. The next step is to compare the live category export with the [compatibility checklist](https://github.com/Saurav372/GenZpc/blob/feature/pc-builder-3d-studio/tests/Studio/compatibility.md).

## Current checklist

Checked items have source or simulated test evidence. Browser, device and release checks are tracked separately.

### Assembly and interaction

- [x] Load [PC Studio](https://github.com/Saurav372/GenZpc/blob/feature/pc-builder-3d-studio/public/home/studio/README.md) on demand in the builder and provide a detailed inspection dialog.
- [x] Keep cabinet, processors, cooling, RAM, storage, GPU, PSU and accessories in separate scripts.
- [x] Support AMD and Intel socket previews and processor engraving from the selection.
- [x] Keep part selection available during transitions and remove forced scrolling after mobile selection.
- [x] Render air cooling and 240 mm and 360 mm AIO assemblies with two and three fans respectively.
- [x] Expose radiator fins in Top view and the fans beneath in X-ray. Restore the panels when returning to normal side view.
- [x] Hide glass, opposite cover, front grille and top filter in X-ray while retaining chassis rails.
- [x] Show RAM configurations, exposed NVMe, GPU fan variants and RGB. Update rear GPU and PSU openings.
- [x] Label previews as illustrative. Product names and dimensions do not guarantee an exact physical match.

### Catalog and compatibility

- [x] Reuse the current admin category attributes and latest variant specifications. Keep one source of product data.
- [x] Prefer structured values including Socket, Capacity (GB), Output (W) and cooler Type. Use representative models where data is missing.
- [x] Confirm client and server checks for socket, memory type and exact case/board form factor.
- [ ] Verify attribute names, units, missing values and supported form factor lists against the live catalog.
- [ ] Define and test cooler mounting, GPU and radiator clearances, PSU capacity and connectors, RAM limits, M.2 support and BIOS rules.
- [ ] Check saved builds and quote revisions before enabling new blocking rules.

### Performance and verification

- [x] Pause the inline renderer offscreen or behind the inspection dialog and resume on return.
- [x] Skip hidden overlap calculations in the inline view. The dialog retains illustrative overlap hints.
- [x] Run `npm run test:studio` from the repository root. The selection bridge and four simulated AMD/Intel scene tests passed on 26 December.
- [ ] Run the [browser checklist](https://github.com/Saurav372/GenZpc/blob/feature/pc-builder-3d-studio/public/home/studio/README.md#before-merging) with real WebGL on desktop and mobile. Check rapid changes, reduced motion, keyboard access, and fallback.
- [ ] Measure load time, frame rate and memory after repeated replacements. Compare with the original viewer.
- [ ] Run Laravel regression tests, including pricing, stock, cart, saved builds and quotes with the viewer unavailable.
- [ ] Verify rollback, obtain release approval, merge and smoke-test the deployed builder.

## Decisions since the original plan

The current implementation uses local Three.js geometry and native animation frames. GSAP, imported GLB models and a separate model administration screen are outside the current scope. The inline CPU transition targets about 480 ms. The NVMe stays exposed for inspection. The standalone v4 review file is a sample viewer and predates the latest catalog and performance changes.

## Completion log

| Review date | Change | Evidence |
|---|---|---|
| 2026-12-25 | Original builder audit | Source review on main |
| 2026-12-26 | Inspection dialog | [74132e4](https://github.com/Saurav372/GenZpc/commit/74132e4) |
| 2026-12-26 | Separate Studio modules | [92f365d](https://github.com/Saurav372/GenZpc/commit/92f365d) |
| 2026-12-26 | Inline selection updates | [ded1454](https://github.com/Saurav372/GenZpc/commit/ded1454) |
| 2026-12-26 | Specification mapping and mobile scroll | [36a4814](https://github.com/Saurav372/GenZpc/commit/36a4814) |
| 2026-12-26 | X-ray cabinet panels | [c804aaf](https://github.com/Saurav372/GenZpc/commit/c804aaf) |
| 2026-12-26 | Radiator and fan geometry | [6957e4c](https://github.com/Saurav372/GenZpc/commit/6957e4c) |
| 2026-12-26 | Repeatable Studio tests | [f910dcb](https://github.com/Saurav372/GenZpc/commit/f910dcb) |
| 2026-12-26 | Variant specification priority | [b4c31a1](https://github.com/Saurav372/GenZpc/commit/b4c31a1) |
| 2026-12-26 | Rendering suspension and compatibility audit | [34ba12c](https://github.com/Saurav372/GenZpc/commit/34ba12c) |

<details>
<summary>Original 25 December proposal and baseline checklist (historical)</summary>

The checklist below records the original scope. Use the current checklist above for progress.

**Baseline** · 25 December 2026 · [Saurav372/GenZpc, main](https://github.com/Saurav372/GenZpc/tree/main)

Keep the current product panel, pricing and checkout flow. Upgrade the left-hand visualizer so customers can watch parts go into place and inspect their build.

## How to track progress

Change `- [ ]` to `- [x]` when a step is complete. For new implementation tasks, verify the behaviour before checking the box. Record the commit and test result in the completion log. A standalone Markdown file does not track code changes automatically.

Checked baseline items indicate code found during the source review. The application was not run. Unchecked items include work awaiting verification.

## Existing implementation

- [x] Locate the [Three.js renderer and component groups](https://github.com/Saurav372/GenZpc/blob/main/public/home/assembly.js).
- [x] Confirm that a reference cabinet appears when no case is selected.
- [x] Identify the eight component categories and selection flow in [build.js](https://github.com/Saurav372/GenZpc/blob/main/public/home/build.js).
- [x] Trace installation, replacement and removal through the shared animation function.
- [x] Confirm manual rotation, zoom, side, front and angled views.
- [x] Confirm X-ray mode, component highlighting and the motion toggle.
- [x] Locate cleanup of removed meshes, textures and materials.
- [x] Locate socket, memory and case form-factor checks in [BuildController.php](https://github.com/Saurav372/GenZpc/blob/main/app/Http/Controllers/BuildController.php).
- [x] Identify the [offline preview](https://github.com/Saurav372/GenZpc/blob/main/GenZpc-preview.html) and [setup guide](https://github.com/Saurav372/GenZpc/blob/main/START-HERE.md).
- [ ] Run the current builder and record baseline screenshots, load time, frame rate and browser errors.
- [ ] Check existing admin features and automated tests before adding new ones.

### Findings that determine the upgrade

The renderer builds illustrative parts from geometry. Its orthographic camera looks at the scene origin. The shared movement function slides parts along the Z-axis over roughly 310 ms. The default cabinet has no equivalent preview motherboard. These constraints explain why CPU selection cannot yet show a socket close-up.

## Phase A — Upgrade the camera and animation engine

- [ ] Keep Three.js and the existing builder state interface.
- [ ] Integrate GSAP with both Laravel and the offline preview.
- [ ] Replace the fixed camera target with a movable focus point.
- [ ] Compare perspective and orthographic framing at desktop and mobile widths.
- [ ] Save the customer's camera angle, tilt, zoom and target before each installation.
- [ ] Animate camera movement and focus together.
- [ ] Cancel outdated animations when the selection changes.
- [ ] Restore manual controls after completion, interruption or failure.
- [ ] Verify that motion-off and reduced-motion modes apply the final state immediately.

## Phase B — CPU installation prototype

Use existing geometry first. This milestone requires no purchased models.

- [ ] Add a preview motherboard matching the selected CPU socket when no board is selected.
- [ ] Label the preview and exclude it from pricing, stock, part count, saved orders and quotes.
- [ ] Define a CPU mounting point and a close-up camera target.
- [ ] Trigger the sequence from the existing Install button.
- [ ] Rotate towards the motherboard and move the glass out of view.
- [ ] Zoom into the socket and open the retention mechanism.
- [ ] Align the processor and lower it into the socket.
- [ ] Close the retention mechanism and briefly highlight the CPU.
- [ ] Restore the previous camera view and glass state.
- [ ] Implement CPU removal and replacement.
- [ ] Replace the preview when a compatible motherboard is selected.
- [ ] Verify that skipping or interrupting the sequence leaves exactly the selected CPU visible.

### Prototype acceptance test

- [ ] Start with an empty build and install a Ryzen 7 7800X3D.
- [ ] Confirm that the socket remains centred and the processor seats without clipping.
- [ ] Confirm that only one component is counted and only the selected CPU is priced.
- [ ] Aim for a complete sequence of about 2–3 seconds and adjust after device testing.
- [ ] Repeat with motion disabled, rapid changes and a manually rotated starting view.

## Phase C — Upgrade the models

- [ ] Define common units, axes, pivots and Blender mounting-point names.
- [ ] Verify commercial web usage rights for each acquired asset.
- [ ] Add GLTFLoader with caching and load-error handling.
- [ ] Replace the reference cabinet with an optimized GLB.
- [ ] Replace the motherboard with a model containing named sockets and moving parts.
- [ ] Replace the processor with a socket-appropriate model.
- [ ] Add PBR materials, studio lighting and controlled reflections.
- [ ] Preserve generated geometry when a model fails to load.
- [ ] Test the complete CPU sequence again using the new assets.

## Phase D — Complete the assembly experience

- [ ] Animate motherboard alignment and mounting.
- [ ] Animate RAM insertion and slot clips for the selected memory configuration.
- [ ] Animate M.2 SSD insertion and heatsink replacement.
- [ ] Animate GPU alignment and PCIe insertion.
- [ ] Create separate air-cooler and liquid-cooler installation paths.
- [ ] Animate PSU installation in the lower chamber.
- [ ] Reposition compatible components when the cabinet changes.
- [ ] Support removal and replacement for every component category.
- [ ] Handle CPU changes when a cooler obscures the socket.
- [ ] Add an exploded view with a reliable reset.
- [ ] Add RGB controls for supported models.
- [ ] Add a skippable final reveal with fan motion and lighting.

## Phase E — Administration, performance and release

- [ ] Map catalog products to reusable visual models.
- [ ] Distinguish exact models from representative previews.
- [ ] Add authorized Filament tools for uploading, previewing and publishing models.
- [ ] Validate model size, textures, external references and required mounting points.
- [ ] Check PSU capacity, connectors and physical clearances separately from visual placement.
- [ ] Restore saved configurations without replaying every installation.
- [ ] Compress geometry and textures and load assets on demand.
- [ ] Add mobile quality settings and pause rendering when hidden.
- [ ] Provide a static WebP preview when WebGL is unavailable.
- [ ] Test repeated replacements for memory growth and stale objects.
- [ ] Test desktop and mobile camera controls, keyboard access and reduced motion.
- [ ] Verify pricing, compatibility, saving and quotes with the renderer disabled.
- [ ] Compare performance with the baseline and record results.
- [ ] Verify the rollback path before release.
- [ ] Confirm the deployed builder passes the CPU acceptance test.

## Completion log

| Date | Step | Commit or evidence | Verification result |
|---|---|---|---|
| 2026-12-25 | Initial audit | Linked source files on main | Source review only |

</details>
