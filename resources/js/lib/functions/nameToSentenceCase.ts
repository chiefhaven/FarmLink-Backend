const toSentenceCase=(words:string)=>{
    const double=words.split(" ");
    const capitalize=(word:string)=>{
        const [first,...rest]=word;
        const theRest=rest.join('');
        
        return `${first.charAt(0).toUpperCase()}${theRest}`;
    }


    return `${capitalize(double[0])} ${capitalize(double[1])}`;
}

export default toSentenceCase;