/**
 * Kruti Dev 010 (Remington Layout) to Unicode Devanagari Converter
 * Zero external dependencies. Safe longest-prefix scanner (no regex-metachar bugs).
 */
(function (global) {
    'use strict';

    // Exact Kruti Dev 010 -> Unicode Devanagari mapping pairs.
    // Sorted automatically by key length descending at initialization.
    const RAW_MAP = [
        // Compound / multi-key vowels & clusters
        ['vkS', 'औ'],
        ['vks', 'ओ'],
        ['v‚', 'ऑ'],
        ['vk', 'आ'],
        ['b±', 'ईं'],
        ['bZ', 'ई'],
        [',s', 'ऐ'],
        ['pkS', 'चौ'],
        ['=kk', 'त्रा'],
        ['nzZ', 'र्द्र'],

        // Nukta consonants
        ['[+k', 'ख़'],
        ['d+', 'क़'],
        ['x+', 'ग़'],
        ['T+', 'ज़'],
        ['t+', 'ज़'],
        ['M+', 'ड़'],
        ['<+', 'ढ़'],
        ['Q+', 'फ़'],
        [';+', 'य़'],
        ['j+', 'ऱ'],
        ['u+', 'ऩ'],

        // Half-consonants completed with 'k' (vertical bar)
        ['{k', 'क्ष'],
        ['=k', 'त्र'],
        ['[k', 'ख'],
        ['?k', 'घ'],
        ['.k', 'ण'],
        ['/k', 'ध'],
        ['èk', 'ध'],
        ['\'k', 'श'],
        ['"k', 'ष'],
        ['Ük', 'श्व'],
        ['Dk', 'का'],
        ['Xk', 'ग'],
        ['Pk', 'च'],
        ['Tk', 'ज'],
        ['Rk', 'त'],
        ['Fk', 'थ'],
        ['Uk', 'न'],
        ['Ik', 'प'],
        ['Ck', 'ब'],
        ['Hk', 'भ'],
        ['Ek', 'म'],
        ['Yk', 'ल'],
        ['Ok', 'व'],
        ['Lk', 'स'],
        ['Ùk', 'त्त'],

        // Special two-char clusters
        ['Vª', 'ट्र'],
        ['Bª', 'ठ्र'],
        ['Mª', 'ड्र'],
        ['<ª', 'ढ्र'],
        ['Nª', 'छ्र'],
        ['~j', '्र'],
        ['ºz', 'ह्र'],
        ['Q+Z', 'फ़्र'],

        // Matra combinations
        ['kS', 'ौ'],
        ['ks', 'ो'],
        ['±', 'ं'],

        // Independent vowels (single-key)
        ['v', 'अ'],
        ['b', 'इ'],
        ['Ã', 'ई'],
        ['m', 'उ'],
        ['Å', 'ऊ'],
        ['_', 'ऋ'],
        [',', 'ए'],

        // Lowercase base consonants & matras
        ['d', 'क'],
        ['x', 'ग'],
        ['Ä', 'घ'],
        ['³', 'ङ'],
        ['p', 'च'],
        ['N', 'छ'],
        ['t', 'ज'],
        ['>', 'झ'],
        ['¥', 'ञ'],
        ['V', 'ट'],
        ['B', 'ठ'],
        ['M', 'ड'],
        ['<', 'ढ'],
        ['r', 'त'],
        ['n', 'द'],
        ['/', 'ध्'],
        ['è', 'ध्'],
        ['u', 'न'],
        ['i', 'प'],
        ['Q', 'फ'],
        ['¶', 'फ्'],
        ['c', 'ब'],
        ['e', 'म'],
        [';', 'य'],
        ['¸', 'य़'],
        ['j', 'र'],
        ['y', 'ल'],
        ['G', 'ळ'],
        ['o', 'व'],
        ['l', 'स'],
        ['g', 'ह'],
        ['È', 'हृ'],

        // Uppercase half-consonants & special conjuncts
        ['D', 'क्'],
        ['[', 'ख्'],
        ['X', 'ग्'],
        ['?', 'घ्'],
        ['P', 'च्'],
        ['T', 'ज्'],
        ['.', 'ण्'],
        ['R', 'त्'],
        ['F', 'थ्'],
        ['U', 'न्'],
        ['I', 'प्'],
        ['C', 'ब्'],
        ['H', 'भ्'],
        ['E', 'म्'],
        ['Y', 'ल्'],
        ['O', 'व्'],
        ['\'', 'श्'],
        ['"', 'ष्'],
        ['L', 'स्'],
        ['{', 'क्ष्'],
        ['=', 'त्र्'],
        ['K', 'ज्ञ'],
        ['J', 'श्र'],
        ['}', 'द्व'],
        ['|', 'द्य'],
        ['Ù', 'त्त्'],
        ['Ø', 'क्र'],
        ['Ý', 'फ्र'],
        ['Á', 'प्र'],
        ['ç', 'प्र'],
        ['æ', 'द्र'],
        ['xz', 'ग्र'],
        ['#', ':'],
        [':', 'रु'],
        ['º', 'ह्'],

        // Matras, signs & rakar/reph
        ['f', 'ि'],
        ['h', 'ी'],
        ['k', 'ा'],
        ['q', 'ु'],
        ['w', 'ू'],
        ['`', 'ृ'],
        ['s', 'े'],
        ['S', 'ै'],
        ['a', 'ं'],
        ['¡', 'ँ'],
        ['%', 'ः'],
        ['W', 'ॅ'],
        ['‚', 'ॉ'],
        ['z', '्र'],
        ['~', '्र'],
        ['+', '़'],
        ['Z', '\uE001'], // Temporary marker for Reph (र्), reordered in step 3
        ['A', '।'],
        [']', ','],
        ['\\', '?'],
        ['&', '-'],
        ['-', '.'],
        ['(', ';'],
        ['@', '/'],
        ['!', '|'],
        ['^', '‘'],
        ['*', '’'],
        ['$', '*'],

        // Devanagari digits
        ['0', '०'],
        ['1', '१'],
        ['2', '२'],
        ['3', '३'],
        ['4', '४'],
        ['5', '५'],
        ['6', '६'],
        ['7', '७'],
        ['8', '८'],
        ['9', '९']
    ];

    // Sort descending by key length so longer multi-key forms always match first
    const SORTED_MAP = RAW_MAP.slice().sort((a, b) => b[0].length - a[0].length);
    const CHAR_BUCKET = new Map();
    for (let i = 0; i < SORTED_MAP.length; i++) {
        const first = SORTED_MAP[i][0][0];
        if (!CHAR_BUCKET.has(first)) {
            CHAR_BUCKET.set(first, []);
        }
        CHAR_BUCKET.get(first).push(SORTED_MAP[i]);
    }

    const REPH_MARKER = '\uE001';

    /**
     * Convert Kruti Dev 010 ASCII/legacy text into standard Unicode Devanagari.
     */
    function krutiDevToUnicode(inputText) {
        if (!inputText) return '';
        const src = String(inputText);
        const len = src.length;
        let out = '';
        let i = 0;

        // Step 1: Longest-prefix literal substitution
        while (i < len) {
            const bucket = CHAR_BUCKET.get(src[i]);
            let matched = false;
            if (bucket) {
                for (let b = 0; b < bucket.length; b++) {
                    const key = bucket[b][0];
                    if (src.startsWith(key, i)) {
                        out += bucket[b][1];
                        i += key.length;
                        matched = true;
                        break;
                    }
                }
            }
            if (!matched) {
                out += src[i];
                i++;
            }
        }

        // Step 2: Reorder pre-base 'ि' (f) forward past the following consonant/conjunct cluster.
        // Matches: ि followed by optional half-consonant chain + base consonant + optional nukta.
        out = out.replace(
            /\u093F((?:[\u0915-\u0939\u0958-\u095F]\u093C?\u094D)*[\u0915-\u0939\u0958-\u095F]\u093C?)/g,
            '$1\u093F'
        );

        // Step 3: Reorder Reph marker (Z) backward before the preceding consonant cluster + matras/nukta.
        // Example: पू + ण + \uE001 + ा + ं + क -> पूर्णांक
        out = out.replace(
            /((?:[\u0915-\u0939\u0958-\u095F]\u093C?\u094D)*[\u0915-\u0939\u0958-\u095F]\u093C?[\u093E-\u094C\u0945\u0949\u0901-\u0903]*)\uE001/g,
            '\u0930\u094D$1'
        );
        // Fallback if Reph marker had nothing valid before it
        out = out.replace(/\uE001/g, '\u0930\u094D');

        // Step 4: Normalize stray halant before a vowel matra (e.g. if user typed F + h instead of Fkh)
        out = out.replace(/\u094D([\u093E-\u094C\u0945\u0949])/g, '$1');

        return out;
    }

    /**
     * Regex matching a continuous Kruti Dev token before the cursor (ASCII/extended legacy chars, never Devanagari).
     */
    const TOKEN_BEFORE_CARET_RE = /([\x21-\x7E\xA0-\xFF\u0152-\u02DC\u2013-\u203A]+)$/;

    global.HindiKrutiDev = {
        krutiDevToUnicode,
        TOKEN_BEFORE_CARET_RE
    };
})(window);
