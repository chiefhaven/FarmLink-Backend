const getCategoryColor = (category: string) => {
    const colors: Record<string, string> = {
        grains: 'bg-yellow-100 text-yellow-800 border-yellow-200',
        vegetables: 'bg-green-100 text-green-800 border-green-200',
        fruits: 'bg-red-100 text-red-800 border-red-200',
        tubers: 'bg-purple-100 text-purple-800 border-purple-200',
        legumes: 'bg-blue-100 text-blue-800 border-blue-200',
        unknown: 'bg-purple-900/20 text-gray-400',
    };
    return colors[category.toLowerCase()] || colors['unknown'];
};

export default getCategoryColor;
