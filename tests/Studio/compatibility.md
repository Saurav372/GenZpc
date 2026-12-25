# Builder compatibility review

The source of truth is the existing product variant. CatalogueEditor saves category-defined keys into spec_versions. Catalogue exposes the latest version through items(). The viewer is illustrative and must never approve a build. This review covers repository code and demo data. Live category definitions and values have not been checked.

## Existing checks

Both public/home/build.js and app/Http/Controllers/BuildController.php compare the motherboard Socket with the processor Socket, Memory type with RAM Type, and Form factor with the case Form factor. These are exact matches. A case supporting multiple board sizes needs a membership check if those sizes are recorded as a list. Verify live values before changing the rule.

## Gaps to verify in the existing category attributes

| Priority | Comparison | Data needed from variants |
| --- | --- | --- |
| 1 | Case and board | Supported motherboard form factors on the case |
| 1 | Cooler and CPU | Supported sockets and mounting kit on the cooler |
| 1 | GPU and case | Card length, thickness and available space with installed radiator |
| 1 | Cooler and case | Tower height limit or supported radiator sizes by position, radiator plus fan thickness |
| 1 | PSU and system | Output (W), manufacturer power requirements, available and required connectors, PSU size and case support |
| 2 | RAM and board | Module count, slot count, total capacity and board limit |
| 2 | NVMe and board | Slot type, storage interface, supported M.2 lengths and shared lane restrictions |
| 2 | Processor and board | Supported CPU models and minimum BIOS version |

GPU fan count, colour and RGB affect appearance. They cannot establish physical clearance or power requirements. Fan size alone cannot determine radiator length.

## Rollout checklist

- [x] Trace the existing variant data flow and compare browser and server checks.
- [x] Keep visual choices separate from compatibility decisions.
- [ ] Compare the current category export with the table and reuse existing attribute names and units.
- [ ] Test known matches, conflicts and missing values on both client and server. Keep missing information visible as unverified.
- [ ] Recheck saved builds and quotation edits before enabling new blocking rules.
