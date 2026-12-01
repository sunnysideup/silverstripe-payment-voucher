# Upgrade to Silverstripe CMS 6

## Requirements

### ⚠️ BREAKING CHANGE: Framework constraint raised to `^6.0`

In `composer.json`, `silverstripe/framework` changes from `^5.0` to `^6.0`. This version of the module no longer installs on Silverstripe 5. Stay on the previous release line for SS5 projects.

### 🚨 CRITICAL REVIEW REQUIRED / RISKY: Missing `sunnysideup/ecommerce` requirement

**`composer.json` does not require `sunnysideup/ecommerce`, although the module extends its classes. Add an SS6-compatible constraint once the correct version is known. Until then, Composer will not enforce the dependency, and installs may break or resolve to an incompatible version.**

Check that a Silverstripe 6-compatible release of `sunnysideup/ecommerce` exists before upgrading your project.

## Other changes

- No PHP, config, template or database changes appear in this upgrade. The module's code in `src/` is unchanged, so test voucher payment flows (checkout, redemption, refunds) against SS6 yourself.
- `composer.json` is reformatted to 2-space indentation, and `.editorconfig` is updated to match. No functional impact.
- `.agents/` is added to `.gitignore`.
