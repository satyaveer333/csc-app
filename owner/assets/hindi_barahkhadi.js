/**
 * English-to-Hindi Barahkhadi Phonetic Transliteration Engine
 * Zero external dependencies. Supports live typing conversion + Swar/Matra helper bar.
 */
(function (global) {
    'use strict';

    const COMMON_WORDS = {
        'vidyalaya': 'विद्यालय',
        'vidyalay': 'विद्यालय',
        'pariksha': 'परीक्षा',
        'prashn': 'प्रश्न',
        'prashna': 'प्रश्न',
        'prashnpatra': 'प्रश्नपत्र',
        'uttar': 'उत्तर',
        'vigyan': 'विज्ञान',
        'ganit': 'गणित',
        'hindi': 'हिन्दी',
        'angrezi': 'अंग्रेजी',
        'samajik': 'सामाजिक',
        'bhautik': 'भौतिक',
        'rasayan': 'रसायन',
        'jeev': 'जीव',
        'itihas': 'इतिहास',
        'bhugol': 'भूगोल',
        'kaksha': 'कक्षा',
        'vishay': 'विषय',
        'dinank': 'दिनांक',
        'samay': 'समय',
        'purnank': 'पूर्णांक',
        'ardhvarshik': 'अर्द्धवार्षिक',
        'varshik': 'वार्षिक',
        'samanya': 'सामान्य',
        'nirdesh': 'निर्देश',
        'nimnlikhit': 'निम्नलिखित',
        'bahuvikalpiya': 'बहुविकल्पीय',
        'vikalp': 'विकल्प',
        'rikt': 'रिक्त',
        'sthan': 'स्थान',
        'bhariye': 'भरिए',
        'bharo': 'भरो',
        'sahi': 'सही',
        'galat': 'गलत',
        'satya': 'सत्य',
        'asatya': 'असत्य',
        'milaiye': 'मिलाइए',
        'milan': 'मिलान',
        'stambh': 'स्तंभ',
        'athava': 'अथवा',
        'athva': 'अथवा',
        'laghu': 'लघु',
        'uttariya': 'उत्तरीय',
        'dirgh': 'दीर्घ',
        'ati': 'अति',
        'shabd': 'शब्द',
        'vakya': 'वाक्य',
        'likhiye': 'लिखिए',
        'likho': 'लिखो',
        'bataiye': 'बताइए',
        'samjhaiye': 'समझाइए',
        'paribhasha': 'परिभाषा',
        'udaharan': 'उदाहरण',
        'chitra': 'चित्र',
        'bharat': 'भारत',
        'bharatiya': 'भारतीय',
        'prithvi': 'पृथ्वी',
        'surya': 'सूर्य',
        'chandra': 'चन्द्र',
        'chandrama': 'चन्द्रमा',
        'prakash': 'प्रकाश',
        'dhvani': 'ध्वनि',
        'urja': 'ऊर्जा',
        'bal': 'बल',
        'gati': 'गति',
        'sankhya': 'संख्या',
        'samikaran': 'समीकरण',
        'tribhuj': 'त्रिभुज',
        'chaturbhuj': 'चतुर्भुज',
        'vritt': 'वृत्त',
        'kon': 'कोण',
        'rekha': 'रेखा',
        'bindu': 'बिन्दु',
        'kshetrafal': 'क्षेत्रफल',
        'ayatan': 'आयतन',
        'parimap': 'परिमाप',
        'ank': 'अंक',
        'ghante': 'घंटे',
        'ghanta': 'घंटा',
        'minat': 'मिनट',
        'anivarya': 'अनिवार्य',
        'sabhi': 'सभी',
        'pratyek': 'प्रत्येक',
        'kinhi': 'किन्हीं',
        'kisi': 'किसी',
        'kya': 'क्या',
        'kaun': 'कौन',
        'kahan': 'कहाँ',
        'kab': 'कब',
        'kaise': 'कैसे',
        'kyon': 'क्यों',
        'kyonki': 'क्योंकि',
        'kitne': 'कितने',
        'hai': 'है',
        'hain': 'हैं',
        'tha': 'था',
        'the': 'थे',
        'thi': 'थी',
        'ho': 'हो',
        'hota': 'होता',
        'hoti': 'होती',
        'mein': 'में',
        'me': 'में',
        'par': 'पर',
        'aur': 'और',
        'tatha': 'तथा',
        'evam': 'एवं',
        'ya': 'या',
        'ki': 'की',
        'ke': 'के',
        'ka': 'का',
        'ko': 'को',
        'se': 'से',
        'ne': 'ने',
        'yah': 'यह',
        'vah': 'वह',
        'yeh': 'यह',
        'woh': 'वह',
        'nahi': 'नहीं',
        'nahin': 'नहीं',
        'namaste': 'नमस्ते',
        'ganga': 'गंगा',
        'himalaya': 'हिमालय',
        'dilli': 'दिल्ली',
        'paryavaran': 'पर्यावरण',
        'koshika': 'कोशिका',
        'paudhe': 'पौधे',
        'paudhon': 'पौधों',
        'jantu': 'जन्तु',
        'manav': 'मानव',
        'sharir': 'शरीर',
        'rakt': 'रक्त',
        'hriday': 'हृदय',
        'jal': 'जल',
        'vayu': 'वायु',
        'agni': 'अग्नि',
        'aakash': 'आकाश',
        'samvidhan': 'संविधान',
        'loktantra': 'लोकतंत्र',
        'rajdhani': 'राजधानी',
        'pradhanmantri': 'प्रधानमंत्री',
        'rashtrapati': 'राष्ट्रपति',
        'krishi': 'कृषि',
        'udyam': 'उद्यम',
        'vyakaran': 'व्याकरण',
        'sangya': 'संज्ञा',
        'sarvanam': 'सर्वनाम',
        'visheshan': 'विशेषण',
        'kriya': 'क्रिया',
        'samas': 'समास',
        'sandhi': 'संधि',
        'paryayvachi': 'पर्यायवाची',
        'vilom': 'विलोम',
        'muhavare': 'मुहावरे',
        'anuchchhed': 'अनुच्छेद',
        'nibandh': 'निबंध',
        'patra': 'पत्र',
        'sampurn': 'संपूर्ण',
        'samapt': 'समाप्त'
    };

    const CONSONANTS = [
        ['ksh', 'क्ष'], ['shh', 'ष'], ['chh', 'छ'], ['dhh', 'ढ'], ['thh', 'ठ'], ['shr', 'श्र'],
        ['kh', 'ख'], ['gh', 'घ'], ['ng', 'ङ'], ['ch', 'च'], ['jh', 'झ'], ['ny', 'ञ'],
        ['Th', 'ठ'], ['Dh', 'ढ'], ['th', 'थ'], ['dh', 'ध'], ['ph', 'फ'], ['bh', 'भ'],
        ['sh', 'श'], ['Sh', 'ष'], ['tr', 'त्र'], ['gy', 'ज्ञ'], ['jn', 'ज्ञ'],
        ['k', 'क'], ['g', 'ग'], ['c', 'च'], ['j', 'ज'], ['T', 'ट'], ['D', 'ड'], ['N', 'ण'],
        ['t', 'त'], ['d', 'द'], ['n', 'न'], ['p', 'प'], ['f', 'फ'], ['b', 'ब'], ['m', 'म'],
        ['y', 'य'], ['r', 'र'], ['l', 'ल'], ['v', 'व'], ['w', 'व'], ['s', 'स'], ['h', 'ह'],
        ['q', 'क'], ['x', 'क्ष'], ['z', 'ज़']
    ];

    const VOWELS = [
        ['aa', 'अ', 'आ', 'ा'],
        ['ai', 'ए', 'ऐ', 'ै'],
        ['au', 'ओ', 'औ', 'ौ'],
        ['ou', 'ओ', 'औ', 'ौ'],
        ['ee', 'इ', 'ई', 'ी'],
        ['ii', 'इ', 'ई', 'ी'],
        ['oo', 'उ', 'ऊ', 'ू'],
        ['uu', 'उ', 'ऊ', 'ू'],
        ['ri', 'र', 'ऋ', 'ृ'],
        ['Ri', 'र', 'ऋ', 'ृ'],
        ['A',  'अ', 'आ', 'ा'],
        ['I',  'इ', 'ई', 'ी'],
        ['U',  'उ', 'ऊ', 'ू'],
        ['a',  'अ', 'अ', ''],
        ['i',  'इ', 'इ', 'ि'],
        ['u',  'उ', 'उ', 'ु'],
        ['e',  'ए', 'ए', 'े'],
        ['o',  'ओ', 'ओ', 'ो']
    ];

    const DIGITS = { '0':'०','1':'१','2':'२','3':'३','4':'४','5':'५','6':'६','7':'७','8':'८','9':'९' };

    function matchList(str, pos, list) {
        for (let i = 0; i < list.length; i++) {
            const key = list[i][0];
            if (str.startsWith(key, pos)) {
                return list[i];
            }
        }
        return null;
    }

    /**
     * Convert a single Roman token using Barahkhadi rules.
     */
    function transliterateWord(word) {
        if (!word) return '';
        const lower = word.toLowerCase();
        if (COMMON_WORDS[lower]) {
            return COMMON_WORDS[lower];
        }

        let out = '';
        let i = 0;
        const n = word.length;
        let prevWasConsonant = false;

        while (i < n) {
            const ch = word[i];

            if (ch === '~') {
                out += 'ँ';
                prevWasConsonant = false;
                i++;
                continue;
            }
            if (ch === 'H' && prevWasConsonant) {
                out += 'ः';
                prevWasConsonant = false;
                i++;
                continue;
            }
            if (ch === 'M') {
                out += 'ं';
                prevWasConsonant = false;
                i++;
                continue;
            }

            // Try vowel first
            const vMatch = matchList(word, i, VOWELS);
            if (vMatch) {
                const [vKey, , fullVowel, matra] = vMatch;
                if (prevWasConsonant) {
                    out += matra;
                } else {
                    out += fullVowel;
                }
                prevWasConsonant = false;
                i += vKey.length;
                continue;
            }

            // Try consonant
            const cMatch = matchList(word, i, CONSONANTS);
            if (cMatch) {
                const [cKey, devChar] = cMatch;
                const nextPos = i + cKey.length;

                // Nasal n/m immediately before another consonant (not at start of word) -> anusvara
                if ((cKey === 'n' || cKey === 'm') && !prevWasConsonant && out.length > 0 && nextPos < n) {
                    const nextCons = matchList(word, nextPos, CONSONANTS);
                    if (nextCons && nextCons[0] !== 'y' && nextCons[0] !== 'r' && nextCons[0] !== 'v' && nextCons[0] !== 'h' && nextCons[0] !== 'n' && nextCons[0] !== 'm') {
                        out += 'ं';
                        prevWasConsonant = false;
                        i += cKey.length;
                        continue;
                    }
                }

                if (prevWasConsonant) {
                    out += '्';
                }
                out += devChar;
                prevWasConsonant = true;
                i += cKey.length;
                continue;
            }

            // Digit or unknown char
            if (DIGITS[ch]) {
                out += DIGITS[ch];
            } else {
                out += ch;
            }
            prevWasConsonant = false;
            i++;
        }

        return out;
    }

    /**
     * Transliterate a full phrase/sentence of Roman words.
     */
    function transliterateText(text) {
        return String(text || '').replace(/[A-Za-z~]+/g, token => transliterateWord(token));
    }

    /**
     * Build a 12-form Barahkhadi chart row for a consonant (for quick reference / click insert).
     */
    function getBarahkhadiRow(consonantChar) {
        const matras = ['', 'ा', 'ि', 'ी', 'ु', 'ू', 'े', 'ै', 'ो', 'ौ', 'ं', 'ः'];
        return matras.map(m => consonantChar + m);
    }

    const HELPER_CHARS = {
        swar: ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ऋ', 'ए', 'ऐ', 'ओ', 'औ', 'अं', 'अः'],
        matra: ['ा', 'ि', 'ी', 'ु', 'ू', 'ृ', 'े', 'ै', 'ो', 'ौ', 'ं', 'ः', 'ँ', '्'],
        extra: ['।', '॥', '०', '१', '२', '३', '४', '५', '६', '७', '८', '९', 'क', 'ख', 'ग', 'घ', 'च', 'छ', 'ज', 'झ', 'ट', 'ठ', 'ड', 'ढ', 'ण', 'त', 'थ', 'द', 'ध', 'न', 'प', 'फ', 'ब', 'भ', 'म', 'य', 'र', 'ल', 'व', 'श', 'ष', 'स', 'ह', 'क्ष', 'त्र', 'ज्ञ', 'श्र']
    };

    global.HindiBarahkhadi = {
        transliterateWord,
        transliterateText,
        getBarahkhadiRow,
        HELPER_CHARS
    };
})(window);
