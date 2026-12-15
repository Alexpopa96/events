// One look for every provider-area text field, select trigger and textarea:
// white with a thin border and a soft shadow, a primary ring on focus.
export const fieldClass = 'block w-full rounded-xl border border-ivt-line bg-white px-4 py-3 text-sm text-ivt-ink shadow-sm shadow-ivt-ink/5 placeholder:text-ivt-ink-soft/50 transition-[border-color,box-shadow] duration-150 hover:border-primary/40 focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/10 disabled:cursor-not-allowed disabled:opacity-60';

// Added on top of `fieldClass` when the field has a validation error.
export const fieldErrorClass = '!border-danger-400 !bg-danger-50/60 focus:!ring-danger-400/15';
