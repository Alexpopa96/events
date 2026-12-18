/** Whether a discount (ListingDiscount::summary) covers an event on the `yyyy-mm-dd` day. */
export const discountAppliesOn = (discount, iso) => {
    if (!iso) return false;

    const weekday = new Date(`${iso}T00:00:00`).getDay() || 7; // ISO: Monday is 1
    if (discount.weekdays && !discount.weekdays.includes(weekday)) return false;
    if (!discount.starts_on || !discount.ends_on) return true;

    if (!discount.repeats_yearly) return iso >= discount.starts_on && iso <= discount.ends_on;

    const [day, start, end] = [iso, discount.starts_on, discount.ends_on].map((value) => value.slice(5));
    // A yearly period may run over New Year.
    return start <= end ? day >= start && day <= end : day >= start || day <= end;
};

/** The listing's price with the discount, or null when it does not change the price. */
export const discountedPrice = (listing, discount) => {
    const price = Number(listing.price_from);
    if (listing.price_type === 'on_request' || !price) return null;

    if (discount.type === 'percent') return Math.round(price * (100 - discount.percent) / 100);
    if (discount.type === 'price' && discount.price < price) return discount.price;

    return null;
};
