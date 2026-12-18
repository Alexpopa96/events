const number = (value) => Number(value).toLocaleString('ro-RO', { maximumFractionDigits: 2 });

// Empty string while the provider has not said whether they ask for an advance.
export const depositLabel = ({ deposit_type: type, deposit_value: value }) => {
    if (type === 'none') return 'Fără avans';
    if (!Number(value)) return '';
    if (type === 'percent') return `Avans ${number(value)}%`;

    return type === 'fixed' ? `Avans ${number(value)} RON` : '';
};
