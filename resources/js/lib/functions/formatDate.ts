const formatDate = (dateString: string, include_time?: boolean) => {
    const date = new Date(dateString);
    const time_format = ` @ ${date.getHours() + ':' + date.getMinutes() + ':' + date.getSeconds()} hrs`;
    if (include_time) {
        return (
            date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            }) + time_format
        );
    }
    return date.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

export default formatDate;
