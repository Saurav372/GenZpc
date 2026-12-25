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

Catalog mapping uses Socket, Modules or Kit configuration, Capacity, Fan count or Fans, Type and Radiator size, and Wattage or Power when available. The bridge transmits display names and a derived visual profile only. Missing fields use approximate name matching. Validate with node tests/Studio/bridge.cjs. No fit guarantee is implied.
