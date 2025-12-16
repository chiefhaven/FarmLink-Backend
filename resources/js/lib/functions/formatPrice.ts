const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-MW', {
        style: 'currency',
        currency: 'MWK',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(price);
};

export default formatPrice;