/**
 * English-to-Hindi Barahkhadi Phonetic Transliteration Engine
 * Zero external dependencies.
 * Features:
 *  - Weighted multi-candidate phonetic beam search (handles natural Hinglish like "varanasi", "ram", "sita", "kashi")
 *  - Expanded Hindi & exam vocabulary lexicon
 *  - User-learned word preference memory via localStorage
 *  - Backward-compatible transliterateWord() / transliterateText() APIs
 */
(function (global) {
    'use strict';

    const USER_DICT_STORAGE_KEY = 'csc_hindi_user_dict_v1';

    // Curated common Hindi, exam, educational, and proper-noun lexicon.
    // Values can be a single string or an array of preferred candidates in rank order.
    const COMMON_WORDS = {
        // Cities, places & proper nouns
        'varanasi': ['वाराणसी', 'वारानसी'],
        'banaras': 'बनारस',
        'kashi': 'काशी',
        'prayagraj': 'प्रयागराज',
        'allahabad': 'इलाहाबाद',
        'lucknow': 'लखनऊ',
        'ayodhya': 'अयोध्या',
        'mathura': 'मथुरा',
        'vrindavan': 'वृन्दावन',
        'kanpur': 'कानपुर',
        'agra': 'आगरा',
        'gorakhpur': 'गोरखपुर',
        'meerut': 'मेरठ',
        'patna': 'पटना',
        'gaya': 'गया',
        'nalanda': 'नालंदा',
        'jaipur': 'जयपुर',
        'udaipur': 'उदयपुर',
        'jodhpur': 'जोधपुर',
        'bhopal': 'भोपाल',
        'indore': 'इंदौर',
        'ujjain': 'उज्जैन',
        'gwalior': 'ग्वालियर',
        'delhi': 'दिल्ली',
        'dilli': 'दिल्ली',
        'mumbai': 'मुंबई',
        'kolkata': 'कोलकाता',
        'chennai': 'चेन्नई',
        'bengaluru': 'बेंगलुरु',
        'hyderabad': 'हैदराबाद',
        'ahmedabad': 'अहमदाबाद',
        'surat': 'सूरत',
        'pune': 'पुणे',
        'nagpur': 'नागपुर',
        'haridwar': 'हरिद्वार',
        'rishikesh': 'ऋषिकेश',
        'dehradun': 'देहरादून',
        'shimla': 'शिमला',
        'amritsar': 'अमृतसर',
        'chandigarh': 'चंडीगढ़',
        'guwahati': 'गुवाहाटी',
        'bhubaneswar': 'भुवनेश्वर',
        'ranchi': 'रांची',
        'raipur': 'रायपुर',
        'bharat': 'भारत',
        'bharatiya': 'भारतीय',
        'hindustan': 'हिन्दुस्तान',
        'uttarpradesh': 'उत्तरप्रदेश',
        'madhyapradesh': 'मध्यप्रदेश',
        'rajasthan': 'राजस्थान',
        'bihar': 'बिहार',
        'maharashtra': 'महाराष्ट्र',
        'gujarat': 'गुजरात',
        'punjab': 'पंजाब',
        'haryana': 'हरियाणा',
        'uttarakhand': 'उत्तराखंड',
        'jharkhand': 'झारखंड',
        'chhattisgarh': 'छत्तीसगढ़',
        'ganga': 'गंगा',
        'yamuna': 'यमुना',
        'saraswati': 'सरस्वती',
        'narmada': 'नर्मदा',
        'godavari': 'गोदावरी',
        'kaveri': 'कावेरी',
        'himalaya': 'हिमालय',
        'ram': 'राम',
        'shri': 'श्री',
        'shree': 'श्री',
        'krishna': 'कृष्ण',
        'sita': 'सीता',
        'gita': 'गीता',
        'geeta': 'गीता',
        'mahatma': 'महात्मा',
        'gandhi': 'गांधी',
        'nehru': 'नेहरू',
        'subhash': 'सुभाष',
        'bhagat': 'भगत',
        'azad': 'आज़ाद',
        'patel': 'पटेल',
        'ambedkar': 'अंबेडकर',
        'ramayan': 'रामायण',
        'mahabharat': 'महाभारत',

        // School, exam & question paper vocabulary
        'vidyalaya': 'विद्यालय',
        'vidyalay': 'विद्यालय',
        'school': 'स्कूल',
        'mahavidyalaya': 'महाविद्यालय',
        'vishwavidyalaya': 'विश्वविद्यालय',
        'pariksha': 'परीक्षा',
        'prashn': 'प्रश्न',
        'prashna': 'प्रश्न',
        'prashnpatra': 'प्रश्नपत्र',
        'uttar': 'उत्तर',
        'vigyan': 'विज्ञान',
        'ganit': 'गणित',
        'hindi': 'हिन्दी',
        'angrezi': 'अंग्रेजी',
        'sanskrit': 'संस्कृत',
        'samajik': 'सामाजिक',
        'bhautik': 'भौतिक',
        'rasayan': 'रसायन',
        'jeev': 'जीव',
        'itihas': 'इतिहास',
        'bhugol': 'भूगोल',
        'nagrik': 'नागरिक',
        'arthshastra': 'अर्थशास्त्र',
        'rajniti': 'राजनीति',
        'paryavaran': 'पर्यावरण',
        'kaksha': 'कक्षा',
        'vishay': 'विषय',
        'dinank': 'दिनांक',
        'tarikh': 'तारीख',
        'samay': 'समय',
        'purnank': 'पूर्णांक',
        'ardhvarshik': 'अर्द्धवार्षिक',
        'varshik': 'वार्षिक',
        'traimasik': 'त्रैमासिक',
        'samanya': 'सामान्य',
        'nirdesh': 'निर्देश',
        'nimnlikhit': 'निम्नलिखित',
        'nimnalikhit': 'निम्नलिखित',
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
        'padhiye': 'पढ़िए',
        'padho': 'पढ़ो',
        'bataiye': 'बताइए',
        'samjhaiye': 'समझाइए',
        'paribhasha': 'परिभाषा',
        'udaharan': 'उदाहरण',
        'chitra': 'चित्र',
        'vyakhya': 'व्याख्या',
        'varnan': 'वर्णन',
        'antar': 'अंतर',
        'khand': 'खंड',
        'bhag': 'भाग',
        'adhyaya': 'अध्याय',
        'path': 'पाठ',
        'kavita': 'कविता',
        'kahani': 'कहानी',
        'gadyansh': 'गद्यांश',
        'apathit': 'अपठित',
        'prarthana': 'प्रार्थना',
        'patra': 'पत्र',
        'nibandh': 'निबंध',
        'anuchchhed': 'अनुच्छेद',
        'vyakaran': 'व्याकरण',
        'bhasha': 'भाषा',
        'sangya': 'संज्ञा',
        'sarvanam': 'सर्वनाम',
        'visheshan': 'विशेषण',
        'kriya': 'क्रिया',
        'samas': 'समास',
        'sandhi': 'संधि',
        'paryayvachi': 'पर्यायवाची',
        'vilom': 'विलोम',
        'muhavare': 'मुहावरे',
        'upsarg': 'उपसर्ग',
        'pratyay': 'प्रत्यय',
        'karak': 'कारक',
        'kal': 'काल',
        'ling': 'लिंग',
        'vachan': 'वचन',
        'shiksha': 'शिक्षा',
        'shikshak': 'शिक्षक',
        'vidyarthi': 'विद्यार्थी',
        'chhatra': 'छात्र',
        'pracharya': 'प्राचार्य',
        'adhyapak': 'अध्यापक',

        // Science & Math terms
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
        'koshika': 'कोशिका',
        'paudhe': 'पौधे',
        'paudhon': 'पौधों',
        'jantu': 'जन्तु',
        'manav': 'मानव',
        'sharir': 'शरीर',
        'rakt': 'रक्त',
        'hriday': 'हृदय',
        'jal': 'जल',
        'pani': 'पानी',
        'nadi': 'नदी',
        'vayu': 'वायु',
        'hawa': 'हवा',
        'agni': 'अग्नि',
        'aag': 'आग',
        'aakash': 'आकाश',
        'akash': 'आकाश',
        'mitti': 'मिट्टी',
        'samvidhan': 'संविधान',
        'loktantra': 'लोकतंत्र',
        'rajdhani': 'राजधानी',
        'pradhanmantri': 'प्रधानमंत्री',
        'rashtrapati': 'राष्ट्रपति',
        'krishi': 'कृषि',
        'udyam': 'उद्यम',
        'anivarya': 'अनिवार्य',
        'sampurn': 'संपूर्ण',
        'samapt': 'समाप्त',

        // High-frequency everyday Hindi words, pronouns, verbs & connectors
        'sabhi': 'सभी',
        'pratyek': 'प्रत्येक',
        'kinhi': 'किन्हीं',
        'kisi': 'किसी',
        'kya': 'क्या',
        'kaun': 'कौन',
        'kahan': 'कहाँ',
        'yahan': 'यहाँ',
        'wahan': 'वहाँ',
        'vahan': 'वहाँ',
        'jahan': 'जहाँ',
        'kab': 'कब',
        'kaise': 'कैसे',
        'kyon': 'क्यों',
        'kyunki': 'क्योंकि',
        'kyonki': 'क्योंकि',
        'kitne': 'कितने',
        'kitna': 'कितना',
        'kitni': 'कितनी',
        'hai': 'है',
        'hain': 'हैं',
        'tha': 'था',
        'the': 'थे',
        'thi': 'थी',
        'ho': 'हो',
        'hota': 'होता',
        'hoti': 'होती',
        'hote': 'होते',
        'mein': 'में',
        'main': ['मैं', 'में'],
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
        'hum': 'हम',
        'ham': 'हम',
        'tum': 'तुम',
        'aap': 'आप',
        'ap': 'आप',
        'mera': 'मेरा',
        'meri': 'मेरी',
        'mere': 'मेरे',
        'hamara': 'हमारा',
        'apna': 'अपना',
        'apne': 'अपने',
        'iska': 'इसका',
        'uska': 'उसका',
        'nahi': 'नहीं',
        'nahin': 'नहीं',
        'haan': 'हाँ',
        'han': 'हाँ',
        'namaste': 'नमस्ते',
        'namaskar': 'नमस्कार',
        'dhanyawad': 'धन्यवाद',
        'dhanyavad': 'धन्यवाद',
        'kripaya': 'कृपया',
        'bahut': 'बहुत',
        'accha': 'अच्छा',
        'achha': 'अच्छा',
        'bura': 'बुरा',
        'bada': 'बड़ा',
        'chhota': 'छोटा',
        'naya': 'नया',
        'purana': 'पुराना',
        'aaj': 'आज',
        'aj': 'आज',
        'kal': ['कल', 'काल'],
        'subah': 'सुबह',
        'shaam': 'शाम',
        'raat': 'रात',
        'din': 'दिन',
        'naam': 'नाम',
        'nam': ['नाम', 'नम'],
        'kaam': 'काम',
        'kam': ['कम', 'काम'],
        'desh': 'देश',
        'log': 'लोग',
        'ghar': 'घर',
        'gaav': 'गाँव',
        'gaon': 'गाँव',
        'shahar': 'शहर',
        'raja': 'राजा',
        'rani': 'रानी',
        'mata': 'माता',
        'pita': 'पिता',
        'bhai': 'भाई',
        'bahan': 'बहन',
        'mitra': 'मित्र',
        'dost': 'दोस्त',
        'dhyan': 'ध्यान',
        'dhyanpurvak': 'ध्यानपूर्वक',
        'sankshipt': 'संक्षिप्त',
        'vistar': 'विस्तार',
        'avakash': 'अवकाश',
        'avkash': 'अवकाश',
        'sahit': 'सहित',
        'bina': 'बिना',
        'liye': 'लिए',
        'dwara': 'द्वारा',
        'kijiye': 'कीजिए',
        'dijiye': 'दीजिए',
        'karna': 'करना',
        'hona': 'होना',
        'jana': 'जाना',
        'aana': 'आना',
        'khana': 'खाना',
        'pina': 'पीना'
    };

    // Phonetic consonant rules: [key, alternatives: [[devChar, scorePenalty], ...]]
    // Longer keys must come before shorter prefixes.
    const CONSONANT_RULES = [
        ['ksh', [['क्ष', 0]]],
        ['shh', [['ष', 0]]],
        ['chh', [['छ', 0]]],
        ['dhh', [['ढ', 0], ['ध', -0.8]]],
        ['thh', [['ठ', 0], ['थ', -0.8]]],
        ['shr', [['श्र', 0]]],
        ['kh', [['ख', 0], ['ख़', -1.2]]],
        ['gh', [['घ', 0]]],
        ['ng', [['ङ', 0], ['ंग', -0.2]]],
        ['ch', [['च', 0], ['छ', -1.1]]],
        ['jh', [['झ', 0]]],
        ['ny', [['ञ', 0], ['न्य', -0.3]]],
        ['Th', [['ठ', 0], ['थ', -0.7]]],
        ['Dh', [['ढ', 0], ['ध', -0.7]]],
        ['Sh', [['ष', 0], ['श', -0.5]]],
        ['th', [['थ', 0], ['ठ', -0.55]]],
        ['dh', [['ध', 0], ['ढ', -0.55]]],
        ['ph', [['फ', 0], ['फ़', -1.1]]],
        ['bh', [['भ', 0]]],
        ['sh', [['श', 0], ['ष', -0.45]]],
        ['tr', [['त्र', 0], ['ट्र', -0.9]]],
        ['gy', [['ज्ञ', 0], ['ग्य', -0.6]]],
        ['jn', [['ज्ञ', 0]]],
        ['T', [['ट', 0], ['त', -0.8]]],
        ['D', [['ड', 0], ['द', -0.8]]],
        ['N', [['ण', 0], ['न', -0.8]]],
        ['k', [['क', 0], ['क़', -1.4]]],
        ['g', [['ग', 0], ['ग़', -1.4]]],
        ['c', [['च', 0], ['क', -0.7], ['स', -0.9]]],
        ['j', [['ज', 0], ['ज़', -1.0]]],
        ['t', [['त', 0], ['ट', -0.55]]],
        ['d', [['द', 0], ['ड', -0.55]]],
        ['n', [['न', 0], ['ण', -0.6]]],
        ['p', [['प', 0]]],
        ['f', [['फ', 0], ['फ़', -0.7]]],
        ['b', [['ब', 0]]],
        ['m', [['म', 0]]],
        ['y', [['य', 0]]],
        ['r', [['र', 0]]],
        ['l', [['ल', 0]]],
        ['v', [['व', 0]]],
        ['w', [['व', 0]]],
        ['s', [['स', 0], ['श', -0.75]]],
        ['h', [['ह', 0]]],
        ['q', [['क', 0], ['क़', -0.7]]],
        ['x', [['क्ष', 0], ['क्स', -0.5]]],
        ['z', [['ज़', 0], ['ज', -0.35]]]
    ];

    // Vowel keys sorted longest-first
    const VOWEL_KEYS = ['aa', 'ai', 'au', 'ou', 'ee', 'ii', 'oo', 'uu', 'ri', 'a', 'i', 'u', 'e', 'o'];

    const DIGITS = { '0':'०','1':'१','2':'२','3':'३','4':'४','5':'५','6':'६','7':'७','8':'८','9':'९' };

    function loadUserDictionary() {
        try {
            const raw = global.localStorage && global.localStorage.getItem(USER_DICT_STORAGE_KEY);
            if (!raw) return {};
            const parsed = JSON.parse(raw);
            return (parsed && typeof parsed === 'object') ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function saveUserDictionary(dict) {
        try {
            if (global.localStorage) {
                global.localStorage.setItem(USER_DICT_STORAGE_KEY, JSON.stringify(dict));
            }
        } catch (e) {}
    }

    /**
     * Remember user's preferred Hindi conversion for a Roman token.
     */
    function learnWord(romanWord, devanagariWord) {
        const key = String(romanWord || '').trim().toLowerCase();
        const val = String(devanagariWord || '').trim();
        if (!key || !val || key === val.toLowerCase()) return;
        const dict = loadUserDictionary();
        dict[key] = val;
        // Cap dictionary size at 500 entries (drop oldest insertion)
        const keys = Object.keys(dict);
        if (keys.length > 500) {
            delete dict[keys[0]];
        }
        saveUserDictionary(dict);
    }

    function matchVowelKey(word, pos) {
        const sliceLower = word.slice(pos).toLowerCase();
        for (let i = 0; i < VOWEL_KEYS.length; i++) {
            const k = VOWEL_KEYS[i];
            if (sliceLower.startsWith(k)) {
                return { key: k, raw: word.slice(pos, pos + k.length) };
            }
        }
        return null;
    }

    function matchConsonantRule(word, pos) {
        for (let i = 0; i < CONSONANT_RULES.length; i++) {
            const [key, alts] = CONSONANT_RULES[i];
            if (word.startsWith(key, pos)) {
                return { key, alts };
            }
        }
        // Fallback case-insensitive match for capitalized proper nouns (e.g. "Varanasi", "Bharat")
        const lower = word.toLowerCase();
        for (let i = 0; i < CONSONANT_RULES.length; i++) {
            const [key, alts] = CONSONANT_RULES[i];
            if (key === key.toLowerCase() && lower.startsWith(key, pos)) {
                return { key, alts };
            }
        }
        return null;
    }

    function getVowelOptions(vInfo, prevCons, pos, totalLen) {
        const k = vInfo.key;
        const raw = vInfo.raw;
        const isEnd = (pos + k.length === totalLen);
        const isStart = (pos === 0);

        if (k === 'aa' || raw === 'A') {
            return prevCons
                ? [['ा', 0], ['', -1.6]]
                : [['आ', 0], ['अ', -1.5]];
        }
        if (k === 'ee' || k === 'ii' || raw === 'I') {
            return prevCons
                ? [['ी', 0], ['ि', -1.5]]
                : [['ई', 0], ['इ', -1.5]];
        }
        if (k === 'oo' || k === 'uu' || raw === 'U') {
            return prevCons
                ? [['ू', 0], ['ु', -1.5]]
                : [['ऊ', 0], ['उ', -1.5]];
        }
        if (k === 'ai') {
            return prevCons
                ? [['ै', 0], ['े', -1.2]]
                : [['ऐ', 0], ['ए', -1.2]];
        }
        if (k === 'au' || k === 'ou') {
            return prevCons
                ? [['ौ', 0], ['ो', -1.2]]
                : [['औ', 0], ['ओ', -1.2]];
        }
        if (k === 'e') {
            return prevCons
                ? [['े', 0], ['ै', -1.0]]
                : [['ए', 0], ['ऐ', -1.1]];
        }
        if (k === 'o') {
            return prevCons
                ? [['ो', 0], ['ौ', -1.1]]
                : [['ओ', 0], ['औ', -1.1]];
        }
        if (k === 'a') {
            if (prevCons) {
                // Word-end "-a" very commonly denotes aa-matra (raja, sita, sharma, gita);
                // mid-word "a" allows both schwa and aa-matra (varanasi, ram, bharat, kashi).
                return isEnd
                    ? [['ा', -0.05], ['', -0.45]]
                    : [['', -0.12], ['ा', -0.32]];
            }
            return isStart
                ? [['अ', 0], ['आ', -0.4]]
                : [['अ', 0], ['आ', -1.0]];
        }
        if (k === 'i') {
            if (prevCons) {
                // Word-final "-i" in Hinglish almost always means long "ी" (varanasi, nadi, pani, kashi)
                return isEnd
                    ? [['ी', 0.1], ['ि', -0.55]]
                    : [['ि', 0], ['ी', -0.42]];
            }
            return [['इ', 0], ['ई', -0.55]];
        }
        if (k === 'u') {
            return prevCons
                ? [['ु', 0], ['ू', -0.45]]
                : [['उ', 0], ['ऊ', -0.55]];
        }
        if (k === 'ri') {
            if (prevCons) {
                // Directly after a consonant (no vowel): krishi -> कृषि, priya -> प्रिया, shri -> श्री
                return [['ृ', -0.1], ['्रि', -0.15], ['्री', -0.3]];
            }
            // Start of word or after a vowel (parivar -> परिवार, ritu -> ऋतु, garib -> गरीब)
            return isStart
                ? [['ऋ', -0.15], ['रि', -0.2], ['री', -0.45]]
                : [['रि', -0.05], ['री', -0.3], ['ऋ', -0.8]];
        }
        return [];
    }

    /**
     * Generate ranked Devanagari transliteration candidates for a Roman token.
     */
    function getCandidates(word, limit = 6) {
        if (!word) return [];

        const lower = word.toLowerCase();
        const candidates = [];
        const seen = new Set();

        function addCandidate(val) {
            if (val && !seen.has(val)) {
                seen.add(val);
                candidates.push(val);
            }
        }

        // 1. User-learned preference takes top priority
        const userDict = loadUserDictionary();
        if (userDict[lower]) {
            addCandidate(userDict[lower]);
        }

        // 2. Built-in lexicon entries
        const dictEntry = COMMON_WORDS[lower];
        if (Array.isArray(dictEntry)) {
            dictEntry.forEach(addCandidate);
        } else if (typeof dictEntry === 'string') {
            addCandidate(dictEntry);
        }

        // 3. Phonetic beam search
        const n = word.length;
        const BEAM_WIDTH = 28;
        let beam = [{ text: '', prevCons: false, score: 0 }];
        let pos = 0;

        while (pos < n) {
            const ch = word[pos];

            if (ch === '~') {
                beam = beam.map(s => ({ text: s.text + 'ँ', prevCons: false, score: s.score }));
                pos++;
                continue;
            }
            if (ch === 'H' && pos > 0) {
                const nextBeamMap = new Map();
                for (let b = 0; b < beam.length; b++) {
                    const st = beam[b];
                    const optVisarga = st.text + 'ः';
                    const ex1 = nextBeamMap.get(optVisarga + '|0');
                    if (!ex1 || st.score > ex1.score) {
                        nextBeamMap.set(optVisarga + '|0', { text: optVisarga, prevCons: false, score: st.score });
                    }
                    const optHa = st.text + (st.prevCons ? '्' : '') + 'ह';
                    const ex2 = nextBeamMap.get(optHa + '|1');
                    if (!ex2 || st.score - 0.6 > ex2.score) {
                        nextBeamMap.set(optHa + '|1', { text: optHa, prevCons: true, score: st.score - 0.6 });
                    }
                }
                beam = Array.from(nextBeamMap.values()).sort((a, b) => b.score - a.score).slice(0, BEAM_WIDTH);
                pos++;
                continue;
            }
            if (ch === 'M') {
                beam = beam.map(s => ({ text: s.text + 'ं', prevCons: false, score: s.score }));
                pos++;
                continue;
            }

            // Special handling for 'ri' after a consonant vs standalone so 'r' + 'i' also splits naturally
            const vMatch = matchVowelKey(word, pos);
            if (vMatch) {
                const nextBeamMap = new Map();
                for (let b = 0; b < beam.length; b++) {
                    const st = beam[b];
                    const opts = getVowelOptions(vMatch, st.prevCons, pos, n);
                    for (let o = 0; o < opts.length; o++) {
                        const [piece, delta] = opts[o];
                        const nextText = st.text + piece;
                        const nextScore = st.score + delta;
                        const key = nextText + '|0';
                        const existing = nextBeamMap.get(key);
                        if (!existing || nextScore > existing.score) {
                            nextBeamMap.set(key, { text: nextText, prevCons: false, score: nextScore });
                        }
                    }
                }
                beam = Array.from(nextBeamMap.values())
                    .sort((a, b) => b.score - a.score)
                    .slice(0, BEAM_WIDTH);
                pos += vMatch.key.length;
                continue;
            }

            const cMatch = matchConsonantRule(word, pos);
            if (cMatch) {
                const { key: cKey, alts } = cMatch;
                const nextPos = pos + cKey.length;
                const nextLower = word.slice(nextPos).toLowerCase();
                const nextIsCons = nextPos < n && !/^[aeiou~]/.test(nextLower) && !!matchConsonantRule(word, nextPos);
                const nextBeamMap = new Map();

                function pushState(text, prevCons, score) {
                    const k = text + '|' + (prevCons ? '1' : '0');
                    const ex = nextBeamMap.get(k);
                    if (!ex || score > ex.score) {
                        nextBeamMap.set(k, { text, prevCons, score });
                    }
                }

                for (let b = 0; b < beam.length; b++) {
                    const st = beam[b];

                    // Nasal n/m after a vowel and before another consonant (or word-end nasalization)
                    if ((cKey === 'n' || cKey === 'm') && !st.prevCons && st.text.length > 0) {
                        if (nextIsCons) {
                            const nextCons = matchConsonantRule(word, nextPos);
                            const nk = nextCons ? nextCons.key : '';
                            if (nk !== 'y' && nk !== 'r' && nk !== 'v' && nk !== 'w' && nk !== 'h' && nk !== 'n' && nk !== 'm') {
                                pushState(st.text + 'ं', false, st.score + 0.05);
                            }
                        } else if (nextPos === n) {
                            // Word-final "-n" can also represent anusvara/chandrabindu (mein, hain, kahan)
                            pushState(st.text + 'ं', false, st.score - 0.35);
                            pushState(st.text + 'ँ', false, st.score - 0.55);
                        }
                    }

                    for (let a = 0; a < alts.length; a++) {
                        const [devChar, delta] = alts[a];
                        if (st.prevCons) {
                            // Conjunct with halant (primary)
                            pushState(st.text + '्' + devChar, true, st.score + delta);
                            // Also allow implicit schwa separation when user omits 'a' between consonants (e.g. "kamal" typed as "kml" or "nmste")
                            pushState(st.text + devChar, true, st.score + delta - 0.85);
                        } else {
                            pushState(st.text + devChar, true, st.score + delta);
                        }
                    }
                }

                beam = Array.from(nextBeamMap.values())
                    .sort((a, b) => b.score - a.score)
                    .slice(0, BEAM_WIDTH);
                pos += cKey.length;
                continue;
            }

            // Digit or punctuation
            const mapped = DIGITS[ch] || ch;
            beam = beam.map(s => ({ text: s.text + mapped, prevCons: false, score: s.score }));
            pos++;
        }

        // Collect unique final strings ordered by best score
        const finalMap = new Map();
        for (let i = 0; i < beam.length; i++) {
            const st = beam[i];
            const prev = finalMap.get(st.text);
            if (prev === undefined || st.score > prev) {
                finalMap.set(st.text, st.score);
            }
        }
        const phoneticSorted = Array.from(finalMap.entries())
            .sort((a, b) => b[1] - a[1])
            .map(entry => entry[0]);

        for (let i = 0; i < phoneticSorted.length && candidates.length < limit; i++) {
            addCandidate(phoneticSorted[i]);
        }

        return candidates.slice(0, limit);
    }

    /**
     * Convert a single Roman token using the top-ranked Barahkhadi candidate.
     */
    function transliterateWord(word) {
        const list = getCandidates(word, 1);
        return list.length > 0 ? list[0] : String(word || '');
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
        getCandidates,
        transliterateWord,
        transliterateText,
        learnWord,
        getBarahkhadiRow,
        HELPER_CHARS
    };
})(window);
