# PC Studio

Use window.GenZPCStudio.open(parts) after loading index.js. Pass eight products or nulls in CPU, board, memory, storage, GPU, cooler, PSU, case order. Only brand, name and option are displayed. No database, account, price or order access is needed.

The storefront loads index.js when the builder becomes visible. GenZPCStudio.mount(host, fallback) returns update(parts). Call update.destroy() on navigation. The inline frame uses #inline and the existing data-camera buttons. A platform switch replaces the frame. During loading only the latest selection is retained. On timeout or WebGL loss the builder displays product thumbnails. The detailed dialog remains available through open(parts).

studio.html runs in an isolated iframe. Its classic scripts share a scene inside that frame so local file previews work without a bundler. Keep the script order in studio.html. Three.js is supplied by ../three.min.js.

- index.js owns the dialog, loading timeout, platform detection and message delivery.
- selection.js validates the incoming snapshot and maps representative models.
- cabinet.js and board.js define common geometry. amd.js and intel.js supply socket and engraving factories.
- camera.js, render.js and accessories.js handle interaction, rendering and optional parts.
- cooling.js, memory.js, gpu.js, storage.js and power.js each own their component.
- studio.html owns controls and styles. The WebP files supply local textures.

Check empty, AMD and Intel builds, both GPU sizes, no PSU, and repeated open/close before release. Confirm the order total is unchanged. Model choice and clearance warnings are approximate. Optional effects are local to the dialog.

Studio reads the same category attributes and variant specs as the builder. Socket, Capacity (GB), Output (W) and cooler Type come from the existing catalog. Optional Modules, Fan count, Radiator size (mm), RGB and Lighting attributes take precedence over names. Fan diameter alone does not determine radiator length. Missing values can produce representative models. Studio does not perform compatibility validation.

## Rendering and review

The inline renderer pauses outside the viewport and while the inspection dialog is open. Returning to the visible builder resumes it. Overlap hints run in the detailed view only. In Top view with an AIO, the filter lifts to show the radiator. X-ray exposes the fans.

See the [current plan](../../../GenZPC-3D-Builder-Plan.md) and [compatibility review](../../../tests/Studio/compatibility.md).

## Before merging

Run `npm run test:studio` from the repository root using Node 22 or newer. This runs the selection bridge and scene tests against the bundled Three.js scripts. It uses a simulated DOM and renderer. It checks geometry and state without measuring WebGL performance or pixel output.

### Browser review on the storefront

- [ ] Scroll the viewer offscreen and back. Open and close inspection. Verify animation resumes only when visible and the latest parts appear.
- [ ] Open the builder at 360 px and desktop widths. Check the preview loads without a blank frame, controls fit, and the disclaimer is readable.
- [ ] Select parts while the viewer loads. Switch AMD to Intel and back. Check the latest configuration and processor label appear without waiting for animations.
- [ ] Switch 240 mm and 360 mm AIO. Top should show fins. X-ray should reveal two or three fans. Return to Side and turn X-ray off to restore covers.
- [ ] Install and remove the GPU and PSU. Inspect Rear for ports and slot covers.
- [ ] Rotate, zoom and toggle motion. Confirm the page stays scrollable on a phone and selection preserves scroll position.
- [ ] Compare the selected items and total before and after opening and closing the dialog. Revisit the builder and restore a saved build.
- [ ] Disable WebGL and verify the fallback appears while part selection remains available.
- [ ] Run the Laravel regression suite in a configured test environment before merging.
