# Homepage group modules

Drop a file named after a `ProductGroup` slug here, for example `drones.js`.
It is discovered automatically by `resources/js/home.js` and initialized only
when the matching `<section data-hx-group="drones">` is present.

```js
export function init(section, { root }) {
    // section -> the .hx-gear-section element
    // root    -> the [data-hx-home] wrapper
    // return a cleanup function for Livewire navigation / re-init
    return () => {
        // remove listeners, kill tweens, disconnect observers
    };
}
```

Rules:

- Do not rename the export; `init` is the contract.
- Import GSAP from `gsap` if needed; it is already bundled.
- Respect `prefers-reduced-motion` (see `resources/js/home.js`).
- Keep effects scoped to `section`; never query outside `root`.
- The module runs after the built-in carousel/reveal/tilt modules.
